<?php

namespace App\Http\Requests;

use App\Rules\ValidDestinationUrl;
use App\Rules\ValidSlug;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLinkRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $linkId = $this->route('link') ? $this->route('link')->id : null;

        return [
            'title' => ['required', 'string', 'max:255'],
            'original_url' => ['required', 'string', 'max:2048', new ValidDestinationUrl],
            'slug' => ['nullable', 'string', 'max:100', new ValidSlug($linkId)],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'in:active,inactive'],
            'expires_at' => ['nullable', 'date'],
            'password' => ['nullable', 'string', 'min:4', 'max:100'],
            'remove_password' => ['nullable', 'boolean'],
            'tags' => ['nullable', 'string', 'max:255'],
        ];
    }
}
