<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sync;

use App\DataClasses\SyncContext;
use App\Http\Controllers\Controller;
use App\Http\Requests\SyncFileRequest;
use App\Jobs\DownloadRemarkableFileJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class SyncRequestController extends Controller
{
    /**
     * Request a file to be synced.
     *
     * Accepts either:
     * - Legacy: { file: "/path/to/file" }
     * - New: { rmFileId: "uuid", name: "filename" }
     *
     * When both are provided, rmFileId takes precedence.
     */
    public function __invoke(SyncFileRequest $request): JsonResponse
    {
        $user = Auth::user();

        // Prefer rmFileId if both are provided
        $rm_file_id = $request->validated('rmFileId');
        $input_filename = $rm_file_id === null
            ? $request->validated('file')
            : $request->validated('name');

        $sync_context = new SyncContext($input_filename, $user, $rm_file_id);
        Log::info("user=`$user` requested file file=`$input_filename` rmFileId=`$rm_file_id`; Dispatching `DownloadRemarkableFileJob`");
        DownloadRemarkableFileJob::dispatch($sync_context);

        return response()->json([
            'sync_id' => $sync_context->sync->id,
            'filename' => $sync_context->input_filename,
        ]);
    }
}
