---
title: Share images per page
tags: [build, sharing, design]
sources:
  - "../../../app/Content/SocialCards.php"
  - "../../../resources/views/tools/social-card.blade.php"
  - "../../../scripts/build-social-images.cjs"
  - "../../../resources/views/components/layouts/app.blade.php"
  - "../../../tests/Feature/SocialCardsTest.php"
phase: Build
updated: 2026-12-05
---

# Share images per page

The owner asked for suggestions for the share images (og:image) on 5 December 2026.
Until then every page shared one image, `public/og-2027.png`.

## Choice

A prototype showed four directions: photo split, red poster, photo collage and date first.
The owner liked the collage for the flower but found the copy underpowered and the photos uninformative.
A second round tried four variations on the collage.
The owner picked C2, "Type and flower": no photos, the page headline large in red on cream, Ines' flower on the right, a label and the date below.
All variants are kept on branch `prototype/social-image-variants`.

## Build

- Each public page with its own message gets its own image: home, `/makers`, `/organisations` and `/volunteers`.
  Other pages, such as `/privacy`, share the home image.
  The Solumob case study keeps its own image.
- The headline on the card is the page headline.
  Audience headlines now live once, in `Audience::$headline`, and feed both the page and the card.
  The home card uses the edition title and kicker.
- `SocialCards` builds each card's text and alt text and returns the image URL with a content hash.
  A regenerated image therefore gets a new URL, so link previews fetch it again.
- The source of each card is the local route `/tools/social-cards/{page}`.
  `scripts/build-social-images.cjs` captures it at 1200×630 to `public/social/{page}.png`.
  The script fails when a card is not 1200×630 or its text overflows.
- Run the script again after changing a headline, the edition or the card design.
  A new audience also needs adding to the script's page list.
- `public/og-2027.png` and the older `public/og.png` are removed.

## Verified

- 490 PHP tests pass, including `SocialCardsTest`.
- On the running site, `/`, `/makers`, `/organisations`, `/volunteers` and `/privacy` each point to the expected image, and the images are served.
- The four generated images were checked by eye at full size.

Not yet checked: the preview in real WhatsApp, LinkedIn and Facebook after release.
