# TFV Nexus: GitHub Release → WordPress otomatik kurulum

Bu akış ayrı bir web sitesi gerektirmez. Yeni bir GitHub **Release** yayınlanınca
`.github/workflows/deploy-studio-release.yml` çalışır. Branch'e yapılan her
push otomatik kurulum başlatmaz.

## Güvenlik modeli

1. Release tag'i yalnızca `main` dalında bulunan bir commit'i göstermeli.
2. Native MCP CI testleri (ZIP build, PHPCS, PHP 7.4/8.3/8.4/8.5, Multisite,
   OAuth, güvenlik, HTTP ve gerçek Plugin_Upgrader rollback) geçmeden kurulum
   başlamaz.
3. GitHub'da üretilen ZIP ve `.sha256` doğrulanır. ZIP'deki Version başlığı,
   `TFV_STUDIO_VERSION` ve release tag'i tam eşleşir.
4. HTTPS ile yalnızca yerel WordPress Native Deploy REST endpoint'lerine
   gidilir; Easy MCP AI kullanılmaz. Bir defalık Stage Package bileti ZIP'i
   WordPress'te webroot dışında saklar. Her dosya ve SHA-256 tekrar doğrulanır.
5. Kurulumda iki ayrı kanıt gerekir: Super Admin uygulama parolası ve
   sadece bu release'in `timestamp + version + sha256 + preview_token`
   değerlerine bağlı HMAC imzası. İmza 5 dakika geçerlidir, preview tek kullanımlıktır.
6. WordPress'teki otomatik izin **varsayılan olarak kapalıdır**.
   Açık değilse üretim ortamındaki bağımsız browser approval asla atlanmaz.
7. WordPress yerel ağ kilidi, doğrulanmış özel kod yedeği, dosya eşleşmesi,
   taze HTTP health check ve doğrulanmış rollback mekanizmalarını uygular.
   Veritabanı/yüklemeler için ayrıca snapshot/backup stratejisi gerekir.

## Bir defalık kurulum

### 1. WordPress'te otomatik yayın izni

İlk önce bu özelliği içeren sürümü manuel, güvenli Native Deploy yolundan yükle.
Sunucudaki `wp-config.php` dosyasına, "That's all, stop editing!" satırından
önce ekle:

```php
define( 'TFV_NEXUS_CI_AUTO_DEPLOY', true );
define( 'TFV_NEXUS_CI_SIGNING_KEY', 'BURAYA_32_KARAKTERDEN_UZUN_RASTGELE_GIZLI_ANAHTAR' );
```

64 karakterlik rastgele bir anahtar üretmek için yerel güvenli terminalde
`openssl rand -hex 32` kullan. Anahtarı asla GitHub kaynak koduna,
issue'ya, loga veya ChatGPT mesajına yapıştırma.

### 2. GitHub Environment

`furesat/tfv-nexus → Settings → Environments → New environment`
altında **tfv-production** oluştur. Production koruma kuralları isteğe
bağlıdır: required reviewer seçilirse iş akışı otomatik başlayıp
kurulumdan önce reviewer onayı bekler.

Environment **Variables**:
- `TFV_WP_URL`: `https://tfvtech.art`

Environment **Secrets**:
- `TFV_WP_USER`: WordPress Network Super Admin giriş adı
- `TFV_WP_APP_PASSWORD`: WordPress Profile → Application Passwords'da
  bu iş için ayrı oluşturulmuş uygulama parolası
- `TFV_CI_SIGNING_KEY`: `wp-config.php` içindeki
  `TFV_NEXUS_CI_SIGNING_KEY` ile aynı rastgele anahtar

Bu kimlik WordPress ağındaki eklentileri değiştirebilir. GitHub Actions
loglarından ve başka iş akışlarından koru; yalnızca özel, korunan
Environment'da kullan. Parolayı dilediğinde WordPress Profilinden iptal et.

### 3. Yayın

`main` üzerinde kod sürümünü hem eklenti `Version` başlığında
hem `TFV_STUDIO_VERSION` sabitinde artır, testlerden geçir.
`v0.24.0-rc4` gibi **aynı sürümü** gösteren tag/release yayınla.

GitHub → **Actions → Deploy TFV Studio release to WordPress** üzerinden
CI, checksum, özel aktarım, kurulum ve health sonuçları izlenebilir.

Bir release'i tekrar çalıştırmak aynı sürümü zorla yüklemez.
Version yeni değilse WordPress reddeder. Hata veya test başarısızlığında
süreç durur. WordPress otomatik rollback başarısız olursa ağ sahibi
özel kurtarma manifesti ile manuel müdahale etmelidir.

## Geri alma ve kapatma

Otomatik yüklemeyi durdurmak için
`TFV_NEXUS_CI_AUTO_DEPLOY` değerini `false` yap veya GitHub'daki
Environment Secret/uygulama parolasını iptal et.

Bu akış yalnızca TFV Dynamic Studio kodunu günceller; WordPress multisite
veritabanını, medya dosyalarını veya müşterilerin içeriklerini otomatik
olarak değiştiren bir migration işlemi değildir. Şema değiştiren release'ler
için ayrı DB geri dönüş planı ve kontrollü yayın gerekir.
