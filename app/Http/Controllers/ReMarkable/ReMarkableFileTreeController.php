<?php

namespace App\Http\Controllers\ReMarkable;

use App\Http\Controllers\Controller;
use App\Models\Sync;
use App\Services\RMapi;
use Eloquent\Pathogen\AbsolutePath;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReMarkableFileTreeController extends Controller
{
    public function __invoke(Request $request, RMapi $rmapi): JsonResponse
    {
        $path = $request->get('path') ?? '/';

        $filesAndFolders = $rmapi->list($path);
        if ($path !== '/') {
            $parent = AbsolutePath::fromString($path)->parent()->normalize()->string();
            if (! Str::endsWith($parent, '/')) {
                $parent .= '/';
            }
            $filesAndFolders->prepend(['type' => 'd', 'name' => '..', 'path' => $parent]);
        }

        $filePaths = $filesAndFolders->filter(fn ($item) => $item['type'] === 'f')->pluck('path');
        $syncs = Sync::syncMetadataForFiles($filePaths);

        $filesAndFolders = $filesAndFolders->map(fn ($fileOrFolder) => [
            ...$fileOrFolder,
            'sync' => $fileOrFolder['type'] === 'f' ? ($syncs[$fileOrFolder['path']] ?? null) : null,
        ]);

        return response()->json([
            'items' => $filesAndFolders,
            'cwd' => $path,
        ]);
    }
}
