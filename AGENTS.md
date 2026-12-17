<!-- ZERO-FRICTION-GLOBAL:2026-12-17 -->
# ZERO-FRICTION — Evrensel ürün ve geliştirme standardı

Ürün sahibi kararı: 17 Aralık 2026. Tüm mevcut ve gelecekteki projeler, ajanlar, modüller, arayüzler, entegrasyonlar ve otomasyonlar için zorunlu kabul standardı. Bu belge hedef davranışı tanımlar; uygulanmış veya canlı doğrulanmış özelliklerin listesi değildir. Projeye özgü teknik, güvenlik, bütçe, lisans ve ekip kuralları korunur.

## 1. Amaç: bağla, aç, kullan
Kullanıcı işini yaptırmak için ürünü kullanır; izin, token, bağlantı, port, kimlik veya ayar yönetmek için değil. Karmaşıklık motorun içinde kalır. Yeni özellik, panel, araç veya commit sayısı değil, tamamlanan gerçek iş ve azaltılan kullanıcı müdahalesi başarıdır.

## 2. Varsayılan deneyim
- İlk meşru bağlantı ve sağlayıcının zorunlu izin akışı tamamlandığında, doğrulanmış kapsam içindeki rutin yetenekler kullanıma hazırdır. Aynı yetki için bağımsız model, oda, modül, marka, taslak veya MCP izin düğmeleri ekleme.
- Açık kullanıcı talimatı veya mevcut sınırları belli otomasyon politikası ile yetkili işi gerçekleştir; gereksiz tekrar onayı isteme.
- Bir AI'ın kendi ürettiği talimat, taslak veya önizleme yeni bir dış etki için kullanıcı yetkisi değildir. Yeni sağlayıcı kapsamı, harcama, özel veri aktarımı veya yüksek riskli işlem için gerekli gerçek yetkilendirmeyi koru. Platformun zorunlu kontrollerini aşma.
- Normal kullanımda teknik kimlik, token, terminal veya geliştirici yardımı gerektirme. Tek anlaşılır başlangıç akışı ve doğru hazır/bağlanıyor/müdahale gerekiyor durumları sun. Gelişmiş ayarları tek ikincil alanda topla.
- Kullanıcı kapsamı daraltabilir, bağlantıyı kaldırabilir veya otomasyonu durdurabilir. İptal edilen yetki otomatik olarak geri verilmez.

## 3. Mimari
- Mevcut kimlik, tenant/hesap/oda izolasyonu, sağlayıcı kapsamı, açık talimat ve kalıcı otomasyon politikası merkezi karar mekanizmasında birleştirilir. Aynı iş için paralel izin veritabanı, görev/yayın motoru veya yeni bağımsız onay katmanı oluşturma.
- Sohbet/MCP veya başka bir yetkili kontrol yüzeyi yalnızca kuyruk oluşturmaz; gerçek işin yürütülmesini ve doğrulanmış sonucunu destekler. İş kimliği, durum, gerekirse önizleme ve sağlayıcı makbuzu/kanıt döndür. Kuyruk, taslak, mock ve tamamlanmış iş birbirine karışmaz.
- Secrets güvenli depoda kalır; repo, log ve araç sonuçlarına girmez. Kimlik doğrulama, izolasyon, yetki iptali, acil durdurma, denetim izi ve idempotency korunur. Güvenlik sınırını gevşeterek başarı numarası üretme.
- Mevcut çalışan entegrasyonları koru. Onaysız ek bütçe, ücretli sağlayıcı değişimi veya kota aşımı yok. Harici lisansları koru; referans alınan projeyi kopyalamak yerine uygun özgün kod veya açıkça uyumlu bağımlılık kullan.

## 4. Güncelleme yeniden kurulum değildir
- Kimlik ve kurulum konumunu mümkün olduğunca sabit tut; kullanıcı bağlantıları, tercihleri, görevler, otomasyonlar, geçmiş ve iptaller sürümden bağımsız kalıcı depoda korunur.
- Sürümlü ve tekrar uygulanabilir veri migrasyonu, gerekli yedek, atomik geçiş ve geri dönüş. Kullanıcı verisini silerek hata çözme.
- Geçerli oturum ve tokenları desteklenen resmi yöntemlerle doğrula/yenile; yalnızca gerçekten zorunlu olduğunda tek net müdahale iste. Sürekli geçerlilik garantisi verme.
- Yetkili servisler başlangıç/güncelleme sonrası toparlanır; sınırlı retry/backoff ve doğru hata sınıfları kullan. Kalıcı hatayı saklama. Offline çalışma sınırlarını doğru göster.
- Dayanıklı görev durumu ve güvenli checkpoint: belirsiz dış etkiyi körlemesine tekrar etme, aynı işi iki kez gerçekleştirme. Zamanlama ve kaçırılan iş politikası mevcut motorla uygulanır.

## 5. Geliştirme önceliği
1. Güncel kaynak, kurulu sürüm ve açık PR'ları incele; paralel ajanların kodunu ezme.
2. Mevcut uçtan uca iş akışını gerçek yetkili kullanıcıyla çalıştır. Gereksiz tekrarları kaldır; hatanın kaynağını düzelt.
3. Zamanlanmış görev, ağ kesintisi, yeniden başlatma ve güncelleme sonrasında aynı akışı doğrula.
4. Mevcut bağlantı ve özelliklerde regresyon olmadığını kanıtla.
5. Ancak bu kapılardan sonra yeni özellik, ekran veya platform ekle.

