# TFV Dynamic Studio: WordPress ve Claude Skills Uyumluluk Denetimi

**Tarih:** 11 Kasım 2026  
**Kapsam:** `furesat/tfv-dynamic-studio` ana dalı (kodda 0.8.1); WordPress Agent Skills arşiv PR #31, Anthropic Skills arşiv PR #32.  
**Yöntem:** Salt okunur statik kaynak incelemesi. Kurallar, AI kılavuzu, düzenlenebilirlik denetçisi, Blueprint/Designer akışları, konvertör ve testler incelendi; iki koleksiyonun `SKILL.md` girişleri ve seçilmiş kritik referanslar değerlendirildi. Canlı sitede yazma, deploy, otomatik skill çalıştırma veya müşterinin gerçek arayüzünde uçtan uca test yapılmadı.

### Arşiv aktarımı sonrası durum (11 Kasım 2026)

Bu raporun PR statüleri ve kaynak kod bağlantıları inceleme anına aittir. İncelemeden sonra **PR #31** (`566e4f86b806f500bf24b7d8811e0b19c5d47e14`) ve **PR #32** (`efde7c9d091ab27cda47fac42bd6a4b18bc083df`) ana dala birleştirilmiştir. İki kaynak arşivi **yalnızca `research/` altında** saklanır. İnceleme, **0.8.1** sürümünün kaynak dosyalarına dayalıdır; bu aktarım herhangi bir skill'i TFV çalışma zamanında etkinleştirmez veya müşteri düzenlenebilirliği testinden geçtiğini iddia etmez.

## 1. Yönetici özeti

**Karar: Kaynak arşivi olarak KABUL, müşteriye site üreten aktif skill olarak KOŞULLU.** İki PR’daki içerikler güvenilir bir referans stoğu sağlayabilir. Ancak kaynaklarda tarif edilen çıktı formatı her zaman TFV’nin Gutenberg üzerinden tam düzenlenebilirlik ilkesini sağlamaz. Özellikle Claude’un tek HTML dosyası / React / Tailwind / CSS oluşturan akışlarının direkt WordPress sayfasına aktarılması bu ilkeyle çelişir.

- **WordPress koleksiyonu:** 195 takip edilen dosya, **20** `skills/*/SKILL.md` (önceki konuşmadaki “19 skill” ifadesinin düzeltilmiş sayısı). Gutenberg blokları, theme.json, blok kalıpları, Abilities ve Interactivity API odaklı skill’ler TFV ile en güçlü örtüşen kaynaklardır.
- **Anthropic koleksiyonu:** 446 takip edilen dosya, **19** aktif skill klasörü + örnek `template/SKILL.md`. En yararlı kaynaklar `frontend-design`, `theme-factory`, `skill-creator`, `webapp-testing` ve ihtiyaca göre `mcp-builder`dır. `web-artifacts-builder`, `algorithmic-art` ve benzerleri çıktı dönüşümü olmadan TFV sayfası üretmemelidir.
- **PR durumları (inceleme anında):** #31 ve #32 açık, henüz ana dala birleştirilmemiş. Arşivlerin kendisi etkin WordPress özelliği değil ve mevcut `bin/build-zip.mjs` paketleme izin listesi `research/` dizinini kapsamaz.
- **En önemli teknik açık:** Mevcut `audit-editability` puanı, kullanıcının tüm alanları gerçekten WordPress editöründen değiştirebildiğini kanıtlamaz. Yalnızca belli statik işaretleri kontrol eder.
- **Önerilen mimari:** Skill → TFV kuralları / güvenlik filtresi → tasarım planı → TFV Blueprint veya Gutenberg blokları → doğrulama → müşteri edit testi → görsel kontrol → insan onayı → yayın.

## 2. Müşteri düzenlemesi için bağlayıcı TFV kuralları

Aşağıdaki kurallar doğrudan `AGENTS.md`, `docs/platform/AGENTS.md` ve `includes/ai-guide.md` kaynaklarından türetilmiştir:

