# TFV Nexus Native MCP 0.24.0-rc1

Bu paket kurulabilir bir sürüm adayıdır. Tam Easy MCP uyumluluğu veya üretim
onayı değildir. Doğrulanan testler ve açık kalan alanlar `REPORT.md` içindedir.
Canlı içeriklere, tasarımlara ve mevcut Easy MCP bağlantılarına dokunulmamıştır.

## İlk kurulum

1. Önce canlıdan bağımsız bir WordPress Multisite test ortamı kullanın. Veritabanı,
   uploads ve mevcut Studio dosyalarının yedeğini alın; geri yüklemeyi doğrulayın.
2. Network Admin → Eklentiler → Yeni Eklenti Yükle ekranında ZIP'i seçin.
   Mevcut **TFV Dynamic Studio** sürümünü güncelleyin ve ağda etkin olduğunu
   doğrulayın. Ayrı MCP veya Deployer eklentisi kurulmaz.
3. **Easy MCP AI 2.4.1'i etkin bırakın.** Yeni yerel motor varsayılan olarak kapalıdır.
4. Network Admin → **TFV Nexus → AI Control Center** ekranında motoru açın.
5. Yetkilendirilecek WordPress kullanıcı ID'sini yükleyin. Super Admin için Owner
   Autopilot kullanılır. `*`, gelecekte oluşturulanlar dahil bütün yetkili ağ
   sitelerini kapsar. Normal yöneticilerde açık site listesi ve gerçek üyelik gerekir.
6. Rutin yazma iznini, kapalı araç/modül listesini ve gerekirse site kurallarını
   kaydedin. Örneğin `{"2":{"operations":["read"]}}`, site 2'yi salt okunur yapar.

## ChatGPT ve Claude bağlantısı

Ana sitenin yerel MCP adresi:

```text
https://tfvtech.art/wp-json/tfv-nexus-mcp/v1/mcp
```

Her istemcide bu adrese **yeni, paralel** bir OAuth bağlantısı ekleyin. Mevcut
Easy MCP bağlantısının adresini değiştirmeyin veya bağlantıyı silmeyin. Eski tokenlar
yeni sunucuya kopyalanmaz; kapsamlar sessizce genişletilmez. Her istemci için yeni
onay verilir, alt siteler için ayrı bağlantı kurulmaz.

Önce `tfv_network_sites` ile site listesini alın. Her araç çağrısında açık bir
tam sayı `site_id` gönderin. Bir içerik ID'sinden site tahmin etmeyin. Yeni site
oluşturma, sayfa ve medya işlemlerini yalnızca ayrılmış test sitesinde deneyin.
MCP kaynakları ana siteyle sınırlıdır; alt site verileri için site bağlı araçları
kullanın. Farklı `site_id` ile kaynak okuma isteği sessizce ana siteye yönelmez.

## Onaylar ve otomatik güncellemeler

İzin verilen rutin araçlar tekrar onay istemeden çalışır. Silme, yetki değişikliği,
ayrıcalıklı kod/dosya işlemleri ve üretim dağıtımları ayrıca korunur. Araç bir istek
hash'i döndürdüğünde ağ sahibi tarayıcıda Control Center'daki tam isteği inceler ve
onaylar. Onay kullanıcı, ağ, site, güncel politika ve tam parametrelere bağlıdır;
beş dakika geçerlidir ve bir kez tüketilir. OAuth istemcisi kendi onayını veremez.

İlk kurulumdan sonraki Studio güncellemelerinde elle ZIP yüklemek zorunlu değildir:
AI, `wp_ability_tfv_nexus_deploy_stage_package` ile SHA-256 ve beklenen sürüme bağlı
tek kullanımlık aktarım bileti alabilir. Yetkili geliştirme akışı ZIP'i özel aktarım
adresine yollar; sonuç kurulum yapmadan doğrulanmış önizleme üretir. Önizlemenin
kurulum onayı ve üretimde bağımsız ağ sahibi onayı tamamlanınca mevcut entegre
kurucu günceller. GitHub kaynaklarına erişim yetkisi ayrıca gerekir; bu paket GitHub
hesap yetkisi oluşturmaz veya kimlik bilgisi içine gömmez.

Kurucu ağ etkinliğini, artan sürümü, arşiv yollarını, dosya manifestini ve SHA-256'yı
denetler. İşlem kilidi alır, özel alanda doğrulanmış dosya yedeği oluşturur, kurulan
dosyaları karşılaştırır ve ayrı istekle çalışan sürümü yoklar. Başarısızlıkta dosya
yedeğine dönüp bütün dosyaları ve ağ etkinliğini doğrular. Bu, veritabanı veya uploads
geri alma işlemi değildir; şema değiştiren sürümlerde ayrıca geri dönüş planı gerekir.

## Eski Easy MCP'yi güvenli kapatma

Önce gerçek ChatGPT ve Claude bağlantılarıyla OAuth, araç keşfi, yetki sınırları,
site seçimi, içerik izolasyonu ve güncellemeyi doğrulayın. `REPORT.md` içindeki açık
üretim kapılarını kapatmadan tam geçiş yapmayın.

Yeni bağlantıdan `tfv_network_status` çağrısı yapın. On dakika içinde ağ sahibi
Control Center'da tamamlanmış doğrulamayı kaydeder. Bu bir insan beyanıdır; otomatik
test sonucu yerine geçmez. Ardından ayrı onayla eski Easy MCP ağda devre dışı
bırakılabilir. Bu işlem dosyaları, istemci kayıtlarını veya tokenları silmez.

Bir sorun varsa eski eklentiyi yeniden etkinleştirin ve önceki bağlantıyı kullanın.
Dosyaları veya OAuth tablolarını silmeyin. Yarım kalmış güncellemede özel yedek ve
recovery manifestini inceleyin; çalışan işlem olmadığını doğrulamadan kilidi
kaldırmayın. Ayrıntılı kurtarma adımları `INSTALL-MIGRATE.md` içindedir.

## Lisans ve bakım

GPL lisansı, telif bildirimleri, üçüncü taraf bildirimleri ve kaynak kökeni pakette
korunur. Upstream kod veya beceriler otomatik indirilip çalıştırılmaz. Güvenlik
güncellemeleri ayrı inceleme, uyarlama ve test sonrasında aynı depoya alınmalıdır.
