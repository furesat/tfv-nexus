# TFV Nexus – Entegrasyon kaydı

Her dış proje için: ne bulundu, ne denetlendi, ne alındı, nerede duruyor. Plan: [`NEXUS-PLAN.md`](NEXUS-PLAN.md).
Lisans atıfları: [`../packages/studio/THIRD-PARTY-NOTICES.md`](../packages/studio/THIRD-PARTY-NOTICES.md).

Denetim ölçütleri: lisans GPL-2.0-or-later ile uyumlu mu · tehlikeli çağrı taraması (`eval`, kabuk, uzak istek, dosya yazma, ham SQL) ·
bağımlılıklar erişilebilir mi · son commit tarihi · WordPress 6.9+/7.x ve Multisite uyumu · TFV'de aynı işi yapan modül var mı.

## Özet

| Proje | Sürüm / commit | Lisans | Karar | Durum |
|---|---|---|---|---|
| Easy MCP AI | 2.4.1 (wordpress.org) | GPL-2.0-or-later | MCP katmanı olarak **değiştirilmeden** kullanılır; herkese açık hook'larla bağlanılır | entegre, testli |
| TFV Dynamic Studio | 0.11.0 | GPL-2.0-or-later | Tek eklenti: tasarım motoru ve platform modülleri | entegre, testli |
| GravityKit **Block MCP** (WordPress eklentisi) | `174acf0`, 2026-11-08 | GPL-2.0-or-later (eklenti), MIT (TS sunucusu) | Blok ağacı motoru ve güvenlik denetimi **kod olarak alındı** | entegre, testli |
| WordPress **MCP Adapter** | `40d60aa`, 2026-11-11 | GPL-2.0-or-later | Kod alınmadı; yetenekler onunla uyumlu işaretlenir (`meta.mcp.public`) | **doğrulandı 2026-11-14**: 61/61 Studio yeteneği görünüyor ve çalışıyor |
| WordPress **AI** eklentisi | `2b5d34f`, 2026-11-11 | GPL-2.0-or-later | Kapsayıcı etiketi fikri `name-sections` olarak uygulandı (kod alınmadı); alt metin üretimi sırada | kısmen, Faz 4 adayı |
| EMCP Tools (`msrbuilds/elementor-mcp`) | `1b67877`, 2026-11-09 | GPL-2.0 (ücretsiz çekirdek) | Alınmadı (aşağıda) | reddedildi |
| InstaWP `mcp-wp` | `bd8073a`, 2026-09-10 | GPL-3.0-or-later | Alınmadı (aşağıda) | reddedildi |
| Automattic `wordpress-mcp` | arşivlendi | – | Alınmadı: yerini MCP Adapter aldı | reddedildi |
| WP Navigator MCP | – | – | İncelenemedi: depo herkese açık klonlanamadı | açık |

## TFV Dynamic Studio – tek eklenti (0.11.0)

- Kaynak: bu repoda `packages/studio/`. Ayrı `furesat/tfv-dynamic-studio` reposu eski, bağımsız sürümü tutar ve buradan değiştirilmez.
- 0.6.0'da Studio, Nexus ZIP'inin içinde paketli modül olarak taşınıyordu. 0.11.0'da tersine çevrildi: Nexus'un modülleri Studio'nun içine alındı (`includes/mcp`, `includes/guard`, `includes/tree`, `class-platform.php`, `class-modules.php`). Ayrı eklenti, paket yükleyicisi ve `TFV_STUDIO_HOST_PLUGIN` geçişi artık kullanılmıyor.
- Blok adları, seçenek adları ve Studio'nun mevcut yetenek adları aynıdır; içerik ve ayarlar için taşıma gerekmez. Nexus döneminin yetenekleri `tfv-nexus/*` yerine `tfv-studio/*` adını aldı (Nexus hiçbir canlı siteye kurulmadığı için taşınacak ayar yok).

## Easy MCP AI 2.4.1 – tek MCP bağlantısı

- Kaynak: `sources/tfv-dynamic-studio/research/easy-mcp-ai/upstream/` (resmi ZIP, SHA-256 `research/easy-mcp-ai/UPSTREAM-PROVENANCE.json` içinde).
- Çatallanmadı, dosyası değiştirilmedi. Kullanılan bağlantı noktaları:

| Hook / seçenek | Nexus modülü | Ne için |
|---|---|---|
| `easy_mcp_ai_enabled_abilities` seçeneği | mcp-bridge | TFV yeteneklerini profil ile açmak; yalnız Nexus'un eklediği geri alınır |
| `easy_mcp_ai_skills_directory` filtresi | skills-bridge | TFV skill'lerini sunucu talimatlarına ve `wp_get_skill`'e taşımak |
| `easy_mcp_ai_requires_approval` filtresi | editability-guard | Düzenlenebilirliği bozan yazmayı insan onayına düşürmek |
| `easy_mcp_ai_before_tool_call` eylemi | editability-guard | Onaysız kalan böyle bir çağrıyı çalışmadan reddetmek |
| `easy_mcp_ai_after_tool_call` eylemi | editability-guard | Her başarılı yazmadan sonra denetim puanını kaydetmek |

