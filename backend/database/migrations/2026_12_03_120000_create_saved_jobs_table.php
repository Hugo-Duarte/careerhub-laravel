<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_jobs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('source', 16);
            $table->string('provider_job_id', 64)->nullable();
            $table->string('title', 255);
            $table->string('employer_name', 255)->nullable();
            $table->string('location', 255)->nullable();
            $table->double('salary_minimum')->nullable();
            $table->double('salary_maximum')->nullable();
            $table->char('salary_currency', 3)->nullable();
            $table->string('salary_period', 16)->nullable();
            $table->double('salary_annual_minimum')->nullable();
            $table->double('salary_annual_maximum')->nullable();
            $table->date('posted_on')->nullable();
            $table->date('expires_on')->nullable();
            $table->text('description')->nullable();
            $table->string('contract_type', 32)->nullable();
            $table->string('working_hours', 32)->nullable();
            $table->string('listing_url', 2048)->nullable();
            $table->string('external_application_url', 2048)->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'source', 'provider_job_id'], 'saved_jobs_user_provider_job_unique');
            $table->index(['user_id', 'created_at', 'id'], 'saved_jobs_user_created_index');
        });

        $this->check('saved_jobs_source_valid', "source IN ('manual', 'reed')");
        $this->check('saved_jobs_source_fields_valid', "(source = 'manual' AND provider_job_id IS NULL AND captured_at IS NULL AND external_application_url IS NULL) OR (source <> 'manual' AND provider_job_id IS NOT NULL AND captured_at IS NOT NULL)");
        $this->check('saved_jobs_title_not_blank', "btrim(title) <> ''");
        $this->check('saved_jobs_salary_period_valid', "salary_period IN ('hour', 'day', 'week', 'month', 'year')");
        $this->check('saved_jobs_salary_currency_valid', "salary_currency ~ '^[A-Z]{3}$'");
        $this->check('saved_jobs_salary_amounts_valid', 'salary_minimum >= 0 AND salary_maximum >= 0 AND salary_annual_minimum >= 0 AND salary_annual_maximum >= 0');
        $this->check('saved_jobs_salary_ranges_valid', 'salary_minimum <= salary_maximum AND salary_annual_minimum <= salary_annual_maximum');
        $this->check('saved_jobs_contract_type_valid', "contract_type IN ('permanent', 'contract', 'temporary')");
        $this->check('saved_jobs_working_hours_valid', "working_hours IN ('full_time', 'part_time')");
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_jobs');
    }

    private function check(string $name, string $condition): void
    {
        DB::statement("ALTER TABLE saved_jobs ADD CONSTRAINT {$name} CHECK ({$condition})");
    }
};
