<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationChannelManager
{
    public function dispatch(string $channel, string $recipient, string $templateOrSubject, array $payload = []): bool
    {
        return match ($channel) {
            'whatsapp' => $this->sendWhatsApp($recipient, $templateOrSubject, $payload),
            'dlt_sms' => $this->sendDltSms($recipient, $templateOrSubject, $payload),
            'email' => $this->sendEmail($recipient, $templateOrSubject, $payload),
            default => false,
        };
    }

    private function sendWhatsApp(string $mobile, string $templateName, array $params): bool
    {
        $endpoint = config('services.whatsapp.endpoint');
        $token = config('services.whatsapp.token');
        if (empty($endpoint) || empty($token)) {
            Log::info('WhatsApp channel skipped: not configured', ['template' => $templateName]);
            return false;
        }

        $res = Http::withToken($token)->timeout(10)->post($endpoint, [
            'to' => $mobile,
            'template' => $templateName,
            'params' => $params,
        ]);

        return $res->successful();
    }

    private function sendDltSms(string $mobile, string $dltTemplateId, array $params): bool
    {
        $endpoint = config('services.dlt_sms.endpoint');
        $apiKey = config('services.dlt_sms.api_key');
        if (empty($endpoint) || empty($apiKey)) {
            Log::info('DLT SMS channel skipped: not configured', ['dlt_template_id' => $dltTemplateId]);
            return false;
        }

        $res = Http::withHeaders(['authkey' => $apiKey])->timeout(10)->post($endpoint, [
            'mobiles' => $mobile,
            'template_id' => $dltTemplateId,
            'variables' => $params,
        ]);

        return $res->successful();
    }

    private function sendEmail(string $email, string $subject, array $params): bool
    {
        $body = (string) ($params['body'] ?? '');
        Mail::raw($body, static function ($m) use ($email, $subject) {
            $m->to($email)->subject($subject);
        });
        return true;
    }
}
