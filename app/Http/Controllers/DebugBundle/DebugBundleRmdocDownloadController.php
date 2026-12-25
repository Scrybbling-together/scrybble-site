<?php

declare(strict_types=1);

namespace App\Http\Controllers\DebugBundle;

use App\Http\Controllers\Controller;
use App\Models\Sync;
use App\Services\DownloadService;
use Illuminate\Http\RedirectResponse;

class DebugBundleRmdocDownloadController extends Controller
{
    public function __construct(
        private readonly DownloadService $downloadService,
    ) {}

    public function __invoke(Sync $sync): RedirectResponse
    {
        $this->authorize('downloadRmdoc', $sync);

        $url = $this->downloadService->prepareRMNZipUrl($sync->user_id, $sync->sync_id);

        return redirect($url);
    }
}
