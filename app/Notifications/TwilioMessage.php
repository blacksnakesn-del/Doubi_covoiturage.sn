<?php

namespace App\Notifications;

class TwilioMessage
{
    public function __construct(public readonly string $body) {}
}
