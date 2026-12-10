<?php

declare(strict_types=1);

namespace App\Http\Requests\JobApplications;

use App\Application\JobApplications\Dtos\JobApplicationDto;
use App\Domain\JobApplications\ApplicationStatus;
use App\Domain\JobApplications\JobApplication;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class JobApplicationRequest extends FormRequest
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
        return [
            'status' => ['required', Rule::enum(ApplicationStatus::class)],
            'applied_on' => [
                'nullable',
                Rule::requiredIf($this->input('status') !== ApplicationStatus::Preparing->value),
                'date_format:'.self::DATE_FORMAT,
                'before_or_equal:today',
            ],
            'follow_up_on' => [
                'nullable',
                'date_format:'.self::DATE_FORMAT,
                Rule::when($this->filled('applied_on'), 'after_or_equal:applied_on'),
            ],
            'notes' => ['nullable', 'string', 'max:'.JobApplication::MAXIMUM_NOTES_LENGTH],
            'id' => [Rule::requiredIf($this->isMethod('PUT')), 'integer:strict', 'min:1'],
            'version' => [Rule::requiredIf($this->isMethod('PUT')), 'integer:strict', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'applied_on.required' => 'An application date is required unless the application is being prepared.',
            'applied_on.before_or_equal' => 'The application date cannot be in the future.',
            'follow_up_on.after_or_equal' => 'The follow-up date cannot be before the application date.',
        ];
    }

    public function toData(): JobApplicationDto
    {
        $notes = $this->input('notes');

        return new JobApplicationDto(
            status: ApplicationStatus::from($this->string('status')->toString()),
            appliedOn: $this->date('applied_on', self::DATE_FORMAT)?->startOfDay()->toImmutable(),
            followUpOn: $this->date('follow_up_on', self::DATE_FORMAT)?->startOfDay()->toImmutable(),
            notes: is_string($notes) ? $notes : null,
        );
    }

    public function applicationId(): int
    {
        return $this->integer('id');
    }

    public function version(): int
    {
        return $this->integer('version');
    }
}
