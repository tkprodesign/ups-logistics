# Northcrest Homepage — Baby-Step Progression

> Working record for the Northcrest concept homepage. This document lives in Egypt (the staging/implementation repository). Canaan (`codywoods8899/nothcrestbank`) is a read-only source for official brand assets and reference material; do not write to Canaan unless that policy is explicitly changed.

## Project boundaries

- **Canaan:** source of truth for Northcrest brand assets and supplied reference material; read-only.
- **Egypt:** implementation and working documentation repository: `tkprodesign/ups-logistics`.
- **Preview:** https://nfs.22web.org/
- **Staging branch:** `staging/northcrest-preview`
- **Staging document path:** `docs/website/NORTHCREST-HOMEPAGE-PROGRESSION.md`
- **Production protection:** do not modify the `main` deployment workflow or the UPS Express production site as part of this Northcrest concept work.

## Baby step 1 — Initial homepage concept

Created a standalone static concept homepage in `index.php` on the Egypt staging branch.

Initial structure:
- Navigation and hero
- Assurance strip
- Service cards
- Feature band
- Closing call to action
- Footer

The visual direction used deep navy with restrained warm accents and a premium financial-services feel. The page clearly identifies itself as a concept preview; it does not offer real banking or financial services.

## Baby step 2 — Official Northcrest brand alignment

Refined the concept using the official assets and brand guidance read from Canaan:
- Official horizontal logo and favicon
- Deep navy: `#102B5C`
- Royal blue: `#2468B4`
- Ice blue: `#EAF1F8`
- Muted gold: `#C5A66A`
- Headings: Manrope
- Body and interface: Inter
- Tabular numerals for financial figures

Also improved contrast, surface hierarchy, responsive behaviour, motion handling, and reduced-motion accessibility. The concept-only disclaimer remained in place.

## Baby step 3 — Long-form homepage extension

Extended the existing page without removing its established sections or copy. Added five sections before the existing closing CTA:

1. Personal banking editorial story with illustrative interface.
2. Business banking editorial story with illustrative interface.
3. Northcrest point of view: clarity in every detail, confidence through understanding, and people before process.
4. Customer journey: explore with context, choose with confidence, and stay supported.
5. Interactive FAQ reinforcing that this is a concept only, with no live banking or account opening.

Content and pacing were informed by the MevrelBank source project and the public Northfield Crest reference. Do not present borrowed wording, claims, or identity as Northcrest facts. The live MevrelBank domain was not available for inspection; its source repository was used instead.

## Current staging state

- Latest homepage change commit: `5f3a9e52a46a32f8232899e5a3d976ebbb14a1ba`
- Latest staging workflow run: `49825466321` — completed successfully.
- Preview: https://nfs.22web.org/
- Preview verification confirmed the original sections and all five added sections, with page title **Northcrest Bank — A clearer perspective**.

This remains a non-production concept. No Northcrest production launch has been performed.

## Next review — one deliberate step at a time

Before adding another section or changing the visual system:

- Review desktop and mobile layouts.
- Check keyboard access, focus visibility, contrast, and reduced-motion behaviour.
- Test navigation, FAQ interaction, and every CTA.
- Review all wording so no copy implies real banking services, accounts, rates, guarantees, or regulatory status.
- Preserve approved sections; change only what the review identifies as necessary.
- Verify the staging preview after each approved change.

## Working rule

Build in small, cumulative steps. Preserve what already works, use Canaan only as a read-only reference, make implementation and documentation changes in Egypt's staging branch, and never touch production without explicit approval.