1. **Görsel editör:** Metin, görsel, buton/link, kartlar, sıralama, boşluk, renk, tipografi, mobil davranış, header/footer ve menü sıradan yetkili kullanıcı tarafından Gutenberg / Site Editor içinden yönetilebilmeli. Salt AI ile değişen tasarım başarısızdır.
2. **Yerel bloklar:** `core/*` veya TFV blokları, doğrulanmış `block.json` şemaları ve yerel WordPress post verisi. Yerleşim için `core/html`, classic/freeform ve gizli HTML sayfası kullanılmamalı.
3. **Tasarım sistemi:** Markaya ait seçimler tasarım tokenları, theme.json, blok stilleri ve blok özelliklerinde olmalı. Müşterinin kontrolünü bozan `!important`, kuralsız CSS override, sabit renk/ölçü yaklaşımı kullanılmamalı.
4. **Medya:** WP Media Library ID, uygun ALT, doğru hedef blog ID ve lisans takibi. Görseli kod içinde uzaktaki URL’ye gömmek yerine müşteri tarafından seçilebilir medya alanı.
5. **Tekrarlanan içerik:** Tur/oda/teklif vb. koleksiyonlarda düzenlenmeli, sayfa markup’ına kopyalanmamalı.
6. **Multisite:** Her dil/site için doğru blog ID, menü, template part, medya eşlemesi, URL ve revizyon. Bir müşterinin dildeki düzenlemesi diğer dilin özelleştirmelerini sessizce ezmemeli.
7. **Kontrol ve bağımsızlık:** 100 hedefli audit, Gutenberg kaydet-yeniden-aç doğrulaması, insan eliyle düzenleme denemeleri, masaüstü/mobil görsel karşılaştırma; ayrıca mümkünse `convert-to-core` ve `export-theme` ile eklentiye bağımlılığın ölçülmesi.
8. **Yetki:** Yapay zekâ taslak/PR hazırlayabilir. Gerçek yayın, eklenti deploy’u, network değişikliği ve merge ayrı açık izin gerektirir.

**Kritik ayrım:** “WordPress içinden düzenlenebilir” ve “TFV eklentisi devre dışı kalsa da bağımsız” aynı şey değildir. Bunlar iki ayrı teslim kriteri olmalıdır.

## 3. WordPress Agent Skills değerlendirmesi

