<?php

namespace App\Enums;

/**
 * The values are part of the API: clients read these exact strings.
 */
enum OnboardingState: string
{
    case Unauthenticated = 'unauthenticated';
    case SetupGumroad = 'setup-gumroad';
    case SetupOneTimeCode = 'setup-one-time-code';
    case SetupOneTimeCodeAgain = 'setup-one-time-code-again';
    case Ready = 'ready';
}
