---
title: Confirmations per audience
tags: [build, applications, receipts]
sources:
  - "../../../app/Support/ApplicationConfirmation.php"
  - "../../../app/Mail/ApplicationReceived.php"
  - "../../../resources/views/applications/intake.blade.php"
  - "../../../resources/views/emails/application-received.blade.php"
  - "../../../tests/Feature/ApplicationConfirmationTest.php"
phase: Build
updated: 2026-12-04
---

# Confirmations per audience

Makers, organisations and volunteers each see their own "what happens next" text after applying.
The receipt email carries the same text.
Both read it from `ApplicationConfirmation`, so page and mail cannot drift apart.
The wording follows Gwen's versions from her mail of 26 November, repeated on 1 December.

## Decisions

- Gwen's phone number shows on the page and in the mail. It lives in `site.json` as `phone`.
- The number of organisations (10) is the `organisationCount` setting of the 2027 edition.
- The reply sentence ("Expect to hear from us by 5 February 2027.") keeps its behaviour: it disappears after `selectionReplyDate`, on page and mail.
- The volunteer text says "Applying does not guarantee a place." once. Gwen's mail had it twice.
- The organisation confirmation stays a one-time printable answer screen.
- The mail has no fixed closing line any more. Makers and organisations end with the team signature, volunteers with "The Make a Mark Brussels team".
- Interpretation: the sentence "A receipt email has been sent to the address you provided." still shows only when sending succeeded.

## Verification

- Tests: `ApplicationConfirmationTest` covers each audience, the mail text, the organisation count, the frozen-clock reply date and the single volunteer sentence.
- Running app on 4 December 2026 through the admin preview, at 1440 and 390 px, all three audiences, plus a rendered mail per audience.
- The local mailer is `log`, so the "receipt email has been sent" line was not seen in the browser. A test covers it.
