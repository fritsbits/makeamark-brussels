---
title: Admin for Gwen, Brussels residence, CSV export and Maker sheet
tags: [admin, applications, privacy, build]
sources:
  - "../../../app/Support/BrusselsResidence.php"
  - "../../../app/Models/Application.php"
  - "../../../database/migrations/2026_12_04_000000_add_lives_in_brussels_to_applications.php"
  - "../../../app/Filament/Resources/MakerResource/Pages/ListMakers.php"
  - "../../../app/Support/ApplicationExport.php"
  - "../../../app/Http/Controllers/ApplicationExportController.php"
  - "../../../app/Support/ApplicationPrint.php"
  - "../../../app/Http/Controllers/ApplicationPrintController.php"
  - "../../../resources/views/print/maker.blade.php"
  - "../../../tests/Unit/BrusselsResidenceTest.php"
  - "../../../tests/Feature/BrusselsResidenceTest.php"
  - "../../../tests/Feature/ApplicationExportTest.php"
  - "../../../tests/Feature/MakerSheetTest.php"
  - "21-application-privacy.md"
  - "22-legitimate-interest-assessment.md"
  - "51-gwen-form-requests.md"
  - "31-admin-workspace.md"
phase: Build
updated: 2026-12-04
status: built and verified locally; not released
---

# Admin for Gwen: Brussels residence, CSV export and Maker sheet

## Source

Gwen's mail of 26 November 2026 asked where the submitted forms land, how to make a sheet per Maker and per organisation, and how to see how many Makers live in Brussels.
The owner decided on 1 and 3 December 2026 to use the postal code and municipality instead of an address.
The mail and decisions are in the local ticket for this change.
The ticket is not part of the repository, so the mail text is not archived under `docs/raw/`.
Concern: B-056.

## Lives in Brussels

The value is derived when a Maker application is saved.
It is stored in `applications.lives_in_brussels` as `yes`, `no` or `unknown`.
Other audiences keep it empty.
[Rule](../../../app/Support/BrusselsResidence.php); [model hook](../../../app/Models/Application.php).

| Postal code | Municipality | Result |
| --- | --- | --- |
| 1000 to 1210 | Brussels municipality, or empty | yes |
| Other Belgian code | Not a Brussels municipality, or empty | no |
| Brussels code | Not a Brussels municipality | unknown (conflict) |
| Other Belgian code | Brussels municipality | unknown (conflict) |
| Empty | Brussels municipality | yes |
| Empty | Anything else, or empty | unknown |
| Foreign or unreadable code | Anything | unknown |

- The postal code accepts "1000 ", "B-1000", "B1000", "BE 1000" and "1000 Bruxelles".
  A five-digit code or a Dutch code such as "1011 AB" counts as foreign.
- The 19 municipalities are recognised in Dutch, French and English, ignoring case, accents, hyphens, spaces and "Saint", "Sint" or "St".
  The sections Laken, Haren and Neder-Over-Heembeek count as the City of Brussels.
- A municipality that is not recognised never gives "yes" or "no" on its own.
  This avoids calling a typo such as "Schaarbek" a place outside Brussels.
  The cost is that a Maker with only a municipality outside Brussels stays "unknown".
- Interpretation: 1000 to 1210 is the range the ticket named.
  It matches the 19 municipalities.

The migration fills the value for every existing Maker.
Applications from before the postal-code field (earlier than round one of the December form) become "unknown".

## Admin

- The Maker list has four tabs with counts: All Makers, Brussels, Outside Brussels and Unknown.
  The counts follow the edition filter.
  A Brussels column shows the value, and the Maker detail shows it in the selection block.
- Every list page has an "Export CSV" button.
- A Maker row and the Maker detail have "Print Maker sheet".

## CSV export

`GET /admin/export/{audience}` for makers, organisations and volunteers.
It sits behind the admin login and the same policy as the lists, so guests are redirected to the login and non-admins or inactive admins get a 403.
Teams have no application model; they are not exported.

- UTF-8 with a byte order mark, so Excel and Google Sheets show accents correctly.
- One row per application, all editions, with an Edition column to filter on.
- Columns come from the audience's form definition (`Audiences`), so a new form field appears without further work.
  A test fails when a validated field has no column.
  Answers saved by an earlier version of the form get their own column at the end.
- List answers are joined with "; ".
  Choices show their labels, not their keys.
  Maker exports add "Lives in Brussels" after the municipality.
  Long free-text answers come last, so the short ones show at first glance.
- Cells that start with `=`, `@`, `+` or `-` get a leading apostrophe, so a spreadsheet does not run typed text as a formula.
  Phone numbers such as "+32 470 12 34 56" stay as typed.
- Internal notes, refined briefings and ratings are not exported.

## Maker sheet

`GET /admin/print/makers/{application}`, same style as the organisation briefing.
One shared print layout serves both.
It shows name, whether the Maker lives in Brussels, the municipality, work experience, planning meeting slots, language levels, main and backup skills, themes, portfolio and social links, other skills, motivation and team preferences.
It never shows the email address, phone number, postal code or referral answer.
A test asserts this.
The print stylesheet sets A4 and a compact type size, and the sheet takes one page for a typical Maker.
A Maker with a very long motivation continues on a second page.

## Privacy check

[Application privacy](21-application-privacy.md#csv-export-and-residence-value) records that no processor is added and the notice stays as it is.
The reasoning:

- The export is a download from our own server to the signed-in organiser's device.
  No data goes to a new party.
- The Brussels value is derived from the postal code and municipality the Maker already gave.
  It adds no new question and no new data source.
- What an organiser does with the file afterwards, for example uploading it to Google Sheets in the team's Drive, is outside the site.
  The how-to tells Gwen to keep such copies in the team's own Drive and to delete them at the annual retention review.
  Unknown: whether the team's Drive use should be named in the public notice.
  The notice names Google (Gmail) for `hello@` mail only.
  The owner decides.

## Verification

- Unit tests for the rule: 1000, 1210, 1211, "1000 ", "B-1000", a foreign code, a Brussels code with a non-Brussels municipality, empty, and every municipality in two spellings.
- Feature tests for the migration backfill, the tabs and counts, the export access rules, every answer column, the round trip of "Zoë Nuñez-Ølsen", and the sheet without contact details.
- Running app, signed in as an admin: Maker list with the Brussels tab and counts, the downloaded file shown as a table, the Maker sheet and the organisation briefing in print media on A4, at 1440 and 390 px.
- `scripts/admin-browser.cjs` passes.
  Its label for the briefing field was stale after the capital M change and is fixed.
- The local demo Makers now carry a postal code, municipality, work experience and meeting slots.
