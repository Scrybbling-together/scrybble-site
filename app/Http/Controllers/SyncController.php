<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Sync;
use App\Services\DownloadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SyncController extends Controller
{
    public function show(Request $request, DownloadService $downloadService)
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
