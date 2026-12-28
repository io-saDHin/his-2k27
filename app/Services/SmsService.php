<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\SmsLog;
use Illuminate\Support\Facades\Http;

/**
 * SMS gateway dispatcher.
 *
 * Provider is chosen by the `sms.provider` setting:
 *   log    – write to sms_logs only (default, no external call)
 *   http   – generic HTTP gateway (local BD SMS providers: SSL Wireless,
 *            Alpha, or any REST SMS API). Configure:
 *              sms.api_url, sms.api_key, sms.sender_id
 *              Request template: POST {api_url}?api_key=&sender_id=&to=&message=
 *              (override full body via sms.payload_template as JSON with
 *               {to} {message} {api_key} {sender_id} placeholders)
 *   twilio – Twilio REST API. Configure:
 *              sms.twilio_sid, sms.twilio_token, sms.twilio_from
 */
class SmsService
{
    public static function send(string $to, string $message, ?string $event = null): SmsLog
    {
        $log = SmsLog::create([
            'recipient' => $to,
            'message' => $message,
            'status' => 'queued',
            'event' => $event,
        ]);

        $provider = Setting::get('sms.provider', 'log');

        try {
            match ($provider) {
                'http' => self::sendHttp($to, $message),
                'twilio' => self::sendTwilio($to, $message),
                default => null,
            };
            $log->update(['status' => 'sent']);
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed']);
            report($e);
        }

        return $log;
    }

    private static function sendHttp(string $to, string $message): void
    {
        $url = Setting::get('sms.api_url');
        if (! $url) {
            throw new \RuntimeException('sms.api_url not configured');
        }

        $payload = Setting::get('sms.payload_template');
        if ($payload) {
            $body = json_decode($payload, true);
            $body = array_map(fn ($v) => strtr((string) $v, [
                '{to}' => $to, '{message}' => $message,
                '{api_key}' => Setting::get('sms.api_key', ''),
                '{sender_id}' => Setting::get('sms.sender_id', ''),
            ]), $body ?? []);
            Http::timeout(10)->asForm()->post($url, $body);
        } else {
            Http::timeout(10)->get($url, [
                'api_key' => Setting::get('sms.api_key'),
                'sender_id' => Setting::get('sms.sender_id'),
                'to' => $to,
                'message' => $message,
            ]);
        }
    }

    private static function sendTwilio(string $to, string $message): void
    {
        $sid = Setting::get('sms.twilio_sid');
        $token = Setting::get('sms.twilio_token');
        $from = Setting::get('sms.twilio_from');
        if (! $sid || ! $token || ! $from) {
            throw new \RuntimeException('Twilio credentials not configured');
        }

        $response = Http::withBasicAuth($sid, $token)->asForm()->post(
            "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json",
            ['From' => $from, 'To' => $to, 'Body' => $message]
        );
        $response->throw();
    }
}