| Skill | TFV kullanımı | Müşteri düzenleme açısından karar |
|---|---|---|
| `wp-patterns` | **Öncelikli** | En uygun. Blok markup, preset token, `theme.json`; kaynak zaten `<style>` ve keyfî HTML’yi reddediyor. TFV kalite kapısı ekle. |
| `wp-block-development` | **Öncelikli** | Yeni Gutenberg blokları için çok uygun. TFV dinamik render + görünür InspectorControls / RichText / medya seçici şart. |
| `wp-block-themes` | **Öncelikli** | Tema, header/footer, template parts ve Styles UI için doğru kaynak. Kullanıcı overrides korunmalı. |
| `wp-interactivity-api` | **Öncelikli** | Gelişmiş etkileşim TFV bloklarında kapsüllenirse uyumlu; keyfî sayfa JS’i olmamalı. |
| `wp-abilities-api` | Uyumlu | Mevcut TFV Abilities/MCP mimarisine doğal uyumlu. |
| `wp-abilities-audit` | Uyumlu | Abilities inventar/kapasite raporlamasını geliştirir. |
| `wp-abilities-verify` | **Öncelikli** | “readonly” iddia edip yazan araçları ve izin/şema hatalarını yakalamak için önemli. |
| `wp-ability-development` | Uyumlu | TFV API işlemlerini küçük, öngörülebilir ve yetki kontrollü yapmaya yardımcı. |
| `wp-plugin-development` | Uyumlu | Güvenli WordPress eklenti geliştirme ve paketleme. |
| `wp-rest-api` | Uyumlu | Şema, yetki ve sanitizasyon için destek. |
| `wp-plugin-directory-guidelines` | Uyumlu | GPL/üçüncü taraf kod lisansı ve dağıtım kontrolü. |
| `wp-performance` | Uyumlu | Ölçüm/performans; görsel editör kapasitesini düşüren “sabit HTML’ye çevir” kestirmesine izin verilmemeli. |
| `wp-phpstan` | Uyumlu | PHP statik kalite; müşteri edit testi yerine geçmez. |
| `wp-project-triage` | Uyumlu | Depoyu ve iş akışını sınıflandırır. |
| `wordpress-router` | Uyumlu, uyarlamayla | TFV’ye özgü ana `AGENTS.md` ve `ai-guide.md` okumayı zorunlu kılmalı. |
| `wp-env` | Test ortamında | Yerel test için, üretimde yetkisiz komut yok. |
| `wp-playground` | Test ortamında | Blueprint ve deneysel düzen doğrulama. |
| `wpds` | Admin panel geliştirme | WordPress Design System, editor arayüzü bileşenleri için; müşteri sayfasının bir içerik formatı değil. WPDS MCP önkoşulu ayrıca kontrol edilmeli. |
| `blueprint` | **İsim çakışması / uyarlama** | WordPress Playground Blueprint JSON, TFV Site Blueprint şemasıyla farklıdır. İki format doğrudan birbirinin yerine kullanılamaz. Yönlendirici adları ayırmalı. |
| `wp-wpcli-and-ops` | **Sıkı izinle** | DB değişikliği, search-replace, site yönetimi riskli. Üretim yazma işlemi varsayılan kapalı; staging/backup/preview/onay zorunlu. |

**WordPress koleksiyonu kararı:** Kod ve dokümantasyon kaynağı olarak uygun. Özellikle `wp-patterns` + `wp-block-themes` + `wp-block-development` temel üçlü olmalı. Operasyonel skill’ler kendi başlarına yetkilendirilmemeli.

## 4. Anthropic Skills değerlendirmesi

| Skill | Karar | TFV uyarlaması |
|---|---|---|
| `frontend-design` | **Yüksek değer, uyarlama gerekli** | Aestetik kararları ve özgünlük anlayışını al. Nihai HTML/CSS kodu yerine TFV tokenları, `core/*` ve `tfv/*` blokları üret. |
| `theme-factory` | **Uyarlama gerekli** | Tema paletleri tasarım tokenlarına / theme.json’a derlenmeli, hex’ler sayfa CSS’ine gömülmemeli. |
| `skill-creator` | **Öncelikli uyarlama** | TFV Skill Registry, skill sürümleri, tetikleyiciler ve kalite değerlendirme senaryoları için altyapı. |
| `webapp-testing` | **Öncelikli uyarlama** | Playwright’ı Gutenberg düzenleme-kaydet-yeniden açma ve görsel fark kontrolüne genişlet. |
| `mcp-builder` | **Koşullu** | Yeni bağımsız MCP sunucusu zorunlu değil; TFV Abilities + mevcut adaptörü tercih et. |
| `web-artifacts-builder` | **Doğrudan yasak** | React/Tailwind uygulamasını tek `bundle.html` dosyasına dönüştürüyor; bu HTML’nin sayfaya gömülmesi Gutenberg düzenlenebilirliği sağlamaz. Ancak fikir/prototip ve ayrı paketlenmiş özel Gutenberg blokları için kaynak olabilir. |
| `algorithmic-art` | **Doğrudan sayfa için uygun değil** | p5.js + HTML/JS çıktısı. Yalnızca TFV tarafından desteklenen parametreleri UI’da açık bir özel blok olarak, performans ve reduced-motion testleriyle kullan. |
| `brand-guidelines` | **Müşteri markasında doğrudan kullanma** | Anthropic kimlik/paletini müşteriye yapıştırma. Yalnızca genel marka tutarlılığı yaklaşımı örnek olabilir. |
| `canvas-design` | **Yalnızca medya/ilham** | PNG/PDF sayfanın ana metin ve düzenini rasterize etmemeli. Görseller Media Library’ye aktarılabilir. |
| `claude-api` | **Koşullu altyapı** | Sadece Claude sağlayıcısı kullanılırsa, yetki, maliyet ve API değişimi kontrolleriyle. |
| `academy-guide` | Referans | Claude eğitimine özgü; TFV site üretim motoruna gerek yok. |
| `discernment-nudge` | Referans | Konuşma davranışına yönelik; müşteri düzenleme yeteneği kazandırmaz. |
| `doc-coauthoring` | Yardımcı | İçerik hazırlığına yarar; çıktılar Gutenberg’e yapılandırılmış alanlar olarak konmalı. |
| `docx` | Yardımcı | Belgeler, site düzeni değil. |
| `pdf` | Yardımcı | Belgeler, site düzeni değil. |
| `pptx` | Yardımcı | Sunumlar, site düzeni değil. |
| `xlsx` | Yardımcı | Analiz/tablo kaynakları; WP koleksiyon şemasına dönüştürme gerekiyorsa ek işlem. |
| `internal-comms` | Yardımcı | Yazılı içerik, CMS editör kabiliyetine doğrudan etkisi yok. |
| `slack-gif-creator` | Yardımcı medya | GIF üretimi, WordPress blok düzenini değiştirmiyor; erişilebilirlik ve medya yönetimi gerekli. |

