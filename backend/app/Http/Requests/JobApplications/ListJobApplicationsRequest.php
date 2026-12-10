<?php

declare(strict_types=1);

namespace App\Http\Requests\JobApplications;

use App\Domain\JobApplications\ApplicationStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListJobApplicationsRequest extends FormRequest
{
    public const int RESULTS_PER_PAGE = 25;

    public const int MAXIMUM_PAGE = 1000;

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
            'page' => ['nullable', 'regex:/^\d+$/', 'integer', 'between:1,'.self::MAXIMUM_PAGE],
            'status' => ['nullable', Rule::enum(ApplicationStatus::class)],
        ];
    }

    public function page(): int
    {
        return $this->filled('page') ? $this->integer('page') : 1;
    }

    public function status(): ?ApplicationStatus
    {
        return $this->enum('status', ApplicationStatus::class);
    }
}
