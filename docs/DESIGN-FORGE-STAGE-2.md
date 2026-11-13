# Nexus Design Forge, Aşama 2: Design Interpreter

**Durum:** İlk sürüm kodlandı. PR #10 açık taslak; WordPress/MCP/Editor entegrasyon testleri ve PHPCS henüz çalıştırılmadı. Production'a yüklenmiş değil.

## Ne yapar?

AI veya operatör, bir referans görselin/sitenin ihtiyaçlarını **önce** küçük, yapılandırılmış bir gereksinim listesine çevirir. Nexus bu listeyi yalnızca o WordPress sitesinde kayıtlı blokların metadata'sına karşı kontrol eder. **Nexus görüntüyü kendi başına analiz etmez.** Hiçbir özel CSS, JS, PHP üretmez ve hiçbir sayfayı değiştirmez.

Yeni ability: `tfv-studio/analyze-design-needs`. Mevcut Easy MCP AI köprüsü üzerinden çalışır; `edit_posts` yetkisine bağlı, read-only, Multisite'da `site_id` alanını mevcut altyapıdan alır. Yeni MCP sunucusu yok.

### Örnek MCP girdisi

```json
{
  "site_id": 5,
  "scope": "all",
  "requirements": [
    {"id": "hero", "feature": "hero.image"},
    {"id": "grid", "feature": "layout.grid"},
    {"id": "slider", "feature": "interaction.carousel"},
    {"id": "scroll", "feature": "motion.scroll", "value": "cinematic"},
    {"id": "three-d", "feature": "visual.3d-scene"}
  ]
}
```

`site_id` yalnızca Multisite'da kullanılır. Önce `get-design-capabilities` çağrılır; `design_requirement_features` desteklenen bütün özellik isimlerini gösterir. `scope` varsayılanı `all`, maksimum 24 gereksinim.

### Karar sınıfları

| Status | Anlam |
|---|---|
| `native` | Kayıtlı blok, ihtiyaç için gerekli attribute/support/enum metadata'sını bildiriyor. **Görsel uyum veya editör testi geçmiş anlamına gelmez.** |
| `adaptive_candidate` | Mevcut blokların kompozisyonu/önce kapalı özelliğin açılmasıyla karşılanabilir görünüyor; staging prototipi gerekli. |
| `requires_custom_component` | Belirlenmiş kurallarla uygun kayıtlı yetenek bulunamadı. Plugin/build kurulumunu kontrol et, sonra gerekirse review edilmiş editable bileşen öner. **Kesinlikle otomatik serbest kod çalıştırma anlamına gelmez.** |

Her kayıt: `id`, `feature`, `value`, `status`, `reason`, `evidence`, `next_step`, `editability: not_verified`.

Sistem otomatik puan vermez ve ekran görüntüsü ile tasarımın ne kadar benzer olduğunu iddia etmez. Bunlar ileride gerçek editor/visual test gerektirir.

### Kural seti (ilk sürüm)

- Hero image / columns / grid
- Typography / spacing / overlay
- Carousel / lightbox / accordion / tabs / modal
- Entrance / hover / scroll motion
- Advanced 3D scene (eksik özellik tespiti için)

Tespitler versiyonlu ve sınırlıdır; sadece kayıtlı `core/*` ve `tfv/*` blokları. Kadence gibi üçüncü taraf blokları henüz değerlendirilmez. İleride açık adapter sözleşmesiyle eklenebilir.

### Güvenlik

- Bilinmeyen feature, geçersiz preset, hatalı ID, tekrar eden ID ve aşırı büyük istekler reddedilir.
- Sonuçlarda somut metadata kanıtı ve eksik kalite doğrulaması belirtilir.
- Kısıtlı WordPress rollerine MCP erişimi yoktur; `site_id` ve mevcut permission checks korunur.
- Site ayarlarını açma/kapama, yeni component yazma, içerik kaydetme **bu fazın kapsamı dışındadır**.

### Test kapıları

- `tests/php/test-design-interpreter.php`: native, adaptive, missing, input validation, duplicate IDs, scopes, read-only ability ve permission testleri.
- `tests/php/test-design-capabilities.php`: requirement vocabulary metadata ile birlikte sunuluyor.
- WordPress single-site ve Multisite, MCP transport, editor test, PHPCS ve browser doğrulaması **henüz çalıştırılmadı**. Bunlar geçmeden release/merge yok.

### Aşama 3 önerisi

**Adaptive Component Contract**: yalnızca `adaptive_candidate` ve `requires_custom_component` için plan ve güvenli, şemaya bağlı düzenleme alanlarını tanımla. İlk turda yine sadece `dry_run` ve şema doğrulama; otomatik PHP/JS çalışma yetkisi verme. Gerçek Gutenberg round-trip ve Quality Engine testlerine bağlan.
