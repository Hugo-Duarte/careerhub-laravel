# 0012. Application Tracking

- Status: Accepted
- Date: 2026-12-10

## Context

Application tracking is the last MVP feature. Users save jobs, manual or from a provider (ADR 0009), and see their suitability (ADR 0011), but cannot record that they applied, where the recruitment process stands, when to follow up or what happened. Tracking is manual: CareerHub never submits applications or contacts employers (ADR 0001, out of scope).

The feature adds a new table and capability, depends on saved-job ownership and deletion, and needs a rule for edits made from two places at once, so it is recorded here.

## Decision

### Data model and ownership

- A job application tracks the user's application for one saved job. The backend capability is `JobApplications` (avoiding `App\Application\Applications`), with the domain entity `JobApplication` and the backed enum `ApplicationStatus`; the SPA feature is `job-applications`.
- The `job_applications` table holds `user_id`, `saved_job_id`, `status`, `applied_on` and `follow_up_on` (dates, nullable), `notes` (nullable), `version` and timestamps.
- The owner is always the authenticated user, never request input (ADR 0005). Use cases load the saved job through `SavedJobRepositoryContract::findForUser`, so another user's job returns `404` without disclosing it.
- The database enforces the same ownership: a composite foreign key `(saved_job_id, user_id)` references `saved_jobs (id, user_id)`, backed by a new unique index on `saved_jobs (id, user_id)`, so an application can never point at another user's job. `user_id` also references `users` with cascading delete.

### Status vocabulary and lifecycle

- Statuses: `preparing`, `applied`, `interviewing`, `offer`, `accepted`, `rejected` and `withdrawn`. `accepted`, `rejected` and `withdrawn` are final outcomes. The list is stored as strings with a named `CHECK` constraint (ADR 0004).
- Transitions are not enforced: any status may follow any other, so users can correct mistakes and record reopened processes. The order of the list is for display only.
- Invariants, enforced by request validation (`422` per field) and the domain entity:
    - `applied_on` is required for every status except `preparing`;
    - `applied_on` is not in the future, judged by the application clock (UTC), as for profile months (ADR 0007);
    - when both dates are present, `follow_up_on` is not before `applied_on`; a future follow-up date is allowed;
    - notes are at most 5,000 characters.
- Named `CHECK` constraints also enforce the status list, the `applied_on` requirement, the date order and the notes length. The future-date rule is not a database constraint: it depends on the current date, so it is checked only by request validation and the domain when an application is written.

### One application per saved job

- The application is a singular sub-resource of its saved job. Creating one when it already exists returns `409`.
- A unique index on `saved_job_id` is the final guard against concurrent creates; a violation is also returned as `409`, as for saved jobs (ADR 0009).

### Saved-job deletion

Deleting a saved job deletes its application (`ON DELETE CASCADE`). The SPA's existing delete confirmation states that the tracked application and its status will be removed as well. No application outlives its job, and no job data is copied into applications.

### Concurrency protection

Updates use optimistic concurrency. Every application has an `id` and an integer `version`, starting at 1, both returned in responses. `PUT` must send the `id` and `version` it read: the version alone cannot tell records apart, because an application that is deleted and tracked again starts at version 1. The repository updates the row only where the id, owner, saved job and version match, and increments the version. If no row matches, the application was replaced or changed since it was read: the response is `409` (or `404` if none is tracked), nothing is written, and the SPA offers to reload. The SPA captures the application when editing begins, so a background refresh never changes the record or version an open form submits, or turns a create into an update. Deletion does not check the version.

### API

All endpoints require authentication; saved-job ownership is checked before the application.

| Endpoint                                          | Behaviour                                                                                                                                                                                                           |
| ------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `GET /api/job-applications`                       | The user's applications, paginated (25 per page), most recently updated first; optional `status` filter (`422` if unknown). Each item embeds its job's `id`, `title`, `employer_name`, `location` and `source_name` |
| `GET /api/saved-jobs/{savedJobId}/application`    | `200`, or `404` when the saved job or its application does not exist                                                                                                                                                |
| `POST /api/saved-jobs/{savedJobId}/application`   | `201`; `404` for a missing job; `409` if an application exists; `422` for invalid input                                                                                                                             |
| `PUT /api/saved-jobs/{savedJobId}/application`    | Replaces status, dates and notes; requires the `id` and `version` read. `200`; `404`; `409` if the application was replaced or its version is stale; `422`                                                          |
| `DELETE /api/saved-jobs/{savedJobId}/application` | `204`; `404`                                                                                                                                                                                                        |

- An application is returned as `id`, `saved_job_id`, `status`, `applied_on`, `follow_up_on` (`YYYY-MM-DD` or `null`), `notes`, `version`, `created_at` and `updated_at`, in the `data` envelope; lists add `meta` (ADR 0002 conventions).
- Not-found and conflict outcomes are application exceptions with fixed messages, mapped centrally and not reported (ADR 0010).

### Placement

- Domain `JobApplications`: the entity with its invariants and the status enum.
- Application `JobApplications`: the repository contract, DTOs, exceptions and the create and update use cases, which hold the ownership check, duplicate handling and version check. Showing, listing and deleting are simple scoped operations whose controllers call the contracts directly (ADR 0010).
- Infrastructure: an Eloquent repository that maps unique-index violations and performs the version-checked update.
- SPA: a `job-applications` feature with an application panel on the saved-job page and an Applications page listing them, using the conventions of ADR 0003 as amended by ADR 0010. Application status rules stay in the backend.

### No status history in the MVP

Only the current status and dates are stored. No requirement reads past statuses, and history would need another table, ordering rules and interface; the notes field covers an informal log. History can be added later by an amending decision without changing this contract.

## Rationale

- One application per saved job matches how users track applications and makes duplicates impossible by construction.
- Free status changes reflect how recruitment actually runs; invariants protect the dates that matter without a transition table.
- A composite foreign key makes cross-user links impossible in the database, not only in the code.
- Optimistic versioning protects against lost updates from two tabs without locks, and fits a single-user application.
- Cascading deletion keeps the model simple; the confirmation makes the consequence explicit.

## Alternatives considered

- **Restricting saved-job deletion while an application exists:** safer against accidental loss, but adds friction for jobs the user is done with; rejected by the engineering owner in favour of cascade with a warning.
- **Enforcing status transitions:** rejected; real processes skip, repeat and reopen stages, and a wrong transition table would block users.
- **Recording status history:** deferred; no MVP requirement reads it.
- **Pessimistic locking or last-write-wins:** locking needs a held transaction across user think time; last-write-wins silently loses edits.
- **A top-level `/api/job-applications/{id}` resource for every operation:** rejected for single-application operations; the saved job is the natural parent and gives duplicate prevention by shape. The top-level path is used only for the list.

## Consequences and trade-offs

- Deleting a saved job loses its application record; users are warned first.
- The `saved_jobs (id, user_id)` unique index is redundant with the primary key for uniqueness, but required as the target of the composite foreign key.
- Clients must send `id` and `version` on update and handle `409` by reloading.
- The UTC clock rejects an `applied_on` of today during the first hour of the day in British Summer Time, as for profile months.
- Status history, reminders and notifications are not provided; reminders would also need scheduled jobs, which are out of scope.
