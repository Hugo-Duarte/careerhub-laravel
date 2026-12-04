<?php

declare(strict_types=1);

namespace App\Http\Requests\Jobs;

use App\Application\Jobs\Dtos\ManualJobDto;
use App\Domain\Jobs\Salary;
use App\Domain\Jobs\SalaryPeriod;
use App\Domain\Jobs\SavedJob;
use App\Domain\Shared\ContractType;
use App\Domain\Shared\WorkingHours;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ManualJobRequest extends FormRequest
{
    private const string DATE_FORMAT = 'Y-m-d';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $amount = ['nullable', 'numeric:strict', 'decimal:0,2', 'between:0,'.(int) Salary::MAXIMUM_AMOUNT];

        return [
            'title' => ['required', 'string', 'max:'.SavedJob::MAXIMUM_TEXT_LENGTH],
            'employer_name' => ['nullable', 'string', 'max:'.SavedJob::MAXIMUM_TEXT_LENGTH],
            'location' => ['nullable', 'string', 'max:'.SavedJob::MAXIMUM_TEXT_LENGTH],
            'salary' => ['nullable', 'array:minimum,maximum,currency,period'],
            'salary.minimum' => [
                ...$amount,
                Rule::requiredIf(fn (): bool => is_array($this->input('salary')) && $this->input('salary.maximum') === null),
            ],
            'salary.maximum' => [
                ...$amount,
                Rule::when(is_int($this->input('salary.minimum')) || is_float($this->input('salary.minimum')), 'gte:salary.minimum'),
            ],
            'salary.currency' => ['nullable', 'string', 'regex:/^[A-Z]{3}$/'],
            'salary.period' => ['nullable', Rule::enum(SalaryPeriod::class)],
            'posted_on' => ['nullable', 'date_format:'.self::DATE_FORMAT],
            'expires_on' => [
                'nullable',
                'date_format:'.self::DATE_FORMAT,
                Rule::when($this->filled('posted_on'), 'after_or_equal:posted_on'),
            ],
            'description' => ['nullable', 'string', 'max:'.SavedJob::MAXIMUM_DESCRIPTION_LENGTH],
            'contract_type' => ['nullable', Rule::enum(ContractType::class)],
            'working_hours' => ['nullable', Rule::enum(WorkingHours::class)],
            'listing_url' => ['nullable', 'string', 'max:'.SavedJob::MAXIMUM_URL_LENGTH, 'url:https'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'salary.minimum.required' => 'A salary needs a minimum or a maximum.',
            'salary.maximum.gte' => 'The maximum salary must be at least the minimum salary.',
            'expires_on.after_or_equal' => 'The closing date cannot be before the posting date.',
        ];
    }

    public function toData(): ManualJobDto
    {
        return new ManualJobDto(
            title: $this->string('title')->toString(),
            employerName: $this->optionalString('employer_name'),
            location: $this->optionalString('location'),
            salaryMinimum: $this->filled('salary.minimum') ? $this->float('salary.minimum') : null,
            salaryMaximum: $this->filled('salary.maximum') ? $this->float('salary.maximum') : null,
            salaryCurrency: $this->optionalString('salary.currency'),
            salaryPeriod: $this->enum('salary.period', SalaryPeriod::class),
            postedOn: $this->date('posted_on', self::DATE_FORMAT)?->startOfDay()->toImmutable(),
            expiresOn: $this->date('expires_on', self::DATE_FORMAT)?->startOfDay()->toImmutable(),
            description: $this->optionalString('description'),
            contractType: $this->enum('contract_type', ContractType::class),
            workingHours: $this->enum('working_hours', WorkingHours::class),
            listingUrl: $this->optionalString('listing_url'),
        );
    }

    private function optionalString(string $key): ?string
    {
        return $this->filled($key) ? $this->string($key)->toString() : null;
    }
}
