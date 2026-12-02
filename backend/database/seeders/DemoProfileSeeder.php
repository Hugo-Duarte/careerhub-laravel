<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Application\Profiles\Contracts\ProfessionalProfileRepositoryContract;
use App\Domain\Profiles\ContractType;
use App\Domain\Profiles\Employment;
use App\Domain\Profiles\JobPreferences;
use App\Domain\Profiles\ProfessionalProfile;
use App\Domain\Profiles\SalaryExpectation;
use App\Domain\Profiles\Skill;
use App\Domain\Profiles\SkillCategory;
use App\Domain\Profiles\WorkingArrangement;
use App\Domain\Profiles\WorkingHours;
use App\Domain\Profiles\YearMonth;
use App\Infrastructure\Persistence\Users\Models\UserModel;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

final class DemoProfileSeeder extends Seeder
{
    public function run(Application $app, Config $config, ProfessionalProfileRepositoryContract $profiles): void
    {
        $environment = (string) $app->environment();

        if (! in_array($environment, DemoUserSeeder::ALLOWED_ENVIRONMENTS, true)) {
            throw new RuntimeException(sprintf(
                'DemoProfileSeeder only runs in the %s environments; current environment is "%s".',
                implode(' and ', DemoUserSeeder::ALLOWED_ENVIRONMENTS),
                $environment,
            ));
        }

        $email = $config->get('careerhub.demo_user.email');
        $user = is_string($email) && $email !== ''
            ? UserModel::query()->where('email', Str::lower(trim($email)))->first()
            : null;

        if ($user === null) {
            throw new RuntimeException('The demo user does not exist; run DemoUserSeeder first.');
        }

        $profile = self::profileFor((int) $user->getKey());

        if ($profiles->findByUserId($profile->userId) === null) {
            $profiles->create($profile);
        } else {
            $profiles->update($profile);
        }

        $this->command?->info('Demo professional profile is ready.');
    }

    public static function profileFor(int $userId): ProfessionalProfile
    {
        return new ProfessionalProfile(
            userId: $userId,
            headline: 'Full-stack PHP and TypeScript engineer',
            currentRole: 'Senior Software Engineer',
            summary: 'Builds and maintains web applications for a fictional logistics company, focusing on reliable APIs, automated testing and clear user interfaces.',
            skills: [
                new Skill('PHP', SkillCategory::ProgrammingLanguage, 7),
                new Skill('TypeScript', SkillCategory::ProgrammingLanguage, 4),
                new Skill('Laravel', SkillCategory::Framework, 5),
                new Skill('React', SkillCategory::Framework, 4),
                new Skill('PostgreSQL', SkillCategory::Database, 6),
                new Skill('Docker', SkillCategory::CloudDevOps, 4),
                new Skill('Git', SkillCategory::Tool, 8),
                new Skill('Scrum', SkillCategory::Methodology, 5),
                new Skill('Mentoring', SkillCategory::SoftSkill, 3),
            ],
            employments: [
                new Employment(
                    employer: 'Northwind Freight Ltd (fictional)',
                    jobTitle: 'Senior Software Engineer',
                    location: 'Leeds',
                    startMonth: new YearMonth(2022, 3),
                    endMonth: null,
                    responsibilities: [
                        'Design and maintain Laravel REST APIs for shipment tracking.',
                        'Build React interfaces for the operations team.',
                    ],
                    achievements: [
                        'Cut average API response time by 40% through query optimisation.',
                        'Introduced automated end-to-end tests to the release pipeline.',
                    ],
                ),
                new Employment(
                    employer: 'Contoso Digital (fictional)',
                    jobTitle: 'PHP Developer',
                    location: 'Manchester',
                    startMonth: new YearMonth(2018, 9),
                    endMonth: new YearMonth(2022, 2),
                    responsibilities: [
                        'Developed and supported client e-commerce sites.',
                    ],
                    achievements: [
                        'Migrated three legacy applications to Laravel with no downtime.',
                    ],
                ),
            ],
            preferences: new JobPreferences(
                targetRoles: ['Senior Software Engineer', 'Lead Developer'],
                preferredLocations: ['Leeds', 'Manchester'],
                contractTypes: [ContractType::Permanent],
                workingHours: [WorkingHours::FullTime],
                workingArrangements: [WorkingArrangement::Remote, WorkingArrangement::Hybrid],
                salary: new SalaryExpectation(55_000, 70_000),
            ),
        );
    }
}
