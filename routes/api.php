<?php

declare(strict_types=1);

use App\Http\Controllers\DebugBundle\DebugBundleFullDownloadController;
use App\Http\Controllers\DebugBundle\DebugBundleRmdocDownloadController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\Gumroad\GumroadLicenseConnectController;
use App\Http\Controllers\Onboarding\OnboardingStateShowController;
use App\Http\Controllers\ReMarkable\ReMarkableDisconnectController;
use App\Http\Controllers\ReMarkable\ReMarkableDocumentFeedbackShareController;
use App\Http\Controllers\ReMarkable\ReMarkableFileSearchController;
use App\Http\Controllers\ReMarkable\ReMarkableFileTreeController;
use App\Http\Controllers\ReMarkable\ReMarkableOneTimeCodeController;
use App\Http\Controllers\Sync\SyncDeltaController;
use App\Http\Controllers\Sync\SyncRequestController;
use App\Http\Controllers\Sync\SyncStatusController;
use App\Http\Controllers\User\UserShowController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('debug-bundle')->middleware(['web'])->group(function () {
    Route::get('{sync:sync_id}/input', DebugBundleRmdocDownloadController::class)->name('debug-bundle.rmdoc.download');
    Route::get('{sync:sync_id}/full', DebugBundleFullDownloadController::class)->name('debug-bundle.full.download');
});

Route::group(['middleware' => ['auth:api', 'throttle:180,1']], routes: static function () {
    Route::get('prmdownload/{path}', [DownloadController::class, 'download'])
        ->middleware('auth:api')
        ->where('path', '.*')
        ->name('prmdownload');

    Route::post('sync/file', SyncRequestController::class)->name('sync.request');
    Route::post('sync/status', SyncStatusController::class)->name('sync.status');

    Route::post('sync/remarkable-document-share', ReMarkableDocumentFeedbackShareController::class)->name('remarkable.document-feedback.share');

    Route::get('sync/delta', SyncDeltaController::class)->name('sync.delta');
    Route::get('sync/onboardingState', OnboardingStateShowController::class)->name('onboarding-state.show');
    Route::post('sync/RMFileTree', ReMarkableFileTreeController::class)->name('remarkable.file-tree');
    Route::post('sync/search', ReMarkableFileSearchController::class)->name('remarkable.file-search');

    Route::post('sync/gumroadLicense', GumroadLicenseConnectController::class)->name('gumroad.license.connect');
    Route::post('sync/onetimecode', ReMarkableOneTimeCodeController::class)->name('remarkable.one-time-code');
    Route::delete('sync/remarkable-connection', ReMarkableDisconnectController::class)->name('remarkable.disconnect');

    Route::get('/sync/user', UserShowController::class)->name('user.show');
});
