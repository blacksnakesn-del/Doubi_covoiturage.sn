<?php

namespace App\Notifications;

use App\Notifications\Channels\TwilioSmsChannel;
use App\Notifications\Contracts\TwilioSmsNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

abstract class ReservationNotification extends Notification implements ShouldQueue, TwilioSmsNotification
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [30, 120];

    /**
     * @return array<int, string|class-string>
     */
    public function via(object $notifiable): array
    {
        $channels = [];
        $mailRoute = method_exists($notifiable, 'routeNotificationFor')
            ? $notifiable->routeNotificationFor('mail')
            : null;
        $twilioRoute = method_exists($notifiable, 'routeNotificationFor')
            ? $notifiable->routeNotificationFor('twilio')
            : null;

        if ($mailRoute) {
            $channels[] = 'mail';
        }

        if ($twilioRoute) {
            $channels[] = TwilioSmsChannel::class;
        }

        return $channels;
    }
}
