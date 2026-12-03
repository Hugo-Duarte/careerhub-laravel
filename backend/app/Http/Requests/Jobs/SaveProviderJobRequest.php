<?php

declare(strict_types=1);

namespace App\Http\Requests\Jobs;

use App\Application\Jobs\JobProviderRegistry;
use App\Domain\Jobs\JobSource;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveProviderJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(JobProviderRegistry $providers): array
    {
        return [
            'source' => ['required', 'string', Rule::in(array_map(static fn (JobSource $source): string => $source->value, $providers->sources()))],
            'job_id' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{1,64}$/'],
        ];
    }

    public function source(): JobSource
    {
        return JobSource::from($this->string('source')->toString());
    }

    public function jobId(): string
    {
        return $this->string('job_id')->toString();
    }
}
