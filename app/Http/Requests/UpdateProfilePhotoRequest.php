<?php

namespace App\Http\Requests;

use App\Support\Images\AvatarImageProcessor;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfilePhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $max = AvatarImageProcessor::MAX_INPUT_DIMENSION;

        return [
            'photo' => [
                'required',
                'file',
                'max:'.AvatarImageProcessor::MAX_UPLOAD_KB,
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                "dimensions:min_width=32,min_height=32,max_width={$max},max_height={$max}",
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'photo.mimes' => 'The photo must be a real JPEG, PNG or WebP image.',
            'photo.mimetypes' => 'The photo must be a real JPEG, PNG or WebP image.',
        ];
    }
}
