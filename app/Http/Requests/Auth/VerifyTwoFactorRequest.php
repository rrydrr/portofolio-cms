<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyTwoFactorRequest extends FormRequest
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
        $code = $this->input('code');

        if (is_string($code)) {
            $normalized = preg_replace('/[\s-]+/', '', $code);

            $this->merge([
                'code' => is_string($normalized) ? $normalized : $code,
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
        $length = max(4, (int) config('auth.two_factor.code_length', 6));

        return [
            'code' => ['required', 'string', 'digits:'.$length],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $length = max(4, (int) config('auth.two_factor.code_length', 6));

        return [
            'code.required' => 'Please enter the verification code sent to your email.',
            'code.digits' => sprintf('The verification code must be %d digits.', $length),
        ];
    }
}
