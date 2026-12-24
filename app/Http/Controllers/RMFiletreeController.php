<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchRequest;
use App\Models\Sync;
use App\Services\RMapi;
use Illuminate\Http\JsonResponse;

class RMFiletreeController extends Controller
{
    public function search(SearchRequest $request, RMapi $rmapi): JsonResponse
    {
        $files = $rmapi->find(
            $request->input('query'),
            $request->input('starred'),
            $request->input('tags', [])
        );

        $syncs = Sync::syncMetadataForFiles($files->pluck('path'));

        $filesWithSync = $files->map(fn ($file) => [
            ...$file,
            'sync' => $syncs[$file['path']] ?? null,
        ]);

        return response()->json([
            'items' => $filesWithSync,
        ]);
    }
}
