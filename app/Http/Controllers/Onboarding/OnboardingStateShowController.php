<?php

namespace App\Http\Controllers\Onboarding;

use App\Http\Controllers\Controller;
use App\Services\OnboardingStateService;

class OnboardingStateShowController extends Controller
{
    public function __invoke(OnboardingStateService $onboarding_state_service)
    {
        return response()->json($onboarding_state_service->getState());
    }
}
