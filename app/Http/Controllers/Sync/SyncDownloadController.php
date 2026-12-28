<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sync;

use App\Helpers\UserStorage;
use App\Http\Controllers\Controller;
use App\Models\Sync;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;

class SyncDownloadController extends Controller
{
    public function __invoke(Sync $sync): StreamedResponse
    {
        $this->authorize('download', $sync);

        $storage = UserStorage::get($sync->user);
        $path = "processed/{$sync->sync_id}.zip";

        if (! $storage->exists($path)) {
            throw new GoneHttpException("File with sync id {$sync->sync_id} has been deleted");
        }

        return $storage->download($path);
    }
}
