# Design direction — Fit Sport
Colors (authoritative, supersedes any older palette):
- Orange, primary: `#F47920` — buttons, CTA elements, accents.
- Dark blue-gray, primary: `#183642` — backgrounds, navigation, headings.
- White: `#FFFFFF` — backgrounds, text on dark surfaces.
- Orange gradient: `#F7941D → #F15A29`. Dark gradient: `#123F4E → #001522`.
- CSS tokens: `--color-primary:#F47920; --color-dark:#183642; --color-white:#FFFFFF; --color-orange-start:#F7941D; --color-orange-end:#F15A29; --color-dark-start:#123F4E; --color-dark-end:#001522; --gradient-orange:linear-gradient(135deg,#F7941D,#F15A29); --gradient-dark:linear-gradient(135deg,#123F4E,#001522)`.
#183642, #FFFFFF and #F47920 dominate. Gradients are used moderately, only for highlighted sections and details, so the site stays modern and elegant. Neutral off-whites allowed as secondary; never substitute orange with unrelated primary colors.
Logos live in `public/img/logoes/` (PNG with transparency, SVG vector; negative variants for dark backgrounds). All public images go under `public/img/` following Laravel structure. Aim for contemporary December 2026 aesthetic without trend chasing: bold custom editorial typography, energetic oversized headlines with designed line breaks, asymmetrical image cropping, restrained diagonals/motion, tactile buttons, disciplined whitespace and hierarchy, real-life fitness atmosphere. Avoid generic AI dashboard cards, neon glow, three-column card repetition, randomly scattered gradients, icon overload, sterile stock photos.

Use visually distinctive components: compact fixed top bar, off-canvas side navigation (desktop and mobile), strong hero photograph + split composition, orange track/rule accents, featured location showcase, editorial pricing layouts, weekly class calendar, newsroom, confident footer. For mobile: optimize for first-visit find a location / price / class / contact, sticky optional contextual CTA without obscuring content. Use a modern reliable font; license and self-host assets if possible. Motion must be meaningful, reduced-motion aware, performant and optional. Photos should suggest energetic, authentic workouts, not deceptive presentations of real premises; placeholders replaceable from admin.

Side drawer: menu opens from right (changeable config), overlay, scroll lock, focus trap, keyboard Escape, click outside to close, correct ARIA, submenu controls, focus restoration, active-route highlight, language switch and contact CTA. Test a long nav on a 320px wide screen with scrollable content. Admin navigation separate and optimized for operations.

## Redesign 2026-11-22 (owner feedback: calmer, airier, modern)
- Typography from the brand guide (public/FitSport logo 2024 redizajn ... .pdf): Korataki (headings) and Sharp Grotesk 25 (text) are commercial. Until web licences exist the site uses free stand-ins: **Michroma** for display headings (h1, h2, figures) and **Archivo Variable** at width 104 to 110 for everything else. Swap by changing `--font-display` and `--font-sans` in resources/css/tokens.css.
- Signature: the brand's thin vertical orange bar before section labels. No slanted stripes, no 01/02/03 numbering, no outlined giant type.
- Header is fixed and never hides while scrolling. No floating mobile action bar.
- Menu is a full-screen overlay with every group visible (no accordions).
- One rich moment per page (home: "Danas u klubu" card over the FS monogram). Empty placeholder image blocks are not shown; text takes the width until real photos exist.
- Spacing on a 4px grid, one easing curve `cubic-bezier(0.22, 1, 0.36, 1)`, weights 400 to 600.
