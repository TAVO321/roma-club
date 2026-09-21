<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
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
            'mode' => ['required', 'in:email,phone'],
            'email' => ['required_if:mode,email', 'nullable', 'string', 'email'],
            'country_code' => ['required_if:mode,phone', 'nullable', 'string', 'regex:/^\+\d{1,4}$/'],
            'phone_number' => ['required_if:mode,phone', 'nullable', 'string', 'regex:/^\d{6,14}$/'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'mode.required' => 'El modo de inicio de sesión es obligatorio.',
            'mode.in' => 'El modo seleccionado no es válido.',
            'email.required_if' => 'El correo electrónico es obligatorio.',
            'email.email' => 'El correo electrónico no es válido.',
            'country_code.required_if' => 'El código de país es obligatorio.',
            'country_code.regex' => 'El código de país no es válido.',
            'phone_number.required_if' => 'El número de teléfono es obligatorio.',
            'phone_number.regex' => 'El número de teléfono debe contener entre 6 y 14 dígitos.',
            'password.required' => 'La contraseña es obligatoria.',
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if ($this->input('mode') === 'email') {
            $field = 'email';
            $credential = $this->string('email')->value();
        } else {
            $field = 'phone';
            $credential = $this->string('country_code')->value().$this->string('phone_number')->value();
        }

        if (! Auth::attempt([$field => $credential, 'password' => $this->string('password')->value()], $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'password' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'password' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        $identifier = $this->input('mode') === 'email'
            ? $this->string('email')->value()
            : $this->string('country_code')->value().$this->string('phone_number')->value();

        return Str::transliterate(Str::lower($identifier).'|'.$this->ip());
    }
}
