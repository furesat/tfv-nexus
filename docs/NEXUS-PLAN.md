# TFV Nexus – Birleşik Plan

Tarih: 2026-11-12 · Durum: **uygulanıyor** (Studio 0.11.0: platform modülleri Studio'nun içinde; bu dalda)

Bu belge yol haritasıdır. Hangi dış projenin hangi kodu alındığı, denetim sonucu ve durumu
[`INTEGRATIONS.md`](INTEGRATIONS.md) dosyasında tutulur.

## 1. Hedef ve iki şart

TFV, ajans olarak Claude ve ChatGPT ile WordPress siteleri kurar ve günceller. Ürün iki şartı aynı anda karşılar:

1. **Ana şart – müşteri her şeyi kendisi değiştirir.** Teslimden sonra müşteri sitenin her ayrıntısını
   normal WordPress düzenleyicisinde (Gutenberg / Site Editor) görsel olarak değiştirir.
   Ölçü: `tfv-studio/audit-editability` puanı, hedef **100**.
2. **İkinci şart – özgün ve ileri tasarım.** Yapay zekâ, WordPress'in blok sistemini sonuna kadar kullanan,
   müşteriye özel, hazır şablon gibi durmayan tasarımlar üretir. Bu tasarım ana şartı bozamaz.

Tek MCP bağlantısı vardır: sitede zaten kurulu olan **Easy MCP AI**. Yeni sunucu kurulmaz.

## 2. Mimari

```text
ChatGPT / Claude / diğer MCP istemcileri
            │  (tek bağlantı: mevcut Easy MCP AI uç noktası, OAuth ve token'lar aynen kalır)
   Easy MCP AI 2.4.x  ── değiştirilmeden kullanılır, wordpress.org'dan güncellenir
            │  herkese açık hook'lar + WordPress Abilities API
   TFV Dynamic Studio (packages/studio) – tek eklenti
     • tasarım motoru: bloklar, desenler, tasarım sistemi, skill'ler, Network Manager
     • platform modülleri (tek tek kapatılabilir):
         mcp-bridge · skills-bridge · editability-guard · block-tree
   TFV Guarded Files (ayrı eklenti, yalnız staging)
            │
   WordPress (tek site ve Multisite) + müşterinin düzenlediği Gutenberg içeriği
```

Kararlar:

- **Easy MCP AI çatallanmaz.** Nexus yalnızca onun herkese açık hook'larını kullanır
  (`easy_mcp_ai_skills_directory`, `easy_mcp_ai_requires_approval`, `easy_mcp_ai_after_tool_call`,
  `easy_mcp_ai_enabled_abilities` seçeneği). Böylece mevcut bağlantılar bozulmaz ve Easy MCP güncellemeleri alınmaya devam eder.
- **Tek eklenti.** 0.6.0'a kadar platform modülleri ayrı bir eklentiydi (TFV Nexus). 0.11.0'da Studio'nun içine alındı: tek kural seti, tek güncelleme yolu, canlı sitede normal bir Studio güncellemesi. Yetenekler `tfv-studio/*` adıyla, Studio'nun kendi doğrulama, izin, denetim kaydı ve çoklu site altyapısından geçer.
- **Her modül kapatılabilir** (TFV Studio → MCP & Guard; `tfv_studio_modules` seçeneği). Bağımlılığı eksik modül kendini kapatır ve nedenini gösterir.
- **Dış kod** yalnızca lisans ve güvenlik denetiminden geçerse, atıfı korunarak alınır.
- **Canlı siteye kurulum, PR açma ve merge yoktur**; bunlar ayrı ve açık talimat ister.

## 3. Fazlar

### Faz 0 – Envanter ve araştırma (tamam)
İki repo, Easy MCP AI 2.4.1 kaynağı ve dış projeler incelendi; sonuçlar `INTEGRATIONS.md` içinde.

### Faz 1 – Nexus çekirdeği ve Easy MCP köprüsü (tamam, PR #4 ile `main`'de)
| İş | Modül | Durum |
|---|---|---|
| Eklenti iskeleti, modül anahtarları, yönetim ekranı | çekirdek | kodlandı |
| TFV yeteneklerini profil ile açma (`read` / `build` / `full`), yalnız Nexus'un eklediklerini geri alma | mcp-bridge | kodlandı |
| TFV skill'leri + yönlendirici `tfv-nexus` skill'i Easy MCP skill kataloğunda | skills-bridge | kodlandı |
| Genel araç çağrılarında düzenlenebilirliği bozan içerik için insan onayı; her yazmadan sonra denetim kaydı | editability-guard | kodlandı |
| `edit-block-tree`: 9 yapısal işlem, kuru çalıştırma, revizyon eşleşmesi | block-tree | kodlandı (Block MCP'den) |
| `get-status`, `lint-content`, `get-guard-report` yetenekleri | çekirdek | kodlandı |
| Gerçek WordPress üzerinde test (tek site + Multisite) | tests | sonuçlar `docs/testing/` altında |

### Faz 2 – Blok düzenlemede derinlik (sürüyor)
| İş | Durum |
|---|---|
| Tek revizyonda toplu işlem (`ops`, en çok 50, ya hep ya hiç) | tamam (0.4.0) |
| Tema dosyasındaki header/footer/şablonlara kimlik veren `customize-template`; aynı ağaç işlemleri şablon parçalarında | tamam (0.4.0) |
| Çıktının gerçek blok düzenleyicide doğrulanması (tarayıcı testi) | tamam (0.4.0) |
| Kalıcı blok referansları (yol yerine ref ile adresleme) | kodlandı (0.11.4), test bekliyor |
| Desen ekleme: çekirdek, tema, eklenti ve senkron desenler (`insert-pattern`) | tamam (0.5.0) |
| Bölümü desen olarak kaydetme, müşteri ekleyiciden tekrar kullanır (`save-pattern`) | kodlandı (0.11.5), test bekliyor |
| Bölümlere List View adı (`name-sections`) | tamam (0.5.0) |
| Kurulabilir ZIP derlemesi (`scripts/build-nexus-zip.sh`) | tamam (0.5.0) |
| Desen oluşturma (`save-pattern`, 0.11.5); kullanım analizi (`get-pattern-usage`, 0.12.11) | tamam |
| Deneme sitesinden çıkanlar: bölüm adlarının başlık değişince eskimesi; `apply_to_theme` için yetenek; kit görsellerinde eksik alt metnin denetimde raporlanması | tamam (0.11.2); alt metin 0.11.5, test bekliyor |
| Müşteri modu: `contentOnly` ile düzen kilitli, içerik serbest; müşteri "Edit pattern" ile açar (`set-customer-mode`) | tamam (0.11.2) |
| Denetime yeni kural: gerekçesiz kilitler | tamam (0.11.3) |
| WordPress 7.x çekirdek blokları: TFV akordeon → `core/accordion` (0.11.6, test bekliyor). TFV'de Tabs/Breadcrumbs/Icon karşılığı yok; Tabs deseni (0.11.7), Breadcrumbs ve Icon desenleri (0.12.10) | tamam |

### Faz 3 – Tek eklenti (tamam, Studio 0.11.0)
| İş | Durum |
|---|---|
| Platform modülleri Studio'nun içine alındı; ayrı Nexus eklentisi ve "paketli Studio" yükleyicisi kaldırıldı | tamam |
| Yetenekler `tfv-studio/*` altında, Studio'nun yetenek sisteminden geçiyor | tamam |
| Tek ZIP: `scripts/build-zip.sh` → `tfv-dynamic-studio.zip` | tamam |
| Deneme sitesinde Nexus paketinden birleşik Studio'ya geçiş | tamam (içerik ve tasarım aynı kaldı) |
| İki kural setinin (yazmadan önceki kontrol ve denetim) tek kaynağa bağlanması | tamam |
| Eski Studio üzerine yerinde güncelleme, Kadence Blocks etkinken (tek site ve Multisite) | tamam – ziyaretçi ve ayarlar açısından birebir aynı |
| Guarded Files'ın isteğe bağlı modül olarak Studio'ya girmesi (varsayılan kapalı) | tamam (0.13.0); kod ayrı eklentiyle birebir aynı, canlıda kapalı |
| Resmi WordPress MCP Adapter ile ikinci taşıma yolunun doğrulanması | tamam (2026-11-14): 61/61 Studio yeteneği görünüyor ve çalışıyor |
| Studio'nun tarayıcı testlerinin (e2e) tamamının çalıştırılması | sırada |

### Faz 4 – Site fabrikası
- Tek akış: brif → sanat yönetimi → blueprint → Multisite'ta yeni site → sayfalar → denetim → teslim raporu (teslim raporu `get-delivery-report` 0.14.0; akış: yeni site görevi `select-skills` ile yedi skill'i sırayla çalıştırır, son skill teslim raporuyla biter, 0.14.1)
  (puan, masaüstü/mobil ekran görüntüleri, müşteri için kısa kullanım kılavuzu).
- Daha fazla yerel etkileşimli blok (sekmeler, önce/sonra, sayaçlar, kayan şerit, görsel üstü noktalar) – Interactivity API ile, hepsi kenar çubuğundan düzenlenir.
- WordPress AI Client üzerinden müşteri için yönetim paneli asistanı (alt metin, özet, bölüm önerisi).

### Faz 5 – Yayın kapıları
Guarded Files uçtan uca testleri, MySQL/MariaDB + FPM üzerinde tekrar, geri dönüş provası, güvenlik incelemesi,
ardından sahibin ayrı onayı ile staging ve canlı kurulum.

## 4. Çalışma kuralları
- Her entegrasyon: bul → indir → denetle (lisans, güvenlik, bağımlılık, bakım) → uyarlama → test → kayıt.
- Aynı işi yapan iki modül tutulmaz; hangisinin kaldığı `INTEGRATIONS.md` içinde yazılır.
- Hiçbir görev, son denetim puanı ve test sonucu olmadan "tamam" sayılmaz.
