<?php

namespace App\Support;

use Illuminate\Support\Str;

class Display
{
    public static function value($record, string $field, array $m): string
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

    public static function statusBadge(string $status): string
    {
        $map = [
            'active' => 'green', 'completed' => 'green', 'paid' => 'green', 'approved' => 'green',
            'served' => 'green', 'delivered' => 'green', 'available' => 'green', 'issued' => 'green',
            'present' => 'green', 'ready' => 'green', 'verified' => 'green', 'discharged' => 'blue',
            'scheduled' => 'blue', 'ordered' => 'blue', 'pending' => 'amber', 'partial' => 'amber',
            'preparing' => 'amber', 'collected' => 'amber', 'in_progress' => 'amber', 'washing' => 'amber',
            'drying' => 'amber', 'on_trip' => 'amber', 'admitted' => 'amber', 'received' => 'amber',
            'cancelled' => 'red', 'rejected' => 'red', 'absent' => 'red', 'unpaid' => 'red',
            'inactive' => 'red', 'terminated' => 'red', 'resigned' => 'red', 'no_show' => 'red',
            'maintenance' => 'red', 'draft' => 'amber', 'half_day' => 'amber', 'leave' => 'amber',
        ];
        $class = $map[$status] ?? '';

        return '<span class="badge '.($class ?: '').'">'.e(Str::headline($status)).'</span>';
    }
}
