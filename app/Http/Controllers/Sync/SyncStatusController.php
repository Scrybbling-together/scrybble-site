<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sync;

use App\Http\Controllers\Controller;
use App\Models\Sync;
use App\Services\DownloadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SyncStatusController extends Controller
{
    public function __invoke(Request $request, DownloadService $downloadService)
    {
        $user = Auth::user();

        $sync_id = $request->integer('sync_id');
        $sync = Sync::select(['filename', 'created_at', 'completed', 'id', 'sync_id'])
            ->forUser(Auth::user())
            ->find($sync_id);

        $res = [
            'filename' => $sync->filename,
            'id' => $sync->id,
            'completed' => $sync->completed,
            'error' => $sync->hasError(),
        ];

        if ($sync->completed) {
            $res['download_url'] = $downloadService->prepareProcessedRemarksZipUrl($user->id, $sync->sync_id);
        }

        return response()->json($res);
    }
}
