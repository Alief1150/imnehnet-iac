# IMNEHNET Color Palette

Version: 1.0 — 13 December 2026

This document defines the brand color reference for IMNEHNET posters, banners, manuals, illustrations, slides, Figma layouts, and new branded interface work. Use the exact tokens below instead of inventing new accent colors.

![IMNEHNET color palette](./imnehnet-color-palette.svg)

## Color tokens

| Token | HEX | RGB | Role |
| --- | --- | --- | --- |
| brand-navy | #011236 | 1, 18, 54 | Main text, dark backgrounds, footer |
| brand-blue | #007AFE | 0, 122, 254 | Primary brand accent, hero, icons |
| brand-cyan | #01F4FF | 1, 244, 255 | Highlight on dark navy |
| neutral-white | #FFFFFF | 255, 255, 255 | Main light surface |
| surface-ice | #EDF9FF | 237, 249, 255 | Light section background |
| surface-pale-blue | #EAF4FF | 234, 244, 255 | Supporting panels |
| border-blue-gray | #D7E7F3 | 215, 231, 243 | Borders and separators |
| text-muted | #35577F | 53, 87, 127 | Secondary text on light surfaces |

The first three tokens are the core brand colors; the remaining tokens are supporting neutrals.

## Usage rules

- Use navy, blue and cyan as the only decorative brand hues. Do not introduce yellow, orange, red, green or purple as decorative accents, including benchmark figures.
- Use navy text on white or pale blue; use white or cyan text on navy. White on primary blue does not meet a 4.5:1 contrast target for normal-sized text; reserve it for sufficiently large text or use navy backgrounds for small white copy. Cyan on white is not suitable for text.
- Gradients, if needed in promotional illustrations, must derive only from the approved palette or opacity blends of its colors.
- Preserve original institutional and IMNEHNET logos; do not recolor third-party logos to force palette compliance.
- Semantic status colors (success, warning, error, severity) remain distinct from decorative branding. Preserve existing functional colors and pair them with text or icons. Terminal syntax and authentic UI screenshots may retain their original colors.
- Print in A3/A5 as required, proof the colors against the target printer and ICC profile; HEX/RGB values are the digital master, not guaranteed CMYK matches.

## Figma and coding agents

Create Figma color variables using the token names above. Reference this document for every new design. Do not introduce unrelated accent colors. Keep text and diagrams editable and use original logo assets, including [the repository logo banner](./logo_imnehnet_banner_1.png).

```css
:root {
  --brand-navy: #011236;
  --brand-blue: #007AFE;
  --brand-cyan: #01F4FF;
  --neutral-white: #FFFFFF;
  --surface-ice: #EDF9FF;
  --surface-pale-blue: #EAF4FF;
  --border-blue-gray: #D7E7F3;
  --text-muted: #35577F;
}
```

## Existing portal themes

This is a brand reference, not a claim that all deployed UI colors already match it. Existing login, student dashboard and administrator stylesheets use their own component and operational tokens, including teal and semantic status colors. Migration of existing UI themes requires a separate reviewed change; this documentation does not modify runtime CSS.

Relevant source references:

- [Login v5](../webportal/public/imnehnet-login/login-v5.css)
- [Student dashboard v2](../webportal/public/imnehnet-dashboard/student-dashboard-v2.css)
- [Administrator theme](../webportal/resources/css/filament/admin/theme.css)

## Change control

Update this document and its SVG swatch together when the brand palette changes. Do not silently alter brand tokens in an individual poster, manual, or feature.
