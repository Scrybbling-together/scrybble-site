<?php

namespace App\Http\Requests;

use App\Models\RemarkableDocumentShare;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RemarkableDocumentShareRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'feedback' => ['nullable', 'string', 'max:'.RemarkableDocumentShare::FEEDBACK_MAX_LENGTH],
            'sync_id' => ['required', Rule::exists('sync', 'id')->where('user_id', $this->user()->id)],
            'developer_access_consent_granted' => ['required', 'boolean'],
            'open_access_consent_granted' => ['required', 'boolean'],
        ];
    }
}
