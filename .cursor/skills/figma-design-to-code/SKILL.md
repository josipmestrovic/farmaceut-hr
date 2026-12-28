---
name: figma-design-to-code
description: MANDATORY before calling Figma MCP get_design_context or implementing any screen/component from the Farmaceut Figma file (key ltZ6rvmG0z2bUh4gHAb6QG). Translates Figma designs into code for this WordPress/WooCommerce theme.
---

# Figma design to code

## Context

- When available, call `create_session` with `fileKey` and `description` before file reads or edits, then pass the returned `sessionId` unchanged to every call that accepts it, including follow-ups and work across files.
- If you had to correct, fill in, or work around what a Figma tool returned, call `send_feedback` (when available) once you know what worked or hit a dead end, with a sentence or two on the issue and your workaround.
- Always include `figma-design-to-code` in the comma-separated `skillNames` parameter when calling `get_design_context` (logging only).
- You MUST request a screenshot as part of your initial `get_design_context` call; use that render as the visual target the rendered implementation MUST visually match.
- IF no screenshot is returned by `get_design_context`, you MUST call `get_screenshot` directly before editing.
- IF `get_design_context` flags a response as sparse, you CANNOT use it directly; correlate its child node IDs with the screenshot, then request the visible child nodes in one parallel batch of `get_design_context` calls.
- Implement exclusively from the high-fidelity `get_design_context` responses; the screenshot is the visual target, NEVER an implementation asset.

## Implementation

- Adapt returned code to the project's stack (WordPress PHP templates, WooCommerce template overrides, plain CSS with custom-property design tokens) and inspect likely project paths BEFORE editing; treat returned code as a high-fidelity non-interactive prototype, translate absolute positioning into native layout (flex/grid), and implement interactive parts as interactive code.
- Inspect the theme for existing components, assets and tokens BEFORE editing and reuse them instead of raw markup, inline styles or hardcoded values.
- Apply Code Connect mappings where present.
- Use each visible static asset (image or SVG) in the EXACT position used in the design. Never omit, redraw, inline-extract or substitute an asset; keep product/data imagery dynamic. Keep SVG root width/height attributes.
- Download all static assets as described in the `get_design_context` response; leave NO temporary Figma asset URLs in code. Raster images go into the theme as WebP.

## Verification

- Verify only the requested screen or component; note, don't alter, pre-existing out-of-scope mismatches.
- Verify every visible static asset (non-empty local file, correct slot, callsite, rendered geometry) and compare a 375px and 1440px screenshot of the dev site against the Figma screenshot; fix every in-scope mismatch before finishing.
- U izvještaju i u PR-u, za svaki ekran, navedi checklistu anotacija: deep link, što Note ili oznaka kaže, i kako je primijenjena ili zašto nije. Ne preskači nijednu anotaciju uz mobilni i desktop frame.
