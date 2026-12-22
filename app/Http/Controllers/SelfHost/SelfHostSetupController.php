<?php

namespace App\Http\Controllers\SelfHost;

use App\Enums\OAuthClientName;
use App\Enums\SelfHostSetupState;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Laravel\Passport\Passport;

/**
 * Provides all the information required to self-host a Scrybble instance
 */
class SelfHostSetupController extends Controller
{
    public function __invoke(): View
    {
        $obsidianClient = Passport::clientModel()::query()
            ->where('name', OAuthClientName::ScrybbleDeviceFlow->value)
            ->first(['secret', 'id']);

        $state = match (true) {
            ! Gate::allows('admin') => SelfHostSetupState::NotAdmin,
            $obsidianClient === null => SelfHostSetupState::NotInitialized,
            default => SelfHostSetupState::Ready,
        };

        return view('selfHostInformation', [
            'state' => $state,
            'id' => $obsidianClient?->id,
        ]);
    }
}
