<?php

namespace App\Http\Requests\Connect;

use App\AccessMode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApproveConnectRequest extends FormRequest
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
            'decision' => ['required', Rule::in(['approve', 'deny'])],
            'access_mode' => ['required', Rule::enum(AccessMode::class)],
            'scopes' => ['nullable', 'array'],
            'scopes.*' => ['string', Rule::in(['db:read', 'db:write', 'files:read', 'files:write'])],
            'max_storage_mb' => ['nullable', 'numeric', 'min:0.1', 'max:1000000'],
        ];
    }
}
