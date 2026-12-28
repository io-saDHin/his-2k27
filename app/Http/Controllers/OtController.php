<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\OtAnesthesiaRecord;
use App\Models\OtChecklistItem;
use App\Models\OtRoom;
use App\Models\OtSurgery;
use App\Models\OtVital;
use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OtController extends Controller
{
    /**
     * Standard WHO-style surgical safety checklist seeded for every new case.
     *
     * @var array<string, list<string>>
     */
    private const CHECKLIST_TEMPLATE = [
        'pre_op' => [
            'Patient identity confirmed (name, DOB, procedure)',
            'Surgical site marked and consent verified',
            'Allergies and relevant history reviewed',
            'Fasting status confirmed',
            'Relevant imaging and lab results available',
        ],
        'anaesthesia' => [
            'Airway assessment completed',
            'Anaesthesia machine and medications checked',
            'IV access established',
            'Monitoring connected (ECG, SpO2, NIBP)',
        ],
        'safety' => [
            'Team introductions completed (name and role)',
            'Antibiotic prophylaxis administered',
            'Critical events and blood loss anticipated',
            'Instrument, sponge and needle count verified',
            'Specimen labelling plan confirmed',
        ],
        'time_out' => [
            'Patient, procedure and site re-confirmed verbally',
            'Implants and special equipment available',
            'Imaging displayed and reviewed',
        ],
    ];

    private const STATUS_FLOW = [
        'scheduled' => ['pre_op', 'in_ot', 'cancelled'],
        'pre_op' => ['in_ot', 'cancelled'],
        'in_ot' => ['post_op', 'completed', 'cancelled'],
        'post_op' => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ];

    public const CHECKLIST_CATEGORIES = [
        'pre_op' => 'Pre-Op Verification',
        'anaesthesia' => 'Anaesthesia Check',
        'safety' => 'Safety & Team',
        'time_out' => 'Time-Out',
    ];

    public function index()
    {
        $today = today()->toDateString();

        $surgeries = OtSurgery::with([
            'patient:id,full_name,patient_no',
            'surgeon:id,name',
            'otRoom:id,name,type',
            'checklistItems:id,ot_surgery_id,is_done',
        ])
            ->whereDate('scheduled_at', $today)
            ->orderBy('scheduled_at')
            ->get();

        $rooms = OtRoom::withCount(['surgeries' => fn ($q) => $q->whereDate('scheduled_at', $today)->where('status', '!=', 'cancelled')])
            ->orderBy('name')->get();

        $roomStatus = $this->roomStatuses($surgeries);

        $stats = [
            'cases_today' => $surgeries->where('status', '!=', 'cancelled')->count(),
            'in_ot' => $surgeries->where('status', 'in_ot')->count(),
            'completed' => $surgeries->where('status', 'completed')->count(),
            'cancelled' => $surgeries->where('status', 'cancelled')->count(),
            'rooms' => $rooms->count(),
            'rooms_busy' => collect($roomStatus)->where('in_use', true)->count(),
        ];

        $upcoming = OtSurgery::with(['patient:id,full_name,patient_no', 'surgeon:id,name', 'otRoom:id,name'])
            ->whereDate('scheduled_at', '>', $today)
            ->where('status', 'scheduled')
            ->orderBy('scheduled_at')->limit(10)->get();

        return view('ot.index', compact('surgeries', 'rooms', 'roomStatus', 'stats', 'upcoming', 'today'));
    }

    public function schedule(Request $request)
    {
        $date = $request->query('date', today()->toDateString());

        $surgeries = OtSurgery::with([
            'patient:id,full_name,patient_no,gender,dob',
            'surgeon:id,name',
            'anaesthetist:id,name',
            'otRoom:id,name,type',
        ])
            ->whereDate('scheduled_at', $date)
            ->orderBy('scheduled_at')
            ->get();

        $patients = Patient::orderBy('full_name')->get(['id', 'full_name', 'patient_no']);
        $surgeons = Doctor::where('status', 'active')->orderBy('name')->get(['id', 'name']);
        $anaesthetists = Doctor::where('status', 'active')->orderBy('name')->get(['id', 'name']);
        $rooms = OtRoom::orderBy('name')->get();

        return view('ot.schedule', compact('surgeries', 'patients', 'surgeons', 'anaesthetists', 'rooms', 'date'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $next = OtSurgery::where('surgery_no', 'like', 'SUR-%')->count() + 1;
        $data['surgery_no'] = sprintf('SUR-%04d', $next);
        $data['status'] = 'scheduled';

        $surgery = DB::transaction(function () use ($data) {
            $surgery = OtSurgery::create($data);
            $this->seedChecklist($surgery);

            return $surgery;
        });

        return redirect()->route('ot.surgeries.show', $surgery)
            ->with('success', "Surgery {$surgery->surgery_no} scheduled.");
    }

    public function show(OtSurgery $surgery)
    {
        $surgery->load([
            'patient', 'surgeon', 'anaesthetist', 'otRoom',
            'checklistItems.doneBy:id,name',
            'anesthesiaRecords.recordedBy:id,name',
            'vitals.recordedBy:id,name',
        ]);

        $allowedStatuses = self::STATUS_FLOW[$surgery->status] ?? [];
        $checklistProgress = $this->checklistProgress($surgery);

        return view('ot.show', compact('surgery', 'allowedStatuses', 'checklistProgress'));
    }

    public function update(Request $request, OtSurgery $surgery)
    {
        abort_if(in_array($surgery->status, ['completed', 'cancelled']), 422, 'Case is closed.');

        $data = $this->validated($request, creating: false);

        $surgery->update($data);

        return redirect()->route('ot.surgeries.show', $surgery)
            ->with('success', 'Surgery updated.');
    }

    public function updateStatus(Request $request, OtSurgery $surgery)
    {
        $data = $request->validate([
            'status' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $allowed = self::STATUS_FLOW[$surgery->status] ?? [];
        abort_unless(in_array($data['status'], $allowed), 422, 'Invalid status transition.');

        $updates = ['status' => $data['status']];
        if ($data['status'] === 'in_ot' && ! $surgery->actual_start) {
            $updates['actual_start'] = now();
        }
        if ($data['status'] === 'completed') {
            $updates['actual_end'] = now();
            if (! empty($data['notes'])) {
                $updates['post_op_notes'] = trim(($surgery->post_op_notes ? $surgery->post_op_notes."\n" : '').$data['notes']);
            }
        }
        $surgery->update($updates);

        return back()->with('success', 'Status changed to '.str_replace('_', ' ', $data['status']).'.');
    }

    public function toggleChecklist(OtChecklistItem $item)
    {
        $item->update([
            'is_done' => ! $item->is_done,
            'done_by' => $item->is_done ? null : auth()->id(),
            'done_at' => $item->is_done ? null : now(),
        ]);

        return back();
    }

    public function storeChecklistItem(Request $request, OtSurgery $surgery)
    {
        abort_if(in_array($surgery->status, ['completed', 'cancelled']), 422, 'Case is closed.');

        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'in:'.implode(',', array_keys(self::CHECKLIST_CATEGORIES))],
        ]);

        $data['ot_surgery_id'] = $surgery->id;
        $data['sort_order'] = ((int) $surgery->checklistItems()->max('sort_order')) + 1;
        OtChecklistItem::create($data);

        return back()->with('success', 'Checklist item added.');
    }

    public function storeAnesthesia(Request $request, OtSurgery $surgery)
    {
        $data = $this->validatedVitals($request);
        $data['ot_surgery_id'] = $surgery->id;
        $data['recorded_by'] = auth()->id();
        $data['recorded_at'] = $request->input('recorded_at') ?: now();

        OtAnesthesiaRecord::create($data + $request->validate([
            'phase' => ['nullable', 'string', 'in:induction,maintenance,emergence,recovery'],
            'agent' => ['nullable', 'string', 'max:100'],
            'dose' => ['nullable', 'string', 'max:100'],
            'fio2' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]));

        return back()->with('success', 'Anaesthesia record saved.');
    }

    public function destroyAnesthesia(OtAnesthesiaRecord $record)
    {
        $record->delete();

        return back()->with('success', 'Anaesthesia record removed.');
    }

    public function storeVital(Request $request, OtSurgery $surgery)
    {
        $data = $this->validatedVitals($request);
        $data['ot_surgery_id'] = $surgery->id;
        $data['recorded_by'] = auth()->id();
        $data['recorded_at'] = $request->input('recorded_at') ?: now();

        OtVital::create($data);

        return back()->with('success', 'Vital signs recorded.');
    }

    public function destroyVital(OtVital $record)
    {
        $record->delete();

        return back()->with('success', 'Vital record removed.');
    }

    public function storeRoom(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'max:50'],
        ]);

        OtRoom::create($data);

        return back()->with('success', 'OT room added.');
    }

    public function report(Request $request)
    {
        $from = $request->query('from', today()->startOfMonth()->toDateString());
        $to = $request->query('to', today()->toDateString());

        $surgeries = OtSurgery::with(['otRoom:id,name,type', 'patient:id,full_name', 'surgeon:id,name'])
            ->whereDate('scheduled_at', '>=', $from)
            ->whereDate('scheduled_at', '<=', $to)
            ->orderBy('scheduled_at')->get();

        $days = max(1, Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1);
        $workMinutesPerDay = 8 * 60;

        $byRoom = $surgeries->where('ot_room_id', '!=', null)
            ->groupBy('ot_room_id')
            ->map(function ($rows, $roomId) use ($days, $workMinutesPerDay) {
                $active = $rows->where('status', '!=', 'cancelled');
                $scheduledMins = $active->sum('duration_mins');
                $available = $days * $workMinutesPerDay;

                return [
                    'room' => $rows->first()->otRoom,
                    'cases' => $active->count(),
                    'completed' => $rows->where('status', 'completed')->count(),
                    'cancelled' => $rows->where('status', 'cancelled')->count(),
                    'scheduled_mins' => $scheduledMins,
                    'utilization' => $available > 0 ? round(min(100, $scheduledMins / $available * 100), 1) : 0,
                ];
            })->sortBy('room.name')->values();

        $totals = [
            'cases' => $surgeries->where('status', '!=', 'cancelled')->count(),
            'completed' => $surgeries->where('status', 'completed')->count(),
            'cancelled' => $surgeries->where('status', 'cancelled')->count(),
            'emergency' => $surgeries->filter(fn ($s) => $s->priority === 'emergency' || $s->type === 'emergency')->count(),
        ];

        return view('ot.report', compact('surgeries', 'byRoom', 'totals', 'from', 'to'));
    }

    /**
     * @return array<int, array{status: string, in_use: bool, next: ?OtSurgery}>
     */
    private function roomStatuses($surgeries): array
    {
        $byRoom = $surgeries->where('status', '!=', 'cancelled')->groupBy('ot_room_id');
        $statuses = [];

        foreach (OtRoom::orderBy('name')->get() as $room) {
            $rows = $byRoom->get($room->id, collect());
            if ($rows->contains('status', 'in_ot')) {
                $statuses[$room->id] = ['status' => 'in_use', 'in_use' => true, 'next' => $rows->firstWhere('status', 'scheduled')];
            } elseif ($rows->contains('status', 'post_op')) {
                $statuses[$room->id] = ['status' => 'cleaning', 'in_use' => false, 'next' => null];
            } elseif ($rows->isNotEmpty()) {
                $statuses[$room->id] = ['status' => 'scheduled', 'in_use' => false, 'next' => $rows->sortBy('scheduled_at')->first()];
            } else {
                $statuses[$room->id] = ['status' => 'available', 'in_use' => false, 'next' => null];
            }
        }

        return $statuses;
    }

    private function checklistProgress(OtSurgery $surgery): array
    {
        $items = $surgery->checklistItems;
        $done = $items->where('is_done', true)->count();

        return [
            'total' => $items->count(),
            'done' => $done,
            'percent' => $items->count() ? round($done / $items->count() * 100) : 0,
        ];
    }

    private function seedChecklist(OtSurgery $surgery): void
    {
        $order = 0;
        foreach (self::CHECKLIST_TEMPLATE as $category => $labels) {
            foreach ($labels as $label) {
                OtChecklistItem::create([
                    'ot_surgery_id' => $surgery->id,
                    'category' => $category,
                    'label' => $label,
                    'sort_order' => $order++,
                ]);
            }
        }
    }

    private function validated(Request $request, bool $creating = true): array
    {
        $data = $request->validate([
            'patient_id' => [$creating ? 'required' : 'nullable', 'integer', 'exists:patients,id'],
            'surgeon_id' => ['nullable', 'integer', 'exists:doctors,id'],
            'anaesthetist_id' => ['nullable', 'integer', 'exists:doctors,id'],
            'ot_room_id' => ['nullable', 'integer', 'exists:ot_rooms,id'],
            'scheduled_at' => ['required', 'date'],
            'duration_mins' => ['nullable', 'integer', 'min:5', 'max:1440'],
            'type' => ['nullable', 'string', 'in:elective,emergency,day_case'],
            'priority' => ['nullable', 'string', 'in:elective,urgent,emergency'],
            'anaesthesia_type' => ['nullable', 'string', 'in:general,regional,spinal,epidural,local,sedation,none'],
            'diagnosis' => ['nullable', 'string', 'max:255'],
            'procedure' => ['nullable', 'string', 'max:255'],
            'blood_loss_ml' => ['nullable', 'integer', 'min:0'],
            'complications' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($creating) {
            $data['duration_mins'] = $data['duration_mins'] ?? 60;
            $data['priority'] = $data['priority'] ?? 'elective';
            $data['type'] = $data['type'] ?? 'elective';
        }

        return $data;
    }

    private function validatedVitals(Request $request): array
    {
        $data = $request->validate([
            'recorded_at' => ['nullable', 'date'],
            'phase' => ['nullable', 'string', 'max:50'],
            'hr' => ['nullable', 'integer', 'min:0', 'max:300'],
            'sbp' => ['nullable', 'integer', 'min:0', 'max:300'],
            'dbp' => ['nullable', 'integer', 'min:0', 'max:200'],
            'spo2' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'rr' => ['nullable', 'integer', 'min:0', 'max:80'],
            'temperature' => ['nullable', 'numeric', 'min:20', 'max:45'],
            'etco2' => ['nullable', 'numeric', 'min:0', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        return array_filter($data, fn ($v) => $v !== null && $v !== '');
    }
}
