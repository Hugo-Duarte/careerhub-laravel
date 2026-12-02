<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('professional_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('headline', 160);
            $table->string('current_role_title', 160)->nullable();
            $table->text('summary')->nullable();
            $table->jsonb('target_roles')->default(new Expression("'[]'::jsonb"));
            $table->jsonb('preferred_locations')->default(new Expression("'[]'::jsonb"));
            $table->jsonb('contract_types')->default(new Expression("'[]'::jsonb"));
            $table->jsonb('working_hours')->default(new Expression("'[]'::jsonb"));
            $table->jsonb('working_arrangements')->default(new Expression("'[]'::jsonb"));
            $table->integer('salary_min_annual')->nullable();
            $table->integer('salary_max_annual')->nullable();
            $table->timestamps();
        });

        Schema::create('profile_skills', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('category', 32);
            $table->smallInteger('years_of_experience')->nullable();
            $table->smallInteger('position');
            $table->timestamps();
        });

        Schema::create('profile_employments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('professional_profile_id')->constrained()->cascadeOnDelete();
            $table->string('employer', 160);
            $table->string('job_title', 160);
            $table->string('location', 160)->nullable();
            $table->date('start_month');
            $table->date('end_month')->nullable();
            $table->jsonb('responsibilities')->default(new Expression("'[]'::jsonb"));
            $table->jsonb('achievements')->default(new Expression("'[]'::jsonb"));
            $table->smallInteger('position');
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX profile_skills_profile_name_unique ON profile_skills (professional_profile_id, lower(name))');

        $this->check('professional_profiles', 'professional_profiles_lists_are_arrays', "jsonb_typeof(target_roles) = 'array' AND jsonb_typeof(preferred_locations) = 'array'");
        $this->check('professional_profiles', 'professional_profiles_contract_types_valid', $this->enumArray('contract_types', ['permanent', 'contract', 'temporary']));
        $this->check('professional_profiles', 'professional_profiles_working_hours_valid', $this->enumArray('working_hours', ['full_time', 'part_time']));
        $this->check('professional_profiles', 'professional_profiles_working_arrangements_valid', $this->enumArray('working_arrangements', ['remote', 'hybrid', 'on_site']));
        $this->check('professional_profiles', 'professional_profiles_salary_valid', 'salary_min_annual >= 0 AND salary_max_annual >= 0 AND salary_min_annual <= salary_max_annual');
        $this->check('profile_skills', 'profile_skills_category_valid', "category IN ('programming_language', 'framework', 'database', 'cloud_devops', 'tool', 'methodology', 'soft_skill', 'other')");
        $this->check('profile_skills', 'profile_skills_years_valid', 'years_of_experience BETWEEN 0 AND 60');
        $this->check('profile_employments', 'profile_employments_months_valid', 'end_month >= start_month');
        $this->check('profile_employments', 'profile_employments_lists_are_arrays', "jsonb_typeof(responsibilities) = 'array' AND jsonb_typeof(achievements) = 'array'");
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_employments');
        Schema::dropIfExists('profile_skills');
        Schema::dropIfExists('professional_profiles');
    }

    private function check(string $table, string $name, string $condition): void
    {
        DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$condition})");
    }

    /**
     * @param  list<string>  $values
     */
    private function enumArray(string $column, array $values): string
    {
        return sprintf("jsonb_typeof(%s) = 'array' AND %s <@ '%s'::jsonb", $column, $column, json_encode($values, JSON_THROW_ON_ERROR));
    }
};
