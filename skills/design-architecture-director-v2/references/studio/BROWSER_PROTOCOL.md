# Actual browser protocol

Prefer the host's approved browser interface. Do not substitute an external Playwright client when host policy forbids it. `scripts/browser_probe.js` is read-only page code for an allowed evaluation surface; run its function in the browser, not a Python/Node DOM mock. Save its actual JSON and a real screenshot as a pair. The probe does not click, submit, resize or run transactions.

For whole websites, capture 320, 375, 768, 1024 and 1440 CSS px for each requested language (add breakpoints such as 540/800 when relevant). Verify observed viewport dimensions after resize; select or isolate the intended tab and never label a screenshot with dimensions only requested. Compare scrollWidth with clientWidth. Do not hide overflow to make the test pass; inspect off-screen text/controls and preserve information.

Exercise actual user journeys:
- Header and mobile menu open/close, link destinations, responsive reset, Escape and focus return.
- Footer language switch, accessible names, ALT, title/meta, long labels and language-preserving internal links. Changing language must not falsely relocate a real business. Treat language and market as separate decisions.
- Image loading after lazy sections are visited. An unrequested lazy image is not a confirmed broken image; load failures must remain visible and actionable.
- Keyboard-only primary path, skip link, visible focus, dialog close/cancel and return target. Native OS/browser calendar language is distinct from site copy.
- Critical action: empty/invalid/past date, valid selection, quantities/capacity when applicable, clear summary and no false confirmation. Never submit a real order, emergency, booking or personal data just to test a demo.
- Reduced motion and no-JS fallback when capabilities permit; otherwise NOT_RUN. Check actual zoom/text expansion and real devices separately; 320 px is not proof of every zoom/device test.
- Console and relevant performance measurements. An empty captured console is scoped evidence, not universal zero-error certification. Static HTML size is not LCP/CLS/INP.

Log steps and actual observations to `interaction_log`. Keep source scans separate. For photo overlays, inspect pixels in the real screenshot and actual readability; CSS color math alone is insufficient. For external provider badges, record them as external UI and test clearance rather than blaming generated page CSS for the badge itself.
