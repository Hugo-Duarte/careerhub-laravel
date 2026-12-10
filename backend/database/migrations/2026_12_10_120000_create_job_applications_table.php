<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Target of the composite foreign key that ties an application to its owner's job.
        Schema::table('saved_jobs', function (Blueprint $table): void {
            $table->unique(['id', 'user_id'], 'saved_jobs_id_user_unique');
        });

        Schema::create('job_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('saved_job_id');
            $table->string('status', 16);
            $table->date('applied_on')->nullable();
            $table->date('follow_up_on')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->foreign(['saved_job_id', 'user_id'], 'job_applications_saved_job_owner_foreign')
                ->references(['id', 'user_id'])
                ->on('saved_jobs')
                ->cascadeOnDelete();
            $table->unique('saved_job_id', 'job_applications_saved_job_unique');
            $table->index(['user_id', 'updated_at', 'id'], 'job_applications_user_updated_index');
        });

        $this->check('job_applications_status_valid', "status IN ('preparing', 'applied', 'interviewing', 'offer', 'accepted', 'rejected', 'withdrawn')");
        $this->check('job_applications_applied_on_required', "status = 'preparing' OR applied_on IS NOT NULL");
        $this->check('job_applications_dates_ordered', 'follow_up_on >= applied_on');
        $this->check('job_applications_notes_length', 'char_length(notes) <= 5000');
        $this->check('job_applications_version_positive', 'version >= 1');
    }

    public function down(): void
    {
        Schema::dropIfExists('job_applications');

        Schema::table('saved_jobs', function (Blueprint $table): void {
            $table->dropUnique('saved_jobs_id_user_unique');
        });
    }

    private function check(string $name, string $condition): void
    {
        DB::statement("ALTER TABLE job_applications ADD CONSTRAINT {$name} CHECK ({$condition})");
    }
};
