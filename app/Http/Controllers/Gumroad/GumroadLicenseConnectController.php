<?php

namespace App\Http\Controllers\Gumroad;

use App\Exceptions\Gumroad\GumroadLicenseNotFoundException;
use App\Exceptions\Gumroad\GumroadUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreConnectedGumroadLicenseRequest;
use App\Models\User;
use App\Services\GumroadApi;
use App\Services\OnboardingStateService;
use Illuminate\Support\Facades\Auth;

class GumroadLicenseConnectController extends Controller
{
    public function __invoke(StoreConnectedGumroadLicenseRequest $request, OnboardingStateService $onboarding_state_service, GumroadApi $gumroadApi)
    {
        /** @var User $user */
        $user = Auth::user();

        $license = $request->get('license');

        if ($user->gumroadLicense !== null && $user->gumroadLicense->valid) {
            return response()
                ->json(['error' => 'A license is already connected'], 422);
        }

        try {
            $verification = $gumroadApi->verifyLicense($license);
        } catch (GumroadLicenseNotFoundException) {
            return response()
                ->json(['error' => "License \"$license\" not found, did you fill it in correctly?"], 422);
        } catch (GumroadUnavailableException $e) {
            report($e);

            return response()
                ->json(['error' => 'Gumroad API error'], 503);
        }

        if ($verification->accepted) {
            $user->gumroadLicense()->firstOrCreate([
                'valid' => true,
                'license' => $license,
            ]);

            return response()->json(['newState' => $onboarding_state_service->getState()]);
        }

        return response()
            ->json(['error' => 'Gumroad did not accept the license'], 422);
    }
}
