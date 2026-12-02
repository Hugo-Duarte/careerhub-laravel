<?php

declare(strict_types=1);

namespace App\Http\Requests\Jobs;

use App\Application\Jobs\Dtos\JobSearchCriteriaDto;
use App\Application\Jobs\UseCases\SearchJobsUseCase;
use App\Domain\Shared\ContractType;
use App\Domain\Shared\WorkingHours;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SearchJobsRequest extends FormRequest
{
    public const int MAXIMUM_DISTANCE_MILES = 100;

    public const int MAXIMUM_SALARY = 10_000_000;

    private const string DIGITS_ONLY = 'regex:/^\d+$/';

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
            'keywords' => ['nullable', 'string', 'max:200', 'required_without:location'],
            'location' => ['nullable', 'string', 'max:100', 'required_without:keywords'],
            'distance_miles' => ['nullable', self::DIGITS_ONLY, 'integer', 'between:0,'.self::MAXIMUM_DISTANCE_MILES],
            'salary_min' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,'.self::MAXIMUM_SALARY],
            'salary_max' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,'.self::MAXIMUM_SALARY],
            'contract_types' => ['nullable', 'array', 'list', 'max:'.count(ContractType::cases())],
            'contract_types.*' => ['distinct', Rule::enum(ContractType::class)],
            'working_hours' => ['nullable', 'array', 'list', 'max:'.count(WorkingHours::cases())],
            'working_hours.*' => ['distinct', Rule::enum(WorkingHours::class)],
            'page' => ['nullable', self::DIGITS_ONLY, 'integer', 'between:1,'.SearchJobsUseCase::MAXIMUM_PAGE],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->optionalInt('distance_miles') !== null && $this->optionalString('location') === null) {
                    $validator->errors()->add('distance_miles', 'A distance can only be used with a location.');
                }

                $minimum = $this->optionalFloat('salary_min');
                $maximum = $this->optionalFloat('salary_max');
                if ($minimum !== null && $maximum !== null && $minimum > $maximum) {
                    $validator->errors()->add('salary_max', 'The maximum salary must be at least the minimum salary.');
                }
            },
        ];
    }

    public function toCriteria(): JobSearchCriteriaDto
    {
        return new JobSearchCriteriaDto(
            keywords: $this->optionalString('keywords'),
            location: $this->optionalString('location'),
            distanceMiles: $this->optionalInt('distance_miles'),
            salaryMinimum: $this->optionalFloat('salary_min'),
            salaryMaximum: $this->optionalFloat('salary_max'),
            contractTypes: array_map(
                static fn (string $value): ContractType => ContractType::from($value),
                $this->stringList('contract_types'),
            ),
            workingHours: array_map(
                static fn (string $value): WorkingHours => WorkingHours::from($value),
                $this->stringList('working_hours'),
            ),
        );
    }

    public function page(): int
    {
        return $this->optionalInt('page') ?? 1;
    }

    private function optionalString(string $key): ?string
    {
        $value = $this->input($key);

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function optionalInt(string $key): ?int
    {
        $value = $this->input($key);

        return is_string($value) && ctype_digit($value) ? (int) $value : null;
    }

    private function optionalFloat(string $key): ?float
    {
        $value = $this->input($key);

        return is_string($value) && is_numeric($value) ? (float) $value : null;
    }

    /**
     * @return list<string>
     */
    private function stringList(string $key): array
    {
        $values = $this->input($key);

        return is_array($values) ? array_values(array_filter($values, is_string(...))) : [];
    }
}
