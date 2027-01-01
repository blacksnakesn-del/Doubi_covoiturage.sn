<?php

namespace Tests\Unit;

use App\Notifications\Channels\TwilioSmsChannel;
use App\Notifications\Contracts\TwilioSmsNotification;
use App\Notifications\TwilioMessage;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class TwilioSmsChannelTest extends TestCase
{
    public function test_it_sends_a_formatted_sms_using_the_configured_messaging_service(): void
    {
        config([
            'services.twilio.account_sid' => 'AC123',
            'services.twilio.auth_token' => 'token',
            'services.twilio.messaging_service_sid' => 'MG123',
            'services.twilio.from' => null,
        ]);
        Http::fake([
            'api.twilio.com/*' => Http::response(['sid' => 'SM123'], 201),
        ]);

        $recipient = Notification::route('twilio', '+221 (77) 123-45-67');
        $notification = new class implements TwilioSmsNotification
        {
            public function toTwilio(object $notifiable): TwilioMessage
            {
                return new TwilioMessage('DOUBI : votre trajet est confirmé.');
            }
        };

        (new TwilioSmsChannel)->send($recipient, $notification);

        Http::assertSent(fn (Request $request): bool => $request->url()
            === 'https://api.twilio.com/2010-04-01/Accounts/AC123/Messages.json'
            && $request['To'] === '+221771234567'
            && $request['MessagingServiceSid'] === 'MG123'
            && $request['Body'] === 'DOUBI : votre trajet est confirmé.'
            && $request->hasHeader('Authorization'));
    }

    public function test_it_uses_the_configured_sender_number_when_no_messaging_service_is_set(): void
    {
        config([
            'services.twilio.account_sid' => 'AC123',
            'services.twilio.auth_token' => 'token',
            'services.twilio.messaging_service_sid' => null,
            'services.twilio.from' => '+221330000000',
        ]);
        Http::fake([
            'api.twilio.com/*' => Http::response(['sid' => 'SM123'], 201),
        ]);

        $recipient = Notification::route('twilio', '+221771234567');
        $notification = new class implements TwilioSmsNotification
        {
            public function toTwilio(object $notifiable): TwilioMessage
            {
                return new TwilioMessage('Message');
            }
        };

        (new TwilioSmsChannel)->send($recipient, $notification);

        Http::assertSent(fn (Request $request): bool => $request['From'] === '+221330000000'
            && ! isset($request['MessagingServiceSid']));
    }

    public function test_it_logs_and_skips_a_phone_number_that_cannot_be_normalized_to_e164(): void
    {
        Log::spy();
        Http::fake();

        $recipient = Notification::route('twilio', '77-123-45-67');
        $notification = new class implements TwilioSmsNotification
        {
            public function toTwilio(object $notifiable): TwilioMessage
            {
                return new TwilioMessage('Message');
            }
        };

        (new TwilioSmsChannel)->send($recipient, $notification);

        Http::assertNothingSent();
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_it_fails_explicitly_when_twilio_credentials_are_missing(): void
    {
        config([
            'services.twilio.account_sid' => null,
            'services.twilio.auth_token' => null,
        ]);
        Http::fake();

        $recipient = Notification::route('twilio', '+221771234567');
        $notification = new class implements TwilioSmsNotification
        {
            public function toTwilio(object $notifiable): TwilioMessage
            {
                return new TwilioMessage('Message');
            }
        };

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Twilio account credentials are not configured.');

        try {
            (new TwilioSmsChannel)->send($recipient, $notification);
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_it_fails_explicitly_when_no_twilio_sender_is_configured(): void
    {
        config([
            'services.twilio.account_sid' => 'AC123',
            'services.twilio.auth_token' => 'token',
            'services.twilio.messaging_service_sid' => null,
            'services.twilio.from' => null,
        ]);
        Http::fake();

        $recipient = Notification::route('twilio', '+221771234567');
        $notification = new class implements TwilioSmsNotification
        {
            public function toTwilio(object $notifiable): TwilioMessage
            {
                return new TwilioMessage('Message');
            }
        };

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Configure a Twilio messaging service SID or sender number.');

        try {
            (new TwilioSmsChannel)->send($recipient, $notification);
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_it_throws_when_twilio_rejects_the_sms_request(): void
    {
        config([
            'services.twilio.account_sid' => 'AC123',
            'services.twilio.auth_token' => 'token',
            'services.twilio.messaging_service_sid' => 'MG123',
        ]);
        Http::fake([
            'api.twilio.com/*' => Http::response(['message' => 'Rejected'], 400),
        ]);

        $recipient = Notification::route('twilio', '+221771234567');
        $notification = new class implements TwilioSmsNotification
        {
            public function toTwilio(object $notifiable): TwilioMessage
            {
                return new TwilioMessage('Message');
            }
        };

        $this->expectException(RequestException::class);
        (new TwilioSmsChannel)->send($recipient, $notification);
    }
}
