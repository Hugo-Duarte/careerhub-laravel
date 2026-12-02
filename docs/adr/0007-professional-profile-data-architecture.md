# 0007. Professional Profile Data Architecture

- Status: Accepted
- Date: 2026-12-02 (consolidated pre-MVP baseline)
- Consolidates: former ADR 0013 (2026-12-02)

## Context

Each user needs a structured professional profile: a headline, current role and summary; skills with categories and experience; employment history with responsibilities and achievements; and job preferences. Later features (deterministic suitability, then retrieval for AI features) read it. CV uploads, AI extraction, embeddings and AI-generated content are out of scope.

## Decision

### One profile per user

- The profile is a single resource with no id in the URL: `GET /api/profile` (`404` if none exists), `POST /api/profile` (`201`, `409` if one already exists) and `PUT /api/profile`.
- All routes require authentication, and the owner is always the authenticated user, never request input.
- A unique `user_id` column is the final guard against concurrent creates.

### Aggregate and invariants

`ProfessionalProfile` is the aggregate root, with `Skill`, `Employment`, `JobPreferences`, `SalaryExpectation` and the `YearMonth` value object. Invariants live in the domain constructors:

- skill names are unique, case-insensitively;
- years of experience are whole numbers from 0 to 60;
- an employment's end month is not before its start month;
- a salary has at least one bound, and the minimum is not above the maximum;
- contract type, working hours and working arrangement preferences contain no duplicates.

Request validation reports field-level `422` errors first; a domain invariant that escapes it is rendered as a `422` with a message. Duplicate target roles and preferred locations (compared case-insensitively) are rejected by request validation only; they are an API rule, not a domain invariant.

### Relational and jsonb storage

- Entities with attributes get their own tables, ordered by a `position` column: `profile_skills` and `profile_employments`.
- Plain value lists are jsonb arrays: target roles, preferred locations, contract types, working hours and working arrangements on `professional_profiles`; responsibilities and achievements on `profile_employments`.
- `profile_skills` has a unique index on `(professional_profile_id, lower(name))`, matching the case-insensitive domain rule.
- The current role column is `current_role_title`, because `current_role` is a reserved word in PostgreSQL; the API field is still `current_role`.
- Fixed sets (skill category, contract type, working hours, working arrangement) are backed enums with `CHECK` constraints (ADR 0004). Contract type and working hours are separate dimensions, as in Reed, and are shared with job search through `Domain/Shared`.

### Month-precision employment dates

The API uses `YYYY-MM`, the database stores the first day of the month, a null end month marks the current role, and future months are rejected.

### Salary representation

Salary expectations are annual, in whole GBP, with no currency column until another market is needed.

### Full-replacement updates

`PUT` replaces the whole profile: lists are replaced, not merged, and `PUT` never creates a profile (`404` if none exists). Child rows are deleted and reinserted inside a transaction, with the profile row locked for the update.

## Rationale

- A single resource scoped to the authenticated user removes any possibility of addressing another user's profile.
- Keeping invariants in the aggregate, backed by database constraints, protects the data whichever path writes it.
- jsonb keeps plain lists simple, while entities with attributes stay relational and constrainable.
- Full replacement keeps the API and frontend form simple for a single-user MVP.

## Alternatives considered

- **Partial updates or optimistic concurrency tokens:** not provided; the last write wins.

## Consequences and trade-offs

- The profile has no deletion endpoint; deleting the user cascades to it.
- The client must send the whole profile on every update, and concurrent edits are resolved by last write wins.
- **Child identifiers are not stable:** replacing children on every update gives skill and employment rows new ids. Nothing references them yet; stable identities require an amendment to this decision before evidence references, embeddings or retrieval features are introduced.
- The frontend reloads the profile after a `409` or `404` on save, and its query key sits outside the `auth` namespace so that it is cleared with the session (ADR 0005).
