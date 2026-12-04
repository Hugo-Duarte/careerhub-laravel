import {
  isFiniteNumber,
  isRecord,
  isString,
  listOf,
  nullable,
  oneOf,
} from '../../../shared/api/typeGuards'
import {
  suitabilityOutcomes,
  suitabilityReasons,
  type SuitabilityAssessmentResponseDto,
  type SuitabilityCriterionDto,
} from '../dtos/SuitabilityAssessmentDto'

function hasPreferences(evidence: Record<string, unknown>): boolean {
  return listOf(isString)(evidence.preferences)
}

function isEvidenceFor(criterion: unknown, evidence: unknown): boolean {
  if (!isRecord(evidence)) {
    return false
  }
  switch (criterion) {
    case 'contract_type':
    case 'working_hours':
      return nullable(isString)(evidence.job) && hasPreferences(evidence)
    case 'salary':
      return (
        nullable(isFiniteNumber)(evidence.annual_minimum) &&
        nullable(isFiniteNumber)(evidence.annual_maximum) &&
        nullable(isString)(evidence.currency) &&
        nullable(isString)(evidence.period) &&
        nullable(isFiniteNumber)(evidence.expected_minimum)
      )
    case 'target_role':
    case 'location':
      return (
        nullable(isString)(evidence.job) &&
        hasPreferences(evidence) &&
        nullable(isString)(evidence.matched)
      )
    case 'working_arrangement':
      return hasPreferences(evidence)
    default:
      return false
  }
}

function isCriterion(value: unknown): value is SuitabilityCriterionDto {
  return (
    isRecord(value) &&
    isEvidenceFor(value.criterion, value.evidence) &&
    oneOf(suitabilityOutcomes)(value.outcome) &&
    oneOf(suitabilityReasons)(value.reason) &&
    isString(value.explanation)
  )
}

export function isSuitabilityAssessmentResponse(
  value: unknown,
): value is SuitabilityAssessmentResponseDto {
  return (
    isRecord(value) &&
    isRecord(value.data) &&
    oneOf(suitabilityOutcomes)(value.data.outcome) &&
    listOf(isCriterion)(value.data.criteria)
  )
}