`template/SKILL.md` ayrıca mevcuttur ancak gerçek bir çalışan skill değil, başlangıç şablonudur.

## 5. Mevcut TFV kodundaki kesin bulgular

### F-01 / Yüksek: Audit 100 ≠ gerçek düzenlenebilirlik 100
**Kanıt:** `includes/class-editability.php`. `audit()` varsayılan son 50 yayımlanmış page/post/template/template part üzerinde çalışır; limit üst sınır 200. Esas olarak `core/html`, klasik blok, bilinmeyen blok, URL-only medya, boş ALT, custom CSS’nin bazı işaretleri, `!important` ve shortcode arıyor. Gutenberg arayüzünü açıp gerçek müşteri rolüyle alan değişikliğini, kaydetmeyi, geri açmayı ve frontend sonucunu denemiyor. Tema/eklenti kaynak dosyalarındaki CSS’nin tamamı da bu taramanın kapsamı değil. **Öneri:** Statik puana `static_score`, gerçek edit iş akışı + mobil doğrulamasına ayrı `verified_editability` veya `editor_roundtrip` alanı ekle; teslim için ikisini de zorunlu kıl.

### F-02 / Yüksek: Blueprint HTML engeli uyarı seviyesinde
**Kanıt:** `includes/class-blueprint.php`, `check_markup()`. `core/html`, block dışı classic HTML ve kayıtsız bloklar için `$warn()` kullanıyor, `$err()` değil. Şeması geçerli bir Blueprint’te bu uyarılar `apply-blueprint` yolunu zorunlu olarak durdurmayabilir. **Öneri:** Kullanıcıya teslim üretiminde strict editability modu aç; bu durumları **bloklayıcı hata** yap. Geliştirici için ayrı açıkça onaylanmış istisna modu tanımla.

### F-03 / Yüksek: Tasarla→yayınla yolunda otomatik audit kapısı yok
**Kanıt:** `includes/class-ai-designer.php`, `design()` metodu istenirse `publish` durumunda `wp_insert_post()` çağırıyor; yanıt `audit-editability` işlemini daha sonra yapılacak adım olarak öneriyor. **Öneri:** `publish` veya “ready” öncesi editability validator, içerik/medya kontrolü, gerçek edit testi kanıtı ve ayrı insan yayın onayı; aksi halde yalnızca taslak.

