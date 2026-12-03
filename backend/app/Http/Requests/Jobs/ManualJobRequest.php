<?php

declare(strict_types=1);

namespace App\Http\Requests\Jobs;

use App\Application\Jobs\Dtos\ManualJobDto;
use App\Domain\Jobs\Salary;
use App\Domain\Jobs\SalaryPeriod;
use App\Domain\Jobs\SavedJob;
use App\Domain\Shared\ContractType;
use App\Domain\Shared\WorkingHours;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class ManualJobRequest extends FormRequest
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
        $amount = ['nullable', 'numeric:strict', 'decimal:0,2', 'between:0,'.(int) Salary::MAXIMUM_AMOUNT];

        return [
            'title' => ['required', 'string', 'max:'.SavedJob::MAXIMUM_TEXT_LENGTH],
            'employer_name' => ['nullable', 'string', 'max:'.SavedJob::MAXIMUM_TEXT_LENGTH],
            'location' => ['nullable', 'string', 'max:'.SavedJob::MAXIMUM_TEXT_LENGTH],
            'salary' => ['nullable', 'array:minimum,maximum,currency,period'],
            'salary.minimum' => $amount,
            'salary.maximum' => $amount,
            'salary.currency' => ['nullable', 'string', 'regex:/^[A-Z]{3}$/'],
            'salary.period' => ['nullable', Rule::enum(SalaryPeriod::class)],
            'posted_on' => ['nullable', 'date_format:Y-m-d'],
            'expires_on' => ['nullable', 'date_format:Y-m-d'],
            'description' => ['nullable', 'string', 'max:'.SavedJob::MAXIMUM_DESCRIPTION_LENGTH],
            'contract_type' => ['nullable', Rule::enum(ContractType::class)],
            'working_hours' => ['nullable', Rule::enum(WorkingHours::class)],
            'listing_url' => ['nullable', 'string', 'max:'.SavedJob::MAXIMUM_URL_LENGTH, 'url:https'],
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

                $minimum = $this->amount('salary.minimum');
                $maximum = $this->amount('salary.maximum');

                if (is_array($this->input('salary')) && $minimum === null && $maximum === null) {
                    $validator->errors()->add('salary.minimum', 'A salary needs a minimum or a maximum.');
                }

                if ($minimum !== null && $maximum !== null && $minimum > $maximum) {
                    $validator->errors()->add('salary.maximum', 'The maximum salary must be at least the minimum salary.');
                }

                $postedOn = $this->calendarDate('posted_on');
                $expiresOn = $this->calendarDate('expires_on');

                if ($postedOn !== null && $expiresOn !== null && $expiresOn->lessThan($postedOn)) {
                    $validator->errors()->add('expires_on', 'The closing date cannot be before the posting date.');
                }
            },
        ];
    }

    public function toData(): ManualJobDto
    {
        $period = $this->input('salary.period');

        return new ManualJobDto(
            title: $this->string('title')->toString(),
            employerName: $this->nullableString('employer_name'),
            location: $this->nullableString('location'),
            salaryMinimum: $this->amount('salary.minimum'),
            salaryMaximum: $this->amount('salary.maximum'),
            salaryCurrency: $this->nullableString('salary.currency'),
            salaryPeriod: is_string($period) ? SalaryPeriod::from($period) : null,
            postedOn: $this->calendarDate('posted_on'),
            expiresOn: $this->calendarDate('expires_on'),
            description: $this->nullableString('description'),
            contractType: $this->enum('contract_type', ContractType::class),
            workingHours: $this->enum('working_hours', WorkingHours::class),
            listingUrl: $this->nullableString('listing_url'),
        );
    }

    private function nullableString(string $key): ?string
    {
        $value = $this->input($key);

        return is_string($value) ? $value : null;
    }

    private function amount(string $key): ?float
    {
        $value = $this->input($key);

        return is_int($value) || is_float($value) ? (float) $value : null;
    }

    private function calendarDate(string $key): ?CarbonImmutable
    {
        $value = $this->input($key);

        return is_string($value) ? CarbonImmutable::createFromFormat('!Y-m-d', $value) ?: null : null;
    }
}
