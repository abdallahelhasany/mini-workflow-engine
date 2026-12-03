# Flowdesk: Mini Workflow Engine (Laravel 13)

A small workflow engine for requests and orders. Admins define **workflows** (named states plus the transitions allowed between them). Requests live in one workflow and can only move along a transition that exists. Every move is written to an append-only **change log**.

## What it enforces

- A move is allowed only if a transition `from -> to` is defined for that workflow. Anything else is refused with a clear message and **no state change**.
- Final states cannot be left. A state from another workflow is refused. Moving to the current state is refused.
- A transition can require a **comment** (e.g. Reject).
- Every move runs in one DB transaction: row lock (`SELECT ... FOR UPDATE`), compare-and-swap `UPDATE ... WHERE current_state_id = :from`, then an audit row with a per-request `sequence` guarded by a unique key. The form also posts the state the user saw, so a stale submit gets a 409-style "already moved" error instead of a silent overwrite.
- The log stores who, when, from, to, comment, with state names snapshotted, and the model refuses updates and deletes.

## Layout

| Concern | Where |
| --- | --- |
| Transition logic | `app/Actions/TransitionRequest.php` |
| Create request / workflow | `app/Actions/CreateRequest.php`, `CreateWorkflow.php` |
| Refusal reasons | `app/Exceptions/TransitionException.php` |
| Validation | `app/Http/Requests/*` |
| Authorization | `app/Policies/*` (admin builds workflows, operator creates and moves, viewer reads) |
| Schema (MySQL compatible) | `database/migrations/2026_12_03_000001_create_workflow_tables.php` |
| Tests | `tests/Feature/*` |

## Run it

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
php artisan test
```

Demo logins (password `password`): `admin@example.com`, `operator@example.com`, `viewer@example.com`.

To use MySQL instead, set `DB_CONNECTION=mysql` and the `DB_*` values in `.env`. The migrations use only portable column types. Row locking is a no-op on SQLite; the compare-and-swap update and unique keys protect the data on every driver.
