<?php

namespace App\Notifications\Contracts;

use App\Notifications\TwilioMessage;

interface TwilioSmsNotification
{
    public function toTwilio(object $notifiable): TwilioMessage;
}
