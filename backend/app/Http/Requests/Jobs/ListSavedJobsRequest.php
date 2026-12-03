<?php

declare(strict_types=1);

namespace App\Http\Requests\Jobs;

use App\Application\Jobs\UseCases\ListSavedJobsUseCase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class ListSavedJobsRequest extends FormRequest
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
            'page' => ['nullable', 'regex:/^\d+$/', 'integer', 'between:1,'.ListSavedJobsUseCase::MAXIMUM_PAGE],
        ];
    }

    public function page(): int
    {
        $value = $this->input('page');

        return is_string($value) && ctype_digit($value) ? (int) $value : 1;
    }
}
