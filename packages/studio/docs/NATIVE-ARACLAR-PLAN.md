# TFV Nexus Native araçlar ve geçiş yol haritası

**Tarih:** 4 Aralık 2026  
**Depo:** `furesat/tfv-nexus`  
**Çalışma dalı:** `feature/native-tool-control-center`  
**Amaç:** WordPress ağındaki araçları TFV Nexus içinde tek bir yerel MCP sunucusu ve merkezi yönetim altında sunmak; Easy MCP ancak eşdeğerlik ve geçiş doğrulandıktan sonra kapatılabilir duruma gelsin.

Bu yaşayan uygulama planıdır. Her adım küçük, incelenebilir bir değişiklik olarak tamamlanır; durumlar gerçek kod ve test sonuçlarına göre güncellenir. Araç adının listede bulunması, işlevin uygulanmış veya çalışır olduğu anlamına gelmez.

## 1. Doğrulanmış başlangıç durumu

- Nexus, Easy MCP AI 2.4.1 kaynaklarından uyarlanmış, ayrı ad alanına sahip yerel bir çalışma zamanı içeriyor. Paketlenen kaynak ağacında sabitlenmiş eski sürümün 424 araç PHP dosyasının tamamının aynı yollarla bulunduğu otomatik dosya kontrolüyle doğrulandı. Bu kontrol işlev, güvenlik veya 424 ayrı araç bulunduğu anlamına gelmez.
- Yerel dalda ağ yönetiminden araç ekranına bağlantı, ağ sahibinin oturumuyla sınırlı yönetim API'si, merkezi kapatma ve onay uygulaması, alt site onay sayfası ve kayıt envanteri eklendi. Easy MCP'de açıkça kapatılmış araçları Nexus'ta kapalı tutan isteğe bağlı aktarım eklendi; erişim veya kimlik bilgisi kopyalamaz.
- İzole WordPress 6.9.8 / PHP 8.5 / SQLite Multisite üzerinde Easy MCP etkin değilken son tamamlanan kayıt testinde 108 kontrol, gerçek HTTP üzerinden MCP platform testinde 30 kontrol geçti. Editör testinde 31 örnek ve 215 blok geçerliydi. SQLite, tam Studio testlerinde MySQL'e özgü bir sorguyu çalıştıramadı; MySQL tek site ve Multisite testleri gereklidir.
- `performance_analyze_autoload`, `security_audit_permissions` ve `project_validate_manifest` için yerel kod ve ilk testler ayrı dalda kaydedildi. `seo_serp_preview` için yerel kod ve ilk test yazıldı; tümü MySQL ve sürüm kabul testleri tamamlanana kadar kısmi sayılır. Autoload aracı yalnızca toplam sayı ve kayıtlı baytları; izin aracı rol seviyesindeki seçili doğrudan yetkileri bildirir.
- Canlıda gözlenen Nexus sürümü `2.4.1-tfv.1`, Studio `0.24.0-rc11`; Easy MCP etkin ve geçiş durumu paralel doğrulamadır. Yerel daldaki değişikliklerin canlıya kurulduğu doğrulanmamıştır.
- İlk yapıştırılan görünüm 309 toplam araç gösteriyordu ancak 170 ad içeriyordu. İkinci görünüm TFV Lab'de 306 toplam gösteriyor, 202 ad içeriyor. Birlikte 298 farklı ad görülebiliyor; farklı ekran ve zamanlara ait oldukları için tek bir kesin envanter sayılamazlar. Kapalı gruplar açılarak veya kaynak ayarlardan salt okunur dışa aktarımla eksiksiz liste alınmalıdır.
- Eşleşme ölçümleri ad bazındadır: bağlı Nexus bağlantısında Easy MCP bağlantısının o anda gösterdiği 133 aracın adı görünüyordu. Bu sayı bütün araçları, uygulama eşdeğerliğini, diğer bağlantı izinlerini veya tüm siteleri kanıtlamaz.

### rc14 sonrası Batch 01

Canlı rc14 ağ kurulumu doğrulandı; erişilebilir 19 sitenin araç politikası eşitlendi, 3 site erişim dışında ve 6 harici sağlayıcı bağlı değil. Yeni parti dört yerel araç ekler: veritabanı çekirdek tablo metaverisi, etkin eklenti envanteri (zamanlama ölçümü değil), önbellek yapılandırması (davranış testi değil) ve yayımlanmış sayfa SEO örneklemi (gerçek tarama değil). Hepsi settings/read kapsamında, ağ/site yetkileri korunarak çalışır; üçüncü taraf kodu, ücretli servis veya yeni eklenti yoktur. Bu parti CI tamamlanmadan canlı sayılmaz.

### Yerel 100 araçlık analiz paketi (doğrulama bekliyor)

100 adayın sınırlı, bağımsız, salt okunur algoritmaları ve Native MCP adaptörü hazırlandı. Her işlev kendi girdi ve sonuç sözleşmesine sahiptir. Araçlar sadece çağrıda sağlanan veriler üzerinde çalışır; gerçek site taraması, tarayıcı çalıştırma, veri aktarımı/yazma veya dış servis iddiası yoktur. Tema/Schema.org kontrolleri sınırlı şekil kontrolüdür; gerçek uyumluluk denetimi değildir. Plan durumları [~] olarak işaretlendi, [x] değil. WordPress MySQL/PHP matris ve gerçek MCP yetki testleri geçmeden sürüm canlıya kurulamaz.

### Clone Engine v0.1 (doğrulama bekliyor)

Beş ek Native MCP araç sözleşmesi: `clone_capture_site`, `clone_get_report`, `clone_inspect_page`, `clone_verify_archive`, `clone_preview_gutenberg`. Ayrı özel worker, yalnızca açıkça izinli HTTP(S) kaynakları sabitlenmiş genel IP üzerinden, süre/istek/boyut sınırlarıyla yakalar; HTML/CSS/medya yerel bağlantılara dönüştürülür. Aktif betik, iframe, SVG, form gönderimi ve sunucu kodu aktarılmaz. Gutenberg önizlemesi sınırlı semantik bloklar üretir; görsel bire bir dönüşüm veya otomatik WordPress dağıtımı değildir. Worker kurulumu, gerçek canlı kaynak testi, tarayıcı karşılaştırması, medya içe aktarımı ve yedekli dağıtım ayrı kabul kapılarıdır.

## 2. Ortak kurallar ve çalışma biçimi

**Sahip kararı: yalnızca ücretsiz araçlar.** Zorunlu ücretli eklenti, Pro lisansı, abonelik, ücretli API veya ödeme duvarı olan işlevler kapsam dışıdır. Freemium projelerde sadece ücretsiz sürümde çalışan işlevler kabul edilir. Yerel açık kaynak uygulamalar tercih edilir; altyapı maliyeti ayrıca belirtilir. Ücretli özellikleri ücretsizmiş gibi gösterme; ücretsiz yol doğrulanamazsa adayı uygulama listesinden çıkar. Ücretsiz üçüncü taraf projeden kod aktarımı için GPL uyumu ayrıca şarttır.

1. Yeni bir WordPress eklentisi veya ikinci bir MCP sunucusu kurma. Araçlar mevcut Studio/Nexus modüllerine bağlanır; bağlantı ve sağlayıcı bağımlılıkları açıkça gösterilir.
2. Her araç için bir kayıt oluştur: kesin ad ve açıklama; hedef site; girdi/çıktı şeması; salt okuma/yazma/yıkıcı sınıfı; gerekli WordPress yetkisi; OAuth kapsamı; modül ve varsa eklenti/servis bağımlılığı; varsayılan durum; onay; denetim; hata ve geri alma davranışı.
3. Yeni tehlikeli veya sınırsız araçlar varsayılan kapalıdır. `Enable all`, bağlantı/rol/site/izin kontrollerini aşmaz; silme, dosya, WP-CLI, dağıtım, geri yükleme ve toplu değişiklikler ayrıca yetkilendirilir. Kullanıcıların mevcut daraltıcı ayarlarını koru.
4. Başka proje kodunu almadan önce kodun gerçek lisansını, bağımlılıklarını, bakım durumunu ve güvenliğini incele; GPL uyumluluğunu ve gerekiyorsa bildirim/lisans değişikliğini belgelemeye kadar kaynak kodu dahil etme. Kapalı veya lisansı belirsiz kodu kopyalama. İşlevi bağımsız geliştirme seçeneği ayrıca değerlendirilebilir.
5. Yazma işlemlerinde hedef site ve nesneler açık olmalı; önizleme, açık onay, revizyon/karma kontrolü, denetim kaydı, çakışma kontrolü ve doğrulanabilir geri alma ilgili işlemde uygulanmalı. İçe aktarılan arşivler ve uzaktan adresler boyut, yol, bağlantı ve içerik kontrollerinden geçmeli.
6. Her tamamlanan parti için gerçek envanter karşılaştırması, otomatik testler, izin/ret senaryoları ve uygulanan değişikliğin sınırlarını kaydet. Test edilemeyen servisleri veya araçları tamamlanmış gösterme. Canlıya kurulum ve Easy MCP kesintisi ayrı, açık üretim talimatı ve doğrulanmış geçiş gerektirir.

## 3. Öncelik ve kilometre taşları

| Sıra | Parti | Ön koşul ve tamamlanma kanıtı |
|---|---|---|
| 0 | Eksiksiz araç envanteri ve kaynak incelemesi | Tüm açık/kapalı adlar, yapılandırma, kapsam ve bağımlılıklar salt okunur alınır; Nexus'ta bire bir, eşdeğer, eksik, bağımlılık bekliyor ve erişilemiyor olarak işaretlenir. |
| 1 | Kayıt, yönetim ve Easy MCP eşdeğerliği | Ağ/genel/grup/araç kontrolleri; keşif, OAuth, onay, çoklu site ve mevcut kapalı ayar aktarımı MySQL üzerinde doğrulanır. |
| 2 | Gözlemlenebilirlik ve kurtarma temeli | Denetim, kaynak/revizyon kimliği, geri alma kayıtları; güvenli yedekleme ve geri yükleme tasarımı/testleri tamamlanır. |
| 3 | Salt okunur performans, güvenlik ve SEO | Düşük riskli analizler, sonuç sınırları ve yetki testleri; dış servisler için bağlantı durumu açıkça belirtilir. |
| 4 | Proje doğrulama ve içe aktarma | Manifest, kaynak envanteri ve zararsız önizleme; sonra format bazında kontrollü içe aktarma, devam ettirme ve dışa aktarma. |
| 5 | Gerçek tarayıcı ile görsel test | İzole tarayıcı işçisi, güvenli hedef erişimi ve kanıta dayalı test raporları; her cihaz ve test ayrı doğrulanır. |
| 6 | SEO/GEO, medya ve performans yazmaları | Önizleme, kapsam sınırı, onay, geri alma ve üçüncü taraf servis testleriyle tek tek açılır. |
| 7 | Proje dağıtımı, yedek/geri yükleme, staging | İzole ortamda saldırı ve hata testleri, yedekten dönüş provası, çakışma ve kısmi başarısızlık senaryoları geçmeden canlıya sunulmaz. |
| 8 | Easy MCP kapatma provası ve geçiş | Test sisteminde Easy MCP kapalı, tüm kritik akışlar yeni bağlantı ile doğrulanmış; canlı geri dönüş planı hazır; sonra ayrıca yetkilendirilmiş bakım penceresinde geçiş. |

## 4. Araç bazında uygulama listesi

Durum: `[ ]` planlandı, `[~]` kısmi/deneysel, `[x]` kod ve ilgili testlerle doğrulandı. Her satır ayrı iş ve ayrı kabul testidir; benzer isimleri tek işlev varsayma.

### 4.1 Project Deployment Engine

Önce güvenli manifest ve dosya envanteri, ardından geçici çalışma alanı ve önizleme; üretim dağıtımı en son. WXR, HTML ve Markdown dönüşümleri içerik kaybını raporlamalı; desteklenmeyen kod/dış bağımlılıkları gizlememeli. Kaynak hakları ve editör düzenlenebilirliği ayrıca doğrulanır.

- [ ] `project_import_zip` — sıkıştırılmış dosyada yol kaçışı, simgesel bağlantı, boyut ve dosya türü kontrolleri.
- [ ] `project_import_github` — sabit commit, güvenli kaynak erişimi, gizli veri ve lisans kontrolü.
- [ ] `project_import_website` — izinli adresler, SSRF/DNS yönlendirme kontrolleri, kapsam ve telif kontrolü.
- [ ] `project_import_html` — kaynak ayrıştırma, desteklenmeyen betik ve stil raporu.
- [ ] `project_import_markdown` — içerik, bağlantı ve medya eşleştirmesi.
- [ ] `project_import_wxr` — XML güvenliği, kimlik eşleme, taslak ve çakışma davranışı.
- [~] `project_validate_manifest` — `tfv.project-manifest.v1` şeması ve sayfa kimlikleri için yazmasız temel kontrol kodlandı; medya, içerik, bağımlılıklar ve dağıtım güvenliği henüz doğrulanmaz.
- [ ] `project_map_assets` — medya eşleştirme, haklar, alt metin ve yinelenen dosya kontrolü.
- [ ] `project_map_translations` — dil/site/nesne eşleştirmesi ve çakışma kontrolü.
- [ ] `project_convert_to_gutenberg` — yerel blok çıktısı, kayıp/fidelity raporu ve düzenlenebilirlik denetimi.
- [ ] `project_preview_full_site` — içe aktarılan taslağın tarayıcı önizlemesi; mevcut siteye dokunmaz.
- [ ] `project_deploy` — hedef, sürüm, önizleme, açık onay ve yedek/geri alma kontrolü.
- [ ] `project_resume_import` — kesintiye dayanıklı, tekrar çalıştırıldığında çift kayıt oluşturmayan adımlar.
- [ ] `project_export_zip` — kapsamlı içerik dışa aktarımı, gizli verileri dışlama ve arşiv doğrulaması.
- [ ] `project_rollback` — işlemle ilişkili yedeği doğrula, mevcut değişikliklerle çakışmada dur.

### 4.2 Visual Intelligence & Testing

Gerçek tarayıcı işlemleri bir izolasyon işçisinde çalışır. İzinli hedef ve DNS kontrolleri, süre/boyut sınırları, masaüstü ve mobil görünüm, özel veri ve oturum koruması zorunludur. Ölçüm yapılmadıysa başarı olarak raporlanmaz.

