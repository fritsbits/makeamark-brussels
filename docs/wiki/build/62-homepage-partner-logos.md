---
title: Homepage partner logos
tags: [homepage, edition, partners, logos, layout]
sources:
  - "../../raw/2026-12-05-partner-logos.md"
  - "../../../resources/views/home.blade.php"
  - "../../../resources/css/app.css"
  - "../../../resources/content/site.json"
phase: Build
updated: 2026-12-05
status: implemented and visually reviewed at 1440, 1280 and 390px widths
---

# Homepage partner logos

## Decision

The homepage edition card closes with a "Hosted by" row: the Impact House and Beursschouwburg logos, each with its role below.
The owner chose this variant (P1c) from four prototypes. [Request and choice](../../raw/2026-12-05-partner-logos.md)

## Behaviour

- The partner row closes the card at the bottom.
- Earlier, with partners, the edition card was at least one viewport high (`100svh`).
  Dropped on 2026-12-05: the full-height card never fitted the screen, so the pin from [build note 58](58-homepage-edition-flower.md) could not work.
  The owner compared both locally and chose the compact card.
- The row follows the card grid: the label sits under the title and date column, the logos under the text column.
  Up to 900px the row stacks: label, then logos.
- Logos are monochrome and reveal their own colours on hover or keyboard focus, like the photos.
  Each logo links to the partner site in a new tab and uses the partner name as `alt`.
- The tall Impact House mark is 52px high; the wide Beursschouwburg wordmark is 18px high, so both read at the same weight.

## Data

Partners live in `resources/content/site.json` under `partners`: name, role, url, logo path and the logo's intrinsic size.
The row is only rendered when the list is not empty.

## Open

- The roles "Daytime venue" and "Evening venue" come from the owner's choice of an agent proposal, not from a partner agreement. See D-004.
- Permission to show the partner logos is not recorded.

## Side fix

The expanded edition surface reaches 2px past the viewport to hide subpixel seams.
That made the page scroll 2px sideways while the card was expanded.
`main` now clips horizontal overflow when it contains the edition card.
