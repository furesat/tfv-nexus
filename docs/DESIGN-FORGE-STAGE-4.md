# Nexus Design Forge — Aşama 4: Controlled Gutenberg Prototype

**Durum:** Feature branch, staging adayı. Gerçek WordPress, MCP ve browser testleri henüz çalıştırılmadı. Live siteye yazılmadı.

## Neden 2.5D?
True 3D renderer geliştirmek yerine, ilk doğrulanabilir adım olarak kontrollü ve tamamen Gutenberg-attribute tabanlı görsel derinlik bloğu seçildi. `visual.depth-scene`, `visual.3d-scene` ile **aynı şey değildir**; gap report ikisini ayırır.

## Yeni blok
- Gutenberg inserter: **TFV → Depth Scene (2.5D)**, `tfv/depth-scene`.
- Yapı: `src/blocks/depth-scene/{block.json,index.js,edit.js,render.php,style.scss,editor.scss}`.
- Alanlar: `headline` (RichText + Inspector), `poster` (WordPress Media Library image ID), `poster_alt` (Inspector text), `tilt` (0–100 slider), `motion_enabled` (toggle).
- Attribute adları `Design_Contract::depth_scene_example()` ile birebir eşleşir; `get-component-contract-schema` bu örneği AI'ya gösterir.
- Pluginin mevcut `Blocks::register()` mekanizmasını kullanır. Ek plugin, MCP sunucusu veya ayrı JS runtime yoktur.
- Server-side renderer yalnız attachment ID ile medya okur; heading/ALT ve CSS sayısal değerler güvenli şekilde sınırlandırılır.
- Hover 2.5D efekt yalnız kullanıcı motion'u açtığında, hover destekli masaüstünde ve reduced-motion kapalıysa çalışır. Mobilde ve `prefers-reduced-motion: reduce` kullanıcılarında statiktir.

## AI için davranış
- `get-design-capabilities` ile blok kayıtlı mı kontrol et.
- `analyze-design-needs` içinde `visual.depth-scene` yalnız blok gerçekte kayıtlıysa **native** sonucunu döner; `visual.3d-scene` hâlâ custom component.
- `get-component-contract-schema` ve `plan-adaptive-component` ile kontrol alanlarını yorumla, sonra mevcut `insert-section`/`edit-block-tree`/WordPress editor iş akışlarına uy.
- Yeni blok kendi başına site oluşturmaz, kendi kodunu üretmez veya HTML/CSS enjeksiyonu yapmaz.

## Quality Engine
`Editability::content_findings` artık poster attachment ID ile poster ALT alanını da denetler. Görsel açıklaması boş bırakılırsa kalite denetimi `missing_alt` verir; uygun metinle bu hata giderilebilir.

## Test planı
- `tests/php/test-depth-scene.php`: Kayıtlı block metadata, editability alanları, JSON comment parse round-trip, sınırlama/escaping, gerçek WordPress media attachment ve ALT, Quality Engine entegrasyonu, design gap/contract eşleşmesi.
- `tests/e2e/depth-scene.mjs`: disposable WordPress'te gerçek editör, Inspector'dan başlık değiştirme, kaydetme, tekrar açma, responsive frontend ve reduced motion. Test taslak sayfayı `finally` içerisinde siler.
- Test yalnız `localhost`, `127.0.0.1`, `.test`, `.localhost` üzerinde çalıştırılabilir, `WP_BASE_URL` ve `WP_PASS` zorunlu.

### Release öncesi çalıştırılacaklar
```bash
cd packages/studio
npm ci && npm run build
npm run lint:js && npm run lint:css && npm run lint:php
WP_ROOT=/path/to/disposable-wp php tests/php/run.php depth-scene
WP_ROOT=/path/to/disposable-wp php tests/php/run.php
WP_BASE_URL=http://localhost:8881 WP_USER=admin WP_PASS=... node tests/e2e/depth-scene.mjs
vendor/bin/phpcs
```
Tek-site ve Multisite ortamlarında tekrar et. Chrome, editör blok round-trip, telefon genişliği ve gerçek kullanıcı erişimini doğrula. Bunlar çalıştırılana kadar **tamamlandı/100 puan** deme; yalnızca kod hazır.

## Aşama 5, kullanıcı 'devam' dediğinde
Quality Engine ile gerçek müşteri düzenleme senaryolarını standardize et, bileşenin görsel kalite/erişilebilirlik ve editability raporlarını site bazında sakla. Gerektiğinde medya ve responsive araçlarının bağlarını güçlendir. Bu arada yeni jenerik kod çalıştırma motoru ekleme.