- Bulgular:
  - Yerel skill klasörü verildiğinde Easy MCP kendi paketli skill'lerini sunmaz. Köprü, onun imzalı paketindeki skill'leri de aynaya kopyalar; hiçbir skill kaybolmaz.
  - Easy MCP skill klasör adının frontmatter `name` ile aynı olmasını ister; Studio klasörleri (`creative-art-director`) ile adları (`tfv-creative-art-director`) farklıdır. Ayna, klasörleri ada göre kurar; Studio dosyalarına dokunulmaz.
  - Easy MCP'de onaylar varsayılan olarak **kapalıdır**; kapalıyken onay filtresi hiç çağrılmaz. Bu yüzden koruma ikinci bir katmanla (çağrı öncesi reddetme) çalışır. Her iki yol canlı MCP üzerinden doğrulandı.

## GravityKit Block MCP – alınan kod

- Depo: https://github.com/GravityKit/block-mcp · alt klasör `wordpress-plugin/gk-block-mcp` · commit `174acf0`.
- Denetim:
  - Lisans: eklenti başlığı ve `readme.txt` GPL-2.0-or-later (TS sunucusu MIT; ondan kod alınmadı).
  - Bağımlılık: eklentinin tamamı özel `gravitykit/foundation` paketine (SSH ile erişilen özel depo) bağlı. Bu yüzden **eklenti bütün olarak alınamaz**; yalnız Foundation'a bağlı olmayan sınıflar alındı.
  - Tehlikeli çağrı taraması: alınan iki dosyada `eval`, kabuk, uzak istek, dosya yazma, ham SQL yok. (Eklentinin alınmayan kısımlarında MySQL `GET_LOCK`, cURL ile medya indirme ve uygulama parolası üretimi var.)
  - Çakışma: içerik/medya/SEO/şablon araçları Easy MCP AI ve Studio'da zaten var → alınmadı. Yapısal ağaç işlemleri hiçbirinde yok → alındı.
- Alınanlar:

| Kaynak dosya | Nexus'taki yeri | Değişiklik |
|---|---|---|
| `includes/class-block-mutator.php` (883 satır) | `packages/studio/includes/tree/class-block-mutator.php` | ad alanı, metin alanı, bağımlı sınıf tipleri, ref öznitelik adı, hata iletilerindeki ipucu, ayrıştırmanın `Block_Store` üzerinden yapılması |
| `includes/class-block-safety.php` (135 satır) | `packages/studio/includes/tree/class-block-safety.php` | ad alanı, metin alanı |
| `Block_CRUD` / `Block_Writer` içinden küçük yöntemler (`reject_bound_write`, `sanitize_inner_html`, `apply_block_update_in_place`, `require_inner_html_for_source_bound_attrs`, `build_block_from_def`, `wrapper_inner_content`, `tree_depth`, `get_latest_revision_id`) | `packages/studio/includes/tree/class-block-store.php` | Foundation'sız, düz WordPress üzerinde; "Ported" diye işaretli |

- TFV'ye özgü yazılanlar: `Block_Policy` (Block MCP'nin ayar ekranlı `Preferences` sınıfının yerine; Custom HTML ve Classic blokları reddeder), `Block_Store`'un kaydetme ve ayrıştırma kısmı (Studio'nun `get-page-outline` yol numaralandırmasıyla aynı).
- Block MCP'den bilerek farklı olanlar:
  - Kalıcı blok referansları (`metadata.tfvRef`) **kapalı**: müşteri içeriğine henüz bir şey yazılmaz (Faz 2, toplu güncelleme ile birlikte).
  - HTML otomatik dönüştürme (`HTML_Transformer`) alınmadı; statik blokta öznitelik değişirse "bayat işaretleme" uyarısı döner.
  - Hız sınırı Easy MCP AI'a bırakıldı (her araç çağrısını zaten sınırlar).
  - Toplu güncelleme Block MCP'nin `update_blocks_batch` yöntemiyle (yalnız öznitelik/HTML güncellemesi) değil, aynı mutator üzerinden yapılır: dokuz işlemin hepsi tek revizyonda birleştirilebilir (0.4.0).
- Alınan kodda bulunan ve düzeltilen hata: `wrap-in-group`, çekirdek bloklar için `wp-block-core-group` sınıfı yazıyordu; blok düzenleyici bunu geçersiz sayıyor. `wp-block-group` olarak düzeltildi (tarayıcı testi yakaladı).
- 0.5.0: `Block_Writer::insert_pattern()` mantığı `Page_Tools::insert_pattern()` içine alındı (kayıtlı desen veya senkron desen kimliği, senkron için `core/block` referansı). Farklar: desenin içindeki bloklar blok politikasından geçer (Custom HTML/Classic içeren desen reddedilir), kayıt tek revizyon ve `if_match` ile yapılır.
- Sıradaki adaylar: ref'ler, `create_pattern`, `Block_Inventory` (kullanım analizi).

## WordPress MCP Adapter

