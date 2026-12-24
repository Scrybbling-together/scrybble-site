<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RemarkableDocumentShareResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sync_id' => $this->sync_id,
            'feedback' => $this->feedback,
            'developer_access_consent_granted' => $this->developer_access_consent_granted,
            'open_access_consent_granted' => $this->open_access_consent_granted,
            'created_at' => $this->created_at,
        ];
    }
}
