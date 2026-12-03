---
title: Add to calendar
tags: [build, applications, calendar]
sources:
  - "../../raw/2026-12-03-add-to-calendar-decision.md"
  - "../../raw/2026-12-03-calendar-verification.json"
  - "../../superpowers/plans/2026-12-03-add-to-calendar.md"
  - "../../../app/Support/EditionCalendar.php"
  - "../../../tests/Feature/EditionCalendarTest.php"
  - "../../../scripts/calendar-browser.cjs"
  - "https://support.microsoft.com/en-us/outlook/create-an-add-to-calendar-link-in-an-email-message"
  - "https://support.microsoft.com/en-us/outlook/add-a-calendar-in-outlook-com-or-outlook-on-the-web"
phase: Build
updated: 2026-12-04
status: deployed 2026-12-04; calendar-client device checks remain
---

# Add to calendar

## Decision

The owner selected an optional calendar action in applications, application receipts and receipt emails, with an availability statement replacing the calendar-confirmation checkbox. The saved event is an all-day placeholder; native provider links and a hosted `.ics` file implement the choice. The owner then requested implementation. [Owner decision](../../raw/2026-12-03-add-to-calendar-decision.md).

The action is offered in all three audience forms. Makers and volunteers retain their existing required `date_confirmed` field, now worded “I’m available on Saturday 13 March 2027.” Organisations keep their existing commitment questions. This is the implementation interpretation of the shared application placement. Historic `date_confirmed` values are preserved; their original wording should be understood in the context of when the application was submitted. [Forms](../../../resources/views/applications/maker.blade.php), [organisation form](../../../resources/views/applications/organisation.blade.php), [volunteer form](../../../resources/views/applications/volunteer.blade.php).

## Implementation

- One `EditionCalendar` definition supplies Google Calendar, Outlook.com, Microsoft 365 and one calendar-file link for Apple and other calendars. The website uses the existing Flux dropdown; email uses ordinary links. Without JavaScript, a plain download link replaces the dropdown. Maker and volunteer forms omit the date line, because the availability checkbox above already states it; the organisation form and receipt show it. No calendar action submits the application or checks availability. [Event class](../../../app/Support/EditionCalendar.php), [component](../../../resources/views/components/edition-calendar.blade.php).
- The 2027 event uses 13 March and an exclusive calendar end date of 14 March, with a stable event UID. Only the known daytime venue, Impact House in Brussels, is included. No hours or street address are invented. The description identifies a placeholder and states that applying does not guarantee a place. [Edition content](../../../resources/content/editions/2027.json), [event class](../../../app/Support/EditionCalendar.php), [venue evidence](../discovery/01-concerns.md#2027-venue).
- `/calendar/{year}.ics` loads a known edition file. Year validation constrains the path; unknown editions return 404. Content is escaped and folded as UTF-8 iCalendar text. [Route](../../../routes/web.php), [controller](../../../app/Http/Controllers/EditionCalendarController.php), [regression tests](../../../tests/Feature/EditionCalendarTest.php).
- Receipt emails resolve the recorded application edition, rather than whichever edition becomes current later. Calendar links contain only public event details. No applicant name or email is included. [Mailable](../../../app/Mail/ApplicationReceived.php), [receipt email](../../../resources/views/emails/application-received.blade.php), [tests](../../../tests/Feature/EditionCalendarTest.php).

## Verification

Automated verification passes 310 PHP tests with 2,558 assertions and 11 JavaScript tests. The production asset build and Pint pass. The independent functional/security review found no material issue. [Verification capture](../../raw/2026-12-03-calendar-verification.json), [PHP calendar coverage](../../../tests/Feature/EditionCalendarTest.php).

Running-browser verification passes against this worktree at `http://127.0.0.1:8127`, with an isolated SQLite database and log mailer. All three forms expose the action; keyboard navigation and focus return work; opening the menu neither submits nor checks availability. A real local volunteer submission reaches the receipt, the download contains the correct date, and receipt email rendering, the no-JavaScript fallback and 390px mobile layout pass. Desktop/mobile screenshots were inspected. The synthetic submission was deleted. [Verification capture](../../raw/2026-12-03-calendar-verification.json), [repeatable helper](../../../scripts/calendar-browser.cjs).

The existing Herd hostname serves another checkout. The local server must use `--no-reload` to retain command-scoped database/session/mail settings. Test the public volunteer form at `http://127.0.0.1:8127/volunteers#date_confirmed`. Maker and organisation forms remain publicly closed; the existing admin preview exposes them after local admin sign-in. Test emails are logged, not delivered. [Existing checkout mapping](45-worktree-integration.md), [verification capture](../../raw/2026-12-03-calendar-verification.json).

## Remaining checks

B-052 remains partly resolved until device/calendar-client checks. Saving into signed-in Google, Apple or Microsoft accounts is not verified by inspecting URL parameters or downloading a file. Public opening status is unchanged. [Owner scope](../../raw/2026-12-03-add-to-calendar-decision.md), [tests](../../../tests/Feature/EditionCalendarTest.php).

Imported events are copies: they do not automatically receive later changes. Final details need to be communicated in selection emails. A subscription or invitation workflow would be a separate requirement. [Microsoft’s import/subscription distinction](https://support.microsoft.com/en-us/outlook/add-a-calendar-in-outlook-com-or-outlook-on-the-web).

## Release

A push to `main` on 4 December 2026 released commit `719e299` through Forge, together with the form validation hardening. Production serves `/calendar/2027.ics` as `text/calendar` with 13 March 2027, an exclusive end of 14 March and Impact House as location. On the public volunteer form, the dropdown opens with four links at 1440px and 390px, without browser errors. Maker and organisation forms remain closed to the public and show no calendar action. Production checks were run from this workspace on 4 December 2026.