- Depo: https://github.com/WordPress/mcp-adapter · GPL-2.0-or-later · etkin geliştiriliyor.
- Yalnızca taşıma katmanıdır (discover / get-info / execute). Easy MCP AI aynı işi OAuth, onay, denetim kaydı ve 240+ araçla yapıyor; ikinci bir MCP bağlantısı istenmiyor → **kod alınmadı**.
- Uyum: Nexus ve Studio yetenekleri `meta.mcp.public = true` ile kayıtlıdır; Adapter kurulursa aynı yetenekler oradan da görünür.
- **Doğrulama (2026-11-14, Studio 0.13.1, WordPress 7.1.4, Adapter `40d60aa`):** yerel tek sitede Adapter etkin, gerçek HTTP üzerinden MCP (Streamable HTTP, protokol `2025-06-18`, uygulama parolasıyla Basic Auth):
  `initialize` tamam · `tools/list` → `mcp-adapter-discover-abilities`, `-get-ability-info`, `-execute-ability` ·
  keşif 64 yetenek, **61/61 `tfv-studio/*`** (ağ yetenekleri yalnız Multisite'ta) ·
  `execute-ability` ile `tfv-studio/get-status`, `tfv-studio/list-patterns`, `tfv-studio/lint-content` doğru sonuç verdi (lint, Custom HTML'i `custom_html` olarak buldu).
  Sonuç: Easy MCP AI yanında ikinci, resmî bir taşıma yolu olarak kullanılabilir; Nexus tarafında kod değişikliği gerekmez.
- Kurulum notu: Adapter'ın kaynak kodu Composer bağımlılıklarıyla gelir (`composer install --no-dev`, Jetpack autoloader eklentisine izin); hazır ZIP'te bunlar vardır.

## WordPress AI eklentisi

- Depo: https://github.com/WordPress/ai · GPL-2.0-or-later.
- İşe yarayan parçalar: görsel alt metni üretimi (teslim kuralımız: her görselde sayfa dilinde alt metin), kapsayıcı bloklara List View etiketi üretimi (müşteri düzenleyicide bölümleri adıyla görür), WebMCP (ajanın düzenleyicide görünür çalışması).
- 0.5.0: kapsayıcı etiketi fikri `name-sections` olarak uygulandı; kod alınmadı, ad bölümün kendi başlığından türetilir (AI sağlayıcısı gerekmez).
- Bunlar WordPress AI Client ve yapılandırılmış bir sağlayıcı anahtarı ister; MCP üzerinden çalışan ajan bu metinleri kendisi yazabildiği için ilk fazda alınmadı. Faz 4'teki "müşteri asistanı" için aday.

## Reddedilenler

- **EMCP Tools**: ücretsiz çekirdek GPL, ancak tasarım araçlarının çoğu Elementor ve diğer sayfa kurucular içindir; onların çıktısı Gutenberg'de düzenlenemez (ana şarta aykırı). Gutenberg ve tema araçları Easy MCP AI + Studio ile çakışıyor. Dosya sistemi ve veritabanı araçları güvenlik politikamızın (Guarded Files: yalnız staging, insan onayı) dışında.
- **InstaWP mcp-wp**: ayrı bir Node.js MCP sunucusu (ikinci bağlantı ve ayrı kimlik bilgisi gerekir), REST üzerinden genel CRUD; hepsi Easy MCP AI'da var. GPL-3.0-or-later lisansı GPL-2.0-or-later dağıtımımıza kod olarak karıştırılamaz.
- **Automattic wordpress-mcp**: arşivlendi, yerini MCP Adapter aldı.
- Kapalı kaynak veya lisansı doğrulanamayan ürünler (Blockish, Airo, Respira, AI Engine, Royal MCP, Novamira): kod alınmaz; yalnız fikir düzeyinde izlenir.


## Studio 0.11.1 — 2026-11-13

Added independent network-site creation and an optional network-wide TFV permission/module policy in `packages/studio/`. No third-party code or new dependency was imported. Existing Easy MCP AI public option hooks and native WordPress site creation are used. Source, integration/browser regression tests and [test evidence](testing/2026-11-13-studio-0.11.1/REPORT.md) are included. User explicitly requested GitHub merge; production deployment remains outside this change.


## 2026-11-15: Native MCP derivative

See [native architecture and release report](native-mcp/REPORT.md), [per-tool matrix](native-mcp/FEATURE-MATRIX.csv) and [migration instructions](native-mcp/INSTALL-MIGRATE.md). Baseline main 5fe9be4f (PR #68 already merged), upstream 5ec3612a / 2.4.1. Full source runtime pinned, transformed into TFV_Native_MCP; no separate plugin, SDK telemetry or automatic source sync. Source identity and GPL provenance verified; release remains a candidate pending network/HTTP/browser/provider validation.


## 2026-11-18: ACHT dining typography fidelity

Reuses already bundled Playfair Display and DM Sans OFL self-hosted fonts, adds Barlow Condensed 400–800 Latin/Latin-ext from Fontsource (OFL 1.1, full notice bundled). No new runtime dependency, server, remote font service or additional plugin. WordPress theme.json font families remain individually editable. Source-to-WordPress visual parity is not inferred from structural CI tests.
