---
title: Homepage organiser portraits
tags: [homepage, about, organisers, photos, layout]
sources:
  - "../../raw/2026-12-05-organiser-portraits.md"
  - "../../../resources/views/home.blade.php"
  - "../../../resources/css/app.css"
  - "../../../resources/content/site.json"
phase: Build
updated: 2026-12-05
status: implemented and visually reviewed at desktop and mobile widths; photo permissions open
---

# Homepage organiser portraits

The owner asked to show the faces of the four organisers on the homepage. [Request](../../raw/2026-12-05-organiser-portraits.md)

## Decision

"The people behind Make a Mark" now shows the heading, the About intro and the contact button on the left.
On the right, four black-and-white portraits sit as slightly tilted prints in a two-by-two grid, each with the name in the display face and the role below.
Each print links to the organiser's own page, as the name list did before.
On narrow screens the prints move below the text and keep two columns.
The hand-drawn Brussels logo no longer appears in this section. [Homepage markup](../../../resources/views/home.blade.php); [styles](../../../resources/css/app.css)

The owner compared three prototypes (team grid, small faces in the existing list, pinned prints) and chose the pinned prints in plain black-and-white instead of the riso treatment. [Request](../../raw/2026-12-05-organiser-portraits.md)

## Photos

Each organiser in `site.json` has a `photo` basename; the files are `public/images/<photo>.240.webp` and `.480.webp`.
The portraits are square, greyscale, and cropped so each face takes about half the width, using macOS Vision face detection to place the crop.
Photo sources and photographers are listed in the [raw note](../../raw/2026-12-05-organiser-portraits.md).

## Open

- Interpretation: none of the four photos was cleared for reuse; each organiser (and the Brusseleir photographer for Piet's photo) should confirm before launch.
- Bernard's portrait is upscaled from a 400px source; a better original from him would sharpen it.

## Review

Reviewed in the running site at 1440px and 390px.
