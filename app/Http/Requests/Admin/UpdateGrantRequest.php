<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateGrantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'origin' => ['required', 'string', 'url:http,https', 'max:2048'],
            'scopes' => ['required', 'array', 'min:1'],
            'scopes.*' => ['required', 'string', Rule::in(['db:read', 'db:write', 'files:read', 'files:write'])],
            'max_storage_mb' => ['nullable', 'numeric', 'min:0.1', 'max:1000000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'origin.required' => 'Bitte eine erlaubte Origin eintragen.',
            'origin.url' => 'Die Origin muss eine vollständige HTTP(S)-Adresse sein.',
            'scopes.required' => 'Bitte mindestens ein Recht auswählen.',
            'scopes.min' => 'Bitte mindestens ein Recht auswählen.',
            'max_storage_mb.min' => 'Das Speicherlimit muss mindestens 0,1 MB betragen.',
        ];
    }

    /** @return array<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $origin = (string) $this->input('origin');
            $scheme = strtolower((string) parse_url($origin, PHP_URL_SCHEME));
            $host = strtolower((string) parse_url($origin, PHP_URL_HOST));
            $path = (string) parse_url($origin, PHP_URL_PATH);

            if (parse_url($origin, PHP_URL_USER) !== null || parse_url($origin, PHP_URL_PASS) !== null) {
                $validator->errors()->add('origin', 'Origins mit eingebetteten Zugangsdaten sind nicht erlaubt.');
            }
            if ($path !== '' && $path !== '/') {
                $validator->errors()->add('origin', 'Eine Origin darf keinen Pfad enthalten.');
            }
            if (parse_url($origin, PHP_URL_QUERY) !== null || parse_url($origin, PHP_URL_FRAGMENT) !== null) {
                $validator->errors()->add('origin', 'Eine Origin darf keine Parameter oder Fragmente enthalten.');
            }
            if ($scheme === 'http' && ! in_array($host, ['localhost', '127.0.0.1'], true)) {
                $validator->errors()->add('origin', 'Außerhalb der lokalen Entwicklung ist HTTPS erforderlich.');
            }
        }];
    }

    public function normalizedOrigin(): string
    {
        $origin = (string) $this->validated('origin');
        $scheme = strtolower((string) parse_url($origin, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($origin, PHP_URL_HOST));
        $port = parse_url($origin, PHP_URL_PORT);
        if (($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80)) {
            $port = null;
        }

        return $scheme.'://'.$host.($port === null ? '' : ':'.$port);
    }
}