### F-04 / Orta-Yüksek: Kalite testinin kapsamı sınırlı
**Kanıt:** `tests/php/test-quality-bar.php`, her pattern için `content` kategorisindeki bulguları kontrol ediyor; genel test `report['target'] == 100` değerini doğruluyor, bu gerçek `report['score'] == 100` demek değil. `tests/e2e/native-blocks.mjs`, Gutenberg parser’ın `isValid` bayrağını kontrol ediyor; kullanıcının edit-sakla-yeniden-aç işlemi yok. **Öneri:** Testleri kullanıcı senaryoları, saved attributes ve frontend karşılaştırmalarıyla tamamla.

### F-05 / Orta-Yüksek: TFV’den çıkış her blokta tam değil
**Kanıt:** `includes/class-core-converter.php` içindeki `convert_page()` dönüştürülemeyen dinamik feed, form, harita, slider gibi blokları `kept` olarak raporlayıp plugin bağımlı bırakıyor. `includes/class-theme-export.php` header/footer için benzer uyarılar üretiyor. **Öneri:** Teslim paketinde ayrıca `portable_without_tfv` raporu ve kalıcı alternatifler. `editability 100` ile `no lock-in 100` ayrı kontroller olmalı.

### F-06 / Orta: Sürüm ve canlı doğrulama ayrımı
**Kanıt:** Ana daldaki `tfv-dynamic-studio.php` sürümü **0.8.1**. `docs/platform/WORDPRESS-INVENTORY.md` içinde 10 Kasım’da saptanan canlı sürüm **0.7.1** olarak kayıtlı. Bu kayıt yeni bir canlı kontrol değil. **Öneri:** Tüm beceri testlerini önce PR hedefindeki belirli commit ile staging’de çalıştır; canlı sürümü ayrıca doğrula, eski dokümanları güncelle.

### F-07 / Orta: Arşivleme ile mevcut repository politikası arasında istisna gereği
**Kanıt:** `docs/platform/AGENTS.md`, Repository ownership bölümünde “do not duplicate vendor code or unlicensed premium templates” yazıyor. PR #31 ve #32, kullanıcı talebi doğrultusunda üçüncü taraf kaynakların tam kopyalarını yalnızca `research/` altında arşivliyor; çalıştırılabilir WordPress paketine girmiyor. Ancak bu uygulama belgelenmiş “vendor code kopyalama” yasağıyla sözel olarak çatışıyor. **Öneri:** “Lisansı ve kaynak commit’i saklanan, runtime dışında kalan, açıkça onaylı salt okunur research arşivleri” için yazılı ve dar kapsamlı politika istisnası tanımla. Başka lisans veya ticari premium tasarımlar için genel izin sayılmamalı.

### F-08 / Orta: Kaynak skill komutları TFV üst kurallarından bağımsız
**Kanıt:** Anthropic `web-artifacts-builder` tek dosyalık HTML öneriyor, `frontend-design` doğrudan CSS kod yazma ilkeleri veriyor, `theme-factory` sabit hex paletlerden oluşuyor. WordPress `blueprint` ise Playground şemasını kullanıyor. **Öneri:** İçe aktarılan her skill’in üstüne değiştirilemez TFV politikası ve çıktı dönüştürücü koy; dış skill talimatlarını güvenilmeyen kaynak verisi olarak işle.

## 6. Önerilen TFV Skill uyarlama mimarisi

```text
Kaynak Skill (WordPress / Claude / diğerleri)
   ↓ kaynağa ait lisans, sürüm, güvenlik, izin, bağımlılık
TFV Skill Registry (pasif referans / onaylı adaptör / devre dışı)
   ↓ TFV editability + tasarım + publish kuralları
Tasarım niyeti + içerik + bileşen haritası
   ↓ kontrollü dönüştürme
TFV Site Blueprint / Gutenberg blok ağacı / theme.json
   ↓
Schema + güvenlik + editability statik denetimi
   ↓
Staging üzerinde edit → save → reload → frontend karşılaştırma
   ↓
Mobil + masaüstü + erişilebilirlik + çeviri kontrolü
   ↓
Açık insan onayıyla yayın
```

