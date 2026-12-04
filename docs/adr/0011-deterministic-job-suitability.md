# 0011. Deterministic Job Suitability

- Status: Accepted
- Date: 2026-12-04

## Context

Users need to see whether a saved job fits the preferences in their professional profile (ADR 0007). The MVP requires this to be deterministic and explainable: no AI, no probabilistic matching and no invented score. Saved jobs store a normalised snapshot of every job, manual or from a provider (ADR 0009), so the assessment has stable input without calling a provider.

## Decision

### Outcomes

- Each criterion configured in the profile's job preferences yields **pass**, **fail** or **unknown**, with a stable reason code and the evidence behind it (for example the job's contract type and the matching preference). Unconfigured criteria are omitted.
- Missing information gives **unknown**, never a pass or fail. Nothing is inferred, estimated or converted.
- The overall outcome is **fail** if any criterion fails; **pass** if at least one criterion is assessed and all pass; otherwise **unknown**, including when no criteria are configured.
- There are no weights, percentages or rankings. An overall pass means compatibility with the configured preferences only, not qualification for the job.

### Criteria

| Criterion           | Pass                                                                                      | Fail                                                 | Unknown                                                                                                                     |
| ------------------- | ----------------------------------------------------------------------------------------- | ---------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------- |
| Contract type       | The job's type is a preferred type                                                        | The job's type is known and not preferred            | The job has no type                                                                                                         |
| Working hours       | The job's hours are preferred                                                             | The job's hours are known and not preferred          | The job has no hours                                                                                                        |
| Salary              | The annual GBP maximum, or the annual GBP minimum alone, is at least the expected minimum | The annual GBP maximum is below the expected minimum | No annual figure, a missing or non-GBP currency, only a minimum below the expectation, or no minimum expectation configured |
| Target role         | The job title contains a preferred role as a whole phrase                                 | Never                                                | No preferred role matches                                                                                                   |
| Location            | The job location contains a preferred location as a whole phrase                          | Never                                                | No match, or no location                                                                                                    |
| Working arrangement | Never                                                                                     | Never                                                | Always, while saved jobs have no structured working arrangement                                                             |

- **Salary:** an explicitly supplied annual amount (such as the provider's) is preferred; otherwise an advertised amount counts as annual only when its period is a year. Hourly, daily, weekly and monthly amounts are never converted. Equality meets the threshold. The maximum expectation is not an upper limit, so a higher salary never fails.
- **Text matching:** case-insensitive, with whitespace collapsed, and the phrase must not be part of a longer word (so "Java" does not match "JavaScript"). No synonyms, seniority, proximity or descriptions are considered.

### Placement

- The rules live in the Domain layer (`App\Domain\Suitability`) as a pure function of `JobPreferences` and `SavedJob`.
- An application use case loads the saved job and the profile through the existing repository contracts and applies the rules. The assessment is calculated on each request and never stored.
- The domain result holds outcomes, reason codes and evidence only, no display text. The API Resource turns each reason code and its evidence into an English explanation and returns the code, evidence and explanation together, so clients can rely on the codes while the SPA shows the explanation. No translation infrastructure is introduced.
- `GET /api/saved-jobs/{savedJobId}/suitability` returns the assessment. Saved-job ownership is checked before the profile: `404` for a missing or another user's job, then `409` if the user has no profile. Both are expected application exceptions rendered centrally (ADR 0010).

### API contract

The response is `{ "data": { "outcome", "criteria": [{ "criterion", "outcome", "reason", "evidence", "explanation" }] } }`. Criteria appear in the order of the table above. Each criterion's evidence object always has the same keys, whatever the reason; a value that is unavailable is `null`. Enum values are the API's snake_case values, and amounts are GBP numbers.

| Criterion                        | Reason codes                                                                                                                                                                                                              | Evidence                                                                                                                                                |
| -------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `contract_type`, `working_hours` | `preference_matched`, `preference_not_matched`, `job_value_missing`                                                                                                                                                       | `job`: string or null; `preferences`: list of strings                                                                                                   |
| `salary`                         | `salary_meets_minimum`, `salary_below_minimum`, `salary_minimum_below_expectation_without_maximum`, `salary_not_annual`, `salary_currency_missing`, `salary_currency_not_gbp`, `salary_missing`, `no_minimum_expectation` | `annual_minimum`, `annual_maximum`: number or null (the annual figures used); `currency`, `period`: string or null; `expected_minimum`: integer or null |
| `target_role`, `location`        | `phrase_matched`, `no_phrase_matched`, `job_value_missing`                                                                                                                                                                | `job`: string or null; `preferences`: list of strings; `matched`: string or null (the first preference found)                                           |
| `working_arrangement`            | `not_recorded_for_jobs`                                                                                                                                                                                                   | `preferences`: list of strings                                                                                                                          |

## Rationale

- Explicit three-valued rules are explainable and testable, and keep "we don't know" distinct from "this does not fit".
- Free text cannot prove a mismatch, so text criteria only pass or stay unknown.
- Calculating on demand from the current profile and snapshot keeps results consistent with the latest data without a schema change or provider requests.

## Alternatives considered

- **A weighted match score:** rejected; it implies precision the data cannot support.
- **Failing text criteria when nothing matches:** rejected; differently worded but equivalent titles or locations would fail.
- **Persisting assessments:** rejected for the MVP; results would go stale when the profile changes, and history is not required.
- **Inferring working arrangement, salary or location from descriptions:** rejected; it is not deterministic or explicit.

## Consequences and trade-offs

- Many jobs will be **unknown** for text criteria or salary; the reasons make clear which information is missing.
- Reason codes and their evidence are part of the API contract and change only deliberately; explanation wording can change freely. Explanations are English only; localisation would map the same codes.
- Skills and experience matching, AI assessment and assessing unsaved search results need later decisions.
