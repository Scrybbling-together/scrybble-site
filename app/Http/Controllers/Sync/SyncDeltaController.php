<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sync;

use App\Http\Controllers\Controller;
use App\Models\Sync;
use App\Services\DownloadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;

class SyncDeltaController extends Controller
{
    public function __invoke(DownloadService $downloadService): JsonResponse
    {
        $user = Auth::user();

        $results =
            Sync::forUser($user)
                ->whereIsCompleted()
                ->get(['filename', 'sync_id', 'id', 'user_id'])
                ->map(function (Sync $sync) use ($downloadService) {
                    try {
                        $url = $downloadService->prepareProcessedRemarksZipUrl($sync->user_id, $sync->sync_id);
                    } catch (GoneHttpException) {
                        return null;
                    }

                    return [
                        'download_url' => $url,
                        'filename' => $sync->filename,
                        'id' => $sync->id,
                    ];
                })->filter(fn ($syncOrNull) => ! is_null($syncOrNull))->values()->toArray();

        return response()->json($results);
    }
}