- [ ] `visual_capture_desktop` — belirlenmiş masaüstü görünümü ve ekran görüntüsü.
- [ ] `visual_capture_tablet` — belirlenmiş tablet görünümü.
- [ ] `visual_capture_mobile` — belirlenmiş mobil görünümü.
- [ ] `visual_compare_reference` — aynı görünüm ve koşullarda referans farkı; tasarım kalitesi için insan incelemesi ayrıca gerekir.
- [ ] `visual_detect_overflow` — yatay/dikey taşma, öğe ve konum kanıtı.
- [ ] `visual_detect_clipping` — görünür içeriğin kesilmesi ve yanlış pozitif sınırları.
- [ ] `visual_detect_overlapping_elements` — etkileşimi engelleyen beklenmeyen çakışma.
- [ ] `visual_regression_test` — onaylı temel görüntü, tolerans ve fark çıktısı.
- [ ] `visual_test_interactions` — kullanıcı tarafından tanımlanmış güvenli etkileşimler.
- [ ] `visual_test_navigation` — menü ve bağlantı akışları, yetkili hedef sınırı.
- [ ] `visual_test_forms` — yalnızca test verisi ve açıkça izinli test hedefi; gerçek gönderim varsayılmaz.
- [ ] `visual_audit_accessibility` — otomatik kurallar ve etkilenen öğeler; tam WCAG uyumu iddia edilmez.
- [ ] `visual_audit_contrast` — ölçülebilir gerçek renkler, arka plan ve belirsiz durumlar.
- [ ] `visual_verify_editor_roundtrip` — taslakta editör değiştir/kaydet/yeniden aç/doğrula.
- [ ] `visual_generate_repair_plan` — somut bulgulara dayalı öneriler; otomatik canlı değişiklik yok.

### 4.3 SEO & GEO Engine

Analizler önce salt okunur gelir. Harici Google, Analytics, anahtar kelime ve dizin servisleri için kendi kimlik bilgileri ve kota/izinleri ayrıca gerekir. SEO sonuçları arama motoru sıralaması garantisi vermez.

- [~] `seo_audit_site` — kapsam, tarama sınırı, teknik ve içerik bulguları. (Batch 01: yerel, sınırlı salt okunur kod ve test eklendi; CI bekleniyor.)
- [ ] `seo_bulk_update` — alan bazlı önizleme, parça parça işlem, yetki ve geri alma.
- [ ] `seo_manage_schema` — desteklenen şema türleri, doğrulama ve çıktı kontrolü.
- [~] `seo_serp_preview` — başlık ve açıklama karakter sayıları için yazmasız ilk sürüm kodlandı; arama motorunun gerçek sunumu farklı olabilir.
- [ ] `seo_find_broken_links` — bağlantı kapsamı, zaman aşımı, yönlendirme ve SSRF koruması.
- [ ] `seo_find_orphan_pages` — taranan kapsamı ve eksik veri sınırlarını bildir.
- [ ] `seo_internal_link_suggestions` — öneri ve kanıt; kendiliğinden yayımlama yok.
- [ ] `seo_audit_sitemap` — sitemap erişimi, URL'ler ve geçerlilik.
- [ ] `seo_manage_robots` — önizleme, doğrulama, onay ve geri alma.
- [ ] `seo_manage_llms_txt` — önizleme, kontrollü dosya yolu ve geri alma.
- [ ] `seo_indexnow_submit` — açık kullanıcı eylemi, servis anahtarı ve sonuç kaydı.
- [ ] `seo_search_console` — bağlı hesap, yetki kapsamı ve kullanım kotası.
- [ ] `seo_google_analytics` — bağlı mülk, veri kapsamı ve gizlilik kontrolleri.
- [ ] `seo_analyze_content_gaps` — veri kaynağı ve çıkarımın güven sınırlarını belirt.

### 4.4 Performance Engine

Önce ölçüm; optimizasyonlar geri alınabilir ve onaylı ayrı işlemlerdir. Görüntü dönüşümleri kaynak dosyayı korumalı, medya referanslarını doğrulamalıdır.

- [ ] `performance_lighthouse` — gerçek Lighthouse çalıştırıcısı, cihaz ve ölçüm koşulları.
- [ ] `performance_core_web_vitals` — alan verisi kaynağı ve yeterli veri yoksa açık durum.
- [~] `performance_analyze_database` — salt okunur, sınırlı ve gizli veri göstermeyen analiz. (Batch 01: yerel, sınırlı salt okunur kod ve test eklendi; CI bekleniyor.)
- [~] `performance_analyze_autoload` — toplam adet/bayt kodlandı; MySQL, izin ve araç keşfi testleri tamamlanacak.
- [ ] `performance_detect_slow_queries` — yalnızca güvenle etkinleştirilmiş ölçüm kaynağıyla; yoksa nedenini göster.
- [~] `performance_analyze_plugins` — ölçülebilen veriyi tahminden ayır. (Batch 01: yerel, sınırlı salt okunur kod ve test eklendi; CI bekleniyor.)
- [ ] `performance_optimize_images` — önizleme, kalite/orijinal koruması ve geri alma.
- [ ] `performance_convert_webp` — sunucu desteği, kalite ve yedek doğrulaması.
- [ ] `performance_convert_avif` — sunucu desteği, kalite ve yedek doğrulaması.
- [ ] `performance_find_unused_media` — yalnızca kanıtlanabilir referanslar; silme önerisi için belirsizliği belirt.
- [ ] `performance_find_duplicate_media` — hash ve boyutla adayları bul; otomatik silme yok.
- [ ] `performance_critical_css` — gerçek tarayıcı doğrulaması, kapsam ve geri alma.
- [~] `performance_audit_cache` — algılanan katmanlar ve test edilen önbellek davranışı. (Batch 01: yerel, sınırlı salt okunur kod ve test eklendi; CI bekleniyor.)
- [ ] `performance_cleanup_database` — kapsamlı önizleme, yedek, yetki, onay ve geri alma.

### 4.5 Security & Recovery Engine

Malware taraması ve güvenlik denetimleri kapsamlarını açıklar; temiz sonuç kesin güvenlik anlamına gelmez. Yedekleme ve geri yükleme gerçek dosyalar, veritabanı ve ağ/site sınırlarıyla test edilir.

- [ ] `security_scan_malware` — tarayıcı motoru/imza kaynağı, kapsam ve kaynak sınırları.
- [ ] `security_verify_checksums` — resmî kaynakla sürüm eşlemesi ve doğrulanamayan dosyalar.
- [ ] `security_audit_headers` — güvenli HTTP incelemesi ve yanıt kaynağı.
- [ ] `security_detect_vulnerabilities` — güncel ve lisanslı veri kaynağı, sürüm eşlemesi ve veri yaşı.
- [~] `security_audit_permissions` — seçili doğrudan rol yetkileri kodlandı; kullanıcıya özel izinler, filtreler ve süper yönetici kuralları ayrı doğrulanacak.
- [ ] `security_audit_ssl` — sertifika, ad ve süre doğrulaması, güvenli hedef.
- [ ] `backup_create_full` — dosya/veritabanı kapsamı, güvenli depolama ve gizli veri koruması.
- [ ] `backup_create_database` — site/ağ tablosu ayrımı ve tutarlı anlık görüntü.
- [ ] `backup_verify_integrity` — karma, arşiv yapısı ve geri yükleme provası.
- [ ] `backup_restore` — açık hedef/onay, önce mevcut durumun yedeği, çakışma ve geri dönüş.
- [ ] `backup_schedule` — zaman dilimi, saklama, hata bildirimi ve iş kilidi.
- [ ] `staging_clone_site` — izole adres, gizlilik, e-posta/ödeme engeli ve veri gizliliği.
- [ ] `staging_compare_production` — tanımlı kapsamda revizyon ve yapılandırma farkı; sırları göstermez.
- [ ] `session_rollback_all` — yalnızca izlenen ve geri alınabilir işlemler; sıralı ve çakışmaya duyarlı geri alma.
- [ ] `maintenance_mode` — otomatik süre sonu, ağ/site kapsamı, sahip onayı ve kurtarma.

## 5. Kaynakları tek tek değerlendirme

Aşağıdaki bilgiler kaynakların açıklamaları ve 4 Aralık 2026'da görülen depo/lisans metaverileridir. Metaveri tek başına kodu dahil etme izni veya güvenlik incelemesi değildir. Her aday için sürüm/commit sabitle, bağımlılık ve alt dizin lisanslarını incele, uyumluluğu ve gerekli bildirimleri kaydet.

