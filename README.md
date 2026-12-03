# Symfony Ticket Tracker

A small support-ticket tracker built with **Symfony 7.4** — built hands-on to learn
PHP and Symfony (with Doctrine ORM, SASS and jQuery) for the Friday Media Group
Software Engineer Intern application.

It covers the same domain as my customer-support SLA analytics work: tickets come
in, get triaged by status / priority / category, and the dashboard shows live
counts. The SLA helper flags tickets still open past a 48-hour window.

## Stack

- **PHP 8.3 + Symfony 7.4** (skeleton + FrameworkBundle, Twig, Validator, Serializer, Asset)
- **Doctrine ORM 3 + SQLite** (no MySQL server on this machine, so the database is
  a local SQLite file — the entity/migrations are database-agnostic)
- **REST API** (JSON): list with filters, get one, create, partial update, delete
- **Server-rendered UI** (Twig) with **SASS**-compiled CSS and **jQuery 3.7.1 AJAX**
  (filter / search / create / resolve without a page reload)
- **PHPUnit 12** — 10 unit tests for the ticket service (26 assertions)

## What is inside

| Path | What it does |
|---|---|
| `src/Entity/Ticket.php` | Ticket entity (title, description, status, priority, category, timestamps, resolvedAt) |
| `src/Service/TicketService.php` | Business rules: creation validation, allowed status transitions, SLA-breach check, summary counts |
| `src/Repository/TicketRepository.php` | `findFiltered()` (status / priority / text search) and `countByStatus()` |
| `src/Controller/TicketApiController.php` | REST API under `/api/tickets` |
| `src/Controller/TicketWebController.php` | Web UI at `/` |
| `src/DataFixtures/AppFixtures.php` | 8 realistic seed tickets |
| `templates/ticket/index.html.twig` | Dashboard: summary cards, new-ticket form, filterable table |
| `assets/styles/app.scss` | SASS source (variables, mixins, status/priority badge maps, responsive rules) |
| `public/build/app.css` | SASS output (committed so the app runs without a build step) |
| `public/js/app.js` | jQuery AJAX: live filter/search, create, resolve/close/reopen |
| `tests/Service/TicketServiceTest.php` | PHPUnit tests for the service |

## Run it locally

```bash
composer install
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction   # 8 seed tickets
php -S 127.0.0.1:8000 -t public
# open http://127.0.0.1:8000
```

Rebuild the CSS after editing the SASS:

```bash
npx sass assets/styles/app.scss public/build/app.css
```

Run the tests:

```bash
vendor/bin/phpunit --testdox
# OK (10 tests, 26 assertions)
```

## API

| Method | Endpoint | Notes |
|---|---|---|
| `GET` | `/api/tickets` | `?status=&priority=&q=` filters; response includes a `summary` (counts by status/priority) |
| `GET` | `/api/tickets/{id}` | 404 when missing |
| `POST` | `/api/tickets` | JSON body; 201 on success, 400 on invalid input |
| `PATCH` | `/api/tickets/{id}` | Partial update; status changes go through the transition rules (e.g. a closed ticket cannot jump to resolved) |
| `DELETE` | `/api/tickets/{id}` | 204 on success |

Status flow: `open → in_progress → resolved → closed`, with reopen back to `open`.
Resolving/closing stamps `resolvedAt`; reopening clears it.

Verified live (curl, 3 Dec 2026): `POST` → 201, `PATCH` to `resolved` → 200 with
`resolvedAt` set, invalid `POST` (empty title) → 400, `DELETE` → 204,
`GET /api/tickets?status=open` → 3 tickets, `GET /api/tickets?q=gateway` → 1 ticket,
web UI `GET /` → 200.

## What I learned

- Symfony service wiring (autowiring, controllers as services), Doctrine entities,
  repositories and migrations, and the request lifecycle (routing → controller →
  service → repository).
- Validation as a service concern (invalid titles/statuses rejected with 400s)
  instead of only in the form.
- SASS: variables, mixins and maps for the status/priority badge system.
- jQuery AJAX with event delegation, since the ticket table is re-rendered by AJAX.

## Honest limits

- Built and run locally only — there is no deployed demo URL yet.
- SQLite, not MySQL: the production-shaped choice would be MySQL; the code is
  unchanged apart from `DATABASE_URL`.
- No authentication/authorisation yet; the API is open on localhost by design.
- jQuery is loaded from a local file (`public/js/jquery.min.js`); the SASS is
  compiled with `npx sass` rather than a full AssetMapper/Webpack build.
