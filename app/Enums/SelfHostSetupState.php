<?php

namespace App\Enums;

enum SelfHostSetupState
{
    case NotAdmin;
    case NotInitialized;
    case Ready;
}
