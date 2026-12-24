<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RemarkableDocumentShare extends Model
{
    use HasFactory;

    /**
     * The `feedback` column is `text`: 65,535 bytes, and a character takes at most 4 bytes.
     */
    public const FEEDBACK_MAX_LENGTH = 16383;

    protected $table = 'remarkable_document_share';

    protected $fillable = [
        'feedback',
        'user_id',
        'sync_id',
        'developer_access_consent_granted',
        'open_access_consent_granted',
    ];

    protected function casts(): array
    {
        return [
            'developer_access_consent_granted' => 'boolean',
            'open_access_consent_granted' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sync(): BelongsTo
    {
        return $this->belongsTo(Sync::class);
    }
}