| Kaynak | Ön inceleme ve plan |
|---|---|
| [WordPress Playground / Universal Importer](https://github.com/adamziel/wp-extensions) | İçe aktarma akışları için incele; GitHub depo düzeyinde lisans belirlemedi. İlgili alt projenin kendi lisansı ve bakım durumu doğrulanmadan kod alma. |
| [HTML Bridge](https://github.com/zeeshanraza-official/wpcalibrate-html-bridge) | HTML/Gutenberg dönüşümü referansı; GitHub GPL-2.0 gösteriyor. Tam lisans, bağımlılıklar, çıktı editör geçerliliği ve zararlı HTML sınırlarını incele. |
| [WordPress Blueprints](https://github.com/WordPress/blueprints) | Blueprint örnekleri ve şema uyumluluğu için incele; depo düzeyinde lisans metaverisi belirlenmedi. |
| [Accessibility MCP](https://github.com/Duds/accessibility-mcp) | Denetim yaklaşımı, tarayıcı ve veri erişim sınırları incelenecek; lisans metaverisi belirlenmedi. |
| [Playwright Axe MCP](https://github.com/PashaBoiko/playwright-axe-mcp) | Axe/Playwright iş akışı, bağımlılıklar ve tarayıcı izolasyonu incelenecek; lisans metaverisi belirlenmedi. |
| [Google SEO MCP](https://github.com/Akxan/google-seo-mcp) | GitHub MIT gösteriyor; Google izinleri, servis koşulları, veri ve bağımlılık lisansları ayrı incelenmeli. |
| [konkomaji WordPress MCP](https://github.com/konkomaji/wordpress-mcp) | GitHub GPL-2.0 gösteriyor; araç envanteri, kapsam ve ücretsiz/pro ayrımı doğrulanacak. |
| [GoBuildWP](https://github.com/gobuildwp/wordpress-mcp-ai-gobuildwp) | GitHub GPL-2.0 gösteriyor; ücretsiz çekirdek ve Pro/Cloud bağımlılıkları ayrı incelenecek. |
| [NifrasUsanar WordPress MCP](https://github.com/NifrasUsanar/wordpress-mcp) | GitHub GPL-2.0 gösteriyor; Elementor ve diğer araçlar için sürüm/izin/güvenlik incelemesi yapılacak. |
| [Tropk MCP for WordPress](https://github.com/tropk-ai/mcp-for-wordpress) | İncelenen commit `e4028053b43082018daaff5a5f115f7c9f432fde`; kaynak GPL-3.0-or-later ve bazı üçüncü taraf bileşenler farklı lisanslı. Nexus GPL-2.0-or-later dağıtımıyla birleştirmenin sonuçları ve bildirimler netleşmeden kod alınmaz; tanıtımdaki 500+ sayısı tek tek doğrulanmış eşdeğerlik değildir. |
| [Respira WordPress MCP](https://github.com/respira-press/respira-wordpress-mcp) | İncelenen commit `0926754c89df12ecca00be4d0f5709b0cf54e41c`; MIT olan bölüm istemci/sarmalayıcıdır. Gerçek işlevleri sağlayan WordPress eklentisi kaynakta ticari ve kapalı olarak belirtiliyor. Onu Nexus'a kopyalama; bağımsız geliştirilebilen işlevleri ayrı tanımla. |
| [WPMCP](https://github.com/wpmcp/wordpress-mcp) | İncelenen commit `a9fc997ae2af70010fb3e7a6418ba9136084f74b`; ücretsiz çekirdek GPL-2.0-or-later bildiriyor. Pro ayrı bileşendir. Yedek/oturum geri alma ve ücretsiz araçları lisans, bağımlılık ve güvenlik incelemesinden sonra karşılaştır. |

## 6. Test ve kabul kapıları

- **Her araç:** geçerli/geçersiz girdi, şema ve doğru site, doğru rol, token kapsamı, kapalı araç, eksik bağımlılık ve denetim kaydı. Araç adları ve davranış eşdeğerliği kaynak envanterine göre karşılaştırılır.
- **Ağ izolasyonu:** yetkisiz site, normal yönetici/süper yönetici ayrımı, iç içe site geçişi, aynı nesne ID'sinin başka sitede bulunması ve hata sonrası site bağlamının geri alınması.
- **Onaylar:** önizleme, doğru kullanıcı, farklı kullanıcı reddi, süresi dolma, tekrar kullanım ve değişen argüman reddi; alt sitede onaylandıktan sonra gerçek çağrının tam bir kez çalışması da dahil uçtan uca test. Otomatik/unattended bağlantıların onay davranışı ayrıca gözden geçirilir.
- **Yazma ve kurtarma:** kilit/yarış, bayat sürüm, kısmi hata, dosya yolu ve simgesel bağlantı, yedek bütünlüğü, geri yükleme, kesinti ve çakışma testleri.
- **Çalışma ortamı:** WordPress tek site ve gerçek MySQL/MariaDB Multisite, proje tarafından desteklenen PHP sürümleri, Easy MCP tamamen kapalı, gerçek HTTP MCP/OAuth bağlantısı; yerel PHP ve JavaScript kalite kontrolleri.
- **Arayüz:** ağ yöneticisi, grup/toplu/tekil açma kapama, onay seçenekleri, kilitli araçlar, varsayılanlar, kaynak ayarı aktarımı, eksik sağlayıcı gösterimi ve mobil/masaüstü tarayıcı kontrolleri.
- **Dış sistemler:** bağlantı kurulmamış/izin verilmemiş/kota aşılmış durumları ayrı göster; yalnızca test hesapları ve izinli hedeflerle doğrula.

## 7. Easy MCP kapatma planı

1. Canlı veritabanı ve dosya yedeğinin doğrulanmış geri dönüş provasını tamamla; bağlantı istemcilerini ve gereken kapsamları envanterle.
2. Eski ve yeni kayıtları aynı hedef site, kullanıcı ve kapsamla ad/şema/davranış/izin açısından karşılaştır. Eksikleri veya kullanıcı onaylı eşdeğerleri kaydet. Gizli anahtar ve OAuth kayıtları otomatik genişletilmez veya sohbet çıktısına yazılmaz.
3. Ayrı test ortamında Easy MCP'yi devre dışı bırak. Yeni bağlantıyla keşif, okuma, kontrollü taslak yazma, onay, alt site izolasyonu, geri alma, istemci yeniden bağlantısı ve ilgili sağlayıcıları doğrula.
4. Paket/PR ve test sonuçları incelensin; canlı kurulum ve bakım penceresi için ayrıca açık üretim talimatı alınsın.
5. Canlıda Nexus kurulumu ve bağlantı testleri başarılıysa, ayrıca yetkilendirilmiş kesim adımında Easy MCP önce devre dışı bırakılır; silinmez. İzleme başarısızsa geri açma adımları uygulanır.
6. Kararlı kullanım ve onaylı saklama/geri alma süresi tamamlanmadan eklenti veya verisi silinmez.

## 8. Sonraki somut işler

1. İki araç dökümündeki tüm grupları genişleterek tam adları veya salt okunur güvenilir yapılandırma dışa aktarımını al; TFV Lab ile diğer siteyi ayrı tut.
2. Mevcut daldaki iki deneysel tanı aracı ve temel manifest doğrulamasının kod, izin ve MySQL testlerini bitir; araçları olduğundan geniş göstermeden kaydet.
3. Oturum onayı, alt sitede onay sonrası tekrar yürütme ve tüm MySQL testlerini tamamla. Mevcut yerel değişiklikleri koru.
4. Üç yeni depo ve diğer kaynaklar için araç bazında eşdeğerlik matrisi çıkar. Önce WPMCP ücretsiz çekirdek ve GPL uyumu doğrulanmış kod, sonra bağımsız uygulanabilir işlevler; Respira ticari çekirdeği kopyalanmaz.
5. Yukarıdaki grupları küçük, güvenlik ve geri alma testleri tamamlanan partilerle uygula; bu dosyada her araç durumunu gerçek kanıta göre güncelle.

## 9. Genişletilmiş 300 araçlık ana liste

Bu bölüm ilk 300 adayın sabit kimliklerini korur; zorunlu ücretli veya ücretsiz yolu belirsiz olan adaylar sahip talimatıyla çıkarılmıştır. Silinen numaralar yeniden kullanılmaz. Yukarıdaki açıklamalarla birlikte okunur. `[ ]` planlandı; `[~]` kod var ancak tamamlanma doğrulaması bekliyor. Aynı işlev farklı adlarla mevcut olabilir; eşdeğerlik test edilmeden tamamlandı sayılmaz.

WooCommerce iadeleri, ödemeler, müşteri verileri ve CRM kampanyaları özellikle işlem yetkisi, mali sonuç, gizlilik ve açık eylem gerektirir. Harici mesaj veya kampanya gönderimi yalnızca ayrıca açık talimatla yapılır. ACF, builder ve form araçları ilgili eklentilerin sürümüne ve lisansına bağlıdır; AI medya, çeviri ve otomasyon araçları yalnızca yerel açık kaynak veya zorunlu ücret olmadan çalışan sağlayıcılarla uygulanır; sağlayıcı izni ve veri kapsamı gösterilir. Ücretsiz kota bitince ücretli moda geçilmez. Sandbox ve ajan araçları izolasyon, yetki sınırı, bütçe, durdurma ve denetim olmadan çalıştırılmaz.

### 01. Project Deployment

- [ ] 001 · `project_import_zip`
- [ ] 002 · `project_import_github`
- [ ] 003 · `project_import_website`
- [ ] 004 · `project_import_html`
- [ ] 005 · `project_import_markdown`
- [ ] 006 · `project_import_wxr`
- [~] 007 · `project_validate_manifest`
- [ ] 008 · `project_map_assets`
- [ ] 009 · `project_map_translations`
- [ ] 010 · `project_convert_to_gutenberg`
- [ ] 011 · `project_preview_full_site`
- [ ] 012 · `project_deploy`
- [ ] 013 · `project_resume_import`
- [ ] 014 · `project_export_zip`
- [ ] 015 · `project_rollback`

### 02. Visual Intelligence

- [ ] 016 · `visual_capture_desktop`
- [ ] 017 · `visual_capture_tablet`
- [ ] 018 · `visual_capture_mobile`
- [ ] 019 · `visual_compare_reference`
- [ ] 020 · `visual_detect_overflow`
- [ ] 021 · `visual_detect_clipping`
- [ ] 022 · `visual_detect_overlapping_elements`
- [ ] 023 · `visual_regression_test`
- [ ] 024 · `visual_test_interactions`
- [ ] 025 · `visual_test_navigation`
- [ ] 026 · `visual_test_forms`
- [ ] 027 · `visual_audit_accessibility`
- [ ] 028 · `visual_audit_contrast`
- [ ] 029 · `visual_verify_editor_roundtrip`
- [ ] 030 · `visual_generate_repair_plan`

### 03. SEO ve GEO

- [~] 031 · `seo_audit_site`
- [ ] 032 · `seo_bulk_update`
- [ ] 033 · `seo_manage_schema`
- [~] 034 · `seo_serp_preview`
- [ ] 035 · `seo_find_broken_links`
- [ ] 036 · `seo_find_orphan_pages`
- [ ] 037 · `seo_internal_link_suggestions`
- [ ] 038 · `seo_audit_sitemap`
- [ ] 039 · `seo_manage_robots`
- [ ] 040 · `seo_manage_llms_txt`
- [ ] 041 · `seo_indexnow_submit`
- [ ] 042 · `seo_search_console`
- [ ] 043 · `seo_google_analytics`
- [ ] 045 · `seo_analyze_content_gaps`

### 04. Performance

- [ ] 046 · `performance_lighthouse`
- [ ] 047 · `performance_core_web_vitals`
- [~] 048 · `performance_analyze_database`
- [~] 049 · `performance_analyze_autoload`
- [ ] 050 · `performance_detect_slow_queries`
- [~] 051 · `performance_analyze_plugins`
- [ ] 052 · `performance_optimize_images`
- [ ] 053 · `performance_convert_webp`
- [ ] 054 · `performance_convert_avif`
- [ ] 055 · `performance_find_unused_media`
- [ ] 056 · `performance_find_duplicate_media`
- [ ] 057 · `performance_critical_css`
- [~] 058 · `performance_audit_cache`
- [ ] 059 · `performance_cleanup_database`
- [ ] 060 · `performance_analyze_javascript`

### 05. Security

- [ ] 061 · `security_scan_malware`
- [ ] 062 · `security_verify_checksums`
- [ ] 063 · `security_audit_headers`
- [ ] 064 · `security_detect_vulnerabilities`
- [~] 065 · `security_audit_permissions`
- [ ] 066 · `security_audit_ssl`
- [ ] 067 · `security_wordfence_scan`
- [ ] 068 · `security_firewall_status`
- [ ] 069 · `security_detect_suspicious_files`
- [ ] 070 · `security_audit_login_attempts`
- [ ] 071 · `security_manage_ip_rules`
- [ ] 072 · `security_audit_user_sessions`
- [ ] 073 · `security_audit_dependencies`
- [ ] 074 · `security_detect_modified_core`
- [ ] 075 · `security_generate_report`

### 06. Backup ve Recovery

- [ ] 076 · `backup_create_full`
- [ ] 077 · `backup_create_database`
- [ ] 078 · `backup_create_files`
- [ ] 079 · `backup_verify_integrity`
- [ ] 080 · `backup_restore`
- [ ] 081 · `backup_schedule`
- [ ] 082 · `backup_compare_snapshots`
- [ ] 083 · `backup_export_remote`
- [ ] 084 · `backup_restore_single_page`
- [ ] 085 · `backup_restore_single_plugin`
- [ ] 086 · `backup_create_checkpoint`
- [ ] 087 · `backup_restore_checkpoint`
- [ ] 088 · `backup_rollback_ai_session`
- [ ] 089 · `backup_test_recovery`
- [ ] 090 · `backup_auto_rollback_on_failure`

### 07. WooCommerce Product

- [ ] 091 · `commerce_create_product`
- [ ] 092 · `commerce_bulk_import_products`
- [ ] 093 · `commerce_update_product`
- [ ] 094 · `commerce_create_variations`
- [ ] 095 · `commerce_manage_attributes`
- [ ] 096 · `commerce_manage_inventory`
- [ ] 097 · `commerce_get_low_stock`
- [ ] 098 · `commerce_bulk_update_prices`
- [ ] 099 · `commerce_schedule_discount`
- [ ] 100 · `commerce_manage_product_gallery`
- [ ] 102 · `commerce_manage_downloadable_product`
- [ ] 103 · `commerce_manage_related_products`
- [ ] 104 · `commerce_manage_product_reviews`
- [ ] 105 · `commerce_export_catalog`

### 08. WooCommerce Operations

- [ ] 106 · `commerce_list_orders`
- [ ] 107 · `commerce_update_order_status`
- [ ] 108 · `commerce_process_refund`
- [ ] 109 · `commerce_create_coupon`
- [ ] 110 · `commerce_manage_coupons`
- [ ] 111 · `commerce_get_sales_report`
- [ ] 112 · `commerce_analyze_customers`
- [ ] 113 · `commerce_manage_shipping_zones`
- [ ] 114 · `commerce_manage_tax_rates`
- [ ] 115 · `commerce_manage_payment_gateways`
- [ ] 120 · `commerce_get_store_health`

### 09. Advanced Custom Fields

- [ ] 121 · `acf_create_field_group`
- [ ] 122 · `acf_update_field_group`
- [ ] 123 · `acf_delete_field_group`
- [ ] 124 · `acf_create_field`
- [ ] 127 · `acf_create_relationship`
- [ ] 129 · `acf_manage_conditional_logic`
- [ ] 130 · `acf_import_field_groups`
- [ ] 131 · `acf_export_field_groups`
- [ ] 132 · `acf_get_field_values`
- [ ] 133 · `acf_update_field_values`
- [ ] 134 · `acf_register_custom_post_type`
- [ ] 135 · `acf_register_custom_taxonomy`

### 10. Elementor

- [ ] 136 · `elementor_build_page`
- [ ] 137 · `elementor_list_widgets`
- [ ] 138 · `elementor_get_widget_schema`
- [ ] 139 · `elementor_insert_widget`
- [ ] 140 · `elementor_update_widget`
- [ ] 141 · `elementor_move_widget`
- [ ] 142 · `elementor_duplicate_widget`
- [ ] 143 · `elementor_manage_containers`
- [ ] 144 · `elementor_manage_global_colors`
- [ ] 145 · `elementor_manage_global_fonts`
- [ ] 149 · `elementor_import_template`
- [ ] 150 · `elementor_export_template`

### 11. Universal Page Builder

- [ ] 151 · `builder_detect_active`
- [ ] 158 · `builder_read_beaver`
- [ ] 159 · `builder_write_beaver`
- [ ] 164 · `builder_migrate_to_gutenberg`
- [ ] 165 · `builder_convert_between_platforms`

### 12. Form ve Interaction

- [ ] 167 · `form_create_wpforms`
- [ ] 168 · `form_create_fluent`
- [ ] 169 · `form_create_cf7`
- [ ] 170 · `form_create_formidable`
- [ ] 171 · `form_create_forminator`
- [ ] 172 · `form_create_ninja`
- [ ] 177 · `form_manage_notifications`
- [ ] 178 · `form_export_submissions`
- [ ] 179 · `form_configure_spam_protection`
- [ ] 180 · `form_test_delivery`

### 13. Advanced Media

- [ ] 181 · `media_generate_ai_image`
- [ ] 182 · `media_edit_ai_image`
- [ ] 183 · `media_remove_background`
- [ ] 184 · `media_upscale_image`
- [ ] 185 · `media_generate_responsive_crops`
- [ ] 186 · `media_bulk_generate_alt_text`
- [ ] 187 · `media_bulk_rename_files`
- [ ] 188 · `media_manage_folders`
- [ ] 189 · `media_extract_color_palette`
- [ ] 190 · `media_detect_image_subject`
- [ ] 191 · `media_convert_svg`
- [ ] 192 · `media_optimize_video`
- [ ] 193 · `media_generate_video_poster`
- [ ] 194 · `media_search_licensed_stock`
- [ ] 195 · `media_audit_copyright`

### 14. Multilingual

- [ ] 196 · `translation_detect_missing`
- [ ] 197 · `translation_audit_consistency`
- [ ] 198 · `translation_manage_glossary`
- [ ] 199 · `translation_manage_memory`
- [ ] 200 · `translation_bulk_translate`
- [ ] 201 · `translation_sync_updated_content`
- [ ] 202 · `translation_translate_slugs`
- [ ] 203 · `translation_translate_metadata`
- [ ] 204 · `translation_audit_hreflang`
- [ ] 205 · `translation_detect_mixed_language`
- [ ] 206 · `translation_import_xliff`
- [ ] 207 · `translation_export_xliff`
- [ ] 209 · `translation_integrate_polylang`
- [ ] 210 · `translation_integrate_translatepress`

### 15. Database ve Developer

- [ ] 211 · `database_list_tables`
- [ ] 212 · `database_get_table_schema`
- [ ] 213 · `database_readonly_query`
- [ ] 214 · `database_explain_query`
- [ ] 215 · `database_repair_tables`
- [ ] 216 · `database_optimize_tables`
- [ ] 217 · `database_analyze_indexes`
- [ ] 218 · `database_detect_orphan_records`
- [ ] 219 · `database_compare_schemas`
- [ ] 220 · `developer_list_hooks`
- [ ] 221 · `developer_inspect_hook_callbacks`
- [ ] 222 · `developer_analyze_rest_endpoints`
- [ ] 223 · `developer_inspect_php_environment`
- [ ] 224 · `developer_validate_php_syntax`
- [ ] 225 · `developer_generate_test_report`

### 16. WordPress Playground ve Sandbox

- [ ] 226 · `sandbox_create`
- [ ] 227 · `sandbox_clone_site`
- [ ] 228 · `sandbox_import_blueprint`
- [ ] 229 · `sandbox_export_blueprint`
- [ ] 230 · `sandbox_select_wp_version`
- [ ] 231 · `sandbox_select_php_version`
- [ ] 232 · `sandbox_install_plugin`
- [ ] 233 · `sandbox_install_theme`
- [ ] 234 · `sandbox_load_sample_content`
- [ ] 235 · `sandbox_preview_project`
- [ ] 236 · `sandbox_run_integration_tests`
- [ ] 237 · `sandbox_create_snapshot`
- [ ] 238 · `sandbox_restore_snapshot`
- [ ] 239 · `sandbox_compare_production`
- [ ] 240 · `sandbox_promote_to_staging`

### 17. CRM Booking ve Events

- [ ] 241 · `crm_create_contact`
- [ ] 242 · `crm_manage_segments`
- [ ] 243 · `crm_manage_email_campaign`
- [ ] 244 · `crm_manage_automation`
- [ ] 245 · `crm_analyze_conversion`
- [ ] 246 · `booking_create_service`
- [ ] 247 · `booking_manage_availability`
- [ ] 248 · `booking_manage_capacity`
- [ ] 249 · `booking_manage_reservations`
- [ ] 250 · `booking_sync_calendar`
- [ ] 251 · `events_create_event`
- [ ] 252 · `events_create_recurring_event`
- [ ] 253 · `events_manage_venues`
- [ ] 254 · `events_manage_organizers`
- [ ] 255 · `events_manage_tickets`

### 18. Automation ve Webhook

- [ ] 256 · `automation_create_workflow`
- [ ] 257 · `automation_list_workflows`
- [ ] 258 · `automation_enable_workflow`
- [ ] 259 · `automation_disable_workflow`
- [ ] 260 · `automation_schedule_task`
- [ ] 261 · `automation_run_workflow`
- [ ] 262 · `automation_retry_failed_task`
- [ ] 263 · `automation_get_execution_log`
- [ ] 264 · `automation_create_webhook`
- [ ] 265 · `automation_test_webhook`
- [ ] 266 · `automation_manage_event_triggers`
- [ ] 267 · `automation_connect_n8n`
- [ ] 270 · `automation_manage_action_queue`

### 19. Advanced Creative ve Design

- [ ] 271 · `design_import_figma`
- [ ] 272 · `design_export_figma`
- [ ] 273 · `design_generate_component_from_reference`
- [ ] 274 · `design_extract_tokens_from_website`
- [ ] 275 · `design_extract_layout_from_screenshot`
- [~] 276 · `design_generate_fluid_typography`
- [~] 277 · `design_create_css_grid_system`
- [ ] 278 · `design_create_scroll_animation`
- [ ] 279 · `design_create_parallax_scene`
- [ ] 280 · `design_create_svg_animation`
- [ ] 281 · `design_create_lottie_component`
- [ ] 282 · `design_create_webgl_component`
- [ ] 283 · `design_create_3d_product_viewer`
- [ ] 284 · `design_create_interactive_infographic`
- [ ] 285 · `design_create_custom_configurator`

### 20. AI Agent Intelligence

- [ ] 286 · `agent_discover_capabilities`
- [ ] 287 · `agent_select_optimal_tools`
- [ ] 288 · `agent_analyze_project_requirements`
- [ ] 289 · `agent_detect_missing_capabilities`
- [ ] 290 · `agent_plan_execution_graph`
- [ ] 291 · `agent_estimate_execution_cost`
- [ ] 292 · `agent_execute_parallel_tasks`
- [ ] 293 · `agent_create_project_memory`
- [ ] 294 · `agent_retrieve_previous_solutions`
- [ ] 295 · `agent_detect_repeated_errors`
- [ ] 296 · `agent_generate_self_critique`
- [ ] 297 · `agent_validate_completion`
- [ ] 298 · `agent_handoff_specialist`
- [ ] 299 · `agent_resume_interrupted_project`
- [ ] 300 · `agent_generate_delivery_evidence`

## 10. Ücretsiz / açık kaynak genişleme partisi 2 (301–600)

Bu 300 kayıt **uygulama ve eşdeğerlik adayıdır**, kurulu araç veya doğrulanmış bire bir eksik değildir. Kaynaklar ilgili ücretsiz API, eklenti veya yöntem için araştırma referansıdır; her önerilen adın kaynakta aynı isimle var olduğu iddia edilmez. Aynı işlev yerel vendor ağacında, devre dışı araçlarda, mevcut genel REST/CLI veya başka bir dalda bulunursa yeniden geliştirme yerine eşdeğerlik kaydı, güvenli adaptör veya etkinleştirme değerlendirilir. Her modülün ücretsiz çalışma yolu, bağımlılık lisansı ve gerçek izin testleri kabul kapısıdır. Analiz araçları önce salt okunur; önizlemeler yazmasız; değişiklikler ayrı onaylı işlemlerdir.

### 21. Native block bindings

Ücretsiz araştırma referansı: https://github.com/WordPress/gutenberg

- [ ] 301 · `binding_discover_sources`
- [ ] 302 · `binding_inspect_source`
- [ ] 303 · `binding_inspect_supported_attributes`
- [ ] 304 · `binding_validate_binding_map`
- [ ] 305 · `binding_preview_resolved_values`
- [ ] 306 · `binding_audit_missing_values`
- [ ] 307 · `binding_audit_invalid_sources`
- [ ] 308 · `binding_audit_binding_permissions`
- [ ] 309 · `binding_map_postmeta_to_attributes`
- [ ] 310 · `binding_map_collection_to_attributes`
- [ ] 311 · `binding_inspect_context_dependencies`
- [ ] 312 · `binding_detect_stale_bindings`
- [ ] 313 · `binding_preview_binding_migration`
- [ ] 314 · `binding_validate_editor_binding_ui`
- [ ] 315 · `binding_export_binding_contract`

### 22. Interactivity API

Ücretsiz araştırma referansı: https://github.com/WordPress/gutenberg

- [ ] 316 · `interactive_inspect_directives`
- [ ] 317 · `interactive_validate_store_schema`
- [ ] 318 · `interactive_inspect_context_tree`
- [ ] 319 · `interactive_detect_duplicate_store_names`
- [ ] 320 · `interactive_audit_server_state_serialization`
- [ ] 321 · `interactive_audit_keyboard_behavior`
- [ ] 322 · `interactive_audit_focus_restoration`
- [ ] 323 · `interactive_audit_history_navigation`
- [ ] 324 · `interactive_audit_router_fallback`
- [ ] 325 · `interactive_audit_loading_states`
- [ ] 326 · `interactive_audit_error_states`
- [ ] 327 · `interactive_audit_no_js_fallback`
- [ ] 328 · `interactive_audit_reduced_motion`
- [ ] 329 · `interactive_validate_script_module_dependencies`
- [ ] 330 · `interactive_export_interaction_contract`

### 23. Theme JSON ve tipografi

Ücretsiz araştırma referansı: https://github.com/WordPress/gutenberg

- [~] 331 · `themejson_validate_schema`
- [~] 332 · `themejson_diff_theme_layers`
- [ ] 333 · `themejson_inspect_origin_precedence`
- [~] 334 · `themejson_inspect_spacing_scale`
- [~] 335 · `themejson_inspect_typography_scale`
- [~] 336 · `themejson_inspect_palette_collisions`
- [~] 337 · `themejson_audit_unused_presets`
- [~] 338 · `themejson_audit_font_fallbacks`
- [ ] 339 · `themejson_audit_local_font_licenses`
- [ ] 340 · `themejson_inspect_template_hierarchy`
- [ ] 341 · `themejson_resolve_template_for_url`
- [ ] 342 · `themejson_audit_block_style_inheritance`
- [ ] 343 · `themejson_preview_style_variation`
- [~] 344 · `themejson_export_style_token_map`
- [ ] 345 · `themejson_audit_editor_frontend_parity`

### 24. İçerik kalitesi ve yayın akışı

Ücretsiz araştırma referansı: https://github.com/WordPress/gutenberg

- [ ] 346 · `editorial_audit_heading_hierarchy`
- [ ] 347 · `editorial_audit_duplicate_titles`
- [ ] 348 · `editorial_audit_duplicate_slugs`
- [ ] 349 · `editorial_audit_empty_excerpt`
- [ ] 350 · `editorial_audit_missing_featured_image`
- [ ] 351 · `editorial_audit_readability`
- [ ] 352 · `editorial_audit_stale_content`
- [ ] 353 · `editorial_detect_placeholder_copy`
- [ ] 354 · `editorial_inspect_scheduled_publish_conflicts`
- [ ] 355 · `editorial_inspect_revision_density`
- [ ] 356 · `editorial_audit_author_attribution`
- [ ] 357 · `editorial_preview_content_expiry`
- [ ] 358 · `editorial_audit_embedded_links`
- [ ] 359 · `editorial_audit_publication_timezone`
- [ ] 360 · `editorial_export_editorial_inventory`

### 25. Özel içerik modeli (Pods / core)

Ücretsiz araştırma referansı: https://wordpress.org/plugins/pods/

- [ ] 361 · `contentmodel_inspect_registered_model`
- [ ] 362 · `contentmodel_validate_field_schema`
- [ ] 363 · `contentmodel_inspect_relationship_graph`
- [ ] 364 · `contentmodel_detect_circular_relationships`
- [ ] 365 · `contentmodel_audit_required_fields`
- [ ] 366 · `contentmodel_audit_invalid_field_types`
- [ ] 367 · `contentmodel_audit_orphan_relationships`
- [ ] 368 · `contentmodel_preview_field_rename`
- [ ] 369 · `contentmodel_preview_model_migration`
- [ ] 370 · `contentmodel_inspect_rest_visibility`
- [ ] 371 · `contentmodel_inspect_revision_support`
- [ ] 372 · `contentmodel_inspect_archive_behavior`
- [ ] 373 · `contentmodel_export_schema`
- [ ] 374 · `contentmodel_diff_schema`
- [ ] 375 · `contentmodel_audit_field_edit_permissions`

### 26. WooCommerce ücretsiz çekirdek

Ücretsiz araştırma referansı: https://github.com/woocommerce/woocommerce

- [ ] 376 · `wc_core_inspect_hpos_status`
- [ ] 377 · `wc_core_audit_hpos_compatibility`
- [ ] 378 · `wc_core_audit_catalog_visibility`
- [ ] 379 · `wc_core_detect_missing_skus`
- [ ] 380 · `wc_core_detect_duplicate_skus`
- [ ] 381 · `wc_core_audit_variation_completeness`
- [ ] 382 · `wc_core_audit_product_tax_class`
- [ ] 383 · `wc_core_audit_order_status_consistency`
- [ ] 384 · `wc_core_audit_checkout_blocks`
- [ ] 385 · `wc_core_audit_cart_blocks`
- [ ] 386 · `wc_core_audit_shipping_class_coverage`
- [ ] 387 · `wc_core_inspect_webhook_delivery_status`
- [ ] 388 · `wc_core_audit_stock_consistency`
- [ ] 389 · `wc_core_audit_download_permissions`
- [ ] 390 · `wc_core_export_anonymized_order_stats`

### 27. Medya bütünlüğü (yerel)

Ücretsiz araştırma referansı: https://github.com/WordPress/wordpress-develop

- [ ] 391 · `asset_audit_missing_originals`
- [ ] 392 · `asset_audit_missing_thumbnails`
- [ ] 393 · `asset_inspect_attachment_references`
- [ ] 394 · `asset_inspect_srcset_candidates`
- [ ] 395 · `asset_audit_image_dimensions`
- [ ] 396 · `asset_audit_orientation_metadata`
- [ ] 397 · `asset_audit_exif_privacy`
- [ ] 398 · `asset_audit_mime_mismatch`
- [ ] 399 · `asset_audit_external_hotlinks`
- [ ] 400 · `asset_audit_media_path_collisions`
- [ ] 401 · `asset_audit_svg_safety`
- [ ] 402 · `asset_inspect_image_editor_support`
- [ ] 403 · `asset_preview_alt_text_import`
- [ ] 404 · `asset_export_attachment_hashes`
- [ ] 405 · `asset_audit_responsive_image_sizes`

### 28. Erişilebilirlik

Ücretsiz araştırma referansı: https://github.com/dequelabs/axe-core

- [ ] 406 · `a11y_audit_landmarks`
- [ ] 407 · `a11y_audit_form_labels`
- [ ] 408 · `a11y_audit_link_names`
- [ ] 409 · `a11y_audit_button_names`
- [ ] 410 · `a11y_audit_tab_order`
- [ ] 411 · `a11y_audit_focus_visibility`
- [ ] 412 · `a11y_audit_modal_focus_trap`
- [ ] 413 · `a11y_audit_skip_links`
- [ ] 414 · `a11y_audit_language_attributes`
- [ ] 415 · `a11y_audit_table_headers`
- [ ] 416 · `a11y_audit_touch_target_sizes`
- [ ] 417 · `a11y_audit_zoom_reflow`
- [ ] 418 · `a11y_audit_live_regions`
- [ ] 419 · `a11y_audit_image_decorative_semantics`
- [ ] 420 · `a11y_export_wcag_findings`

### 29. HTTP ve yönlendirme

Ücretsiz araştırma referansı: https://github.com/johngodley/redirection

- [ ] 421 · `http_inspect_redirect_chain`
- [ ] 422 · `http_detect_redirect_loops`
- [ ] 423 · `http_audit_mixed_content`
- [ ] 424 · `http_audit_canonical_conflicts`
- [ ] 425 · `http_audit_www_consistency`
- [ ] 426 · `http_audit_trailing_slash_consistency`
- [ ] 427 · `http_audit_http_to_https`
- [ ] 428 · `http_audit_response_status_distribution`
- [ ] 429 · `http_audit_soft_404_candidates`
- [ ] 430 · `http_audit_404_patterns`
- [ ] 431 · `http_audit_external_redirect_targets`
- [ ] 432 · `http_audit_hsts_consistency`
- [ ] 433 · `http_inspect_response_cache_headers`
- [ ] 434 · `http_preview_redirect_map`
- [ ] 435 · `http_export_redirect_inventory`

### 30. Yerel performans ölçümü

Ücretsiz araştırma referansı: https://github.com/GoogleChrome/lighthouse

- [ ] 436 · `perf_local_audit_render_blocking_resources`
- [ ] 437 · `perf_local_audit_unused_css`
- [ ] 438 · `perf_local_audit_unused_js`
- [ ] 439 · `perf_local_audit_font_loading`
- [ ] 440 · `perf_local_audit_layout_shift_sources`
- [ ] 441 · `perf_local_audit_long_tasks`
- [ ] 442 · `perf_local_audit_third_party_requests`
- [ ] 443 · `perf_local_audit_lazy_loading`
- [ ] 444 · `perf_local_audit_preload_usage`
- [ ] 445 · `perf_local_audit_resource_priority`
- [ ] 446 · `perf_local_audit_dom_complexity`
- [ ] 447 · `perf_local_audit_request_waterfall`
- [ ] 448 · `perf_local_audit_compression`
- [ ] 449 · `perf_local_audit_static_asset_cacheability`
- [ ] 450 · `perf_local_export_trace_summary`

### 31. WordPress plugin ve tema kalite kontrolü

Ücretsiz araştırma referansı: https://github.com/WordPress/plugin-check

- [ ] 451 · `codeqa_inspect_plugin_headers`
- [ ] 452 · `codeqa_inspect_theme_headers`
- [ ] 453 · `codeqa_audit_text_domain_consistency`
- [ ] 454 · `codeqa_audit_deprecated_wp_functions`
- [ ] 455 · `codeqa_audit_translation_escaping`
- [ ] 456 · `codeqa_audit_input_sanitization`
- [ ] 457 · `codeqa_audit_output_escaping`
- [ ] 458 · `codeqa_audit_nonce_coverage`
- [ ] 459 · `codeqa_audit_capability_checks`
- [ ] 460 · `codeqa_audit_rest_permission_callbacks`
- [ ] 461 · `codeqa_audit_uninstall_behavior`
- [ ] 462 · `codeqa_audit_php_compatibility`
- [ ] 463 · `codeqa_audit_plugin_dependency_headers`
- [ ] 464 · `codeqa_audit_asset_enqueue_policy`
- [ ] 465 · `codeqa_export_static_analysis_findings`

### 32. Cron ve Action Scheduler

Ücretsiz araştırma referansı: https://github.com/woocommerce/action-scheduler

- [ ] 466 · `queue_inspect_scheduler_backend`
- [ ] 467 · `queue_inspect_queue_depth`
- [ ] 468 · `queue_inspect_failed_actions`
- [ ] 469 · `queue_inspect_overdue_actions`
- [ ] 470 · `queue_inspect_action_groups`
- [ ] 471 · `queue_inspect_action_attempts`
- [ ] 472 · `queue_inspect_recurring_intervals`
- [ ] 473 · `queue_audit_duplicate_scheduled_hooks`
- [ ] 474 · `queue_audit_stuck_claims`
- [ ] 475 · `queue_audit_queue_retention`
- [ ] 476 · `queue_preview_retry_action`
- [ ] 477 · `queue_preview_cancel_action`
- [ ] 478 · `queue_audit_worker_health`
- [ ] 479 · `queue_inspect_job_duration_stats`
- [ ] 480 · `queue_export_redacted_queue_report`

### 33. Yerel e-posta testi

Ücretsiz araştırma referansı: https://github.com/axllent/mailpit

- [ ] 481 · `mailqa_inspect_mail_transport`
- [ ] 482 · `mailqa_audit_sender_domain_alignment`
- [ ] 483 · `mailqa_validate_email_template`
- [ ] 484 · `mailqa_preview_html_email`
- [ ] 485 · `mailqa_audit_plaintext_alternative`
- [ ] 486 · `mailqa_audit_email_links`
- [ ] 487 · `mailqa_audit_email_accessibility`
- [ ] 488 · `mailqa_inspect_test_inbox`
- [ ] 489 · `mailqa_list_test_messages`
- [ ] 490 · `mailqa_inspect_test_message_headers`
- [ ] 491 · `mailqa_inspect_test_message_attachments`
- [ ] 492 · `mailqa_audit_notification_triggers`
- [ ] 493 · `mailqa_preview_recipient_routing`
- [ ] 494 · `mailqa_audit_mail_secret_redaction`
- [ ] 495 · `mailqa_export_test_delivery_evidence`

### 34. Self-hosted analitik (Matomo)

Ücretsiz araştırma referansı: https://github.com/matomo-org/matomo-for-wordpress

- [ ] 496 · `analytics_local_inspect_tracking_configuration`
- [ ] 497 · `analytics_local_audit_tracking_tag_duplication`
- [ ] 498 · `analytics_local_audit_consent_configuration`
- [ ] 499 · `analytics_local_inspect_anonymization_settings`
- [ ] 500 · `analytics_local_get_aggregate_pageviews`
- [ ] 501 · `analytics_local_get_aggregate_referrers`
- [ ] 502 · `analytics_local_get_aggregate_device_stats`
- [ ] 503 · `analytics_local_get_aggregate_entry_pages`
- [ ] 504 · `analytics_local_get_aggregate_exit_pages`
- [ ] 505 · `analytics_local_get_aggregate_campaign_stats`
- [ ] 506 · `analytics_local_get_aggregate_site_search_stats`
- [ ] 507 · `analytics_local_get_aggregate_event_stats`
- [ ] 508 · `analytics_local_audit_goal_configuration`
- [ ] 509 · `analytics_local_audit_data_retention`
- [ ] 510 · `analytics_local_export_aggregate_report`

### 35. Gizlilik ve veri yönetimi

Ücretsiz araştırma referansı: https://github.com/WordPress/wordpress-develop

- [ ] 511 · `privacy_inventory_personal_data_fields`
- [ ] 512 · `privacy_inspect_registered_exporters`
- [ ] 513 · `privacy_inspect_registered_erasers`
- [ ] 514 · `privacy_audit_privacy_policy_links`
- [ ] 515 · `privacy_audit_cookie_categories`
- [ ] 516 · `privacy_audit_third_party_embeds`
- [ ] 517 · `privacy_audit_consent_before_tracking`
- [ ] 518 · `privacy_audit_retention_configuration`
- [ ] 519 · `privacy_audit_user_meta_exposure`
- [ ] 520 · `privacy_audit_public_rest_personal_data`
- [ ] 521 · `privacy_audit_comment_privacy`
- [ ] 522 · `privacy_audit_form_data_retention`
- [ ] 523 · `privacy_preview_data_export_scope`
- [ ] 524 · `privacy_preview_erasure_scope`
- [ ] 525 · `privacy_export_privacy_audit`

### 36. Multisite ağ denetimi

Ücretsiz araştırma referansı: https://github.com/WordPress/wordpress-develop

- [ ] 526 · `networkqa_audit_site_domain_collisions`
- [ ] 527 · `networkqa_audit_site_path_collisions`
- [ ] 528 · `networkqa_inspect_network_upload_quotas`
- [ ] 529 · `networkqa_inspect_site_storage_usage`
- [ ] 530 · `networkqa_audit_network_plugin_compatibility`
- [ ] 531 · `networkqa_audit_network_theme_availability`
- [ ] 532 · `networkqa_audit_site_role_drift`
- [ ] 533 · `networkqa_audit_super_admin_inventory`
- [ ] 534 · `networkqa_audit_cross_site_media_references`
- [ ] 535 · `networkqa_audit_network_cron_distribution`
- [ ] 536 · `networkqa_audit_cross_site_canonical_urls`
- [ ] 537 · `networkqa_audit_site_language_mismatch`
- [ ] 538 · `networkqa_audit_site_visibility_settings`
- [ ] 539 · `networkqa_preview_network_configuration_diff`
- [ ] 540 · `networkqa_export_network_inventory`

### 37. REST ve Abilities sözleşmeleri

Ücretsiz araştırma referansı: https://github.com/WordPress/wordpress-develop

- [ ] 541 · `contract_inspect_rest_namespace_schema`
- [ ] 542 · `contract_validate_rest_request_schema`
- [ ] 543 · `contract_validate_rest_response_schema`
- [ ] 544 · `contract_audit_rest_pagination`
- [ ] 545 · `contract_audit_rest_error_shapes`
- [ ] 546 · `contract_audit_rest_readonly_permissions`
- [ ] 547 · `contract_audit_rest_write_permissions`
- [ ] 548 · `contract_inspect_ability_categories`
- [ ] 549 · `contract_inspect_ability_schema`
- [ ] 550 · `contract_validate_ability_input_schema`
- [ ] 551 · `contract_validate_ability_output_schema`
- [ ] 552 · `contract_audit_ability_name_collisions`
- [ ] 553 · `contract_audit_ability_scope_mapping`
- [ ] 554 · `contract_audit_ability_dependency_declarations`
- [ ] 555 · `contract_export_capability_contracts`

### 38. Yerel arama ve indeks

Ücretsiz araştırma referansı: https://github.com/WordPress/wordpress-develop

- [ ] 556 · `search_local_audit_search_index_coverage`
- [ ] 557 · `search_local_inspect_searchable_post_types`
- [ ] 558 · `search_local_audit_search_exclusion_rules`
- [ ] 559 · `search_local_audit_empty_search_results`
- [ ] 560 · `search_local_test_exact_phrase_search`
- [ ] 561 · `search_local_test_multilingual_search`
- [ ] 562 · `search_local_test_search_pagination`
- [ ] 563 · `search_local_test_search_special_characters`
- [ ] 564 · `search_local_audit_search_result_visibility`
- [ ] 565 · `search_local_audit_search_query_performance`
- [ ] 566 · `search_local_inspect_search_relevance_samples`
- [ ] 567 · `search_local_audit_search_accessibility`
- [ ] 568 · `search_local_audit_search_result_snippets`
- [ ] 569 · `search_local_preview_search_configuration`
- [ ] 570 · `search_local_export_search_test_cases`

### 39. Git ve sürüm kalite kapıları

Ücretsiz araştırma referansı: https://github.com/WordPress/plugin-check-action

- [~] 571 · `releaseqa_inspect_package_manifest`
- [~] 572 · `releaseqa_audit_archive_paths`
- [~] 573 · `releaseqa_audit_archive_duplicate_files`
- [~] 574 · `releaseqa_audit_build_artifact_hashes`
- [~] 575 · `releaseqa_audit_version_consistency`
- [ ] 576 · `releaseqa_audit_changelog_consistency`
- [~] 577 · `releaseqa_audit_asset_manifest`
- [ ] 578 · `releaseqa_audit_dependency_lockfiles`
- [ ] 579 · `releaseqa_audit_bundled_license_inventory`
- [~] 580 · `releaseqa_audit_build_reproducibility`
- [~] 581 · `releaseqa_audit_source_map_exposure`
- [~] 582 · `releaseqa_audit_debug_artifacts`
- [ ] 583 · `releaseqa_audit_release_upgrade_path`
- [~] 584 · `releaseqa_preview_release_diff`
- [ ] 585 · `releaseqa_export_release_evidence`

### 40. İşlem güvenliği ve MCP yönetimi

Ücretsiz araştırma referansı: https://github.com/februality/cowboy-mcp

- [ ] 586 · `mcpqa_audit_tool_schema_drift`
- [ ] 587 · `mcpqa_audit_tool_alias_collisions`
- [ ] 588 · `mcpqa_audit_tool_risk_classification`
- [ ] 589 · `mcpqa_audit_disabled_tool_visibility`
- [ ] 590 · `mcpqa_audit_readonly_scope_behavior`
- [ ] 591 · `mcpqa_audit_drafts_only_scope`
- [ ] 592 · `mcpqa_audit_site_scope_isolation`
- [ ] 593 · `mcpqa_audit_approval_expiration`
- [ ] 594 · `mcpqa_audit_approval_replay_protection`
- [ ] 595 · `mcpqa_audit_rate_limit_configuration`
- [ ] 596 · `mcpqa_audit_dry_run_side_effects`
- [ ] 597 · `mcpqa_audit_rollback_conflicts`
- [ ] 598 · `mcpqa_audit_idempotency_keys`
- [ ] 599 · `mcpqa_audit_secret_redaction`
- [ ] 600 · `mcpqa_export_tool_coverage_matrix`

## 11. Ücretsiz / açık kaynak genişleme partisi 3 (601–900)

300 yeni aday; yalnızca ücretsiz çekirdek veya yerel açık kaynak uygulama kapsamı. Kaynak bağlantıları araştırma referansıdır, listelenen araç adlarının kaynaklarda bire bir var olduğunu veya Nexus'ta kesinlikle eksik olduğunu göstermez. Önce aktif ve kapalı native araçlar, vendor kaynakları, mevcut REST/CLI, önceki plan ve diğer dallarla davranış bazında eşleştir; eşdeğer varsa yeni araç yazma. WordPress.org eklentilerinde ücretsiz çekirdeği esas al; ücretli uzantı, ödeme duvarı, zorunlu API aboneliği veya lisans belirsizliği olan işlevi kabul etme. Harici gönderimler, üyelik, moderasyon, kişisel veriler, oturum iptalleri ve yayın işlemleri açık yetki/onay gerektirir. Önizlemeler yazmasız ve geri alınabilir plan üretir. Harita için yerel veri veya kullanım koşulları uygun ücretsiz tile kaynağı; sınırsız ücretsiz ağ hizmeti varsayılmaz. Font ve medya varlıklarının ayrı lisanslarını koru. Bu parti uygulama/test iddiası taşımaz.

### 41. Gutenberg blok varyasyonları

Ücretsiz araştırma referansı: https://github.com/WordPress/gutenberg

- [ ] 601 · `variation_list_registered_variations`
- [ ] 602 · `variation_inspect_default_variation`
- [ ] 603 · `variation_resolve_variation_scope`
- [ ] 604 · `variation_inspect_variation_attributes`
- [ ] 605 · `variation_preview_variation_markup`
- [ ] 606 · `variation_validate_variation_inner_blocks`
- [ ] 607 · `variation_compare_variation_defaults`
- [ ] 608 · `variation_preview_variation_switch`
- [ ] 609 · `variation_inspect_transform_rules`
- [ ] 610 · `variation_preview_block_transform`
- [ ] 611 · `variation_detect_deprecated_attributes`
- [ ] 612 · `variation_preview_deprecation_migration`
- [ ] 613 · `variation_validate_block_metadata`
- [ ] 614 · `variation_preview_variation_registration`
- [ ] 615 · `variation_export_variation_definition`

### 42. Pattern yaşam döngüsü

Ücretsiz araştırma referansı: https://github.com/WordPress/gutenberg

- [ ] 616 · `patternlife_inspect_pattern_dependencies`
- [ ] 617 · `patternlife_inspect_nested_pattern_references`
- [ ] 618 · `patternlife_detect_recursive_patterns`
- [ ] 619 · `patternlife_inspect_pattern_overrides`
- [ ] 620 · `patternlife_validate_override_names`
- [ ] 621 · `patternlife_preview_override_resolution`
- [ ] 622 · `patternlife_preview_pattern_detach`
- [ ] 623 · `patternlife_preview_pattern_replace_instances`
- [ ] 624 · `patternlife_preview_pattern_version_upgrade`
- [ ] 625 · `patternlife_compare_pattern_instances`
- [ ] 626 · `patternlife_find_pattern_instances_by_attribute`
- [ ] 627 · `patternlife_validate_pattern_category_mapping`
- [ ] 628 · `patternlife_preview_pattern_lock_settings`
- [ ] 629 · `patternlife_inspect_pattern_source_provenance`
- [ ] 630 · `patternlife_export_pattern_dependency_graph`

### 43. Navigasyon ve bilgi mimarisi

Ücretsiz araştırma referansı: https://github.com/WordPress/gutenberg

- [ ] 631 · `navflow_map_menu_to_page_hierarchy`
- [ ] 632 · `navflow_detect_unreachable_menu_items`
- [ ] 633 · `navflow_detect_duplicate_menu_destinations`
- [ ] 634 · `navflow_preview_breadcrumb_trail`
- [ ] 635 · `navflow_validate_breadcrumb_hierarchy`
- [ ] 636 · `navflow_inspect_menu_depth`
- [ ] 637 · `navflow_preview_menu_reparenting`
- [ ] 638 · `navflow_preview_menu_merge`
- [ ] 639 · `navflow_audit_mobile_menu_keyboard`
- [ ] 640 · `navflow_inspect_current_item_state`
- [ ] 641 · `navflow_preview_mega_menu_columns`
- [ ] 642 · `navflow_validate_menu_label_lengths`
- [ ] 643 · `navflow_compare_header_footer_navigation`
- [ ] 644 · `navflow_preview_contextual_subnavigation`
- [ ] 645 · `navflow_export_navigation_graph`

### 44. CSV veri aktarımı

Ücretsiz araştırma referansı: https://github.com/mholt/PapaParse

- [~] 646 · `csvdata_inspect_delimiter`
- [~] 647 · `csvdata_inspect_encoding`
- [~] 648 · `csvdata_profile_columns`
- [~] 649 · `csvdata_infer_column_types`
- [~] 650 · `csvdata_detect_duplicate_keys`
- [~] 651 · `csvdata_detect_missing_required_columns`
- [~] 652 · `csvdata_validate_column_mapping`
- [~] 653 · `csvdata_preview_row_transform`
- [ ] 654 · `csvdata_preview_upsert_conflicts`
- [ ] 655 · `csvdata_preview_taxonomy_mapping`
- [ ] 656 · `csvdata_preview_relationship_mapping`
- [ ] 657 · `csvdata_preview_attachment_mapping`
- [~] 658 · `csvdata_quarantine_invalid_rows`
- [~] 659 · `csvdata_export_rejected_rows`
- [~] 660 · `csvdata_generate_import_checkpoint`

### 45. İçerik dışa aktarımı ve taşınabilirlik

Ücretsiz araştırma referansı: https://github.com/wp-cli/export-command

- [ ] 661 · `portable_preview_wxr_selection`
- [ ] 662 · `portable_export_wxr_by_author`
- [ ] 663 · `portable_export_wxr_by_date`
- [ ] 664 · `portable_export_wxr_by_taxonomy`
- [ ] 665 · `portable_export_wxr_by_post_type`
- [ ] 666 · `portable_inspect_wxr_namespaces`
- [ ] 667 · `portable_validate_wxr_references`
- [ ] 668 · `portable_inspect_wxr_author_mapping`
- [ ] 669 · `portable_export_content_as_markdown`
- [ ] 670 · `portable_export_content_as_jsonl`
- [ ] 671 · `portable_export_content_as_csv`
- [ ] 672 · `portable_export_taxonomy_hierarchy`
- [ ] 673 · `portable_export_attachment_manifest`
- [ ] 674 · `portable_export_revisions_manifest`
- [ ] 675 · `portable_validate_export_roundtrip`

### 46. Yayın onayı ve editoryal iş akışı

Ücretsiz araştırma referansı: https://github.com/publishpress/PublishPress-Revisions

- [ ] 676 · `reviewflow_submit_revision_for_review`
- [ ] 677 · `reviewflow_list_pending_content_reviews`
- [ ] 678 · `reviewflow_assign_revision_reviewer`
- [ ] 679 · `reviewflow_add_internal_review_note`
- [ ] 680 · `reviewflow_request_revision_changes`
- [ ] 681 · `reviewflow_approve_revision_for_schedule`
- [ ] 682 · `reviewflow_reject_revision_proposal`
- [ ] 683 · `reviewflow_compare_proposed_published_revision`
- [ ] 684 · `reviewflow_preview_revision_schedule`
- [ ] 685 · `reviewflow_inspect_revision_review_history`
- [ ] 686 · `reviewflow_preview_revision_conflict`
- [ ] 687 · `reviewflow_resolve_revision_conflict`
- [ ] 688 · `reviewflow_validate_required_editorial_fields`
- [ ] 689 · `reviewflow_inspect_review_permission_matrix`
- [ ] 690 · `reviewflow_export_review_timeline`

### 47. RSS Atom ve içerik beslemeleri

Ücretsiz araştırma referansı: https://github.com/WordPress/wordpress-develop

- [ ] 691 · `feed_discover_feed_urls`
- [ ] 692 · `feed_validate_rss_xml`
- [ ] 693 · `feed_validate_atom_xml`
- [ ] 694 · `feed_inspect_feed_enclosures`
- [ ] 695 · `feed_inspect_feed_item_guids`
- [ ] 696 · `feed_detect_duplicate_feed_entries`
- [ ] 697 · `feed_inspect_feed_item_dates`
- [ ] 698 · `feed_preview_category_feed`
- [ ] 699 · `feed_preview_author_feed`
- [ ] 700 · `feed_preview_custom_post_type_feed`
- [ ] 701 · `feed_preview_feed_excerpt_rules`
- [ ] 702 · `feed_inspect_feed_cache_state`
- [ ] 703 · `feed_preview_feed_import_mapping`
- [ ] 704 · `feed_preview_feed_deduplication`
- [ ] 705 · `feed_export_feed_validation_report`

### 48. Federasyon ve ActivityPub

Ücretsiz araştırma referansı: https://github.com/Automattic/wordpress-activitypub

- [ ] 706 · `federation_inspect_actor_profile`
- [ ] 707 · `federation_validate_webfinger_response`
- [ ] 708 · `federation_inspect_nodeinfo_response`
- [ ] 709 · `federation_inspect_outbox_pagination`
- [ ] 710 · `federation_inspect_inbox_configuration`
- [ ] 711 · `federation_inspect_object_visibility`
- [ ] 712 · `federation_inspect_followers_count`
- [ ] 713 · `federation_inspect_delivery_queue`
- [ ] 714 · `federation_inspect_failed_deliveries`
- [ ] 715 · `federation_preview_federated_post`
- [ ] 716 · `federation_preview_federated_update`
- [ ] 717 · `federation_preview_federated_delete`
- [ ] 718 · `federation_audit_federation_optout`
- [ ] 719 · `federation_audit_federated_media_links`
- [ ] 720 · `federation_export_federation_diagnostics`

### 49. Statik site çıktısı

Ücretsiz araştırma referansı: https://github.com/Simply-Static/simply-static

- [ ] 721 · `staticweb_plan_static_crawl`
- [ ] 722 · `staticweb_inspect_static_eligible_routes`
- [~] 723 · `staticweb_preview_static_url_rewrite`
- [ ] 724 · `staticweb_detect_dynamic_route_dependencies`
- [ ] 725 · `staticweb_detect_server_form_dependencies`
- [ ] 726 · `staticweb_detect_authenticated_route_dependencies`
- [ ] 727 · `staticweb_preview_static_asset_collection`
- [~] 728 · `staticweb_validate_static_relative_links`
- [~] 729 · `staticweb_validate_static_external_links`
- [~] 730 · `staticweb_validate_static_canonical_urls`
- [ ] 731 · `staticweb_preview_static_404_page`
- [ ] 732 · `staticweb_generate_static_snapshot_archive`
- [ ] 733 · `staticweb_compare_static_snapshot_manifests`
- [ ] 734 · `staticweb_verify_static_preview_routes`
- [ ] 735 · `staticweb_export_static_deployment_manifest`

### 50. Erişilebilir içerik düzeltmeleri

Ücretsiz araştırma referansı: https://github.com/dequelabs/axe-core

- [ ] 736 · `accessfix_preview_heading_restructure`
- [ ] 737 · `accessfix_preview_descriptive_link_text`
- [ ] 738 · `accessfix_preview_button_accessible_name`
- [ ] 739 · `accessfix_preview_form_label_association`
- [ ] 740 · `accessfix_preview_landmark_markup`
- [ ] 741 · `accessfix_preview_skip_link_insertion`
- [ ] 742 · `accessfix_preview_table_scope_attributes`
- [ ] 743 · `accessfix_preview_table_caption`
- [ ] 744 · `accessfix_preview_decorative_image_alt`
- [ ] 745 · `accessfix_preview_language_attribute_correction`
- [ ] 746 · `accessfix_preview_focus_style_correction`
- [ ] 747 · `accessfix_preview_reduced_motion_style`
- [ ] 748 · `accessfix_preview_touch_target_spacing`
- [ ] 749 · `accessfix_preview_text_resize_layout`
- [ ] 750 · `accessfix_export_accessibility_remediation_patch`

### 51. Yerel font üretim hattı

Ücretsiz araştırma referansı: https://github.com/fonttools/fonttools

- [ ] 751 · `fontpipe_inspect_font_metadata`
- [ ] 752 · `fontpipe_inspect_font_unicode_coverage`
- [ ] 753 · `fontpipe_inspect_variable_font_axes`
- [ ] 754 · `fontpipe_detect_missing_locale_glyphs`
- [ ] 755 · `fontpipe_inspect_font_embedding_flags`
- [ ] 756 · `fontpipe_inspect_font_license_file`
- [ ] 757 · `fontpipe_preview_font_subset`
- [ ] 758 · `fontpipe_preview_woff2_conversion`
- [ ] 759 · `fontpipe_compare_font_metric_compatibility`
- [ ] 760 · `fontpipe_generate_font_face_preview`
- [ ] 761 · `fontpipe_generate_font_unicode_range_preview`
- [ ] 762 · `fontpipe_inspect_font_weight_mapping`
- [ ] 763 · `fontpipe_preview_font_fallback_metric_adjustment`
- [ ] 764 · `fontpipe_validate_font_asset_manifest`
- [ ] 765 · `fontpipe_export_font_subset_report`

### 52. SVG ve ikon sistemi

Ücretsiz araştırma referansı: https://github.com/svg/svgo

- [ ] 766 · `iconpipe_inspect_svg_viewbox`
- [ ] 767 · `iconpipe_inspect_svg_dimensions`
- [ ] 768 · `iconpipe_detect_svg_external_references`
- [ ] 769 · `iconpipe_detect_svg_script_nodes`
- [ ] 770 · `iconpipe_detect_svg_duplicate_ids`
- [ ] 771 · `iconpipe_preview_svg_sanitization`
- [ ] 772 · `iconpipe_preview_svg_optimization`
- [ ] 773 · `iconpipe_preview_svg_id_prefixing`
- [ ] 774 · `iconpipe_preview_svg_currentcolor_conversion`
- [ ] 775 · `iconpipe_preview_icon_sprite_creation`
- [ ] 776 · `iconpipe_preview_icon_sprite_subset`
- [ ] 777 · `iconpipe_validate_icon_accessible_title`
- [ ] 778 · `iconpipe_inspect_icon_stroke_consistency`
- [ ] 779 · `iconpipe_compare_svg_rendered_bounds`
- [ ] 780 · `iconpipe_export_icon_asset_manifest`

### 53. Harita ve coğrafi içerik

Ücretsiz araştırma referansı: https://github.com/Leaflet/Leaflet

- [~] 781 · `geodata_validate_geojson_geometry`
- [~] 782 · `geodata_inspect_geojson_properties`
- [~] 783 · `geodata_preview_marker_dataset`
- [ ] 784 · `geodata_preview_marker_clustering`
- [~] 785 · `geodata_preview_polyline_dataset`
- [~] 786 · `geodata_preview_polygon_dataset`
- [~] 787 · `geodata_calculate_dataset_bounds`
- [~] 788 · `geodata_validate_coordinate_ranges`
- [~] 789 · `geodata_detect_duplicate_locations`
- [~] 790 · `geodata_preview_map_accessible_list`
- [ ] 791 · `geodata_preview_map_keyboard_controls`
- [ ] 792 · `geodata_preview_geojson_simplification`
- [ ] 793 · `geodata_inspect_tile_attribution`
- [ ] 794 · `geodata_preview_local_map_assets`
- [~] 795 · `geodata_export_geojson_collection`

### 54. Veri tabloları ve grafikler

Ücretsiz araştırma referansı: https://github.com/chartjs/Chart.js

- [~] 796 · `dataviz_infer_numeric_series`
- [~] 797 · `dataviz_validate_chart_data`
- [~] 798 · `dataviz_preview_line_chart`
- [~] 799 · `dataviz_preview_bar_chart`
- [~] 800 · `dataviz_preview_scatter_chart`
- [~] 801 · `dataviz_preview_stacked_chart`
- [~] 802 · `dataviz_preview_doughnut_chart`
- [~] 803 · `dataviz_preview_data_table`
- [ ] 804 · `dataviz_preview_sortable_table`
- [ ] 805 · `dataviz_preview_filterable_table`
- [ ] 806 · `dataviz_preview_responsive_table`
- [~] 807 · `dataviz_preview_accessible_chart_summary`
- [ ] 808 · `dataviz_preview_chart_print_layout`
- [~] 809 · `dataviz_validate_chart_label_units`
- [ ] 810 · `dataviz_export_chart_data_contract`

### 55. Ücretsiz form giriş kutusu

Ücretsiz araştırma referansı: https://wordpress.org/plugins/flamingo/

- [ ] 811 · `inboxforms_list_saved_form_messages`
- [ ] 812 · `inboxforms_inspect_saved_message_schema`
- [ ] 813 · `inboxforms_get_redacted_message_details`
- [ ] 814 · `inboxforms_preview_message_tag_assignment`
- [ ] 815 · `inboxforms_preview_message_status_change`
- [ ] 816 · `inboxforms_preview_message_deduplication`
- [ ] 817 · `inboxforms_preview_message_retention_cleanup`
- [ ] 818 · `inboxforms_preview_message_csv_export`
- [ ] 819 · `inboxforms_inspect_spam_folder_counts`
- [ ] 820 · `inboxforms_inspect_message_source_form_mapping`
- [ ] 821 · `inboxforms_inspect_contact_record_links`
- [ ] 822 · `inboxforms_preview_contact_merge`
- [ ] 823 · `inboxforms_preview_honeypot_field_configuration`
- [ ] 824 · `inboxforms_preview_local_submission_rate_limits`
- [ ] 825 · `inboxforms_export_redacted_inbox_statistics`

### 56. Topluluk ve forum (bbPress)

Ücretsiz araştırma referansı: https://wordpress.org/plugins/bbpress/

- [ ] 826 · `forum_list_forum_hierarchy`
- [ ] 827 · `forum_inspect_topic_status`
- [ ] 828 · `forum_inspect_topic_reply_tree`
- [ ] 829 · `forum_preview_forum_creation`
- [ ] 830 · `forum_preview_topic_move`
- [ ] 831 · `forum_preview_topic_merge`
- [ ] 832 · `forum_preview_topic_split`
- [ ] 833 · `forum_preview_topic_close`
- [ ] 834 · `forum_preview_topic_sticky_state`
- [ ] 835 · `forum_inspect_forum_visibility`
- [ ] 836 · `forum_inspect_forum_role_matrix`
- [ ] 837 · `forum_inspect_reported_topic_candidates`
- [ ] 838 · `forum_inspect_orphan_replies`
- [ ] 839 · `forum_preview_forum_subscription_cleanup`
- [ ] 840 · `forum_export_forum_structure`

### 57. Ücretsiz sosyal topluluk (BuddyPress)

Ücretsiz araştırma referansı: https://wordpress.org/plugins/buddypress/

- [ ] 841 · `community_inspect_enabled_components`
- [ ] 842 · `community_inspect_profile_field_groups`
- [ ] 843 · `community_preview_profile_field_creation`
- [ ] 844 · `community_preview_profile_visibility_rules`
- [ ] 845 · `community_list_public_groups`
- [ ] 846 · `community_inspect_group_membership_policy`
- [ ] 847 · `community_preview_group_creation`
- [ ] 848 · `community_preview_group_role_change`
- [ ] 849 · `community_inspect_activity_visibility`
- [ ] 850 · `community_inspect_activity_comment_tree`
- [ ] 851 · `community_preview_activity_moderation`
- [ ] 852 · `community_inspect_notification_preferences`
- [ ] 853 · `community_inspect_friendship_settings`
- [ ] 854 · `community_preview_inactive_group_cleanup`
- [ ] 855 · `community_export_community_aggregate_stats`

### 58. Ücretsiz eğitim çekirdeği (LearnPress)

Ücretsiz araştırma referansı: https://wordpress.org/plugins/learnpress/

- [ ] 856 · `learning_list_course_curriculum`
- [ ] 857 · `learning_inspect_course_structure`
- [ ] 858 · `learning_inspect_lesson_content`
- [ ] 859 · `learning_inspect_quiz_question_types`
- [ ] 860 · `learning_preview_course_creation`
- [ ] 861 · `learning_preview_curriculum_reorder`
- [ ] 862 · `learning_preview_lesson_creation`
- [ ] 863 · `learning_preview_quiz_creation`
- [ ] 864 · `learning_preview_question_bank_import`
- [ ] 865 · `learning_inspect_course_prerequisite_support`
- [ ] 866 · `learning_inspect_course_enrollment_status`
- [ ] 867 · `learning_inspect_lesson_completion_state`
- [ ] 868 · `learning_inspect_quiz_attempt_summary`
- [ ] 869 · `learning_validate_course_navigation`
- [ ] 870 · `learning_export_course_content_manifest`

### 59. Oturum ve hesap güvenliği

Ücretsiz araştırma referansı: https://github.com/WordPress/two-factor

- [ ] 871 · `accountsec_inspect_two_factor_provider_availability`
- [ ] 872 · `accountsec_inspect_two_factor_enrollment_state`
- [ ] 873 · `accountsec_inspect_session_expiration_policy`
- [ ] 874 · `accountsec_list_redacted_application_password_metadata`
- [ ] 875 · `accountsec_inspect_application_password_usage`
- [ ] 876 · `accountsec_preview_application_password_revocation`
- [ ] 877 · `accountsec_inspect_user_session_metadata`
- [ ] 878 · `accountsec_preview_session_revocation`
- [ ] 879 · `accountsec_inspect_password_reset_configuration`
- [ ] 880 · `accountsec_audit_registration_policy`
- [ ] 881 · `accountsec_inspect_login_cookie_configuration`
- [ ] 882 · `accountsec_audit_login_redirect_targets`
- [ ] 883 · `accountsec_inspect_account_recovery_options`
- [ ] 884 · `accountsec_audit_user_enumeration_exposure`
- [ ] 885 · `accountsec_export_account_security_summary`

### 60. WordPress yerelleştirme ve gettext

Ücretsiz araştırma referansı: https://github.com/wp-cli/language-command

- [ ] 886 · `locale_inspect_available_language_packs`
- [ ] 887 · `locale_inspect_installed_language_pack_versions`
- [ ] 888 · `locale_inspect_translation_update_status`
- [ ] 889 · `locale_inspect_textdomain_loading`
- [ ] 890 · `locale_validate_po_catalog`
- [ ] 891 · `locale_validate_mo_catalog`
- [ ] 892 · `locale_detect_missing_plural_forms`
- [ ] 893 · `locale_detect_missing_translation_placeholders`
- [ ] 894 · `locale_detect_inconsistent_translation_placeholders`
- [ ] 895 · `locale_detect_untranslated_strings`
- [ ] 896 · `locale_preview_po_catalog_merge`
- [ ] 897 · `locale_preview_translation_catalog_diff`
- [ ] 898 · `locale_preview_language_pack_install`
- [ ] 899 · `locale_preview_user_locale_change`
- [ ] 900 · `locale_export_translation_coverage_report`

## 12. Ücretsiz / açık kaynak genişleme partisi 4 (901–1200)

300 yeni aday; ücretsiz çekirdek veya yerel açık kaynak uygulamalarla sınırlıdır. Referanslar ilgili proje ve API araştırması içindir; adlar önerilen Nexus yetenekleridir, kaynak projelerin bire bir MCP araç adları değildir. Bu liste eksiklerin davranış bazında doğrulanması ve mevcut araçlarla birleştirilmesi öncesindeki planlama envanteridir. Mevcut native vendor, kapalı araçlar, WP-CLI/REST ve diğer dallarla eşdeğerlik kontrolü şarttır. Ücretsiz yol ve lisans doğrulanamazsa aday çıkarılır. Harici hizmet aboneliği veya ücretli Pro özelliği zorunlu tutulmaz; self-hosted altyapı ve işlem kaynakları ayrıca değerlendirilir. FFmpeg derleme seçenekleri, PDF fontları, medya/codec hakları ve yerel model ağırlıklarının lisansları ayrı incelenir. İzinli hedef, veri maskeleme, süre/boyut sınırı, onay, revizyon ve geri alma kuralları geçerlidir; önizlemeler canlı nesneleri değiştirmez. Bu parti kurulum veya başarılı test iddiası taşımaz.

### 61. WordPress komut satırı ve veri geçişi

Ücretsiz araştırma referansı: https://github.com/wp-cli/wp-cli

- [ ] 901 · `wpops_preview_serialized_search_replace`
- [ ] 902 · `wpops_inspect_serialized_value_types`
- [ ] 903 · `wpops_detect_serialization_corruption`
- [ ] 904 · `wpops_preview_url_migration`
- [ ] 905 · `wpops_preview_domain_migration`
- [ ] 906 · `wpops_preview_upload_path_migration`
- [ ] 907 · `wpops_inspect_rewrite_rule_matches`
- [ ] 908 · `wpops_inspect_registered_query_vars`
- [ ] 909 · `wpops_preview_permalink_migration`
- [ ] 910 · `wpops_inspect_rewrite_endpoints`
- [ ] 911 · `wpops_inspect_transient_expiration_distribution`
- [ ] 912 · `wpops_inspect_option_type_distribution`
- [ ] 913 · `wpops_inspect_term_count_drift`
- [ ] 914 · `wpops_preview_term_recount`
- [ ] 915 · `wpops_export_migration_dryrun_report`

### 62. WordPress HTTP API ve dış bağlantı teşhisi

Ücretsiz araştırma referansı: https://github.com/WordPress/wordpress-develop

- [ ] 916 · `wphttp_inspect_http_api_transport`
- [ ] 917 · `wphttp_inspect_proxy_configuration_redacted`
- [ ] 918 · `wphttp_inspect_http_timeout_policy`
- [ ] 919 · `wphttp_inspect_ssl_verification_policy`
- [ ] 920 · `wphttp_inspect_blocked_external_hosts`
- [ ] 921 · `wphttp_audit_loopback_requests`
- [ ] 922 · `wphttp_inspect_dns_resolution_for_allowed_host`
- [ ] 923 · `wphttp_test_http_head_request`
- [ ] 924 · `wphttp_test_http_range_support`
- [ ] 925 · `wphttp_inspect_content_encoding_support`
- [ ] 926 · `wphttp_audit_http_retry_policy`
- [ ] 927 · `wphttp_inspect_http_error_distribution`
- [ ] 928 · `wphttp_inspect_oembed_provider_allowlist`
- [ ] 929 · `wphttp_audit_outbound_request_destinations`
- [ ] 930 · `wphttp_export_http_transport_diagnostics`

### 63. Ücretsiz PDF ve baskı üretimi

Ücretsiz araştırma referansı: https://github.com/dompdf/dompdf

- [ ] 931 · `printdoc_preview_post_print_styles`
- [ ] 932 · `printdoc_preview_page_breaks`
- [ ] 933 · `printdoc_preview_print_header_footer`
- [ ] 934 · `printdoc_preview_document_page_size`
- [ ] 935 · `printdoc_preview_document_margins`
- [ ] 936 · `printdoc_preview_document_page_numbers`
- [ ] 937 · `printdoc_inspect_pdf_font_support`
- [ ] 938 · `printdoc_validate_pdf_image_references`
- [ ] 939 · `printdoc_render_local_pdf_preview`
- [ ] 940 · `printdoc_inspect_pdf_metadata`
- [ ] 941 · `printdoc_validate_pdf_text_extraction`
- [ ] 942 · `printdoc_audit_pdf_link_targets`
- [ ] 943 · `printdoc_preview_print_table_pagination`
- [ ] 944 · `printdoc_compare_print_screen_content`
- [ ] 945 · `printdoc_export_pdf_render_report`

### 64. Yerel video ve ses işleme

Ücretsiz araştırma referansı: https://github.com/FFmpeg/FFmpeg

- [ ] 946 · `avpipe_inspect_video_codec`
- [ ] 947 · `avpipe_inspect_audio_codec`
- [ ] 948 · `avpipe_inspect_media_duration`
- [ ] 949 · `avpipe_inspect_video_frame_rate`
- [ ] 950 · `avpipe_inspect_audio_channel_layout`
- [ ] 951 · `avpipe_detect_video_black_frames`
- [ ] 952 · `avpipe_detect_audio_silence`
- [ ] 953 · `avpipe_preview_video_trim`
- [ ] 954 · `avpipe_preview_audio_normalization`
- [ ] 955 · `avpipe_preview_video_transcode`
- [ ] 956 · `avpipe_preview_audio_transcode`
- [ ] 957 · `avpipe_generate_waveform_preview`
- [ ] 958 · `avpipe_generate_video_contact_sheet`
- [ ] 959 · `avpipe_validate_caption_timestamps`
- [ ] 960 · `avpipe_export_av_processing_manifest`

### 65. Altyazı ve transkript erişilebilirliği

Ücretsiz araştırma referansı: https://github.com/SubtitleEdit/subtitleedit

- [~] 961 · `captionqa_parse_srt_cues`
- [~] 962 · `captionqa_parse_vtt_cues`
- [~] 963 · `captionqa_validate_cue_sequence`
- [~] 964 · `captionqa_detect_overlapping_cues`
- [~] 965 · `captionqa_detect_caption_reading_speed`
- [~] 966 · `captionqa_detect_caption_line_length`
- [~] 967 · `captionqa_detect_missing_speaker_labels`
- [ ] 968 · `captionqa_inspect_caption_language`
- [~] 969 · `captionqa_preview_caption_time_shift`
- [ ] 970 · `captionqa_preview_caption_split`
- [ ] 971 · `captionqa_preview_caption_merge`
- [~] 972 · `captionqa_preview_srt_to_vtt`
- [~] 973 · `captionqa_preview_vtt_to_srt`
- [~] 974 · `captionqa_preview_transcript_html`
- [ ] 975 · `captionqa_export_caption_quality_report`

### 66. WordPress medya oynatıcıları

Ücretsiz araştırma referansı: https://github.com/videojs/video.js

- [ ] 976 · `player_inspect_video_source_variants`
- [ ] 977 · `player_validate_mime_source_mapping`
- [ ] 978 · `player_inspect_audio_source_variants`
- [ ] 979 · `player_preview_video_player_skin`
- [ ] 980 · `player_preview_audio_playlist`
- [ ] 981 · `player_preview_video_chapter_navigation`
- [ ] 982 · `player_preview_caption_track_selector`
- [ ] 983 · `player_audit_player_keyboard_controls`
- [ ] 984 · `player_audit_player_autoplay_policy`
- [ ] 985 · `player_audit_player_poster_loading`
- [ ] 986 · `player_audit_player_fullscreen_behavior`
- [ ] 987 · `player_audit_player_mobile_layout`
- [ ] 988 · `player_audit_player_fallback_links`
- [ ] 989 · `player_validate_local_hls_manifest`
- [ ] 990 · `player_export_player_configuration`

### 67. İçerik araması ve açık kaynak arama sunucusu

Ücretsiz araştırma referansı: https://github.com/meilisearch/meilisearch

- [ ] 991 · `searchinfra_inspect_index_settings`
- [ ] 992 · `searchinfra_inspect_index_document_counts`
- [ ] 993 · `searchinfra_preview_index_document_mapping`
- [ ] 994 · `searchinfra_preview_filterable_attributes`
- [ ] 995 · `searchinfra_preview_sortable_attributes`
- [ ] 996 · `searchinfra_preview_synonym_dictionary`
- [ ] 997 · `searchinfra_preview_stopword_dictionary`
- [ ] 998 · `searchinfra_preview_typo_tolerance_settings`
- [ ] 999 · `searchinfra_inspect_index_task_status`
- [ ] 1000 · `searchinfra_test_index_filter_queries`
- [ ] 1001 · `searchinfra_test_index_sort_queries`
- [ ] 1002 · `searchinfra_compare_index_and_wp_counts`
- [ ] 1003 · `searchinfra_preview_index_rebuild`
- [ ] 1004 · `searchinfra_export_search_index_schema`
- [ ] 1005 · `searchinfra_export_index_task_diagnostics`

### 68. JSON-LD ve ürün yapılandırılmış verisi

Ücretsiz araştırma referansı: https://github.com/schemaorg/schemaorg

- [~] 1006 · `structured_inspect_jsonld_nodes`
- [~] 1007 · `structured_validate_jsonld_context`
- [~] 1008 · `structured_validate_jsonld_type_names`
- [~] 1009 · `structured_detect_duplicate_entity_ids`
- [~] 1010 · `structured_validate_breadcrumb_schema`
- [~] 1011 · `structured_validate_organization_schema`
- [~] 1012 · `structured_validate_local_business_schema`
- [~] 1013 · `structured_validate_article_schema`
- [~] 1014 · `structured_validate_product_schema`
- [~] 1015 · `structured_validate_offer_schema`
- [~] 1016 · `structured_validate_event_schema`
- [~] 1017 · `structured_validate_faq_schema`
- [~] 1018 · `structured_validate_recipe_schema`
- [~] 1019 · `structured_preview_schema_graph_merge`
- [~] 1020 · `structured_export_structured_data_findings`

### 69. Ücretsiz etkinlik takvimi ve iCalendar

Ücretsiz araştırma referansı: https://github.com/ical4j/ical4j

- [ ] 1021 · `ical_parse_ics_calendar`
- [ ] 1022 · `ical_validate_ics_syntax`
- [ ] 1023 · `ical_inspect_event_timezone`
- [ ] 1024 · `ical_inspect_recurrence_rule`
- [ ] 1025 · `ical_preview_recurrence_expansion`
- [ ] 1026 · `ical_detect_calendar_overlaps`
- [ ] 1027 · `ical_detect_duplicate_event_uid`
- [ ] 1028 · `ical_preview_ics_import_mapping`
- [ ] 1029 · `ical_preview_ics_export_selection`
- [ ] 1030 · `ical_preview_recurring_event_exceptions`
- [ ] 1031 · `ical_validate_all_day_event_dates`
- [ ] 1032 · `ical_validate_event_duration`
- [ ] 1033 · `ical_preview_calendar_month_grid`
- [ ] 1034 · `ical_preview_calendar_agenda`
- [ ] 1035 · `ical_export_calendar_feed_diagnostics`

### 70. Yerel e-ticaret belge ve vergi denetimi

Ücretsiz araştırma referansı: https://github.com/woocommerce/woocommerce

- [ ] 1036 · `shopdoc_inspect_order_item_tax_breakdown`
- [ ] 1037 · `shopdoc_inspect_order_rounding_policy`
- [ ] 1038 · `shopdoc_validate_currency_precision`
- [ ] 1039 · `shopdoc_detect_inconsistent_order_totals`
- [ ] 1040 · `shopdoc_inspect_shipping_tax_totals`
- [ ] 1041 · `shopdoc_inspect_coupon_application_order`
- [ ] 1042 · `shopdoc_inspect_order_fee_breakdown`
- [ ] 1043 · `shopdoc_inspect_refund_balance`
- [ ] 1044 · `shopdoc_preview_order_receipt_layout`
- [ ] 1045 · `shopdoc_preview_order_packing_list`
- [ ] 1046 · `shopdoc_preview_product_price_display`
- [ ] 1047 · `shopdoc_preview_tax_display_comparison`
- [ ] 1048 · `shopdoc_validate_checkout_address_fields`
- [ ] 1049 · `shopdoc_audit_guest_checkout_policy`
- [ ] 1050 · `shopdoc_export_redacted_tax_summary`

### 71. WordPress yorum ve moderasyon

Ücretsiz araştırma referansı: https://github.com/WordPress/wordpress-develop

- [ ] 1051 · `commentqa_inspect_comment_thread_depth`
- [ ] 1052 · `commentqa_detect_orphan_comment_parents`
- [ ] 1053 · `commentqa_detect_duplicate_comment_candidates`
- [ ] 1054 · `commentqa_inspect_comment_link_count_distribution`
- [ ] 1055 · `commentqa_inspect_comment_moderation_policy`
- [ ] 1056 · `commentqa_audit_comment_author_url_safety`
- [ ] 1057 · `commentqa_audit_comment_reply_visibility`
- [ ] 1058 · `commentqa_preview_comment_thread_reparenting`
- [ ] 1059 · `commentqa_preview_comment_bulk_status_change`
- [ ] 1060 · `commentqa_preview_comment_anonymization`
- [ ] 1061 · `commentqa_preview_comment_retention_cleanup`
- [ ] 1062 · `commentqa_inspect_pingback_configuration`
- [ ] 1063 · `commentqa_inspect_trackback_configuration`
- [ ] 1064 · `commentqa_inspect_comment_notification_rules`
- [ ] 1065 · `commentqa_export_comment_moderation_summary`

### 72. Ücretsiz WP-CLI paketleri ve sağlık kontrolleri

Ücretsiz araştırma referansı: https://github.com/wp-cli/doctor-command

- [ ] 1066 · `healthops_inspect_available_doctor_checks`
- [ ] 1067 · `healthops_evaluate_cron_health`
- [ ] 1068 · `healthops_evaluate_disk_space_health`
- [ ] 1069 · `healthops_evaluate_database_connection_health`
- [ ] 1070 · `healthops_evaluate_object_cache_health`
- [ ] 1071 · `healthops_evaluate_php_extension_requirements`
- [ ] 1072 · `healthops_evaluate_php_memory_limit_health`
- [ ] 1073 · `healthops_evaluate_upload_limits_health`
- [ ] 1074 · `healthops_evaluate_temp_directory_health`
- [ ] 1075 · `healthops_evaluate_filesystem_writeability_health`
- [ ] 1076 · `healthops_evaluate_core_update_health`
- [ ] 1077 · `healthops_evaluate_plugin_update_health`
- [ ] 1078 · `healthops_evaluate_theme_update_health`
- [ ] 1079 · `healthops_evaluate_timezone_configuration_health`
- [ ] 1080 · `healthops_export_doctor_check_results`

### 73. Redis ve nesne önbelleği

Ücretsiz araştırma referansı: https://github.com/rhubarbgroup/redis-cache

- [ ] 1081 · `objectcache_inspect_cache_backend_version`
- [ ] 1082 · `objectcache_inspect_cache_connection_status`
- [ ] 1083 · `objectcache_inspect_cache_key_prefix`
- [ ] 1084 · `objectcache_inspect_cache_group_configuration`
- [ ] 1085 · `objectcache_inspect_cache_memory_usage`
- [ ] 1086 · `objectcache_inspect_cache_eviction_policy`
- [ ] 1087 · `objectcache_inspect_cache_hit_ratio`
- [ ] 1088 · `objectcache_inspect_cache_expiration_policy`
- [ ] 1089 · `objectcache_inspect_cache_serialization_support`
- [ ] 1090 · `objectcache_inspect_cache_compression_support`
- [ ] 1091 · `objectcache_detect_cache_prefix_collision`
- [ ] 1092 · `objectcache_preview_cache_group_invalidation`
- [ ] 1093 · `objectcache_preview_cache_namespace_flush`
- [ ] 1094 · `objectcache_compare_cached_uncached_response`
- [ ] 1095 · `objectcache_export_cache_backend_diagnostics`

### 74. CDN olmadan yerel asset derleme

Ücretsiz araştırma referansı: https://github.com/evanw/esbuild

- [ ] 1096 · `assetbuild_inspect_module_entrypoints`
- [ ] 1097 · `assetbuild_map_javascript_import_graph`
- [ ] 1098 · `assetbuild_map_css_import_graph`
- [~] 1099 · `assetbuild_detect_circular_module_imports`
- [~] 1100 · `assetbuild_detect_unresolved_imports`
- [ ] 1101 · `assetbuild_inspect_bundle_dependency_sizes`
- [ ] 1102 · `assetbuild_preview_js_minification`
- [ ] 1103 · `assetbuild_preview_css_minification`
- [ ] 1104 · `assetbuild_preview_tree_shaking`
- [ ] 1105 · `assetbuild_preview_code_splitting`
- [~] 1106 · `assetbuild_preview_content_hash_filenames`
- [~] 1107 · `assetbuild_preview_asset_dependency_manifest`
- [~] 1108 · `assetbuild_validate_asset_public_paths`
- [ ] 1109 · `assetbuild_validate_browser_target_compatibility`
- [~] 1110 · `assetbuild_export_bundle_analysis`

### 75. Ücretsiz eklenti bağımlılık ve güncelleme planı

Ücretsiz araştırma referansı: https://github.com/WordPress/wordpress-develop

- [ ] 1111 · `pluginlife_inspect_plugin_required_wp_version`
- [ ] 1112 · `pluginlife_inspect_plugin_required_php_version`
- [ ] 1113 · `pluginlife_inspect_plugin_dependency_graph`
- [ ] 1114 · `pluginlife_detect_plugin_dependency_cycles`
- [ ] 1115 · `pluginlife_detect_missing_plugin_dependencies`
- [ ] 1116 · `pluginlife_preview_plugin_activation_order`
- [ ] 1117 · `pluginlife_preview_plugin_deactivation_impact`
- [ ] 1118 · `pluginlife_inspect_plugin_update_changelog`
- [ ] 1119 · `pluginlife_inspect_plugin_update_requirements`
- [ ] 1120 · `pluginlife_preview_plugin_upgrade_plan`
- [ ] 1121 · `pluginlife_preview_plugin_rollback_plan`
- [ ] 1122 · `pluginlife_inspect_plugin_network_activation_impact`
- [ ] 1123 · `pluginlife_detect_duplicate_plugin_slugs`
- [ ] 1124 · `pluginlife_inspect_plugin_mu_status`
- [ ] 1125 · `pluginlife_export_plugin_dependency_inventory`

### 76. Ücretsiz tema geliştirme ve şablon denetimi

Ücretsiz araştırma referansı: https://github.com/WordPress/theme-check

- [ ] 1126 · `templatelife_inspect_child_theme_parent_mapping`
- [ ] 1127 · `templatelife_inspect_template_file_references`
- [ ] 1128 · `templatelife_detect_missing_template_parts`
- [ ] 1129 · `templatelife_detect_duplicate_template_slugs`
- [ ] 1130 · `templatelife_inspect_template_post_type_scope`
- [ ] 1131 · `templatelife_preview_template_assignment_changes`
- [ ] 1132 · `templatelife_preview_template_part_replacement`
- [ ] 1133 · `templatelife_inspect_template_customization_status`
- [ ] 1134 · `templatelife_preview_template_reset_to_theme`
- [ ] 1135 · `templatelife_preview_child_theme_override_diff`
- [ ] 1136 · `templatelife_inspect_classic_theme_support_flags`
- [ ] 1137 · `templatelife_inspect_theme_script_dependencies`
- [ ] 1138 · `templatelife_validate_theme_screenshot_metadata`
- [ ] 1139 · `templatelife_audit_theme_textdomain_loading`
- [ ] 1140 · `templatelife_export_template_override_manifest`

### 77. Yerel tarayıcı ağ ve hata teşhisi

Ücretsiz araştırma referansı: https://github.com/microsoft/playwright

- [ ] 1141 · `browserqa_capture_console_errors`
- [ ] 1142 · `browserqa_capture_unhandled_page_errors`
- [ ] 1143 · `browserqa_capture_failed_network_requests`
- [ ] 1144 · `browserqa_inspect_document_ready_state`
- [ ] 1145 · `browserqa_inspect_dynamic_import_failures`
- [ ] 1146 · `browserqa_inspect_csp_violation_events`
- [ ] 1147 · `browserqa_detect_duplicate_dom_ids`
- [ ] 1148 · `browserqa_inspect_iframe_load_status`
- [ ] 1149 · `browserqa_inspect_local_storage_usage`
- [ ] 1150 · `browserqa_inspect_session_storage_usage`
- [ ] 1151 · `browserqa_inspect_service_worker_registration`
- [ ] 1152 · `browserqa_inspect_browser_permission_requests`
- [ ] 1153 · `browserqa_test_page_with_javascript_disabled`
- [ ] 1154 · `browserqa_test_page_under_slow_connection`
- [ ] 1155 · `browserqa_export_sanitized_browser_trace`

### 78. Erişilebilir renk ve tasarım token hesabı

Ücretsiz araştırma referansı: https://github.com/culori/culori

- [~] 1156 · `colorqa_convert_color_spaces`
- [~] 1157 · `colorqa_calculate_relative_luminance`
- [~] 1158 · `colorqa_calculate_palette_contrast_matrix`
- [~] 1159 · `colorqa_detect_out_of_gamut_colors`
- [~] 1160 · `colorqa_preview_oklch_palette_steps`
- [ ] 1161 · `colorqa_preview_color_temperature_variants`
- [ ] 1162 · `colorqa_preview_semantic_color_roles`
- [ ] 1163 · `colorqa_preview_dark_theme_palette`
- [ ] 1164 · `colorqa_preview_color_vision_simulation`
- [~] 1165 · `colorqa_inspect_gradient_stop_contrast`
- [~] 1166 · `colorqa_preview_color_token_aliases`
- [~] 1167 · `colorqa_validate_color_token_references`
- [~] 1168 · `colorqa_compare_palette_perceptual_distance`
- [ ] 1169 · `colorqa_preview_contrast_preserving_color_adjustments`
- [ ] 1170 · `colorqa_export_color_accessibility_manifest`

### 79. Müşteri düzenleme alanı ve önizleme sözleşmesi

Ücretsiz araştırma referansı: https://github.com/WordPress/gutenberg

- [ ] 1171 · `editcontract_inspect_block_content_attributes`
- [ ] 1172 · `editcontract_inspect_block_presentation_attributes`
- [ ] 1173 · `editcontract_inspect_content_only_editing_support`
- [ ] 1174 · `editcontract_inspect_block_lock_inheritance`
- [ ] 1175 · `editcontract_inspect_template_lock_inheritance`
- [ ] 1176 · `editcontract_preview_content_only_mode`
- [ ] 1177 · `editcontract_preview_allowed_blocks_policy`
- [ ] 1178 · `editcontract_preview_customer_editor_role_policy`
- [ ] 1179 · `editcontract_detect_hardcoded_customer_text`
- [ ] 1180 · `editcontract_detect_hardcoded_customer_image_urls`
- [ ] 1181 · `editcontract_detect_unbound_dynamic_business_values`
- [ ] 1182 · `editcontract_inspect_editor_placeholder_behavior`
- [ ] 1183 · `editcontract_inspect_editor_help_text_coverage`
- [ ] 1184 · `editcontract_validate_content_presentation_separation`
- [ ] 1185 · `editcontract_export_customer_editing_contract`

### 80. Yerel semantik içerik keşfi

Ücretsiz araştırma referansı: https://github.com/ggml-org/llama.cpp

- [ ] 1186 · `semanticlocal_inspect_local_model_availability`
- [ ] 1187 · `semanticlocal_inspect_local_model_license_metadata`
- [ ] 1188 · `semanticlocal_inspect_embedding_dimension`
- [~] 1189 · `semanticlocal_validate_embedding_input_limits`
- [~] 1190 · `semanticlocal_preview_content_chunking`
- [~] 1191 · `semanticlocal_preview_heading_aware_chunking`
- [ ] 1192 · `semanticlocal_preview_metadata_filter_mapping`
- [ ] 1193 · `semanticlocal_inspect_local_index_storage`
- [ ] 1194 · `semanticlocal_estimate_local_embedding_resource_usage`
- [~] 1195 · `semanticlocal_compare_chunk_overlap_settings`
- [ ] 1196 · `semanticlocal_test_semantic_query_fixture`
- [ ] 1197 · `semanticlocal_inspect_embedding_version_drift`
- [ ] 1198 · `semanticlocal_preview_incremental_reindex_plan`
- [ ] 1199 · `semanticlocal_preview_index_delete_scope`
- [ ] 1200 · `semanticlocal_export_local_retrieval_diagnostics`
