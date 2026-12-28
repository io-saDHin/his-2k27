<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ModuleController extends Controller
{
    public function index(Request $request, string $module)
    {
        $m = $this->module($module);
        $model = new ($m['model']);
        $query = $model->newQuery()->latest('id');

        foreach ($request->query() as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            if (str_starts_with($key, 'f_')) {
                $field = substr($key, 2);
                if (isset($m['fields'][$field])) {
                    $query->where($field, $value);
                }
            } elseif (str_starts_with($key, 'from_')) {
                $field = substr($key, 5);
                if (isset($m['fields'][$field])) {
                    $query->whereDate($field, '>=', $value);
                }
            } elseif (str_starts_with($key, 'to_')) {
                $field = substr($key, 3);
                if (isset($m['fields'][$field])) {
                    $query->whereDate($field, '<=', $value);
                }
            } elseif ($key === 'q') {
                $textFields = collect($m['fields'])->filter(fn ($d) => in_array($d['type'] ?? 'text', ['text', 'textarea']))->keys();
                $query->where(function ($q) use ($textFields, $value) {
                    foreach ($textFields as $f) {
                        $q->orWhere($f, 'like', '%'.$value.'%');
                    }
                });
            }
        }

        $records = $query->paginate(15)->withQueryString();

        return view('crud.index', [
            'module' => $module,
            'm' => $m,
            'records' => $records,
            'filters' => $request->query(),
            'filterOptions' => $this->relationOptions($m),
        ]);
    }

    public function create(string $module)
    {
        $m = $this->module($module);

        return view('crud.form', [
            'module' => $module,
            'm' => $m,
            'record' => null,
            'options' => $this->relationOptions($m),
        ]);
    }

    public function store(Request $request, string $module)
    {
        $m = $this->module($module);
        $data = $this->validated($request, $m);
        $this->applyAutoNumbers($m, $data);

        $model = new ($m['model']);
        $record = $model->forceFill($data);
        $record->save();
        $this->audit($module, 'create', $record->id, null, $data);

        return redirect()->route('his.index', $module)->with('success', $m['name'].' record created.');
    }

    public function show(string $module, int $id)
    {
        $m = $this->module($module);
        $model = new ($m['model']);
        $record = $model->newQuery()->findOrFail($id);

        return view('crud.show', [
            'module' => $module,
            'm' => $m,
            'record' => $record,
        ]);
    }

    public function edit(string $module, int $id)
    {
        $m = $this->module($module);
        $model = new ($m['model']);
        $record = $model->newQuery()->findOrFail($id);

        return view('crud.form', [
            'module' => $module,
            'm' => $m,
            'record' => $record,
            'options' => $this->relationOptions($m),
        ]);
    }

    public function update(Request $request, string $module, int $id)
    {
        $m = $this->module($module);
        $model = new ($m['model']);
        $record = $model->newQuery()->findOrFail($id);
        $old = $record->getAttributes();
        $data = $this->validated($request, $m, $id);

        foreach ($m['fields'] as $name => $def) {
            if (($def['type'] ?? 'text') === 'checkbox') {
                $data[$name] = $request->boolean($name);
            }
        }

        $record->forceFill($data)->save();
        $this->audit($module, 'update', $record->id, $old, $data);

        return redirect()->route('his.index', $module)->with('success', $m['name'].' record updated.');
    }

    public function destroy(string $module, int $id)
    {
        $m = $this->module($module);
        $model = new ($m['model']);
        $record = $model->newQuery()->findOrFail($id);
        $old = $record->getAttributes();
        $record->delete();
        $this->audit($module, 'delete', $id, $old, null);

        return redirect()->route('his.index', $module)->with('success', $m['name'].' record deleted.');
    }

    public function print(string $module, int $id)
    {
        $m = $this->module($module);
        abort_unless(isset($m['print_view']), 404);

        $model = new ($m['model']);
        $record = $model->newQuery()->findOrFail($id);

        return view($m['print_view'], ['m' => $m, 'record' => $record]);
    }

    protected function audit(string $module, string $action, $id, $old, $new): void
    {
        try {
            AuditLog::create([
                'user_id' => auth()->id(),
                'module' => $module,
                'action' => $action,
                'record_id' => $id,
                'old_values' => $old,
                'new_values' => $new,
                'ip' => request()->ip(),
            ]);
        } catch (\Throwable $e) {
            // never break CRUD on audit failure
        }
    }

    protected function module(string $module): array
    {
        $m = config("his.modules.$module");
        abort_unless($m, 404);

        return $m;
    }

    protected function rules(array $m, ?int $ignoreId = null): array
    {
        $rules = [];
        foreach ($m['fields'] as $name => $def) {
            $type = $def['type'] ?? 'text';
            if ($type === 'checkbox') {
                continue;
            }
            $rule = ($def['required'] ?? false) ? 'required' : 'nullable';
            $rule .= match ($type) {
                'number' => '|numeric',
                'date' => '|date',
                'relation' => '|integer',
                default => '',
            };
            if ($type === 'select' && isset($def['options'])) {
                $rule .= '|in:'.implode(',', array_keys($def['options']));
            }
            if ($type === 'relation' && ! ($def['required'] ?? false)) {
                $rule = 'nullable|integer';
            }
            if ($ignoreId && str_ends_with($name, '_id') && ($def['type'] ?? '') === 'relation') {
                // keep unique-ish columns out; nothing special needed
            }
            $rules[$name] = $rule;
        }

        return $rules;
    }

    protected function validated(Request $request, array $m, ?int $ignoreId = null): array
    {
        $data = $request->validate($this->rules($m, $ignoreId));

        foreach ($m['fields'] as $name => $def) {
            if (($def['type'] ?? 'text') === 'checkbox') {
                $data[$name] = $request->boolean($name);
            }
            if (($def['type'] ?? '') === 'relation' && ($data[$name] ?? null) === '') {
                $data[$name] = null;
            }
        }

        // Drop nulls so DB column defaults apply instead of NOT NULL violations
        // (empty optional form fields submit as null via ConvertEmptyStringsToNull)
        return array_filter($data, fn ($v) => $v !== null);
    }

    protected function applyAutoNumbers(array $m, array &$data): void
    {
        foreach ($m['auto'] ?? [] as $column => $prefix) {
            if (empty($data[$column])) {
                $model = new ($m['model']);
                $next = $model->newQuery()->where($column, 'like', $prefix.'-%')->count() + 1;
                $data[$column] = sprintf('%s-%04d', $prefix, $next);
            }
        }
    }

    public function relationOptions(array $m): array
    {
        $options = [];
        foreach ($m['fields'] as $name => $def) {
            if (($def['type'] ?? '') === 'relation') {
                $label = $def['label'] ?? 'id';
                $options[$name] = (new ($def['model']))->newQuery()
                    ->orderBy($label === 'id' ? 'id' : $label)
                    ->get()
                    ->mapWithKeys(fn ($r) => [$r->id => $r->{$label} ?? '#'.$r->id])
                    ->all();
            }
        }

        return $options;
    }

    public function fieldValue($record, string $field, array $m): string
    {
        $def = $m['fields'][$field] ?? null;

        if ($def && ($def['type'] ?? '') === 'relation') {
            $related = $record->{$field}
                ? (new ($def['model']))->newQuery()->find($record->{$field})
                : null;
            $label = $def['label'] ?? 'id';

            return $related ? (string) ($related->{$label} ?? '#'.$related->id) : '—';
        }

        $value = $record->{$field} ?? null;

        if ($def && ($def['type'] ?? '') === 'checkbox') {
            return $value ? 'Yes' : 'No';
        }
        if ($def && isset($def['options']) && $value !== null) {
            return (string) ($def['options'][$value] ?? Str::headline($value));
        }

        return $value === null || $value === '' ? '—' : (string) $value;
    }
}