**Skill adaptörünün minimum çıktı sözleşmesi:** `skill_id`, `upstream_commit`, `license`, `supported_tfv_version`, `required_permissions`, `output_kind` (`blocks|tokens|theme|media|text`), `editability_controls` (her görsel öğenin ilgili WordPress kontrolü), `plugin_dependency`, `site_id`, `translation_scope`, `qa_status`, `provenance`, `rollback_plan`. `raw_html` asıl sayfa üretiminde kabul edilmemeli.

## 7. Müşteri edit senaryoları (zorunlu kabul testleri)

Aşağıdaki testleri düşük yetkili, gerçek müşteri/editör hesabıyla staging ortamında tekrarla:

1. Hero başlığını düzenle, görseli medya seçicisinden değiştir, ALT kaydet, tekrar aç; frontend aynı.
2. Yeni kart ekle, bir kartı taşı/sil, başlık/link/fotoğrafı değiştir; HTML veya kod alanına dokunma.
3. Sitenin ana renk ve fontunu Global Styles/TFV Design’dan değiştir; tüm ilgili bloklarda yansısın, yerel override’lar anlaşılır olsun.
4. Header menü öğesi ekle, footer iletişim metnini düzenle, mobil menüyü test et.
5. Masaüstü/tablet/mobil responsive ayarını arayüzden değiştir; CSS yazma gerekmesin.
6. Tur koleksiyonunda fiyat ve rotayı güncelle; bağlı liste ve detay sayfası otomatik güncellensin.
7. DE/EN/FR/HR ayrı blog ID’lerinde düzenleme yap; başka dilin medya ve menüsünü bozma.
8. Kaydet, editörü kapat, tekrar aç, Gutenberg blokları valid kalsın; eski editler kaybolmasın.
9. Üreticiyi devreden çıkarma simülasyonunda `convert-to-core` / `export-theme` çıktısında eklentiye bağımlı kalan blokları listele ve planlı alternatif sun.
10. Sonuçları PR üzerine kaydet: blog ID, post ID, ekran görüntüsü, test koşulu, sonuç, notlar, rollback referansı.

**Geçiş şartı:** Statik audit 100; gerçek edit senaryolarında sıfır kritik hata; plugin bağımlılığı varsa ayrıca açıkça raporlanmış ve müşteri kabulü alınmış; hiçbir yayın insan onayı olmadan olmamış.

## 8. Uygulama öncelik sırası

| Aşama | İş | Neden |
|---|---|---|
| P0 | Skill’leri referans olarak tut, otomatik çalıştırma kapalı; kaynağa ait lisans ve sürümü pinle | Güvenlik, lisans ve stabilite |
| P0 | `core/html` ve block dışı HTML’yi strict Blueprint ve site-generation akışında blokla | Müşterinin düzenlemesi için temel şart |
| P0 | Yayın öncesi editability audit + müşteri rolüyle gerçek edit testi kapısı | “100” skorunu davranışla ispatla |
| P1 | `frontend-design` + `theme-factory` çıktısını TFV token + blok planına dönüştüren adaptör | Premium tasarım ve tam düzenlenebilirliği birleştir |
| P1 | `wp-patterns`, `wp-block-development`, `wp-block-themes` için TFV profili | En yüksek getirili WordPress yetenekleri |
| P1 | `webapp-testing` ile edit/save/reload/regression E2E seti | Çalışmayan editör alanlarını yakala |
| P1 | Core dönüştürme / tema export için bağımsızlık matrisi | “No lock-in” vaadini ölçülebilir hale getir |
| P2 | `skill-creator` ile TFV Skill Registry + skill testleri / sürümleme | Çoklu skill yönetimi ve sürdürülebilirlik |
| P2 | Diğer Claude skill’lerini yalnızca açıkça gerek duyulan yardımcı iş akışları olarak aç | Gereksiz karmaşıklığı önle |

