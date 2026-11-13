# Nexus Design Forge — Aşama 1: Design Capability Registry

**Durum:** Kodlandı; WordPress entegrasyon ve uçtan uca testleri henüz çalıştırılmadı. Canlıya kurulu değil.

## Neden önce bu?

AI özel tasarım için kod üretmeden önce hangi Gutenberg ve TFV araçlarının gerçekte kayıtlı olduğunu bilmelidir. Mevcut `list-blocks` TFV blok şemasını gösterir; bu yeni kayıt **core + TFV** bloklarının görsel desteklerini tek, sürümlü ve salt-okunur bir yanıt olarak sunar. Aynı render/editör yetenekleri yeniden yazılmaz.

## API

- Ability: `tfv-studio/get-design-capabilities`
- Erişim: WordPress `edit_posts` yetkisi, Multisite'ta hedef blog bağlamında.
- MCP: mevcut Easy MCP AI / WordPress Abilities API köprüsü; ayrı MCP sunucusu yok.
- Parametreler:
  - `scope`: `tfv` (varsayılan), `core` veya `all`.
  - `block`: isteğe bağlı tam blok adı, ör. `tfv/hero`.
  - Standart `site_id`: mevcut Abilities altyapısında, Multisite için.
- Çıktı: `schema_version`, `studio_version`, `site_id`, `scope`, `block_count`, `origin_counts`, `blocks`, `tfv_extensions`, `verification`.
- Blok başına: kimlik, başlık, köken, tanımlı alanların tür/enum'ları, görsel `supports`, parent/allowed inner blocks, dinamik render callback bilgisi.
- Tasarım özellikleri: mevcut TFV token adları, responsive device adları, animation preset adları ve animasyon özelliğinin etkinliği.

## Güvenlik ve doğruluk sınırları

- **Salt okuma.** Kullanıcı içeriğini, CSS/PHP dosyasını veya sayfayı değiştirmez.
- Kayıtlı olmayan veya istenen scope dışında kalan blok hata döner; var olmayan özelliği uydurmaz.
- Bir attribute veya block support kaydı **editör UI'sinin çalıştığını kanıtlamaz**. Tasarımın görsel sadakati, mobil davranışı ve geri alma **henüz test edilmemiştir**. `verification` alanı bunu açıkça belirtir.
- Yalnızca WordPress'e kayıtlı `core/` ve `tfv/` blokları listelenir; üçüncü taraf blokları (Kadence gibi) henüz ayrı bir sözleşmeyle ele alınmaz.
- PHP/JS dinamik kod üretimi veya canlıya yazma bu aşamada yoktur.

## Test hazırlığı

`packages/studio/tests/php/test-design-capabilities.php` WordPress test koşucusuna otomatik dahil edilir. Kapsam: şema sürümü, core/TFV scope izolasyonu, eksik blok ve geçersiz scope, animasyon/responsive kayıtlarını yeniden kullanma, MCP ability'nin read-only ve yetki kontrolü.

**Çalıştırılacak kontroller (disposable WordPress staging ortamında):**

```bash
cd packages/studio
WP_ROOT=/path/to/wordpress php tests/php/run.php design-capabilities
WP_ROOT=/path/to/wordpress php tests/php/run.php
WP_ROOT=/path/to/wordpress php tests/php/run.php platform
node tests/mcp/platform.mjs
vendor/bin/phpcs
```

Ek olarak tam editör testi (`tests/e2e/tree-markup.php`, `tests/e2e/tree-editor.mjs`) ve Multisite tekrar koşusu gerekir. Testlerin çalıştırıldığına dair kanıt olmadan merge/deploy yapılmamalı.

## Sıradaki adım, yalnızca kullanıcı «devam» dediğinde

**Aşama 2: Design Interpreter / gap report.** Referans tasarım gereksinimlerini (layout, animasyon, etkileşim, kırılımlar) bu kayıtla karşılaştırır. Çıktı: `native`, `adaptive_candidate`, `requires_custom_component` ayrımı; her eksik için neden, Gutenberg editability ihtiyacı ve insan/AI onay kapısı. İlk sürüm yalnızca plan üretir, kod çalıştırmaz.
