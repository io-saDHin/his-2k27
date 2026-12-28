<?php

namespace App\Models;

use App\Services\PushService;
use App\Services\SmsService;
use Illuminate\Database\Eloquent\Model;

class DoctorNotification extends Model
{
    protected $fillable = ['doctor_id', 'type', 'title', 'body', 'link', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public static function notify(int $doctorId, string $type, string $title, ?string $body = null, ?string $link = null): void
    {
        static::create([
            'doctor_id' => $doctorId, 'type' => $type, 'title' => $title,
            'body' => $body, 'link' => $link,
        ]);

        $doctor = Doctor::find($doctorId);
        if ($doctor?->phone) {
            SmsService::send($doctor->phone, "{$title}".($body ? " — {$body}" : ''), "doctor_{$type}");
        }
        $user = DoctorUser::where('doctor_id', $doctorId)->first();
        if ($user?->device_token) {
            PushService::sendToUser($user, $title, $body ?? '', $link);
        }
    }
}
