<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Contracts\Filesystem\Filesystem;

/**
 * Arranges what a test needs inside one user's storage, without the file names and formats.
 */
final class UserStorageFixture
{
    public function __construct(public readonly Filesystem $storage) {}

    /**
     * The user finished the reMarkable setup: rmapi has its authentication file.
     */
    public function connectedToReMarkable(): self
    {
        $this->storage->put('.rmapi-auth', "devicetoken: \"test-device-token\"\nusertoken: \"test-user-token\"");

        return $this;
    }

    /**
     * rmapi has an authentication file, but it holds no usable tokens.
     */
    public function withIncompleteReMarkableAuthentication(): self
    {
        $this->storage->put('.rmapi-auth', 'devicetoken: ""');

        return $this;
    }

    /**
     * The files of the downloaded reMarkable document were extracted for this sync.
     */
    public function withExtractedFiles(string $syncId): self
    {
        $this->storage->put("jobs/{$syncId}/extractedFiles/notebook.metadata", '{}');

        return $this;
    }
}
