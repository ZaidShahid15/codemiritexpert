<?php

namespace App\Http\Requests;

use App\Rules\ValidTurnstile;
use App\Services\SpamDetector;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Validator;

class ContactFormRequest extends FormRequest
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
            'phone'                  => ['nullable', 'string', 'max:20'],
            'service'                => ['required', 'in:Website,Web App,AI Tool,eCommerce,Other'],
            'description'            => ['required', 'string', 'max:2000'],
            'budget'                 => ['required', 'in:Under $500,$500–$1000,$1000–$3000,$3000+'],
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
                    $this->input('description')
                );

                if ($result['is_spam']) {
                    Log::channel('spam')->warning('Blocked spam contact submission', [
                        'ip'         => $this->ip(),
                        'user_agent' => $this->userAgent(),
                        'payload'    => $this->except(['_token', 'cf-turnstile-response']),
                        'reason'     => $result['reason'],
                        'created_at' => now()->toIso8601String(),
                    ]);

                    $validator->errors()->add(
                        'description',
                        'Your message could not be sent because it was flagged as spam. Please remove extra links or promotional terms and try again.'
                    );
                }
            },
        ];
    }
}
