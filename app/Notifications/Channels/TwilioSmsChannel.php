<?php

namespace App\Notifications\Channels;

use App\Notifications\Contracts\TwilioSmsNotification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class TwilioSmsChannel
{
    public function send(object $notifiable, TwilioSmsNotification $notification): void
    {
        $to = method_exists($notifiable, 'routeNotificationFor')
            ? $notifiable->routeNotificationFor('twilio')
            : null;
        $normalizedTo = is_string($to)
            ? preg_replace('/[\s().-]/', '', $to)
            : null;

        if (! is_string($normalizedTo) || preg_match('/^\+[1-9]\d{7,14}$/', $normalizedTo) !== 1) {
            Log::warning('Twilio SMS was not sent because the recipient phone is not in E.164 format.', [
                'notification' => $notification::class,
                'notifiable' => $notifiable::class,
            ]);

            return;
        }

        $accountSid = config('services.twilio.account_sid');
        $authToken = config('services.twilio.auth_token');
        $messagingServiceSid = config('services.twilio.messaging_service_sid');
        $from = config('services.twilio.from');

        if (! is_string($accountSid) || $accountSid === ''
            || ! is_string($authToken) || $authToken === '') {
            throw new RuntimeException('Twilio account credentials are not configured.');
        }

        if ((! is_string($messagingServiceSid) || $messagingServiceSid === '')
            && (! is_string($from) || $from === '')) {
            throw new RuntimeException('Configure a Twilio messaging service SID or sender number.');
        }

        $message = $notification->toTwilio($notifiable);
        $payload = [
            'To' => $normalizedTo,
            'Body' => $message->body,
        ];

        if (is_string($messagingServiceSid) && $messagingServiceSid !== '') {
            $payload['MessagingServiceSid'] = $messagingServiceSid;
        } else {
            $payload['From'] = $from;
        }

        Http::asForm()
            ->withBasicAuth($accountSid, $authToken)
            ->connectTimeout(5)
            ->timeout(10)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$accountSid}/Messages.json", $payload)
            ->throw();
    }
}
