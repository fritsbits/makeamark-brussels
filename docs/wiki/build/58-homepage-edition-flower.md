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
updated: 2026-12-05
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

## 5 December 2026 layout pass

- The card now follows the hero directly.
  The three audience cards below it and the hero "Apply now" link are removed.
- Order in the card: "Apply by" line, the Maker and organisation buttons, then a text link to `/volunteers`.
  The volunteer page keeps one entry point on the homepage.
- The card keeps its swell to the viewport (`resources/js/edition-expand.js`) and starts compact, at its own content height.
  A `min-height: 100svh` card was tried and dropped: the card was already full-screen before it opened, so the swell was lost.
- The owner chose variant C of a three-way prototype (5 December 2026): the card pins at the centre and "A feel for the day." slides over it as an opaque cream sheet.
  The rejected variants kept the card unpinned with a gap below it, timed (A) or scroll-scrubbed (B); both left a large cream gap under the closed card.
  A gap above the sheet keeps its title below the fold while the white opens, matching the earlier feedback that the title must not sit in the white.
  The white settles back once the sheet covers the screen, so no white shows behind later sections.
  Cards taller than the screen do not pin.
- More room between the hero and the card: hero bottom padding `clamp(72px, 10vw, 144px)`.

Verified on the running homepage at 1440×900 and 390×844: compact on approach, full white when centred, sheet slides over, no white after the stage.

## Compact card with partners and more room (5 December 2026)

The "Hosted by" row from [build note 62](62-homepage-partner-logos.md) made the card one viewport high, so it never pinned.
The owner compared a full-height and a compact card locally and chose compact.
The card now keeps its content height (645px at 1440x900) and pins on desktop; on phones it is taller than the screen and does not pin.

The owner asked for more room between the lines of the card body:

- Lead line height 1.5 instead of 1.4.
- 32px above "Apply by", 20px above the apply buttons, 32px above the volunteer link.
- The sentence "The event takes place at Impact House." is removed from the edition text; the "Hosted by" row names the venue.


## Big tilted flower on desktop (5 December 2026)

From 901px up, the flower moves left of the title, up to 400px wide (`clamp(240px, 28vw, 400px)`) and turned -9°.
Its top reaches 72px above the card; `.edition-stage` pads that overhang, and the card keeps its height.
The owner picked F3 "big tilted corner" from three prototypes (F1 peeking, F2 head out, F3).
Source: `.distilled-edition__flower` in `resources/css/app.css`.
The prototype was never committed; it survived only in a Bloom workspace snapshot and was not kept.
