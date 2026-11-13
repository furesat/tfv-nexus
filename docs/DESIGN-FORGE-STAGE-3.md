# Nexus Design Forge, Aşama 3: Editable Component Contract

**Durum:** Kod ve entegrasyon test senaryoları eklendi. Gerçek PHP/WordPress/MCP/UI testleri çalıştırılmadı. PR #10 taslak, canlı site değişmedi.

## Amaç
AI'nın referans görsel için serbest HTML/CSS/JS/PHP çalıştırmasına alternatif olarak, müşterinin düzenleyebileceği alanları önceden tanımlayan ve güvenli biçimde doğrulayan, sürümlü bir plan formatı.
**Bu aşama Gutenberg bloğu oluşturmaz, hiçbir sayfayı değiştirmez.**

## MCP / WordPress Abilities akışı
1. `tfv-studio/get-design-capabilities`: Kayıtlı WordPress ve TFV bloklarının mevcut özellikleri.
2. `tfv-studio/analyze-design-needs`: Referansın gereksinimleri için native/adaptive/missing ayrımı.
3. `tfv-studio/get-component-contract-schema`: İzinli field tipleri ve 3D örneği dahil şema.
4. `tfv-studio/plan-adaptive-component`: `{"contract":{...}}` girdisini doğrulama ve dry-run plan.
5. `valid:false` ise hatayı düzelt; `valid:true` olsa bile planı ayrıca incele ve editör testinden geçir.

Multisite: `site_id`, mevcut Abilities API'nin dış girdi alanıdır, `contract` nesnesinin parçası değildir.

## Düzenlenebilir alan türleri

| Field | Önerilen UI | Kısıt |
|---|---|---|
| `text`, `richtext` | Canvas / Inspector | Ham HTML değil, düz metin |
| `image` | Media Library | Eşleşen `<key>_alt` adlı `text` alanı zorunlu |
| `link` | Inspector | Site içi path veya HTTPS varsayılanı |
| `token_color` | Site Styles / Inspector | Serbest CSS yerine izinli TFV renk token'ı |
| `range` | Inspector slider | Min / max / geçerli default |
| `toggle` | Inspector checkbox | Boolean default |
| `select` | Inspector dropdown | 2–12 benzersiz seçim |

En fazla 24 alan. Benzersiz ve güvenli alan adları, düz metin başlık/etiket, bilinmeyen anahtarlara ve runtime koduna kapalı şema.

## Plan sonuçları
- `reuse_existing`: Zaten kayıtlı blok; yeniden blok yazma.
- `compose_or_configure`: Uygun mevcut bloklardan prototip tasarla, görsel uyum doğrulanmadı.
- `reviewed_custom_block`: İlgili özellik kayıtlı değil; ancak review + test sonrası yeni düzenlenebilir blok üretilebilir.

Her çıktı: sürüm, scope ve site ID, metadata kanıtı, düzenlenebilir alan tanımları, önerilen editör kontrolleri, `approval_required=true`, `writes_performed=false`, `editability_verified=false`, `visual_fidelity_verified=false`, test kapıları.

Örnekte görüntü/ALT, metin, tilt derecesi ve hareket anahtarı olan 3D sahne **yalnız öneridir**; WordPress içinde 3D motorunun mevcut olduğu anlamına gelmez.

## Doğrulama sınırları
- WordPress içi AI modeli gerekmez; PHP yalnız contract doğrular, AI ihtiyaç analizini dışarıda yapar.
- Blok render, dosya yazımı, site yayını, kaynak kod çalıştırma veya otomatik merge yoktur.
- Media ID'nin sahipliği/MIME/ALT, gerçek müşteri editör davranışı ve güvenli render ancak sonraki aşamada doğrulanabilir.
- Kadence vb. üçüncü taraf bloklar bu ilk gap envanterinde yok.

## Test kapıları
Yeni WordPress test dosyası: `packages/studio/tests/php/test-design-contract.php`.
Geçerli örnek; bileşim; güvenli/tehlikeli link, yasak kod tipleri, duplicate alan, ALT zorunluluğu, token renk, select, range, MCP permissions ve read-only davranışı test senaryoları eklendi.

Çalıştırılması gerekenler: `WP_ROOT=... php tests/php/run.php design-contract`, tam PHP suite (single-site ve Multisite), `node tests/mcp/platform.mjs`, `vendor/bin/phpcs`, Gutenberg tarayıcı testleri, PHP 7.4/8.3/8.5 syntax.
**Çalıştırılmamış testler geçilmiş sayılmaz.** Bunlar doğrulanmadan release/merge yapılmamalı.

## Aşama 4 (ancak kullanıcı devam derse)
Controlled Gutenberg Prototype: Tek, dar kapsamlı tasarım bileşeni seç; contract alanlarını gerçek `block.json` attributes ve Inspector/canvas UI'ye bağla; staging üzerinde kaydet/düzenle/yükle/geri-al testlerini yap. Genel amaçlı kod çalıştırma motoru ekleme.
