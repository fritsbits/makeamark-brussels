# Product knowledge index

Weekly update: a [Monday mail with application figures](build/65-weekly-application-update.md) for the organisers is built and switched off until the owner approves the preview (B-059). Terms are in the [glossary](../../GLOSSARY.md).

Organisation outreach: the [combined Notion subpage](https://app.notion.com/p/43ed3ecc475c810ea324fe008211bd95) holds 28 organisations from the second research round and five first-round-only candidates separately, with a website column for all 33. [Research record and sources](build/64-organisation-outreach.md). Current applications and previous recipients still need cross-checking (B-058). The live organisation page confirmed applications open, deadline 24 January 2027, event 13 March 2027 (checked 22 December 2026).

Share images: [one card per public page](build/61-social-share-images.md) with the page headline and Ines' flower, built from a local route by a script (B-057).

Admin for Gwen: a derived [Brussels residence value with counted tabs, a CSV export and a one-page Maker sheet](build/59-admin-brussels-export-print.md), plus a [how-to for the organisers](build/60-gwen-admin-how-to.md) (B-056).

Edition card: [white card with Ines' flower](build/58-homepage-edition-flower.md) and Gwen's new role, the one owner-approved exception to the two-colour palette (B-055).

Confirmations: [per-audience text](build/57-confirmations-per-audience.md) on the page and in the receipt mail, from one source, with Gwen's phone number and the organisation count as settings (B-054).

Applications open and close on the edition dates: [date-driven opening](build/50-applications-closed.md#date-driven-opening) opens the Maker and organisation forms on 5 December 2026 at 09:00 and closes them after 24 January 2027, Brussels time (B-040). The status only brakes.

Calendar saving: [optional save-the-date action](build/56-add-to-calendar.md) implements the owner's chosen application, receipt and email placements using native links and a year-specific calendar download. Deployed 2026-12-04; B-052 tracks calendar-client checks on devices.

The homepage lists Impact House as the [2027 venue](discovery/01-concerns.md#2027-venue) (D-004) and shows Impact House and Beursschouwburg as hosts in the edition card ([partner logos](build/62-homepage-partner-logos.md)).

[December dates](build/50-applications-closed.md#december-dates) shows the 13 March 2027 event and the application calendar (B-040).

Organisation form round two: a [challenge picker and Gwen's timed commitments](build/51-gwen-form-requests.md#organisation-form-round-two) are built locally (B-050); release pending.

December application follow-up: [Maker residence, structured skills and the Digital concept example](build/51-gwen-form-requests.md#approved-follow-up-for-the-december-opening) implements the approved part of the 2027 review (B-050).

Maker form round two: [work experience, planning meeting slots and a shorter intro](build/51-gwen-form-requests.md#maker-round-two) replace the free-text availability question (B-053).

Application forms: [validation hardening](build/55-form-validation-hardening.md) gives all three forms one validator, one message source, one summary above the send button and a new error colour (B-051).
The [conditional summary fix](build/55-form-validation-hardening.md#conditional-error-summary-follow-up) removes the language error immediately when a volunteer deselects social media.

Application spam: [protection and implementation record](build/54-application-spam-protection.md)
covers a honeypot, signed minimum fill time, Cloudflare Turnstile and narrow
name-field checks across all three audiences. The owner requested all three
measures. Protection is now [deployed and enabled](build/evidence/application-spam-production-rollout.md).
A real volunteer application and its receipt passed; unverified requests were
rejected with answers preserved. Local verification passed 297 PHP tests and
11 JavaScript tests. B-049 remains open for 48-hour observation and an identical
live POST replay. Existing-record cleanup remains separate.

Gwen's form requests: [plan for twelve requests](build/51-gwen-form-requests.md)
from 20 October. Owner decisions: ten to build including a volunteer form,
logo and keywords skipped; organisations use the Makers' ten themes. Tracked as B-041 to B-048.
Batch A is [built and verified locally](build/51-gwen-form-requests.md#batch-a-implementation):
Maker capitalisation, deadline field (date pending), language hint,
organisation language and required Maker mobile number. The printable team briefing (G-09, B-045) is built and verified locally; the organisation answers copy (G-08, B-046) was built and then removed; shared themes (G-11, B-044) are built on the same branch; batch C waits.

Volunteer form: [scoping and owner decisions](build/52-volunteer-form-scoping.md) for the
third audience. Three roles (photographer, videographer, social media manager),
no teams, 3-year retention; the case-study writer role is out of scope.
V-01 to V-10 decided on 5 November. Built and verified locally on 7 November on an audience registry; open now, until the event; not deployed. Tracked under B-047.
[Sitemap](build/53-volunteer-sitemap.md) for `/volunteers` approved on 7 November: header link, a line under the homepage pair, a link to `/makers`. Sitemaps now live in `docs/ux/_structure.md`, not Notion.

Applications: [closed until opening](build/50-applications-closed.md). Status
`preparing` shows "Applications open soon" with an Instagram follow link; the
page includes the opening-day checklist (B-040). Deployed by a manual release;
Forge push to deploy works again (release from push on 2026-11-26).
Logged-in admins get an [admin preview](build/50-applications-closed.md#admin-preview) of the closed forms.
Organisers without an account get a secret [organiser preview link](build/50-applications-closed.md#organiser-preview-link) that shows the site at opening.

Solumob case-study page: [styled page and selected discovery links](build/47-solumob-case-study.md)
records approved P01/L01–L03, the recovered native presentation images and
the owner's publication instruction. Temporary review notes were removed and
publication is enabled across the page, selected media, inbound links and
sitemap. B-037 is closed; B-036 stays partly open for rights and outcome evidence.
Brought into the current branch on 8 November: `/volunteers` carries no invitation by the owner's choice.

Worktree integration: [merge record](build/45-worktree-integration.md) records
the all-work transfer to local `main`, preservation of local files and the
stale test corrections. All 115 PHP tests, five JavaScript tests and the
production build pass on main. Running desktop/mobile checks pass and the
Herd preview points to main; L-07 is resolved.

Fathom analytics: [production public-page integration](build/49-fathom-analytics.md)
uses site ID `UDIIHURW` and adds a privacy-notice disclosure. The production
response is verified; DPA and lawful-basis review remain open under B-039.

Production rollout: [live host checks](build/46-production-rollout.md) confirm
the production URL, migrations, and organizer accounts.
[Outgoing mail](build/46-production-rollout.md#outgoing-mail) works through Resend from `hello@` with DKIM, SPF and DMARC passing; a queue worker sends admin resets.
Incoming `hello@` forwarding waits on Gwen's verification.
Forge database backups require a plan upgrade, DigitalOcean backup status is
unknown, and the shared server has 96% disk use.

Case-study research: [Solumob video evidence](build/44-solumob-video-analysis.md)
records the 16 March 2019 make-a-thon, visible communication work, the
presented short film and baseline, timecodes and preserved stills. The
2020 repeat application is separate context. B-036 is closed by the owner's
publication instruction; chronology and recruitment impact remain unknown.

Livegang-audit: [five finally selected fixes](build/43-launch-audit.md#goedgekeurde-wijzigingen)
are implemented and verified after visual review. The owner selected clearer
field boundaries, visible menu focus, readable dates, the new
2027 sharing image and youth work as an eligibility requirement. B-035 is
partly resolved; production checks remain. All 115 PHP tests now pass.
The original text color is retained by the owner's final choice; L-01 remains open.

Mobile navigation: [Full-screen red menu](build/41-mobile-menu.md) uses the
site's poster type and cream-on-red palette in a viewport-filling overlay.

Footer: [Compact lockup and balanced link groups](build/14-homepage-polish-review.md#footer-lockup-and-link-rhythm)
bring the left identity closer to the navigation and align responsive padding;
the shortened city link keeps the organiser invitation concise.

Homepage leads: [Makers lead treatment](build/37-homepage-lead-treatment.md)
is applied to the hero introduction and the right-side edition copy; the hero
date is omitted.

Homepage navigation: [Wordmark scale and color](build/39-homepage-wordmark.md)
uses dark Ink, starts large on desktop, and shrinks when scrolling begins.
The [spacing refinement](build/40-homepage-wordmark-spacing.md) gives it more
room above and below, with a slightly tighter gap before the hero title.
[Scroll stability](build/48-homepage-wordmark-scroll-stability.md) adds a
dead band wider than the animated header-height change so scroll corrections do
not switch states repeatedly.

Homepage application action: [Apply now scribble](build/42-homepage-apply-now-scribble-options.md)
uses the owner's vector with Ink lettering and a Marker Red oval and arrow;
on mobile it follows the hero photo and points to the two audience blocks.

Homepage details: the hero photo archive caption and carousel counter are
removed, the edition section reuses the Makers date lockup, and dividers are
removed from the evidence links and About team list.

Makers date lockup: [Selected D06-D](build/34-date-lockup-variations.md#d06-d-selected-and-implemented)
puts a larger Saturday in cream text above a cream divider and a smaller day
numeral beside month/year. The desktop lockup now matches the first title row's
height and top alignment. Implemented and verified in the running page at
desktop and phone widths (B-025 closed).

Audience forms: [Typography normalization](build/35-form-typography-normalization.md)
unifies reading copy at 17px, keeps errors in Ink, and uses a lighter Ink Brown
and 300 weight for secondary guidance; verified on desktop and mobile
(B-026 closed).

Maker application copy: [Copy and hierarchy](build/36-maker-form-copy.md)
removes the payment FAQ, promotes the application introduction to a larger
lead, shortens privacy/language guidance, and removes the footer note (B-027
closed).

Organisation parity: [Selected Makers treatments](build/38-organisation-page-parity.md)
are applied to the organisation hero and application introduction; the payment
FAQ and required-fields footer note are removed while field markers remain.
Desktop and mobile running-page review is complete (B-030 closed).

Application payoff: [Shared receipt refinement](build/20-application-intake.md#application-payoff)
adds an audience-specific thank-you, review and delivery guidance, and a
stamped check. The fragment-focus border fix preserves keyboard controls;
desktop/mobile, reduced-motion and no-JavaScript checks pass (B-019 closed).

Audience-led titles: [Copy analysis and proposals](build/28-copywriting-benefits.md)
records the owner-selected titles and revised maker/organisation leads, which
are implemented and verified in the running Laravel app (B-021 closed).

Maker hero lead: [Larger Paper Cream introduction](build/27-maker-hero-lead.md)
uses the shared `--fs-lead` type token. The latest arrangement places it below
the date, grouped with the application action; seven widths verified (B-020 closed).

Warm ink and commitment lead: [Cream-tinted ink with a dark-brown lead](build/34-warm-ink-and-commitment-lead.md)
softens shared black typography and gives the audience commitment lead the
maker hero's larger 300-weight type treatment; desktop and mobile verified (B-024 closed).

Maker hero arrangement: [Editorial date lockup and revised proportions](build/28-maker-hero-arrangement.md)
places the edition date at the top of the right column, aligned with the
headline. The lead and application action sit below, with bottom alignment
at wide desktop widths and single-column stacking at 860px. Seven widths
verified; equal vertical padding and the removed Edition link remain (B-023 closed).

Homepage audience arrangement: [Selected option A](build/18-audience-arrangement.md)
aligns heading bottoms, description starts and actions, with a shared 34ch
description measure and stacking at 860px. The owner later selected sentence-
style headings (“Makers,” / “Social organisations,”) and tighter title-to-copy
spacing. [Implemented](build/18-audience-arrangement.md).

Homepage photography: [Photo carousel](build/17-homepage-photo-carousel.md)
keeps the group photo first, places three new working scenes before the
presentation photos, and retains the bright workshop audience second,
shared-meal photo fourth, and dark-room audience last in a consistent 4:3
frame with keyboard/arrow and touch navigation.

Homepage past-client proof: [Client roster](build/32-homepage-client-roster.md)
uses the live site's red-band layout after photo evidence; Klimaatzaak is
included in the 56-name list.

Homepage About: [Full-width heading](build/33-homepage-about-heading.md) sits
above the organiser list and logo so “Mark” does not wrap onto a line alone.

Homepage organisers: [Black-and-white portraits as pinned prints](build/61-homepage-organiser-portraits.md)
Homepage partners: [Partner logos in the edition card](build/62-homepage-partner-logos.md)
replace the name list and logo; photo permissions are still open.
Homepage hero: [Group photo in colour with the site name](build/63-homepage-group-hero.md); the navigation shows after the hero.

Button rollovers: [Selected R02 ink sweep](build/16-button-rollover-review.md#selected-implementation-receipt)
is implemented and browser-verified across shared navigation pills. The label
and background change together; the edition action remains removed.

Homepage boldness: [Motion and scale review](build/15-homepage-boldness-review.md)
records owner-selected H01–H04, now implemented and browser-verified. The group
photo grows on scroll; both hero photos stay visible, including on phones.

Homepage polish: [Seven visual choices](build/14-homepage-polish-review.md)
were reviewed in Lavish. The owner selected P01–P06 and removal of the duplicate
hero links; these are implemented and browser-verified. P07 remains unselected.
Fine borders and hairlines use the shared darker-cream token.

Selected homepage: [Messaging distillation](build/13-messaging-review.md) records
the owner-selected second version, now on canonical routes without the homepage
process section. The original remains in the local comparison.

Visual refinement: [Global Make a Mark design review](build/12-global-design-review.md), including the initial homepage implementation with temporary international photography, tonal red process panels and darker cream audience panels. Final direction and local photography remain pending.

| Page | Summary | Category | Phase |
| --- | --- | --- | --- |
| [Historical public-site synthesis](discovery/10-make-a-mark-brussels.md) | Original main-branch public-site synthesis, preserved as historical context; current decisions live in the maintained Discovery and Build records. | Historical synthesis | Discovery |
| [Original public-site capture](../raw/2026-10-18-letsmakeamark-brussels.md) | Immutable source capture preserved from the original main-branch scaffold. | Source capture | Discovery |
| [Worktree integration into main](build/45-worktree-integration.md) | All-work integration scope, preserved local files, corrected stale assertions and passing test evidence. | Integration and verification | Build |
| [Solumob video evidence for the case study](build/44-solumob-video-analysis.md) | Detailed visual inventory, timeline, presented results, source differences, selected stills and follow-up questions; distinguishes 2019 video from 2020 repeat application. | Evidence analysis | Build |
| [Solumob case-study page and links](build/47-solumob-case-study.md) | Styled `/case-studies/solumob` page, homepage and audience invitations, publication decision, claim matrix and the 8 November merge into the current branch. | Build record | Build |
| [Solumob supplied sources](../raw/2026-10-19-solumob-video-sources.md) | Owner request, original attachment paths and hashes, exact selected application fields, original transcript and 23 preserved video frames. | Source capture | Build |
| [Homepage audience arrangement](build/18-audience-arrangement.md) | Owner-selected A, direct audience sentence openings, 8px heading-to-copy gap and 34ch descriptions; verified at six widths. | Design review and implementation | Build |
| [Homepage lead treatment](build/37-homepage-lead-treatment.md) | Removes the hero date and applies the Makers lead style to the hero and edition copy. | Implementation | Build |
| [Homepage wordmark scale and color](build/39-homepage-wordmark.md) | Dark Ink wordmark with a large desktop start and compact scroll state; responsive and reduced-motion behavior. | Implementation | Build |
| [Homepage wordmark request](../raw/2026-10-19-homepage-wordmark-scroll-request.md) | Owner asked for a large-to-compact homepage wordmark and suggested dark brown instead of red. | Source capture | Build |
| [Homepage wordmark spacing](build/40-homepage-wordmark-spacing.md) | Adds breathing room above and below the expanded logo and reduces hero top spacing slightly. | Implementation | Build |
| [Homepage wordmark spacing request](../raw/2026-10-19-homepage-wordmark-spacing-request.md) | Owner requested generous logo spacing and a small reduction in space before the title. | Source capture | Build |
| [Homepage wordmark jump report](../raw/2026-10-20-homepage-wordmark-jump-request.md) | Owner reported repeated large/small logo jumps at one scroll position. | Source capture | Build |
| [Homepage wordmark scroll stability](build/48-homepage-wordmark-scroll-stability.md) | Hysteresis keeps small reversals near the scroll trigger from toggling the logo repeatedly. | Fix and implementation | Build |
| [Homepage lead feedback](../raw/2026-10-19-homepage-lead-feedback.md) | Owner requested the Makers lead settings for both homepage text areas and removal of the hero date. | Source capture | Build |
| [Homepage detail feedback](../raw/2026-10-19-homepage-detail-feedback.md) | Owner requested the Makers date lockup in the edition section, and removal of the hero caption, carousel counter, evidence-link borders and team dividers. | Source capture | Build |
| [Audience-led titles and copy](build/28-copywriting-benefits.md) | Owner-selected titles and revised audience leads implemented and verified in the running app. | Copy decision and implementation | Build |
| [Audience-page lead copy request](../raw/2026-10-19-audience-lead-copy-request.md) | Owner requested a less repetitive maker lead and the same treatment for organisations. | Source capture | Build |
| [Maker hero lead](build/27-maker-hero-lead.md) | Paper Cream introduction grouped with its action below the date; seven widths verified. | Implementation | Build |
| [Warm ink and commitment lead](build/34-warm-ink-and-commitment-lead.md) | Cream-tinted shared ink and larger dark-brown commitment lead; verified on desktop and mobile. | Implementation | Build |
| [Audience form typography](build/35-form-typography-normalization.md) | Shared 17px form reading roles, lighter 300-weight brown secondary copy; errors now use the `--error` token (see 55); verified desktop/mobile. | Implementation | Build |
| [Form validation hardening](build/55-form-validation-hardening.md) | Fifteen findings H-01 to H-15: shared validator, server-owned messages, summary above send, error colour, link leniency, counters, drafts, phone check. | Decision and implementation | Build |
| [Maker application copy and hierarchy](build/36-maker-form-copy.md) | Removed maker payment FAQ and required-fields footer, added a larger lead and concise privacy/language copy. | Copy and implementation | Build |
| [Organisation page parity](build/38-organisation-page-parity.md) | Applies the selected Makers hero/date and lead treatments, removes the payment FAQ and required-fields footer, and preserves required field markers; verified desktop/mobile. | Implementation | Build |
| [Organisation page parity selection](../raw/2026-10-19-organisation-page-parity-selection.md) | Owner selected all five proposed updates and confirmed the payment FAQ removal. | Source capture | Build |
| [Maker form copy request](../raw/2026-10-19-maker-form-copy-request.md) | Owner requested FAQ removal, pro-bono wording, larger lead, shorter copy, and footer-note removal. | Source capture | Build |
| [Audience form typography request](../raw/2026-10-19-form-typography-request.md) | Owner asked to reduce form font-size variety and make secondary copy quieter through brown color. | Source capture | Build |
| [Audience form typography feedback](../raw/2026-10-19-form-typography-feedback.md) | Owner asked for aligned sizes and a clearer muted treatment after reviewing the makers introduction and privacy note. | Source capture | Build |
| [Maker hero arrangement](build/28-maker-hero-arrangement.md) | Date above lead and action, aligned with the headline; seven widths verified. | Implementation | Build |
| [Homepage photo carousel](build/17-homepage-photo-carousel.md) | Eleven photos with the group image first, three new work scenes before the presentation photos, the workshop audience second, the shared meal fourth and the dark-room audience last. | Implementation | Build |
| [Additional homepage photo batch](../raw/2026-10-19-homepage-carousel-additional-photo-batch.md) | Three owner-supplied work photos added before the presentation images. | Source capture | Build |
| [Public typography and organisation parity](build/26-public-typography-and-organisation-parity.md) | Shared reading roles, whole-word heading fix, and makers visual/Flux/hardening refinements extended to organisations. | Implementation | Build |
| [Makers page design suggestions](build/23-makers-polish-review.md) | Selected form boundaries and dividers use the darker cream rule token. | Design review and implementation | Build |
| [Discovery plan](discovery/00-discovery-plan.md) | Research method; gate met, with partly resolved concerns carried into Strategy. | Plan | Discovery |
| [Discovery concerns](discovery/01-concerns.md) | Open questions and phase gate status. | Register | Discovery |
| [Discovery synthesis](discovery/10-discovery.md) | Evidence-backed summary of what is currently known. | Synthesis | Discovery |
| [Strategy plan](strategy/00-strategy-plan.md) | Strategy and UX planning decisions are recorded; approved Surface implementation is underway in Build. | Plan | Strategy |
| [Strategy concerns](strategy/01-strategy-concerns.md) | Owner-selected Strategy decisions and questions carried forward. | Register | Strategy |
| [Tone of voice guide](strategy/10-tone-of-voice.md) | Draft v0.2 with five confirmed direction choices, writing rules, and further copy calibration. | Draft guide | Strategy |
| [UX Strategy](../ux/_strategy.md) | Owner-selected audience, site role, candidate success measure, and lifecycle direction. | UX plane | Strategy |
| [UX Scope](../ux/_scope.md) | Owner-selected migration, field review, future interest, phase source, and confirmation; data dependencies remain. | UX plane | Strategy |
| [Product record](../../PRODUCT.md) | Impeccable product context: users, purpose, constraints, brand commitments, WCAG 2.2 AA. | Product record | Strategy |
| [Design system](../../DESIGN.md) | Current broadsheet tokens and visual rules, with the Impeccable sidecar synced to CSS and the current makers-page components. | Design record | Strategy |
| [UX Structure](../ux/_structure.md) | Owner-selected phase-aware edition hub, audience pages, and current-edition-only v1 sitemap. | UX plane | Strategy |
| [UX Skeleton](../ux/_skeleton.md) | Owner-selected home hierarchy, audience-page information order, and grouped one-page forms with final review. | UX plane | Strategy |
| [Voice copy review, round 2](strategy/11-voice-copy-review.md) | Six A/B copy proposals to refine rhythm, invitations, playfulness, and practical warmth. | Copy review | Strategy |
| [Previous website messaging reference](strategy/12-previous-website-messaging.md) | Historical messaging themes, reusable patterns, and limits for current copy. | Evidence analysis | Strategy |
| [Previous website PDF capture](../raw/2026-10-18-previous-website-copy.md) | Five-page 2025 edition copy, full extracted text, partial image transcription, and preserved original PDF. | Source | Discovery |
| [Voice feedback, round 1](../raw/2026-10-18-tone-of-voice-feedback-round-1.md) | Owner-selected direction and request for refinement through copy choices. | Source | Strategy |
| [Tone of voice playbook capture](../raw/2026-10-18-tone-of-voice-playbook.md) | Preserved Notion playbook and template used for the voice draft. | Source | Strategy |
| [Make a Mark 2027 source capture](../raw/2026-10-18-notion-make-a-mark-2027.md) | Preserved Notion project brief and planning meeting summary for the ninth edition. | Source | Discovery |
| [Airtable form capture](../raw/2026-10-18-airtable-forms.md) | Owner-provided screenshots and planning brief for signup and post-event forms. | Source | Discovery |
| [Airtable data model capture](../raw/2026-10-18-airtable-data-model.md) | Read-only capture of Airtable tables, fields, views, statuses, and edition relationships. | Source | Discovery |
| [Laravel data migration direction](../raw/2026-10-18-laravel-data-migration-direction.md) | Owner decision to retire Airtable and import its content into Laravel. | Source | Strategy |
| [Scope feedback capture](../raw/2026-10-18-scope-feedback.md) | Owner decisions on field review, future interest, Edition status, and confirmations. | Source | Strategy |
| [Structure feedback capture](../raw/2026-10-18-structure-feedback.md) | Owner decisions on edition hub, audience pages, current-edition-only v1, and later case studies. | Source | Strategy |
| [Skeleton feedback capture](../raw/2026-10-18-skeleton-feedback.md) | Owner decisions on home emphasis, audience-page order, and form layout. | Source | Strategy |
| [Structure feedback capture](../raw/2026-10-18-structure-feedback.md) | Owner decisions on edition hub, audience information pages, current edition, and future case studies. | Source | Strategy |
| [BRUZZ report capture](../raw/2026-10-18-bruzz-make-a-mark-2023.md) | Retrieved report with historical examples of maker motivations and organisation needs. | Source | Discovery |
| [Additional Make a Mark materials](../raw/2026-10-18-additional-mam-materials.md) | Local 2019/2020 artifacts, an international field guide, and 2023 organisation testimonials. | Source | Discovery |
| [Laravel foundation](discovery/20-laravel-foundation.md) | Existing Astro one-pager migration, setup choices, and verification. | Implementation | Discovery |
| [Build plan](build/00-build-plan.md) | Implementation scope and verification for the approved 2027 edition site. | Plan | Build |
| [Build concerns](build/01-build-concerns.md) | Open field, data-handling, phase-mapping, and import decisions carried into implementation. | Register | Build |
| [Volunteer form scoping](build/52-volunteer-form-scoping.md) | Volunteer audience scope: three roles, minimised fields, admin, privacy, code map and the owner's decisions V-01 to V-10. | Scoping and decisions | Build |
| [Volunteer form decisions](../raw/2026-11-05-volunteer-decisions.md) | Owner's V-01 to V-10 decisions, verbatim. | Source capture | Build |
| [Volunteer page sitemap](build/53-volunteer-sitemap.md) | Approved place of `/volunteers` in the site: homepage line, header link, cross-link, and the sitemap's move from Notion to the wiki. | Decision, gate | Build |
| [Volunteer wireframe approval](../raw/2026-11-07-volunteer-wireframe-approval.md) | Owner's wireframe feedback and approval: open now until the event, benefit-led copy, no credit field, verbatim. | Source capture | Build |
| [Volunteer sitemap approval](../raw/2026-11-07-volunteer-sitemap-approval.md) | Owner's answers A1, B1, C1, D1 and "volunteers don't pick themes", verbatim. | Source capture | Build |
| [Volunteer sitemap request](../raw/2026-11-07-volunteer-sitemap-request.md) | Owner's request to review the sitemap in Lavish and save it in the wiki, verbatim. | Source capture | Build |
| [Application intake](build/20-application-intake.md) | Forms embedded on audience information pages, inline validation/receipts, Laravel persistence, and remaining operations work. | Implementation | Build |
| [Makers page design suggestions](build/23-makers-polish-review.md) | Eight Lavish proposals; owner-selected M01 and M03–M08 implemented and browser-verified on makers only. | Design review and implementation | Build |
| [Makers form hardening](build/24-makers-hardening.md) | Flux controls, corrected selects, safe draft recovery, atomic replay protection and running verification. | Implementation | Build |
| [Makers typography review](build/25-makers-typography-review.md) | Five selected refinements implemented and verified: makers-only Light 300, quieter back link, form roles, metadata and heading balance. | Implementation receipt | Build |
| [Homepage boldness and motion](build/15-homepage-boldness-review.md) | Owner-selected H01–H04 implemented and verified: growing group photo, poster hero with both photos, larger audience invitations and quiet motion. | Design review and implementation | Build |
| [Button rollover review](build/16-button-rollover-review.md) | Contrast defect fixed; owner-selected R02 sweep implemented and verified on shared navigation pills. | Fix, design review and implementation | Build |
| [Admin discovery and screenshot review](build/30-admin-discovery.md) | Eleven screenshots and confirmed responsibility handoffs informing the Filament implementation. | Discovery workflow | Build |
| [Admin for Gwen, residence, export and Maker sheet](build/59-admin-brussels-export-print.md) | Brussels value, counted tabs, admin-only CSV export, Maker print sheet and privacy check. | Implementation | Build |
| [How to work with applications in the admin](build/60-gwen-admin-how-to.md) | Plain how-to for the organisers: where forms land, filter, export, delete, print. | How-to | Build |
| [Filament admin workspace](build/31-admin-workspace.md) | Organisation reviews/briefings, maker selection, deleting applications, team matching, unified skills, account setup and persistent local demo data. | Implementation | Build |
| [Admin demo data request](../raw/2026-10-18-admin-demo-data-request.md) | Owner request to seed data for testing; implemented with clearly marked fictional applications/reviews/teams. | Source capture | Build |
| [Admin preview login report](../raw/2026-10-18-admin-preview-login-report.md) | Owner-reported login failure; resolved with a copyable private text file and verified browser sign-in. | Source capture | Build |
| [Admin build instruction](../raw/2026-10-18-admin-build-instruction.md) | Owner delegates skill labels, confirms manual message to Gwen and requests implementation. | Source capture | Build |
| [Admin request and screenshot manifest](../raw/2026-10-18-admin-review-request.md) | Owner's Filament choice, four organising-team accounts, Frederik as super admin and original screenshot references. | Source capture | Build |
| [Admin workflow clarification](../raw/2026-10-18-admin-workflow-clarification.md) | Owner-confirmed responsibilities, own-mailbox organisation contact and two further skills-configuration screenshots. | Source capture | Build |
| [Application privacy requirements](../raw/2026-10-18-application-privacy-requirements.md) | Official EU and Belgian privacy information identified for application collection. | Source capture | Build |
| [Application operations update](../raw/2026-10-18-application-operations-update.md) | Owner clarification on future data use, Amsterdam hosting, and alert-only email. | Source capture | Build |
| [Provider handling review](../raw/2026-10-18-application-provider-handling.md) | Current official provider terms and known account-specific gaps for hosting and email. | Source capture | Build |
| [Privacy decision instruction](../raw/2026-10-18-application-privacy-decision-instruction.md) | Owner delegated the privacy-notice and retention decisions to the assistant. | Source capture | Build |
| [Application privacy and retention](build/21-application-privacy.md) | Implemented privacy notice, legitimate-interest basis, annual review, three-year retention, and provider findings. | Implementation | Build |
| [Legitimate-interests assessment](build/22-legitimate-interest-assessment.md) | Recorded Article 6(1)(f) decision for application review, future-edition use, and limited retention. | Assessment | Build |
| [Legitimate-interests and retention guidance](../raw/2026-10-18-legitimate-interest-and-retention-guidance.md) | Official GDPR and EDPB guidance informing the draft assessment. | Source capture | Build |
| [Risoprint photo tool](build/10-risoprint-tool.md) | Removed 5 December 2026. History of the local photo treatment configurator. | Implementation | Build |
| [Selected photo treatments](build/11-site-photo-treatments.md) | Shared hero-style monochrome photos, rounded frames and expanding original-color rollover across all 13 homepage photos; carousel images share a 4:3 crop. | Implementation | Build |
| [Image catalogue](image-map.md) | Thirteen supplied Make a Mark photographs catalogued with dimensions, descriptions and usage status. | Asset catalogue | Build |
| [New-site image slot map](image-map-new-site.md) | Owner-selected hero matches and eleven-slide carousel implemented; photographer credits and publication rights need confirmation. | Slot map | Build |
| [Implementation plan](../superpowers/plans/2026-10-18-edition-site.md) | Route, page, CI, and documentation work plan. | Implementation plan | Build |
