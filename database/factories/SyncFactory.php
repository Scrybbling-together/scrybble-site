<?php

namespace Database\Factories;

use App\Helpers\UserStorage;
use App\Models\Sync;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Tests\Support\UserStorageFixture;

/**
 * @extends Factory<Sync>
 */
class SyncFactory extends Factory
{
    protected $model = Sync::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        return [
            'user_id' => User::factory(),
            'filename' => $this->faker->randomElement([
                '/documents/notebook.pdf',
                '/sketches/drawing.pdf',
                '/notes/meeting_notes.pdf',
                '/journal/daily_log.pdf',
            ]),
            'completed' => false,
            'sync_id' => null,
        ];
    }

    /**
     * The processed zip exists in the user's storage.
     */
    public function withOutput(): static
    {
        return $this
            ->state(fn (array $attributes) => ['sync_id' => $attributes['sync_id'] ?? $this->faker->uuid()])
            ->afterCreating(fn (Sync $sync) => UserStorage::get($sync->user)->put("processed/{$sync->sync_id}.zip", 'zip'));
    }

    /**
     * Completed, and the zip still exists: what `sync/delta` lists.
     */
    public function downloadable(): static
    {
        return $this->completed()->withOutput();
    }

    /**
     * Indicate that the sync is completed.
     *
     * @return static
     */
    public function completed()
    {
        return $this->state(function (array $attributes) {
            return [
                'completed' => true,
                'sync_id' => $this->faker->uuid(),
            ];
        });
    }

    /**
     * Not completed yet, and too recent for `Sync::hasError()` to report it as failed.
     */
    public function running(): static
    {
        return $this->state(fn (array $attributes) => [
            'completed' => false,
            'created_at' => now(),
        ]);
    }

    /**
     * Never completed, and old enough that `Sync::hasError()` reports it as failed.
     */
    public function stuck(): static
    {
        return $this->state(fn (array $attributes) => [
            'completed' => false,
            'created_at' => now()->subMinutes(Sync::STUCK_AFTER_MINUTES + 1),
        ]);
    }

    /**
     * Indicate that the sync is for a missing file (exists in DB but not filesystem).
     *
     * @return static
     */
    public function missingFile()
    {
        return $this->state(function (array $attributes) {
            return [
                'completed' => true,
                'sync_id' => 'missing-file-'.$this->faker->uuid(),
                'filename' => '/deleted/'.$this->faker->word().'.pdf',
            ];
        });
    }

    /**
     * @param  callable(UserStorageFixture, Sync): mixed  $arrange  receives the owner's storage once the sync exists
     */
    public function withUserStorage(callable $arrange): static
    {
        return $this->afterCreating(fn (Sync $sync) => $arrange(new UserStorageFixture(UserStorage::get($sync->user)), $sync));
    }
}
