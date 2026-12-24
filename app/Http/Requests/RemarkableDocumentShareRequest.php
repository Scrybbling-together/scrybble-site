<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RemarkableDocumentShareRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'feedback' => ['nullable', 'string'],
            'sync_id' => ['required', Rule::exists('sync', 'id')->where('user_id', $this->user()->id)],
            'developer_access_consent_granted' => ['boolean'],
            'open_access_consent_granted' => ['boolean'],
        ];
    }
}
