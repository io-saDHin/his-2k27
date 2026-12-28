<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\OpdTokenResource;
use App\Models\OpdToken;
use Illuminate\Http\Request;

class QueueController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->canModule('opd_tokens', 'view'), 403);

        $date = $request->date ?? today()->toDateString();

        $tokens = OpdToken::with(['patient:id,patient_no,full_name,phone', 'doctor:id,name', 'visit'])
            ->whereDate('date', $date)
            ->when($request->doctor_id, fn ($q) => $q->where('doctor_id', $request->doctor_id))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('emergency')->orderBy('id')
            ->paginate(min((int) $request->per_page ?: 50, 100))->withQueryString();

        return OpdTokenResource::collection($tokens);
    }

    // Call next / update token status — mirrors the OPD board actions
    public function updateStatus(Request $request, OpdToken $opdToken)
    {
        abort_unless($request->user()->canModule('opd_tokens', 'edit'), 403);

        $data = $request->validate([
            'status' => ['required', 'in:waiting,called,with_doctor,done,cancelled'],
        ]);

        $opdToken->update(['status' => $data['status']]);

        return new OpdTokenResource($opdToken->load(['patient:id,patient_no,full_name,phone', 'doctor:id,name', 'visit']));
    }
}
