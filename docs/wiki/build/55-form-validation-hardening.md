---
title: Application form validation hardening
tags: [applications, forms, validation, accessibility]
sources:
  - "../../../.lavish/forms-harden/index.html"
  - "35-form-typography-normalization.md"
  - "54-application-spam-protection.md"
  - "../../../resources/js/application-form.js"
  - "../../../app/Support/Audiences.php"
  - "../../../scripts/form-validation-check.cjs"
phase: Build
updated: 2026-12-03
status: implemented, verified locally
---

# Application form validation hardening

## Decision

The owner approved the review artifact "Harden the application forms" and chose to build all fifteen findings, H-01 to H-15.
The Maker, organisation and volunteer forms now share one validator, one message source and one error summary.
All three forms had the same copied validation, so each fix lands once.

Owner decisions, final:

- Error colour is a new token `--error: #A3302F`, with an icon on every error line so colour is never the only signal.
  Contrast is 5.50:1 on Paper Cream, 6.50:1 on Paper Cream Light and 4.89:1 on Paper Cream Inset.
  This supersedes the 2026-10-19 decision that errors are Ink ([typography page](35-form-typography-normalization.md)).
- One error summary sits above the send button, inside the send panel, for both browser and server errors.
  A server reload focuses it.
  The Turnstile verification error keeps its own region in the same panel.
- Draft saving uses `sessionStorage`, for the Maker and organisation forms only, one key per audience.
- The phone check is soft: at least 8 digits, any format, `+` allowed, with the same rule in the browser and in Laravel.

## Findings and resolution

| ID | Finding | Resolution |
| --- | --- | --- |
| H-01 | An empty send marks one field, briefly | The form sets `novalidate` on load, validates every field in one pass and lists all problems in the summary. |
| H-02 | Errors arrive in waves | Text fields, checkbox groups and confirmations are checked together, in page order. |
| H-03 | Confirmation errors overlap the next question | `height: 100%` now applies only to cards inside a choice grid. Standalone checkboxes size to their content and errors have their own spacing. |
| H-04 | Errors look like body copy | Error lines use `--error` with an icon. Invalid inputs and choice cards get a 2px `--error` border. |
| H-05 | The browser writes the messages | Messages come from `Audiences.php` and render into `data-msg-*` attributes, so the browser says what Laravel says. |
| H-06 | Portfolio links rejected without https | Link fields are `type="text" inputmode="url"`. A bare domain gets `https://` on blur and on the server, through `ApplicationForm::normaliseUrl`. The stored value is the normalised one. |
| H-07 | Three drifting copies | One `Alpine.data('applicationForm')` in `resources/js/application-form.js` and one `x-application.form` component. |
| H-08 | Focus jumps to the wrong first error | Validation runs in page order and focus goes to the summary, whose links reach each field. |
| H-09 | Wrong or generic wording | Every rule has a custom message and an attribute name. Eligibility has its own wording and each organisation commitment names itself. |
| H-10 | Inconsistent required marker | One small asterisk style for fields, groups and confirmations, and a "Questions marked * are required." line at the top. |
| H-11 | No feedback while typing or leaving | A field is judged on blur once it has a value or was flagged, and clears as soon as it is valid. |
| H-12 | Two summaries in two places | One `x-application.error-summary` component, used by server and browser errors. |
| H-13 | Long answers cut without warning | Textareas with a limit of 2,000 or more show "4,812 of 5,000 characters" from 80 percent, in a polite live region. |
| H-14 | No draft safety | Maker and organisation answers are saved in this tab. They are restored only when the server sent no old input, and cleared on the receipt page. Hidden, token and spam fields are never stored. |
| H-15 | Phone accepts anything | At least 8 digits in any format, in the browser and as a `regex` rule in all three audiences. |

## Implementation

- `app/Support/Audiences.php` holds complete `messages`, `attributes` and `urlFields` per audience.
  `Audience::prepare()` normalises links before validation and `Audience::message()` feeds the components.
- `resources/views/components/application/` gains `form`, `error` and `error-summary`.
  `field`, `checkbox`, `choice-group` and `theme-group` render one error slot each.
  The server fills it on reload and the browser fills it on the client, with `aria-invalid` set on controls and `data-invalid` on groups.
- The volunteer languages group uses `data-when="roles=social_media"`, so it shows and is required only when that role is ticked.
- Links also tighten to `url:http,https`, so other schemes are rejected.
- Without JavaScript the forms keep native validation and the noscript checkboxes.
- Styles live in `resources/css/makers.css` and `public-typography.css`.

## Verification

- 325 PHP tests and 17 Node tests pass, and `npm run build` passes.
  New tests: `tests/Feature/FormValidationHardeningTest.php` and `tests/js/application-form.test.js`.
- In Chromium at 1280px and 390px, on all three forms: an empty send listed every missing answer at once, focused the summary above the send button and showed no overlapping error lines.
- Fixing fields cleared their errors live and updated the summary count.
- `www.example.be` became `https://www.example.be` on blur, a bad email and a short phone number were flagged with the new wording, and a volunteer application with `instagram.com/sam` was saved and receipted.
- A native post that bypassed the browser checks came back with the server summary in the same place, focused, with the entered email kept.
- Reloading a Maker form restored the draft.
- Not verified: the live Turnstile widget (disabled locally, covered by the existing tests), screen reader output, and the receipt clearing the draft in a real browser.

## Conditional error summary follow-up

The 3 December review found that deselecting the social media volunteer role
hid the language question but left its error and count in the summary.
The [shared validator](../../../resources/js/application-form.js) now refreshes
the summary after clearing errors for inactive questions.

The [browser regression check](../../../scripts/form-validation-check.cjs)
failed before the fix and passed afterward at 1280px and 390px. It verifies
that the language error disappears immediately, other errors remain, the count
updates, the summary hides when its last error clears, and selecting social
media again requires a language on the next send. The 325 PHP tests, 17 Node
tests and production build also pass.