## 9. Kaynaklar

### TFV politika ve gerçek kod
- [TFV / AGENTS.md](https://github.com/furesat/tfv-dynamic-studio/blob/e44b4dbf8df1078284012195bc1436e002b2f9a7/AGENTS.md)
- [TFV / includes/ai-guide.md](https://github.com/furesat/tfv-dynamic-studio/blob/e44b4dbf8df1078284012195bc1436e002b2f9a7/includes/ai-guide.md)
- [TFV / docs/platform/AGENTS.md](https://github.com/furesat/tfv-dynamic-studio/blob/e44b4dbf8df1078284012195bc1436e002b2f9a7/docs/platform/AGENTS.md)
- [TFV / class-editability.php](https://github.com/furesat/tfv-dynamic-studio/blob/e44b4dbf8df1078284012195bc1436e002b2f9a7/includes/class-editability.php)
- [TFV / class-blueprint.php](https://github.com/furesat/tfv-dynamic-studio/blob/e44b4dbf8df1078284012195bc1436e002b2f9a7/includes/class-blueprint.php)
- [TFV / class-ai-designer.php](https://github.com/furesat/tfv-dynamic-studio/blob/e44b4dbf8df1078284012195bc1436e002b2f9a7/includes/class-ai-designer.php)
- [TFV / test-quality-bar.php](https://github.com/furesat/tfv-dynamic-studio/blob/e44b4dbf8df1078284012195bc1436e002b2f9a7/tests/php/test-quality-bar.php)
- [TFV / native-blocks.mjs](https://github.com/furesat/tfv-dynamic-studio/blob/e44b4dbf8df1078284012195bc1436e002b2f9a7/tests/e2e/native-blocks.mjs)
- [TFV / class-core-converter.php](https://github.com/furesat/tfv-dynamic-studio/blob/e44b4dbf8df1078284012195bc1436e002b2f9a7/includes/class-core-converter.php)
- [TFV / class-theme-export.php](https://github.com/furesat/tfv-dynamic-studio/blob/e44b4dbf8df1078284012195bc1436e002b2f9a7/includes/class-theme-export.php)
- [TFV / inventory](https://github.com/furesat/tfv-dynamic-studio/blob/e44b4dbf8df1078284012195bc1436e002b2f9a7/docs/platform/WORDPRESS-INVENTORY.md)

### İncelenen arşivler
- [PR #31 / WordPress Agent Skills](https://github.com/furesat/tfv-dynamic-studio/pull/31)
- [PR #32 / Anthropic Skills](https://github.com/furesat/tfv-dynamic-studio/pull/32)
- [WordPress / wp-patterns](https://github.com/WordPress/agent-skills/blob/7374e6f1c913b3b02b25465d266d9c0e0a04fc96/skills/wp-patterns/SKILL.md)
- [WordPress / wp-block-themes](https://github.com/WordPress/agent-skills/blob/7374e6f1c913b3b02b25465d266d9c0e0a04fc96/skills/wp-block-themes/SKILL.md)
- [Anthropic / frontend-design](https://github.com/anthropics/skills/blob/2c5958ecac7cee2b583967a2c4981d0f4a75c579/skills/frontend-design/SKILL.md)
- [Anthropic / web-artifacts-builder](https://github.com/anthropics/skills/blob/2c5958ecac7cee2b583967a2c4981d0f4a75c579/skills/web-artifacts-builder/SKILL.md)
- [Anthropic / theme-factory](https://github.com/anthropics/skills/blob/2c5958ecac7cee2b583967a2c4981d0f4a75c579/skills/theme-factory/SKILL.md)

**Sınır:** Bu bir kod/skill politika uygunluğu raporudur; WordPress üzerinde gerçek kullanıcı testleri, staging test suite, multisite canlı audit ve lisans hukuk görüşü yapılmadı. Bu sebeple “mevcut canlı site %100 düzenlenebilir” veya “tüm scriptler güvenlidir” iddiasında bulunulmaz.