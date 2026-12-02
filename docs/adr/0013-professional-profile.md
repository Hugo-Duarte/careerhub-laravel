# 0013. Professional profile

- Status: Accepted
- Date: 2026-12-02

## Context

Each user needs a structured professional profile: a headline, current role and summary; skills with categories and experience; employment history with responsibilities and achievements; and job preferences. Later features (deterministic suitability, then RAG) read it. CV uploads, AI extraction, embeddings and AI-generated content are out of scope.

## Decision

1. **One profile per user, as a single resource with no id in the URL.** All routes require `auth:sanctum`, and the owner is always the authenticated user, never request input.
    - `GET /api/profile`: 200 `{data}`, or 404 if the user has no profile.
    - `POST /api/profile`: creates it, 201. Returns 409 if one already exists; the unique `user_id` column is the final guard against concurrent creates.
    - `PUT /api/profile`: replaces the whole profile, 200. Lists are replaced, not merged. Returns 404 if none exists, so PUT never creates.
    - Invalid input returns Laravel's standard 422. A domain invariant that escapes request validation is rendered as a 422 `{message}`.
2. **Domain model.** `ProfessionalProfile` is the aggregate root, with `Skill`, `Employment`, `JobPreferences`, `SalaryExpectation` and the `YearMonth` value object. Invariants live in the constructors:
    - skill names are unique, case-insensitively;
    - years of experience are whole numbers from 0 to 60;
    - an employment's end month is not before its start month;
    - a salary has at least one bound, and the minimum is not above the maximum.
3. **Storage.** Entities with attributes get their own tables, ordered by a `position` column. Plain value lists are jsonb arrays.
    - `professional_profiles` holds target roles, preferred locations, contract types, working hours and working arrangements as jsonb.
    - `profile_skills` has a unique index on `(professional_profile_id, lower(name))`.
    - `profile_employments` holds responsibilities and achievements as jsonb.
    - The current role column is `current_role_title`, because `current_role` is a reserved word in PostgreSQL. The API field is still `current_role`.
4. **Fixed sets are PHP backed enums**, stored as strings and guarded by named `CHECK` constraints (jsonb `<@` containment for arrays), not native PostgreSQL `ENUM` types. Adding a value is a migration that replaces the constraint.
    - `SkillCategory`: `programming_language`, `framework`, `database`, `cloud_devops`, `tool`, `methodology`, `soft_skill`, `other`.
    - `ContractType` (`permanent`, `contract`, `temporary`) and `WorkingHours` (`full_time`, `part_time`) are separate dimensions, as in Reed.
    - `WorkingArrangement`: `remote`, `hybrid`, `on_site`.
5. **Dates have month precision.** The API uses `YYYY-MM`, the database stores the 1st of the month, a null end month marks the current role, and future months are rejected.
6. **Salary is annual, in whole GBP**, with no currency column until another market is needed. The API exposes it as flat `salary_min_annual` and `salary_max_annual` fields inside `preferences`.
7. **JSON uses snake_case keys** and enum string values. Only `headline` is required; every other field is optional.
8. **Frontend.** The `features/profile` slice follows ADR 0010. The query key `['profile']` sits outside the `auth` namespace, so `clearSessionData()` removes it on logout and on any 401. A form mapper converts between input strings and the DTOs. A 409 or 404 on save reloads the profile, and 422 errors are shown next to their fields by Laravel key (for example `skills.0.name`).
9. **Demo data.** `DemoProfileSeeder` is run explicitly. It runs only in local and testing, is idempotent, attaches a fictional profile to the demo user, and fails clearly if that user doesn't exist.

## Consequences

- The profile has no deletion endpoint; deleting the user cascades to it.
- PUT is a full replacement, so the client must send the whole profile; there is no partial update or optimistic concurrency token. The last write wins.
- Replacing children on every update deletes and reinserts skill and employment rows, so their ids aren't stable. Nothing references them yet; a feature that needs stable ids must revisit this.
- Tests use synthetic payload builders and an in-memory repository rather than Laravel model factories, because the domain aggregate, not the Eloquent models, is the unit under test.
