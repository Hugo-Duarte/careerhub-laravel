# 0018. Job search through an external provider

- Status: Accepted
- Date: 2026-12-02

## Context

Signed-in users need to search for jobs and read job details inside CareerHub. Reed's Jobseeker API is the approved provider (ARCHITECTURE.md). Its public documentation lists endpoints, Basic authentication with the key as username, search parameters, a 100-result page limit and response fields in prose only. It does not document JSON keys, date formats, whether descriptions are HTML, enum literals, error codes, rate limits or terms of use. Provider data is untrusted. Persistence, saved jobs, suitability and AI are out of scope.

## Decision

1. **Capability name.** The capability is `Jobs` in both applications (`App\…\Jobs`, `features/jobs`); `Vacancies` is not used.
2. **Provider-independent boundary.** Application defines `JobProviderContract` (`search(criteria, offset, limit)`, `find(jobId)`), DTOs (`JobSearchCriteriaDto`, `JobSearchResultDto`, `JobSearchPageDto`, `JobSummaryDto`, `JobDetailDto`, `SalaryDto`) and failure exceptions extending `JobProviderException`. Domain adds only the `SalaryPeriod` enum. No job entities: the data is read-only and has no business rules yet.
3. **Shared vocabulary.** `ContractType` and `WorkingHours` mean the same thing for profile preferences and job filters, so they move from `Domain/Profiles` to `Domain/Shared` with unchanged values (ADR 0013's values and storage are unaffected). The frontend mirrors this in `src/shared/employment/`.
4. **Reed adapter.** `Infrastructure/Integrations/Reed/JobProvider` uses Laravel's HTTP client and `Mappers/JobMapper`. Reed terms (`resultsToSkip`, `temp`, `dd/mm/yyyy`, `salaryType` strings, the blank job) stay in this namespace.
    - The base URL is fixed to `https://www.reed.co.uk/api/1.0`. A configured `REED_API_BASE_URL` is honoured only in the `testing` environment and only for a loopback host, for the end-to-end stub; any other value is refused.
    - 10 s timeout, 5 s connect timeout, redirects disabled, no retries (including after a provider 429).
    - Mapping is defensive: a missing or malformed id, title or result list is an invalid response; optional fields that are missing or malformed become null. Missing currency, salary period or annual amounts are never inferred. Descriptions and text are converted from HTML to plain text; only absolute https URLs are kept. Reed answers an unknown job id with 400 `{"message": "The request is invalid."}`, which the adapter treats as not found because the id has already been validated; the documented "blank job" (shape assumed, isolated in the mapper) is also treated as not found.
5. **REST contract.** Both routes require `auth:sanctum` and a per-user limit of 30 requests per minute (`throttle:jobs`).
    - `GET /api/jobs`: `keywords` (≤ 200) or `location` (≤ 100) is required; `distance_miles` (whole number 0–100, with a location only); `salary_min` and `salary_max` (0–10,000,000, at most 2 decimals, min ≤ max); `contract_types[]`; `working_hours[]`; `page` (whole number 1–100). Integers are validated as digit-only strings and cast into typed DTO values. Response: `{data: [...], meta: {page, per_page, total, total_pages}}`, 25 per page, `total_pages` capped at 100.
    - `GET /api/jobs/{jobId}`: `{data}` with plain-text `description`, salary details, `contract_type`, `working_hours`, `listing_url`, `external_application_url` and `source_name` for attribution; 404 when the job is unknown or unavailable.
6. **Errors.** Provider timeouts, connection failures, 5xx, 429, rejected credentials, a missing key and an untrusted base URL return 503 `{message}`, with the provider's `Retry-After` forwarded when it is a plain number of seconds. Malformed responses, redirects and other unexpected statuses return 502. Messages are generic; provider bodies, statuses and credentials never reach the client. The adapter logs the operation and status only, and these exceptions are not reported again by the exception handler.
7. **No storage or server-side caching.** Reed data is not written to the database, Laravel cache or browser storage. The SPA holds results only in the in-memory React Query cache, which is cleared on logout and on any 401; job queries are not retried. Responses keep `Cache-Control: no-store, private` (ADR 0012).
8. **Untrusted content in the browser.** Provider text is rendered as React text, never as HTML. External links are rendered only for https URLs, with `rel="noopener noreferrer nofollow"`.
9. **Testing.** Every test blocks stray HTTP requests. Backend tests use `Http::fake()` with synthetic Reed-shaped payloads; the frontend uses MSW and mocked Playwright routes; the full-stack suite runs the real adapter against a local synthetic stub. No test calls Reed. A live smoke test needs separate approval.

## Consequences

- The search and details response formats were confirmed against owner-supplied samples, which are not stored in the repository: keys, integer ids and salaries, ISO currency codes, `dd/mm/yyyy` dates, `per annum` salary type, `Permanent` contract type, `fullTime`/`partTime` booleans and HTML descriptions with numeric entities. Reed repeats the listing URL as `externalUrl` for jobs applied for on Reed, so that case is not shown as an external application. The 400 response for an unknown job was reported by the owner; the HTTP status is assumed. The blank job and the other provider error statuses remain assumptions until checked. If they differ, only the Reed mapper and its fixtures change.
- Reed's application counts are not exposed: a sample details response reported `applicationCount: 0` for a job whose search result showed 28 applications. Showing a count needs a reliable source first.
- Reed's terms of use, rate limits and data-handling rules are not published on the developer page and must be confirmed by the owner before live use; until then the no-storage decision stands.
- Saving jobs or caching results later needs a new ADR covering storage permissions.
- The per-user throttle and the page cap limit load on the shared provider key, at the cost of not exposing more than 2,500 results per search.
