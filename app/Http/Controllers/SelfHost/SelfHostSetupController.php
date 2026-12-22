<?php

namespace App\Http\Controllers\SelfHost;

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

        return view('selfHostInformation', [
            'secret' => $obsidianClient?->secret,
            'id' => $obsidianClient?->id,
        ]);
    }
}
