# TFV Nexus – Birleşik Plan

Tarih: 2026-11-11 · Durum: **uygulanıyor** (Faz 1 kodu bu dalda) · Dal: `claude/serene-cannon-vigem4`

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
   ┌────────┴──────────────────────────────────────────────┐
   │ TFV Nexus (plugins/tfv-nexus) – modüller tek tek kapatılabilir │
   │  • mcp-bridge        TFV yeteneklerini profil ile Easy MCP'ye açar │
   │  • skills-bridge     TFV skill'lerini wp_get_skill ve MCP talimatlarına taşır │
   │  • editability-guard Easy MCP'nin genel araçlarını da ana şarta bağlar │
   │  • block-tree        Blok ağacı işlemleri (Block MCP kodundan) │
   └────────┬──────────────────────────────────────────────┘
   TFV Dynamic Studio (tasarım motoru, bloklar, desenler, tasarım sistemi, skill'ler, Network Manager)
   TFV Guarded Files (yalnız staging; dosya değişikliği onay akışı)
            │
   WordPress (tek site ve Multisite) + müşterinin düzenlediği Gutenberg içeriği
```

Kararlar:

- **Easy MCP AI çatallanmaz.** Nexus yalnızca onun herkese açık hook'larını kullanır
  (`easy_mcp_ai_skills_directory`, `easy_mcp_ai_requires_approval`, `easy_mcp_ai_after_tool_call`,
  `easy_mcp_ai_enabled_abilities` seçeneği). Böylece mevcut bağlantılar bozulmaz ve Easy MCP güncellemeleri alınmaya devam eder.
- **Studio ile çakışma yok.** Nexus, Studio'nun sınıflarını ve yeteneklerini çağırır; aynı işi ikinci kez yazmaz
  (denetim = `TFV\Studio\Editability`, skill seçimi = `tfv-studio/select-skills`).
- **Her modül kapatılabilir** (TFV Nexus ekranı; `tfv_nexus_modules` seçeneği). Bağımlılığı eksik modül kendini kapatır ve nedenini gösterir.
- **Dış kod** yalnızca lisans ve güvenlik denetiminden geçerse, atıfı korunarak alınır.
- **Canlı siteye kurulum, PR açma ve merge yoktur**; bunlar ayrı ve açık talimat ister.

## 3. Fazlar

### Faz 0 – Envanter ve araştırma (tamam)
İki repo, Easy MCP AI 2.4.1 kaynağı ve dış projeler incelendi; sonuçlar `INTEGRATIONS.md` içinde.

### Faz 1 – Nexus çekirdeği ve Easy MCP köprüsü (bu dalda kodlandı)
| İş | Modül | Durum |
|---|---|---|
| Eklenti iskeleti, modül anahtarları, yönetim ekranı | çekirdek | kodlandı |
| TFV yeteneklerini profil ile açma (`read` / `build` / `full`), yalnız Nexus'un eklediklerini geri alma | mcp-bridge | kodlandı |
| TFV skill'leri + yönlendirici `tfv-nexus` skill'i Easy MCP skill kataloğunda | skills-bridge | kodlandı |
| Genel araç çağrılarında düzenlenebilirliği bozan içerik için insan onayı; her yazmadan sonra denetim kaydı | editability-guard | kodlandı |
| `edit-block-tree`: 9 yapısal işlem, kuru çalıştırma, revizyon eşleşmesi | block-tree | kodlandı (Block MCP'den) |
| `get-status`, `lint-content`, `get-guard-report` yetenekleri | çekirdek | kodlandı |
| Gerçek WordPress üzerinde test (tek site + Multisite) | tests | sonuçlar `docs/testing/` altında |

### Faz 2 – Blok düzenlemede derinlik (sıradaki)
- Block MCP'den: tek revizyonda toplu güncelleme (`update_blocks`), kalıcı blok referansları, desen ekleme/oluşturma, kullanım analizi.
- Şablon ve şablon parçaları için aynı ağaç işlemleri (header, footer, arşiv, tekil, 404, arama).
- WordPress 7.x özellikleri: yerleşik cihaz görünürlüğü, pattern overrides ve `contentOnly` ile **müşteri modu**
  (düzen kilitli, içerik serbest; müşteri isterse kilidi açar), Breadcrumbs / Icon / Tabs çekirdek blokları.
- Denetime yeni kurallar: blok başına özel CSS alanı, kilitli ama gerekçesiz bloklar.

### Faz 3 – Tek paket
- Studio'nun etkin kodu `plugins/tfv-nexus/modules/studio/` altına taşınır (bugünkü `sources/` anlık görüntüsünden `git mv`);
  blok adları, seçenek adları ve içerik aynı kalır, veri taşıma gerekmez.
- Ayrı Studio eklentisi etkinken Nexus kendi kopyasını yüklemez (çifte yükleme yok); sahibi ayrı eklentiyi kapatınca Nexus devralır.
- Tek `tfv-nexus.zip` üreten derleme; Guarded Files isteğe bağlı modül olarak pakete girer (varsayılan kapalı).
- Resmi **WordPress MCP Adapter** ile ikinci taşıma yolu doğrulanır (yetenekler zaten `meta.mcp.public` ile işaretli).

### Faz 4 – Site fabrikası
- Tek akış: brif → sanat yönetimi → blueprint → Multisite'ta yeni site → sayfalar → denetim → teslim raporu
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
