<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @link https://help.gumroad.com/article/76-license-keys
 */
class GumroadLicense extends Model
{
    use HasFactory;

    protected $fillable = [
        'valid',
        'license',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
