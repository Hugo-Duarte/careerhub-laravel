export const suitabilityOutcomes = ['pass', 'fail', 'unknown'] as const
export type SuitabilityOutcome = (typeof suitabilityOutcomes)[number]

export const suitabilityReasons = [
  'preference_matched',
  'preference_not_matched',
  'job_value_missing',
  'phrase_matched',
  'no_phrase_matched',
  'salary_meets_minimum',
  'salary_below_minimum',
  'salary_minimum_below_expectation_without_maximum',
  'salary_not_annual',
  'salary_currency_missing',
  'salary_currency_not_gbp',
  'salary_missing',
  'no_minimum_expectation',
  'not_recorded_for_jobs',
] as const
export type SuitabilityReason = (typeof suitabilityReasons)[number]

/** Evidence keys per criterion are part of the API contract (ADR 0011). */
export interface PreferenceEvidenceDto {
  job: string | null
  preferences: string[]
}

export interface SalaryEvidenceDto {
  annual_minimum: number | null
  annual_maximum: number | null
  currency: string | null
  period: string | null
  expected_minimum: number | null
}

export interface PhraseEvidenceDto {
  job: string | null
  preferences: string[]
  matched: string | null
}

export interface WorkingArrangementEvidenceDto {
  preferences: string[]
}

interface CriterionFields {
  outcome: SuitabilityOutcome
  reason: SuitabilityReason
  explanation: string
}

export type SuitabilityCriterionDto = CriterionFields &
  (
    | { criterion: 'contract_type' | 'working_hours'; evidence: PreferenceEvidenceDto }
    | { criterion: 'salary'; evidence: SalaryEvidenceDto }
    | { criterion: 'target_role' | 'location'; evidence: PhraseEvidenceDto }
    | { criterion: 'working_arrangement'; evidence: WorkingArrangementEvidenceDto }
  )

export type SuitabilityCriterion = SuitabilityCriterionDto['criterion']

export interface SuitabilityAssessmentDto {
  outcome: SuitabilityOutcome
  criteria: SuitabilityCriterionDto[]
}

export interface SuitabilityAssessmentResponseDto {
  data: SuitabilityAssessmentDto
}
