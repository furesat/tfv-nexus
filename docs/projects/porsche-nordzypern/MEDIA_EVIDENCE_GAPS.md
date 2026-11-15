# Porsche site 8 · Media precision and verification gaps

**Internal QA, 15 Nov 2026. Not a commercial reuse licence, dealer approval or visual/pixel inspection.**

Primary evidence: private `IMAGE_MANIFEST.json` and the mapped Gutenberg configurators on WordPress Multisite **site 8** (pages 193, 194, 195). Photo names and source URLs can be verified from private catalogue. All externally sourced images still need **commercial usage rights** checked before any public marketing use.

## Evidence tiers

- **WordPress media ID present:** photo was imported to site 8, but does not establish licensing or precise trim/paint accuracy.
- **Model confirmed:** a manufacturer press kit supports the model family, not necessarily exterior paint or interior upholstery.
- **Paint/trim confirmed:** specific first-party photo and its matching selected configuration can be evidenced separately.
- **Missing verification:** keep source as reference-only or show a clearly labelled illustrative preview, **not** an exact selection image.

## Review against existing live 0.23.0 mappings

| Page / media IDs | Evidence actually in private catalogue | Action before calling it an exact configuration photo |
|---|---|---|
| Taycan #194 · **97, 98, 99** | Porsche first-party URL matching with `oakgreenmetallic`, `frozenbluemetallic`, `shadegreenmetallic` evidence, respectively. No screenshot or commercial-rights verification | Check model body style and visual appearance with editor/browser; do not treat image URL confirmation as a licence |
| Macan #195 · **203** | First-party Macan GTS image URL with **verified Carmine Red** source group | Confirm that live option `rot` genuinely represents Carmine Red and that pictured variant is exactly selectable |
| Macan #195 · **201, 205** | Source confirms Macan GTS model, **paint unverified** (`colorConfidence: unverified`) | Do not claim exact red paint match based solely on model press-kit attribution; visually/source-verify before retaining in a red exact-rule gallery |
| Macan #195 · **202** | Macan GTS **interior** source confirmed; **exact upholstery unverified** | Verify black/red cabin specification before claiming an exact `int-schwarz-rot` interior match |
| Macan #195 · **200** | Media ID in Macan GTS catalogue, **no separate verification object** | Review manufacturer source and model/color before certifying exact match |
| 911 #193 · **212, 214** | Imported in **911 Carrera T / Carrera T Cabriolet** group; no individual `verification` objects yet. Previous QA cites model-specific Newsroom names | Recheck original variant, body, white paint and black cabin evidence; never reuse as *base Carrera* exact images |
| Editorial 911 · **283–288** | Imported in **911 Turbo 50 Years, 2024** group | Keep separate editorial photo collection; never repurpose as regular Carrera configuration |

The historical `CONFIGURATOR_IMAGE_RULES.md` table records **saved native matching rules**, not complete photographic proof. For Macan some actual source-to-paint mappings are less certain than that table previously implied. **Don't delete, swap or mass-relabel live images solely from this text**. Reinspect site-8 Gutenberg blocks and compare the actual image pixels and option values before an approved site-8 edit.

## Next authorized verification

1. Using a **site-8-scoped** TFV Network/WordPress connection, read pages 193/194/195 and image IDs 97/98/99, 200/201/202/203/205, 212/214; inspect `tfv/config-photo` match codes and native media ALT text, without modifying the site.
2. Independently compare actual images to Porsche manufacturer source names and option labels (including the German red color name and 911 body style). Classify each ID as **exact, representative or insufficient evidence**. A verified *model* is not a verified *paint*.
3. If source/paint checks remain incomplete, prefer existing **clearly marked illustrative fallback** or no-photo notice over an unsupported exact rule. Preserve saved Gutenberg blocks and revision/rollback IDs.
4. Rerun site-8 native block editability 100/100, three-configurator functional regression and mobile visual checks after any approved edits.
5. Independently confirm commercial photo permission, retain independent unofficial-project notice. Porsche press-kit public links alone aren't an automatic advertising licence.

## Automated guard

`packages/studio/tests/js/porsche-manifest-integrity.test.mjs` now checks the private image source list's **site8 scoping, unique source URLs and media IDs, import status, known Taycan paint references and current confidence distinctions for Macan, Carrera T and Turbo 50 Years**. It is a **provenance regression test**, not pixel classification. The test is in **draft PR #66** and has not yet run in Node CI or against live WordPress.
