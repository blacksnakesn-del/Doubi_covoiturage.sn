<?php

namespace App\Enums;

enum TripStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Full = 'full';
    case Cancelled = 'cancelled';
    case Completed = 'completed';
}
