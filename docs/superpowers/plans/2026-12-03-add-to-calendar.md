# Add to calendar implementation plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [x]`) syntax for tracking.

**Goal:** Let applicants save the event through native calendar links or an iCalendar download.

**Architecture:** A shared `EditionCalendar` builds all-day event data, provider URLs and RFC 5545 output from edition content. A year-specific download route serves the same event. A shared Flux component supplies the website action; receipt emails use plain links for the application’s edition year.

**Tech Stack:** Existing Laravel, Blade, Flux and Tailwind. No new package or external service.

**Spec:** Owner choices in `.lavish/calendar-choices.json`, selected 2 December; `/implement` on 3 December authorizes execution. The reviewed `.lavish/calendar-proposal.html` shows the approved interaction.

## Global constraints

- Application + receipt + receipt email; no homepage or hero action.
- Required availability statement, optional calendar action. Keep the existing `date_confirmed` storage key and validation.
- All-day 13 March 2027 placeholder; no invented hours/address; selection is not guaranteed.
- Use edition content and retain the correct year for old receipt emails/downloads.
- Keep public opening status and all submission protections unchanged.
- Work inline in the existing isolated branch; this is the requested implementation, not another design approval round.

## Review focus

- Exclusive all-day end date must be 14 March, never a zero-day event.
- Unicode, punctuation and newlines must survive URL encoding and ICS escaping/folding.
- Invalid/missing years must return 404 rather than exposing files or silently using the latest edition.
- A calendar action inside a form must not submit or tick availability; fallback remains usable without JavaScript.
- Email output must use the application year and contain no applicant data in calendar URLs.

### Task 1: Deliver the calendar action across the selected surfaces

**Files:**
- Create: `app/Support/EditionCalendar.php`, `app/Http/Controllers/EditionCalendarController.php`, `resources/views/components/edition-calendar.blade.php`, `tests/Feature/EditionCalendarTest.php`.
- Modify: `routes/web.php`, `resources/content/editions/2027.json`, the three `resources/views/applications/` forms, `applications/intake.blade.php`, `emails/application-received.blade.php`, `app/Mail/ApplicationReceived.php`, `app/Support/Audiences.php`, `resources/css/app.css`.
- Document: immutable owner-decision capture and `docs/wiki/build/56-add-to-calendar.md`, active plan/register/index/log.

**Interfaces:**
- `EditionCalendar::__construct(array $edition, array $site)` builds one edition event.
- `EditionCalendar::forYear(int $year): self` loads a known edition or aborts 404.
- `EditionCalendar::links(): array` returns provider labels mapped to URLs.
- `EditionCalendar::ics(): string` returns CRLF-separated, escaped, folded RFC 5545 data.
- `GET /calendar/{year}.ics`, named `edition.calendar`, returns a downloadable `text/calendar` response.
- `<x-edition-calendar :edition="$edition" :site="$site" />` renders the optional action and fallback.

- [x] Write and run failing tests for the download’s dates/UID, unknown years, provider URL payloads, escaping/folding, form/receipt integration and receipt email year/privacy.
- [x] Implement shared event data, links, download and selected UI placements. Preserve required availability validation and update associated labels/messages.
- [x] Run focused tests, the complete PHP suite, JavaScript checks, Pint and the production build.
- [x] Run this worktree with an isolated local database and log mailer. Verify dropdown keyboard behavior, no checkbox/submit side effects, receipt/email rendering, download, no-JS fallback and mobile layout. Capture one desktop/mobile screenshot pass.
- [x] Review the final change, resolve material findings and update the Cascade record with concrete verification and remaining provider/device limitations.

No deployment or merge is part of this request.
