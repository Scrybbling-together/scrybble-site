<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncFileRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'file' => ['nullable', 'string', 'required_without:rmFileId'],
            'rmFileId' => ['nullable', 'string'],
            'name' => ['nullable', 'string', 'required_with:rmFileId'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required_without' => 'Either file or rmFileId with name is required.',
        ];
    }
}
