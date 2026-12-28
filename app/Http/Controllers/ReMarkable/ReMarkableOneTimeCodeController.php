<?php

declare(strict_types=1);

namespace App\Http\Controllers\ReMarkable;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateOnetimecodeRequest;
use App\Services\OnboardingStateService;
use App\Services\RMapi;
use Exception;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

class ReMarkableOneTimeCodeController extends Controller
{
    public function __invoke(CreateOnetimecodeRequest $request, RMapi $RMapi, OnboardingStateService $onboarding_state_service): JsonResponse
    {
        try {
            $RMapi->authenticate($request->get('code'));
        } catch (InvalidArgumentException|Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json(['newState' => $onboarding_state_service->getState()]);
    }
}
