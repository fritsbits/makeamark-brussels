---
title: Applications closed until opening
tags: [applications, edition, operations, implementation]
sources:
  - "../../raw/2026-10-21-applications-closed-decision.md"
  - "46-production-rollout.md"
  - "../strategy/10-tone-of-voice.md"
  - "../../raw/2026-10-21-applications-closed-deployment.md"
  - "../../raw/2026-11-05-production-mail-setup.md"
  - "../../raw/2026-11-26-admin-form-preview-decision.md"
  - "../../raw/2026-12-04-organiser-preview-link-request.md"
phase: Build
updated: 2026-12-04
status: deployed; forms open on the edition dates from 2026-12-05 09:00
---

# Applications closed until opening

## Decision

The owner closed 2027 applications until an opening date is set.
The edition date was Saturday 27 March 2027 at the time; it was corrected to Saturday 13 March 2027 on 2026-12-02 ([December dates](#december-dates)).
[Decision](../../raw/2026-10-21-applications-closed-decision.md)

Before the change, production served both forms with edition status `open`, while mail was disabled and backups were unverified.
[Production rollout](46-production-rollout.md)

## Implementation

- `resources/content/editions/2027.json` uses status `preparing`.
  The submission controller rejects every POST unless the status is `open`.
- The `preparing` label reads "Applications open soon" on the homepage hero, the homepage edition band and both audience pages.
- Audience heroes show the label and a "Follow us on Instagram" pill.
  The solid pill stays reserved for applying.
- The application notice explains that applications open in the coming weeks, links to Instagram and keeps the contact email.
  Other closed states keep the generic notice.
- A form left open in a tab and submitted while `preparing` explains that applications aren't open yet and that nothing was sent.
- Tests pin the edition status in `tests/TestCase.php` through `withEditionStatus()`, so the suite no longer follows the live content file.
- Volunteers are the exception since 2026-11-07: their applications are open while the status is `preparing` and close after the event day ([52 §8](52-volunteer-form-scoping.md#8-build)).

## Admin preview

Logged-in active admins see the Maker and organisation forms while the public still sees them closed, so Gwen can try the forms and the admin before opening.
[Decision](../../raw/2026-11-26-admin-form-preview-decision.md)

- `App\Support\AdminPreview` grants the preview to any user who can open the Filament panel.
  The audience page then renders the form with an "Admin preview" notice under the privacy note.
- The submission controller accepts posts from those admins while the audience is closed.
  Preview applications are ordinary applications with a real receipt; admins delete them in the admin afterwards.
- Preview pages send `Cache-Control: private, no-store`, so no cache serves the open form to the public.
- How to preview: log in at `/admin`, then open `/makers` or `/organisations`.
- `AdminFormPreviewTest` covers guests, inactive and non-admin users, admins, open editions and a guest post while closed.
  All 180 PHP tests pass.
  A local browser run at 1440px and 390px showed the closed page to a guest and the notice and form to an admin, with no browser errors or horizontal overflow.
  Deployed on 2026-11-26: a push to `main` created a Forge release within about 80 seconds.
  In production a guest still sees "Applications open soon" and no form on both pages; the admin view awaits Gwen's login.

## Verification

All 116 PHP tests pass.
A local run at 1440px and 390px showed the homepage, makers and organisations pages without browser errors or horizontal overflow.

## Production

`13d772f` runs in production from a manual release.
Forge received the push webhooks but created no release then; on 2026-11-26 a push to `main` did create a release.
Production held zero applications when intake closed.
[Deployment observation](../../raw/2026-10-21-applications-closed-deployment.md)

## December dates

The [2027 application review](https://app.notion.com/p/429d3ecc475c814c8295e49ebb3a32e7)
sets the event for Saturday 13 March 2027, application opening for 5 December
2026, the Maker and organisation deadline for 24 January 2027, planning
meetings for the week of 15–19 February after 18:00, and selection replies
by 5 February. Edition content supplies the dates to the audience pages and
forms. The social image shows the event date. The Volunteer gate follows
the event and accepts applications through 13 March in Brussels time.
The 24 January deadline is displayed for Makers and organisations.
Since 2026-12-04 their intake follows these dates ([date-driven opening](#date-driven-opening)).

## Date-driven opening

Decided by the owner on 2026-12-03 after Gwen's mail of 26 November ("Inschrijvingen mogen open gezet worden vanaf zaterdag 5 december 2026").
Maker and organisation applications open by themselves on Saturday 5 December 2026 at 09:00 Brussels time and close at the end of Sunday 24 January 2027 (open on 23:59:59, closed from 00:00 on 25 January).
The edition file holds `applicationOpeningDate`, `applicationOpeningTime` and `applicationDeadline`.
No scheduler runs: `App\Content\ApplicationWindow` compares the clock with these dates on every request.
`Homepage::data()` replaces the authored `status` with the result, so the status pill, the deadline line, the audience pages, the closed message and the submission endpoint share one rule.
Statuses `preparing` and `open` both follow the dates.
Statuses `closed`, `selected` and `done` are the emergency brake: they keep the forms closed whatever the date.
Volunteers keep their own rule: open until the event day.
Admins still see and can send a form that is closed by date ([admin preview](#admin-preview)).
The closed message and the page say whether the forms are not open yet or the deadline has passed.
Tests: `tests/Unit/ApplicationWindowTest.php` and `tests/Feature/ApplicationWindowTest.php` freeze the clock at each boundary.

### Previewing another moment

Logged-in admins can see the site as it looks at another moment, with the `preview_at` query parameter.
The value is read in Brussels time.
Examples for production:

- `https://letsmakeamark.brussels/makers?preview_at=2026-12-05T08:59` shows the Maker page one minute before opening.
- `https://letsmakeamark.brussels/makers?preview_at=2026-12-05T09:00` shows it at opening.
- `https://letsmakeamark.brussels/?preview_at=2027-01-25T00:00` shows the homepage after the deadline.

Accepted formats: `2026-12-05T09:00`, `2026-12-05T09:00:00`, `2026-12-05 09:00` and `2026-12-05` (midnight).
Add the parameter to each page you open: the preview is not kept between pages.
This was chosen over a session setting because it is stateless, shareable and cannot stay on by accident.
A dark banner on top says "Preview of … Brussels. Submissions use the real time." and links to the same page without the parameter.

Rules:

- Only admins can use it. For everyone else the parameter is ignored: no banner, no change, no error.
- An invalid value changes nothing. The admin sees a banner that the date was not understood.
- It only changes what the window rule displays: pill, deadline line, open or closed state, closed message and form visibility. With `preview_at` the page is exactly what the public sees at that moment: the admin override of closed forms is off, so a closed form is hidden and there is no "Admin preview" notice. Without `preview_at` nothing changes. Volunteers keep their own rule and ignore it.
- The submission endpoint never reads it and always uses the real time. A form shown by a simulated opening is still refused for the public before the real opening. Admins can still send a preview application as before ([admin preview](#admin-preview)).
- Pages with a simulated moment are sent with `Cache-Control: private, no-store`.

Code: `App\Support\PreviewClock` resolves the moment, `Homepage::data($at)` applies it, and the `preview-banner` component shows it.
Tests: `tests/Feature/PreviewAtTest.php`.

### Organiser preview link

Organisers without an admin account can test the site as it looks at opening ([request](../../raw/2026-12-04-organiser-preview-link-request.md)).
The owner sends them `https://letsmakeamark.brussels/preview/<token>`.
The token is the Forge environment value `ORGANISER_PREVIEW_TOKEN`; empty or shorter than 24 characters disables the link.

- The link marks the visitor's session and redirects to the homepage, so the token leaves the address bar.
- While the session is marked and the real opening has not passed, every page shows the opening moment, also after clicking on.
- The forms show and accept applications from that session. Visitors without the link are still refused.
- A dark banner says "Organiser preview of … Brussels. Applications you send are real and get a receipt email." and links to `/preview/leave`.
- From the real opening on, the mark changes nothing. A closing status (`closed`, `selected`, `done`) is never reopened.
- Preview applications are ordinary applications; delete them in the admin before the opening.
- Pages in the preview are sent with `Cache-Control: private, no-store`. A wrong token gives a 404; the route allows 10 tries per minute.
- To end access early, change or empty the token on Forge.

Code: `App\Support\OrganiserPreview`, `OrganiserPreviewController`, and `PreviewClock::resolve()`, which falls back to the organiser moment.
Tests: `tests/Feature/OrganiserPreviewTest.php`.

## Opening-day checklist

Opening follows the edition dates ([date-driven opening](#date-driven-opening)); the release must be live before 09:00 on 5 December 2026. Confirm afterwards that Forge actually created a release.

1. Outgoing mail works in production and a test receipt arrives (B-035).
   Done on 2026-11-05: a password reset and a receipt reached the owner's inbox with DKIM, SPF and DMARC passing.
   Incoming mail to `hello@` still waits on Email Routing.
   [Mail setup](46-production-rollout.md#outgoing-mail)
2. An off-server database backup exists and one restore is tested (B-035).
3. Server disk use has room for intake (B-035).
4. Keep `status` at `preparing` in `resources/content/editions/2027.json`. The forms open at 09:00 on 5 December without a deploy. Set `closed` only to shut them early.
5. On production, check the homepage "Apply now!" cue and both forms, then send one test application per audience and delete it in the admin.
6. Post the opening on Instagram, since the closed pages point visitors there.
