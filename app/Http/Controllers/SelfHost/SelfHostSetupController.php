<?php

namespace App\Http\Controllers\SelfHost;

use App\Enums\SelfHostSetupState;
use App\Http\Controllers\Controller;
use Laravel\Passport\Passport;

/**
 * Provides all the information required to self-host a Scrybble instance
 */
class SelfHostSetupController extends Controller
{
    public function __invoke()
    {
        $obsidianClient = Passport::clientModel()::query()
            ->where('name', 'scrybble-device-flow')
            ->first(['secret', 'id']);

        $state = match (true) {
            auth()->id() !== 1 => SelfHostSetupState::NotAdmin,
            $obsidianClient === null => SelfHostSetupState::NotInitialized,
            default => SelfHostSetupState::Ready,
        };

        return view('selfHostInformation', [
            'state' => $state,
            'secret' => $obsidianClient?->secret,
            'id' => $obsidianClient?->id,
        ]);
    }
}
