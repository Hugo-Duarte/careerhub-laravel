<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Application\Auth\Dtos\LoginCredentialsDto;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

final class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function toCredentials(): LoginCredentialsDto
    {
        return new LoginCredentialsDto(
            email: $this->string('email')->toString(),
            password: $this->string('password')->toString(),
        );
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {
            // Emails are stored normalised; normalise input the same way.
            $this->merge(['email' => Str::lower(trim($email))]);
        }
    }
}
