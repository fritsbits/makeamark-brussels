---
title: Edition card with Ines' flower
tags: [build, homepage, design]
sources:
  - "../../../resources/views/home.blade.php"
  - "../../../resources/css/app.css"
  - "../../../resources/css/tokens.css"
  - "../../../tests/Feature/EditionWebsiteTest.php"
  - "../../../DESIGN.md"
phase: Build
updated: 2026-12-04
---

# Edition card with Ines' flower

Gwen asked for Ines' flower on the site (mail of 1 December).
The owner chose one accent in the "The 2027 edition" card and approved variant W1 on 4 December 2026.

## Decisions

- The whole card is white (`--white` in `tokens.css`, used by `.block--white`).
  The flower keeps its own colours on it.
- Title, date lockup and the "Apply by" line stay red.
  Marker Red on white is 5.12:1.
  The title is large Headline Red text (4.36:1).
  Body text is Ink.
- The flower is decorative (`alt=""`).
  It has `srcset` 320w and 640w, `width`/`height` 640x765 and lazy loading, so the layout does not shift.
- Owner adjustment: the title column is narrower and the body column wider.
  Desktop columns are 4 : 5 : 2.4 (title and date, body, flower).
  At 1440px the title column is 382px (was 596px) and the body 477px.
- Up to 900px the order is title, then the date beside the flower, then the body.
- The exception is recorded as The Flower Exception in `DESIGN.md` and its sidecar.
- Gwen's role: "Co-founder and organiser, interior architect and creative activist."

## Verified

Running homepage at 1440, 1024, 768 and 390px, in the three window states (opens soon, open, closed), with no horizontal overflow.
