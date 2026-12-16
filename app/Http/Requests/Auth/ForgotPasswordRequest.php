<?php

namespace App\Http\Requests\Auth;

use App\Enums\TurnstileAction;
use App\Services\TurnstileService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class ForgotPasswordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {
            $this->merge([
                'email' => Str::lower(trim($email)),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'cf-turnstile-response' => ['required', 'string', 'max:'.TurnstileService::MAX_TOKEN_LENGTH],
        ];
    }

    /**
     * Get custom validation messages for the request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cf-turnstile-response.required' => 'Please complete the security verification.',
            'cf-turnstile-response.string' => 'Please complete the security verification.',
            'cf-turnstile-response.max' => 'The security verification response is invalid. Please try again.',
        ];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(TurnstileService $turnstile): array
    {
        return [
            function (Validator $validator) use ($turnstile): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $token = $this->input('cf-turnstile-response');

                if (
                    ! is_string($token)
                    || ! $turnstile->verify(
                        token: $token,
                        expectedAction: TurnstileAction::ForgotPassword,
                        remoteIp: $this->ip(),
                    )
                ) {
                    $validator->errors()->add(
                        'cf-turnstile-response',
                        'Security verification failed. Please try again.',
                    );
                }
            },
        ];
    }
}
