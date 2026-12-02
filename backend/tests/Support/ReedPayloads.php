<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * Synthetic Reed-shaped payloads. The keys follow the fields Reed documents in
 * prose; none of this data comes from a real provider response.
 */
final class ReedPayloads
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function searchItem(array $overrides = []): array
    {
        return self::merge([
            'jobId' => 1001,
            'employerId' => 501,
            'employerName' => 'Synthetic Systems Ltd',
            'employerProfileId' => null,
            'jobTitle' => 'Synthetic Backend Engineer',
            'locationName' => 'Testford',
            'minimumSalary' => 45000.0,
            'maximumSalary' => 55000.5,
            'currency' => 'GBP',
            'expirationDate' => '31/12/2026',
            'date' => '01/12/2026',
            'jobDescription' => 'Build <strong>synthetic</strong> APIs &amp; services...',
            'applications' => 3,
            'jobUrl' => 'https://www.reed.co.uk/jobs/synthetic-backend-engineer/1001',
        ], $overrides);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    public static function search(array $items, ?int $total = null): array
    {
        return [
            'results' => $items,
            'ambiguousLocations' => [],
            'totalResults' => $total ?? count($items),
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function detail(array $overrides = []): array
    {
        return self::merge([
            'employerId' => 501,
            'employerName' => 'Synthetic Systems Ltd',
            'jobId' => 1001,
            'jobTitle' => 'Synthetic Backend Engineer',
            'locationName' => 'Testford',
            'minimumSalary' => 45000.0,
            'maximumSalary' => 55000.5,
            'yearlyMinimumSalary' => 45000.0,
            'yearlyMaximumSalary' => 55000.5,
            'currency' => 'GBP',
            'salaryType' => 'per annum',
            'salary' => '£45,000 - £55,000 per annum',
            'datePosted' => '01/12/2026',
            'expirationDate' => '31/12/2026',
            'externalUrl' => 'https://careers.example.test/apply/1001',
            'jobUrl' => 'https://www.reed.co.uk/jobs/synthetic-backend-engineer/1001',
            'partTime' => false,
            'fullTime' => true,
            'contractType' => 'Permanent',
            'jobDescription' => '<p>Join a <strong>synthetic</strong> team.</p><ul><li>PHP &amp; Laravel</li><li>PostgreSQL</li></ul>',
            'applicationCount' => 12,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private static function merge(array $base, array $overrides): array
    {
        foreach ($overrides as $key => $value) {
            $base[$key] = $value;
        }

        return $base;
    }
}
