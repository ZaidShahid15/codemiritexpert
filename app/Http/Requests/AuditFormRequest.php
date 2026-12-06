<?php

namespace App\Http\Requests;

use App\Rules\ValidTurnstile;
use App\Services\SpamDetector;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Validator;

class AuditFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'                   => ['required', 'string', 'max:80'],
            'email'                  => ['required', 'email:rfc,dns', 'max:120'],
            'website_url'            => ['nullable', 'url', 'max:255'],
            'business_type'          => ['required', 'string', 'max:255'],
            'form_source'            => ['nullable', 'string', 'max:120'],
            'cf-turnstile-response'  => ['required', new ValidTurnstile()],
        ];
    }

    public function messages(): array
    {
        return [
            'cf-turnstile-response.required' => 'Please complete the security verification.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $detector = app(SpamDetector::class);
                $result = $detector->inspect(
                    $this->input('email'),
                    $this->input('name'),
                    $this->input('business_type')
                );

                if ($result['is_spam']) {
                    Log::channel('spam')->warning('Blocked spam audit submission', [
                        'ip'         => $this->ip(),
                        'user_agent' => $this->userAgent(),
                        'payload'    => $this->except(['_token', 'cf-turnstile-response']),
                        'reason'     => $result['reason'],
                        'created_at' => now()->toIso8601String(),
                    ]);

                    $validator->errors()->add(
                        'email',
                        'Your request could not be sent because it was flagged by our spam filter.'
                    );
                }
            },
        ];
    }
}
