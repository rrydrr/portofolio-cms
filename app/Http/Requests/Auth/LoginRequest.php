<?php

namespace App\Http\Requests\Auth;

use App\Enums\TurnstileAction;
use App\Models\User;
use App\Services\TurnstileService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

class LoginRequest extends FormRequest
{
    private const int MAX_FAILED_ATTEMPTS = 5;

    private const int DECAY_SECONDS = 60;

    private static ?string $dummyPasswordHash = null;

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
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['sometimes', 'boolean'],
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
                        expectedAction: TurnstileAction::Login,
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

    /**
     * Validate credentials without signing the user in yet (first factor only).
     *
     * @throws ValidationException
     */
    public function authenticateCredentials(): User
    {
        $this->ensureIsNotRateLimited();

        $username = $this->string('username')->trim()->toString();
        $password = $this->string('password')->toString();

        $user = User::query()->where('username', $username)->first();

        $hashToCheck = $user !== null
            ? $user->password
            : $this->dummyPasswordHash();

        $passwordMatches = Hash::check($password, $hashToCheck);

        if ($user === null || ! $passwordMatches) {
            RateLimiter::hit($this->throttleKey(), self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'username' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        return $user;
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_FAILED_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'username' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => (int) ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(
            Str::lower($this->string('username')->trim()->toString()).'|'.$this->ip(),
        );
    }

    private function dummyPasswordHash(): string
    {
        if (self::$dummyPasswordHash === null) {
            self::$dummyPasswordHash = Hash::make(Str::random(32));
        }

        return self::$dummyPasswordHash;
    }
}
