<?php

namespace App\Http\Controllers\ReMarkable;

use App\Http\Controllers\Controller;
use App\Http\Requests\SearchRequest;
use App\Models\Sync;
use App\Services\RMapi;
use Illuminate\Http\JsonResponse;

class ReMarkableFileSearchController extends Controller
{
    public function __invoke(SearchRequest $request, RMapi $rmapi): JsonResponse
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
