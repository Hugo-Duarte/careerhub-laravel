<?php

declare(strict_types=1);

namespace App\Domain\Suitability;

/**
 * @phpstan-type Evidence array<string, string|float|int|list<string>|null>
 */
final readonly class CriterionAssessment
{
    /**
     * @param  Evidence  $evidence  the same keys for every outcome of a criterion (ADR 0011)
     */
    public function __construct(
        public SuitabilityCriterion $criterion,
        public SuitabilityOutcome $outcome,
        public SuitabilityReason $reason,
        public array $evidence,
    ) {}
}