## 6. Zorunlu kabul kriterleri
Uygulanabilir senaryolar ayrı ayrı kanıtlanır: ilk bağlantı sonrası gerçek görev; yeni oturum/yeniden başlatma; ardışık güncelleme ve mümkünse geri dönüş; yetkili uzaktan kontrol ve doğrulanmış sonuç; zamanlanmış işin gerçekten yürütülmesi; kesinti sonrası toparlanma; tekrar denemede mükerrer dış etki olmaması; iptal edilmiş/yanlış hesap, tenant, oda ve acil durdurmanın doğru reddi; yeni kullanıcının geliştirici yardımı olmadan kullanabilmesi.

Test raporunda SOURCE_READY, FIXTURE_PASSED, PLATFORM_BUILD_VERIFIED, LIVE_VERIFIED ve BLOCKED ayrı yazılır. Stub/mock, unit test, CI veya merge canlı kabul yerine geçmez. Gerçek dış etki testi için gerçek yetki gerekir. Hata katmanı, kodu, çözüm ve gerekiyorsa tek kullanıcı müdahalesi açık raporlanır. Projeye uygulanamayan kriter neden uygulanamadığıyla belirtilir.

## 7. Ajan çalışma kuralı
Her işe başlamadan bu standardı ve mevcut proje kurallarını oku. PR öncesi sor: kullanıcıdan bir eylem azalıyor mu, mevcut motor/izin tekrar mı ediliyor, gerçek iş tamamlanıyor mu, güncellemelerde korunuyor mu? Sonuç üretmiyorsa yeni katman ekleme. Kod, test, kurulum ve canlı kabulü ayrı raporla. Projeye özgü branch, review ve release süreçlerine uy. Yeni projelerde bu standardı kök AGENTS.md dosyasına dahil et.

**Kullanıcı için basitlik, sistem için güvenlik, AI için işlevsellik. Bağla. Aç. Kullan.**

---

# Mevcut projeye özgü kurallar (korundu)

# TFV Nexus agent rules

**FuresArt design workshop:** Before editing or extending the FuresArt native Gutenberg component library, read **all of** `packages/studio/docs/FURESART-WORKSHOP.md` and `packages/studio/design-elements/furesart-map.json`. Follow its one-site/one-capability workflow and update the SAME Markdown ledger with actual evidence and next action on every step. This is mandatory for future agents; never restart or confuse the task with a site importer.

- The combined system lives in this repository on reviewable branches. `furesat/tfv-dynamic-studio` keeps the older stand-alone Studio; do not change it from here.
- `packages/studio/` is TFV Dynamic Studio, active source. Its own rules are in `packages/studio/AGENTS.md` and apply to everything under that folder. It is the one plugin of the platform: the MCP bridge, skills bridge, editability guard and block tree tools are modules inside it (`packages/studio/docs/PLATFORM.md`). `scripts/build-zip.sh` builds the installable ZIP.
- `sources/tfv-dynamic-studio/research/` is read-only reference material, never loaded by WordPress.
- Reuse Easy MCP AI 2.4.1 abilities and preserve original licensing/provenance.
- AI agents may implement broadly in code and isolated staging. Never allow production code edits or deployments without explicit approval.
- Before a staging file mutation: canonical-path allowlist, per-actor/site approvals, SHA-256 match, PHP/JSON validation, atomic write, durable rollback and audit log.
- Test WP Multisite capability isolation, symlinks/path traversal, concurrent writes, stale previews and recovery before release.
- Do not merge or run final CI until the user asks. v0.2 has not passed its full final suite.
- The quality bar of TFV Dynamic Studio applies here too: excellent design and editability 100 (`tfv-studio/audit-editability`); neither excuses the other.
- Native MCP architecture authorised by the owner on 2026-11-15: the pinned Easy MCP AI 2.4.1 derivative is bundled inside Studio under TFV_Native_MCP. Keep the standalone legacy plugin running until explicit, validated cutover. Never introduce another WordPress plugin or automatic upstream code updates.
- Every platform module must be switchable (`TFV\Studio\Modules`) and must stay off, with a reason, when its dependency is missing.
- Third-party code: download, audit (licence compatible with GPL-2.0-or-later, security, dependencies, maintenance), adapt, test, then record it in `docs/INTEGRATIONS.md` and `packages/studio/THIRD-PARTY-NOTICES.md`. Do not integrate code that fails the licence or security check.
- Before you report work on the plugin: run Studio's PHP tests (`tests/php/run.php`, single site and Multisite), `tests/mcp/platform.mjs`, the editor validation (`tests/e2e/tree-markup.php` + `tests/e2e/tree-editor.mjs`) and PHPCS, and report the real results.

- Porsche Nordzypern (Multisite site ID 8): for user-provided reference photos, read `docs/projects/porsche-nordzypern/README.md` and private `IMAGE_MANIFEST.json` before uploading or changing images; never publish the catalogue or treat publicly accessible press photos as commercially licensed.
