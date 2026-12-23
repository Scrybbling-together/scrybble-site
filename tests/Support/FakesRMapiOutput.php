<?php

namespace Tests\Support;

use App\Models\User;
use App\Services\RMapi;
use App\Services\RMapiProcessOutput;
use App\Services\RMapiProcessRunner;

trait FakesRMapiOutput
{
    /**
     * Replace the container's RMapi with a real one whose process prints $output.
     */
    private function fakeRMapiOutput(User $user, string $output): void
    {
        $runner = $this->createMock(RMapiProcessRunner::class);
        $runner->method('run')->willReturn(new RMapiProcessOutput(
            combined: $output, stdout: $output, stderr: '', exitCode: 0,
        ));
        $this->app->instance(RMapi::class, new RMapi($user, $runner));
    }
}
