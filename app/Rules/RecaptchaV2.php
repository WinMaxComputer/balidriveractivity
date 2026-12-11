<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class RecaptchaV2 implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $secret = config('services.recaptcha.secret_key');
        if (!is_string($secret) || $secret === '') {
            throw new RuntimeException('The reCAPTCHA secret key is not configured.');
        }

        $result = Http::asForm()->timeout(10)
            ->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => $secret,
                'response' => $value,
            ])->throw()->json();

        if (!is_array($result) || !isset($result['success']) || !is_bool($result['success'])) {
            throw new RuntimeException('The reCAPTCHA verification response is invalid.');
        }

        if (!$result['success']) {
            $errors = $result['error-codes'] ?? [];
            if (is_array($errors) && array_intersect(['missing-input-secret', 'invalid-input-secret', 'bad-request'], $errors)) {
                throw new RuntimeException('The reCAPTCHA verification is incorrectly configured.');
            }

            $fail(app()->getLocale() === 'id'
                ? 'Verifikasi keamanan gagal. Silakan coba lagi.'
                : 'Security verification failed. Please try again.');
        }
    }
}
