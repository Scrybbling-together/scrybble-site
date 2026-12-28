<?php

namespace App\Enums;

/**
 * The timestamps in Gumroad's license verification reply that mean a subscription is no longer active.
 */
enum GumroadSubscriptionEnd: string
{
    case Cancelled = 'subscription_cancelled_at';
    case Ended = 'subscription_ended_at';
    case Failed = 'subscription_failed_at';
}
