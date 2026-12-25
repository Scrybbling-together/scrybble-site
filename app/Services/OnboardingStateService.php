<?php

namespace App\Services;

use App\Enums\DeploymentEnvironment;
use App\Enums\OnboardingState;
use App\Exceptions\MissingRMApiAuthenticationTokenException;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class OnboardingStateService
{
    public function __construct(public RMapi $rmapi) {}

    public function getState(): OnboardingState
    {
        /**
         * @var User
         */
        $user = Auth::user();

        if (! $user) {
            return OnboardingState::Unauthenticated;
        }

        if (DeploymentEnvironment::current()->isCommercial() && ! $user->gumroadLicense()->exists()) {
            return OnboardingState::SetupGumroad;
        }

        try {
            if (! $this->rmapi->isAuthenticated()) {
                return OnboardingState::SetupOneTimeCode;
            }
        } catch (MissingRMApiAuthenticationTokenException $e) {
            return OnboardingState::SetupOneTimeCodeAgain;
        }

        return OnboardingState::Ready;
    }
}
