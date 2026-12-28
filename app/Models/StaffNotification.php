<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffNotification extends Model
{
    protected $fillable = ['user_id', 'department_id', 'type', 'title', 'body', 'link', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Notify all admin / in-charge staff users. */
    public static function notifyAdmins(string $type, string $title, ?string $body = null, ?string $link = null, ?int $departmentId = null): void
    {
        $userIds = User::whereHas('role', fn ($q) => $q->where('name', 'like', '%admin%')
            ->orWhere('name', 'like', '%in-charge%')->orWhere('name', 'like', '%incharge%'))
            ->pluck('id');

        foreach ($userIds as $uid) {
            static::create([
                'user_id' => $uid,
                'department_id' => $departmentId,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'link' => $link,
            ]);
        }
    }
}
