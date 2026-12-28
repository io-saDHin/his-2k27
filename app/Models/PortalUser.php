<?php

namespace App\Models;

use App\Services\PushService;
use App\Services\SmsService;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class PortalUser extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name', 'email', 'phone', 'password', 'patient_id', 'email_verified_at', 'last_login_at', 'device_token',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function primaryPatient()
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function patients()
    {
        return $this->belongsToMany(Patient::class, 'portal_user_patient')
            ->withPivot('relation')->withTimestamps();
    }

    public function allPatients()
    {
        return collect([$this->primaryPatient])->merge($this->patients)->filter()->unique('id')->values();
    }

    public function notifications()
    {
        return $this->hasMany(PortalNotification::class);
    }

    public function requests()
    {
        return $this->hasMany(PortalRequest::class);
    }

    public function otps()
    {
        return $this->hasMany(PortalOtp::class);
    }

    /** Notify every portal account linked to a patient (primary + family pivot). */
    public static function notifyPatient(int $patientId, string $type, string $title, ?string $body = null, ?string $link = null): void
    {
        $userIds = DB::table('portal_users')->where('patient_id', $patientId)->pluck('id')
            ->merge(DB::table('portal_user_patient')->where('patient_id', $patientId)->pluck('portal_user_id'))
            ->unique();

        foreach ($userIds as $uid) {
            PortalNotification::create([
                'portal_user_id' => $uid,
                'patient_id' => $patientId,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'link' => $link,
            ]);
            $user = static::find($uid);
            if ($user?->phone) {
                SmsService::send(
                    $user->phone,
                    "{$title}".($body ? " — {$body}" : ''),
                    "portal_{$type}"
                );
            }
            if ($user) {
                PushService::sendToUser($user, $title, $body ?? '', $link);
            }
        }
    }
}
