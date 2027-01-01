---
title: Weekly application update
tags: [applications, mail, operations]
sources:
  - "../../raw/2027-01-01-weekly-application-update-request.md"
  - "46-production-rollout.md"
  - "../../../app/Support/WeeklyUpdate.php"
  - "../../../app/Console/Commands/SendWeeklyUpdate.php"
phase: Build
updated: 2027-01-01
status: built and verified locally; off until the owner approves the preview
---

# Weekly application update

A Monday mail tells the organisers how many organisations, Makers and volunteers applied.
The owner approved the six choices below and asked to see a preview before anything goes out.
[Request and decisions](../../raw/2027-01-01-weekly-application-update-request.md)

## What it reports

- New applications in the last full week, the number for the week before, and the total at the end of that week.
- A week runs Monday to Sunday, Brussels time.
- Every application received for the current edition counts, whatever its status. Records deleted from the admin no longer count.
- An email address counts once per audience, in the week it first applied.
- No names or applicant addresses, only figures and a link to the admin.

## When and to whom

- Mondays at 09:00 Brussels time, to every active admin account in one mail. The admins see each other's address.
- The last mail goes out on 25 January 2027, after the deadline week. Later weeks send nothing.
- A week is sent once. A failed delivery can be run again.

The approved recipients are Frederik, Gwen, Piet and Bernard.
Interpretation: the active admin accounts stand for those four, as [recorded in October](46-production-rollout.md#verified-on-forge). An admin added since then would also receive the mail, so check the recipients line in the preview.

## Turning it on

`WEEKLY_UPDATE_ENABLED` is `false` by default, so a release sends nothing.

1. Release the code.
2. In Forge Commands, run `php artisan applications:weekly-update --preview`. It shows the real figures and recipients and sends nothing.
3. Run `php artisan applications:weekly-update --test-to=<owner address>` to see the real mail. Only that address receives it.
4. After the owner approves, set `WEEKLY_UPDATE_ENABLED=true` in the Forge environment and refresh the configuration cache.
5. Turn on the Laravel scheduler for the site in Forge (`php artisan schedule:run`, every minute). Whether it already runs is unknown; the site had no scheduled task before this one.

## Verification

On 1 January 2027, 500 PHP tests passed, 12 of them for this update. They cover the week boundaries, counting rules, recipients, the off switch, the schedule and the end date.
The run used PHP 8.5 and the free Flux package, because PHP 8.4 and the Flux Pro credentials were not available in that environment.
Nothing has run on production.
