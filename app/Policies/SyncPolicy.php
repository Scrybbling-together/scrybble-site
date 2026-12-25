<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Sync;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SyncPolicy
{
    /**
     * Open access exists so that anyone with the link can fetch the `.rmdoc`.
     */
    public function downloadRmdoc(?User $user, Sync $sync): Response
    {
        return $this->canAdminister($user, $sync) || $this->hasOpenAccess($sync)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * The full bundle holds the sync's logs and metadata, so open access doesn't unlock it.
     */
    public function downloadDebugBundle(?User $user, Sync $sync): Response
    {
        return $this->canAdminister($user, $sync)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function download(User $user, Sync $sync): Response
    {
        return $user->owns($sync) ? Response::allow() : Response::denyAsNotFound();
    }

    private function canAdminister(?User $user, Sync $sync): bool
    {
        return $user?->isAdmin() || $user?->owns($sync);
    }

    private function hasOpenAccess(Sync $sync): bool
    {
        return $sync->shares()->where('open_access_consent_granted', true)->exists();
    }
}
