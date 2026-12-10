<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\JobApplications;

use App\Domain\JobApplications\ApplicationStatus;
use App\Domain\JobApplications\InvalidJobApplicationException;
use App\Domain\JobApplications\JobApplication;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class JobApplicationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow('2026-12-10 23:30:00');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    #[Test]
    public function aPreparedApplicationNeedsNoDates(): void
    {
        $application = $this->application(ApplicationStatus::Preparing, appliedOn: null);

        self::assertNull($application->appliedOn);
        self::assertSame(1, $application->version);
    }

    #[Test]
    public function notesAreTrimmedAndBlankNotesBecomeNull(): void
    {
        self::assertSame('Spoke to the recruiter.', $this->application(notes: "  Spoke to the recruiter.\n")->notes);
        self::assertNull($this->application(notes: '   ')->notes);
    }

    #[Test]
    public function todayAndAFutureFollowUpOnOrAfterTheApplicationDateAreAccepted(): void
    {
        $application = $this->application(appliedOn: '2026-12-10', followUpOn: '2026-12-10');

        self::assertSame('2026-12-10', $application->followUpOn?->toDateString());
        self::assertSame('2027-01-05', $this->application(followUpOn: '2027-01-05')->followUpOn?->toDateString());
    }

    #[Test]
    public function notesOfExactlyTheMaximumLengthAreAccepted(): void
    {
        self::assertSame(JobApplication::MAXIMUM_NOTES_LENGTH, mb_strlen((string) $this->application(notes: str_repeat('é', JobApplication::MAXIMUM_NOTES_LENGTH))->notes));
    }

    /**
     * @return iterable<string, array{ApplicationStatus, ?string, ?string, string, int}>
     */
    public static function invalidApplications(): iterable
    {
        foreach ([ApplicationStatus::Applied, ApplicationStatus::Interviewing, ApplicationStatus::Offer, ApplicationStatus::Accepted, ApplicationStatus::Rejected, ApplicationStatus::Withdrawn] as $status) {
            yield "{$status->value} without an application date" => [$status, null, null, '', 1];
        }

        yield 'an application date in the future' => [ApplicationStatus::Applied, '2026-12-11', null, '', 1];
        yield 'a follow-up before the application date' => [ApplicationStatus::Applied, '2026-12-01', '2026-11-30', '', 1];
        yield 'notes over the maximum length' => [ApplicationStatus::Applied, '2026-12-01', null, str_repeat('a', JobApplication::MAXIMUM_NOTES_LENGTH + 1), 1];
        yield 'a version below one' => [ApplicationStatus::Applied, '2026-12-01', null, '', 0];
    }

    #[Test]
    #[DataProvider('invalidApplications')]
    public function invalidApplicationsAreRejected(ApplicationStatus $status, ?string $appliedOn, ?string $followUpOn, string $notes, int $version): void
    {
        $this->expectException(InvalidJobApplicationException::class);

        $this->application($status, $appliedOn, $followUpOn, $notes, $version);
    }

    private function application(
        ApplicationStatus $status = ApplicationStatus::Applied,
        ?string $appliedOn = '2026-12-01',
        ?string $followUpOn = null,
        ?string $notes = null,
        int $version = 1,
    ): JobApplication {
        return new JobApplication(
            id: null,
            userId: 7,
            savedJobId: 3,
            status: $status,
            appliedOn: $appliedOn === null ? null : CarbonImmutable::parse($appliedOn),
            followUpOn: $followUpOn === null ? null : CarbonImmutable::parse($followUpOn),
            notes: $notes,
            version: $version,
        );
    }
}
