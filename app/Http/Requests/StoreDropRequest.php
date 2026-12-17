<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDropRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'max:10240',
                'mimes:pdf,jpg,jpeg,png,gif,webp,txt,doc,docx,xls,xlsx,ppt,pptx,zip,mp3,mp4',
            ],
            'max_downloads' => ['nullable', 'integer', 'min:1', 'max:100'],
            'expiry' => ['nullable', 'in:never,1h,24h,3d,7d'],
            'password' => ['nullable', 'string', 'min:4', 'max:64'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Please choose a file to upload.',
            'file.max' => 'The file is too large. Maximum allowed size is 10 MB.',
            'file.mimes' => 'This file type is not allowed. Allowed: PDF, images, Office documents, TXT, ZIP, MP3 and MP4.',
            'max_downloads.min' => 'The download limit must be at least 1.',
            'max_downloads.max' => 'The download limit can be at most 100.',
            'password.min' => 'The password must be at least 4 characters.',
            'password.max' => 'The password can be at most 64 characters.',
        ];
    }
}
