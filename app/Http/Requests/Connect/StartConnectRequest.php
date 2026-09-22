<?php

namespace App\Http\Requests\Connect;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StartConnectRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'app_name' => ['required', 'string', 'min:1', 'max:255'],
            'app_url' => ['required', 'url:http,https', 'max:2048'],
            'callback_url' => ['required', 'url:http,https', 'max:2048'],
            'state' => ['required', 'string', 'min:16', 'max:255'],
            'code_challenge' => ['required', 'string', 'min:43', 'max:128', 'regex:/^[A-Za-z0-9_-]+$/'],
            'scopes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
