# Ahmetoğlu Yönetim Uygulaması

AhmetogluApp, kullanıcıları, rolleri ve izinleri Türkçe bir yönetim panelinden yönetmek için geliştirilen Laravel uygulamasıdır. Yetkilendirme, Laravel Gate ve Policy kontrolleri ile Spatie Laravel Permission üzerinden sunucu tarafında uygulanır.

Uygulamanın güncel sürümünün tek kaynağı [VERSION](VERSION) dosyasıdır. Tamamlanan değişiklikler ve sürüm tarihleri [değişiklik günlüğünde](CHANGELOG.md) bulunur. Yükseltmeden önce son sürümün **Yükseltme notu** bölümünü inceleyin. Yerel sürüm etiketi ve GitHub sürüm yayını ayrı işlemlerdir.

## 0.9.0 yükseltmesi

Katalog yazmalarını duraklatın ve yeni geçişi çalıştırın. Önbellek geçersiz kılma satırlarının sayısı 17’ye yükseldi. Üretim varlıklarını npm run build ile yeniden derleyin. Kurulum ve kapasite ayrıntıları [yayın belgesinde](docs/deployment/NATRO_DEPLOYMENT.md) yer alır.

## Duyurular

İçerik Yönetimi → Duyurular ekranından başlık, açıklama, ikon, isteğe bağlı bağlantı, yayın durumu ve sıra düzenlenir. Yeni kayıt taslak başlar. Ana sayfada slaytın altında sıralı ilk altı yayındaki duyuru gösterilir. Duyuru yoksa bölüm kapanır.

Mevcut kurulumu güncellerken `php artisan migrate --force --no-interaction`, `php artisan db:seed --class=AnnouncementPermissionsSeeder --force --no-interaction` ve `npm run build` çalıştırılır. Kullanılan Filament keşif önbelleği `php artisan filament:optimize-clear --no-interaction` ile yenilenir. `announcements.viewAny`, `view`, `create`, `update` ve `delete` izinleri rol bazında atanır. Süper Yönetici mevcut yetki sistemi üzerinden erişir.

Mevcut özellikler için onay bekleyen öneriler [geliştirme ve özelleştirme planında](docs/FEATURE_DEVELOPMENT_PLAN.md) yer alır.

## Ziyaret istatistikleri

Dashboard’da 7, 30 ve 90 günlük görüntülenme ve tekil oturum eğilimi, en çok ziyaret edilen ürün/kategori/sayfalar, cihaz ve tarayıcı dağılımı, ortalama sunucu yanıt süresi gösterilir. Grafikler dakikada bir yenilenir. Ürün, kategori ve sayfa listelerindeki **Görüntülenme** sütunu tüm zamanların sayısını gösterir ve sıralanabilir.

Ziyaret kayıtları Laravel 13 / PHP 8.5 uyumlu `shetabit/visitor 5.2.1` paketiyle tek `view_counts` tablosunda tutulur. Her başarılı anonim HTML GET isteği bir görüntülenmedir. Ürün, kategori ve sayfa bağlantıları paketin polimorfik ilişkisini kullanır. Tekil oturum, mevcut tarayıcı oturumunun anahtarlı özetiyle hesaplanır. Oturum çerezi yenilenirse yeni oturum sayılır. Kurulumdan sonraki trafik ölçülür.

Yönetici trafiği, tanınabilen botlar, HEAD/AJAX istekleri, ön yükleme ve DNT/GPC tercihli istekler dışlanır. IP, ham user-agent, istek içeriği, çerez/istek başlıkları ve URL sorgu parametreleri kayıt sırasında temizlenir. GeoIP kapalıdır. Sunucu yanıtı, uygulamadaki sayfa hazırlama süresini ölçer. Tarayıcı render ve ağ süreleri bu ölçümün dışındadır.

Kurulumda `composer install --no-interaction`, `php artisan migrate --force --no-interaction` ve `php artisan db:seed --class=AnalyticsPermissionsSeeder --force --no-interaction` çalıştırın. Dağıtım profilinin config/route/Filament önbelleklerini güncel kodla yenileyin. Süper Yönetici grafikleri görür. Diğer roller için panel erişimiyle birlikte `analytics.view` izni atanır. `VISITOR_ANALYTICS_ENABLED=false` yeni ziyaret kaydını kapatır.

## Katalog performansı ve kurulum

Yeni katalog sürümünü açmadan önce MySQL geçişini çalıştırın. Genel ürün toplamı Laravel önbelleğinde 60 saniye, tekrarlanan arama toplamları 32 sabit yuvada 30 saniye saklanır. Ürün veya kategori görünürlüğü değiştiğinde ilgili toplamlar geçersiz kılınır. Ayrıntılar [kurulum ve PHP-FPM kapasitesi](docs/deployment/NATRO_DEPLOYMENT.md) ve [ölçüm raporu](docs/performance/CATALOG_CAPACITY.md) belgelerindedir.

## 0.8.0 ürün yönetimi

**Yükseltme notu** — Veritabanı ve medya yedeğini aldıktan sonra `php artisan migrate --force`, `php artisan db:seed --class=ProductToolPermissionsSeeder --force`, `php artisan settings:clear-cache` ve `npm run build` işlemlerini tamamlayın. Keşif önbelleğini kullanan kurulumlarda `php artisan settings:discover` çalıştırın. Genel depolama bağlantısı etkin olmalıdır. Eski boş ayar taslağını çalıştırmış kurulumlarda da yeni geçiş 11 değeri ekler.

Site Ayarları içindeki Ürün Ayarları sekmesi varsayılan sıralamayı, sayfa boyutunu, ana sayfa ve benzer ürün sayılarını belirler. Arama, boş kategori, ürün kodu, teknik özellik, teklif düğmesi, benzer ürünler ve paylaşım görünürlüğü ayrı ayrı yönetilir. Boş kategori gizlendiğinde alt dallarında da yayımlanmış ürün bulunmayan kategori 404 döner ve site haritasından çıkar.

- `settings.product.view` ve `settings.product.update` ayar erişimini, `products.bulkUpdate` toplu işlemleri yönetir. Mevcut rollere otomatik izin eklenmez. Toplu değişiklikler güncelleme, SEO kontrolü görüntüleme izni de gerektirir. Tek seferde en fazla 100 ürün seçilebilir.
- Kopyalama için görüntüleme ve oluşturma izinleri gerekir. Kopya pasiftir. Ürün kodu ve özel canonical adres boş bırakılır, yeni bağlantı üretilir. İlişkiler aynı kayıtlara bağlanır. Özellik satırları ve dosyalar bağımsız kopyalanır.
- Özellik adlarında önceki ürünlerden en fazla 100 öneri gösterilir. Görsel açıklaması ilgili medya kaydında saklanır. Her ürüne en fazla 10 adet, dosya başına 5 MB PDF eklenebilir. `storage/app/public/documents/product` dizinindeki belgeler genel erişime açıktır. Ürünü pasife almak doğrudan dosya bağlantısını geçersiz kılmaz. Gizli belgeler yüklenmemelidir.

## Teknik denetim ve performans

Genel sayfa ölçümleri için `CatalogBenchmarkTest` çalıştırılırken `PUBLIC_SITE_BENCHMARK=1`, çok görselli SEO ölçümü için `TECHNICAL_SEO_BENCHMARK=1` etkinleştirilebilir. Teknik denetim ürün galerilerinden ilk görseli ve özel paylaşım görselini yükler. Ayrılmış Docker test veritabanındaki karşılaştırmalar ve sorgu/bellek dengesi [güncel performans raporunda](docs/performance/CATALOG_CAPACITY.md) bulunur.

[Katalog kapasite raporu](docs/performance/CATALOG_CAPACITY.md) Chrome ve eş zamanlı HTTP ölçümlerini içerir. Rapordaki 0.8.0 sonrası bölümünde dört ve sekiz PHP sürecinde kuyruk beklemesi ayrı gösterilir. Süreç sayısı yalnızca izole test ortamında değiştirildi. MySQL için yeni katalog indeksi gerektiğinden uygulamayı trafiğe açmadan önce migration işlemini tamamlayın. Geri dönüşte eski kodu etkinleştirdikten sonra indeksi geri alın.

[Son inceleme ve testler](docs/OPTIMIZATION_SUMMARY.md) yerel performans karşılaştırmasını ve yayın kontrol listesini içerir. Ürün ve kategori asıl dosyalarıyla medya klasörlerini silmeden denetlemek için php artisan catalog:media-report --no-interaction çalıştırılabilir.

## Ziyaretçi arayüzü ve uygulama mimarisi

| Adres | Rota | Controller | Servis | Blade görünümü |
|---|---|---|---|---|
| `/` | `home` | HomeController | HomeService | `home.index` |
| `/urunler` | `product.index` | ProductController | ProductService | `product.index` |
| `/urun/{slug}` | `product.show` | ProductController | ProductService | `product.show` |
| `/urunler/{slug}` | `category.show` | CategoryController | CategoryService | `category.show` |
| `/sayfa/{slug}` | `page.show` | PageController | PageService | `page.show` |
| `/iletisim` | `contact.show`, `contact.store` | ContactController | Mevcut form ve e-posta akışı | `contact.index` |

HTTP katmanı isteği alır ve görünümü döndürür. Katalog filtrelerini `ProductFilterRequest` düzenler. Liste ve kategori sayfaları tek bir `ProductListingService` üzerinden sayfalama ve görünüm verisi hazırlar. `ProductListingQuery` veritabanı sorgusunu, `CategoryTreeService` görünür dalları ve gezinme yolunu yönetir. Ana sayfa, ürün ve kategori servislerini kullanır. Dinamik sayfalarda HTML temizliğini PageService üstlenir. SeoService, altı sayfa türünün etiketlerini ve yönetim panelindeki taslak verilerini aynı kurallarla hazırlar.

Filament'te ürün, kategori, sayfa ve slayt kaynaklarının form ve tablo sınıfları kendi `Schemas` ve `Tables` dizinlerindedir. Ortak katalog alanları `CatalogFields`, ortak tablo davranışları `CatalogTableDefaults` içindedir. Yönetim paneli, model ve ilişkileri Filament'in kendi kayıt akışında yazar. Ürün özelliği kaydedilemezse ürün ve kategori bağlantısı aynı veritabanı işlemi içinde geri alınır. Dosya sistemi işlemleri bu veritabanı garantisinin dışındadır.

**Geçiş notu** — Ziyaretçi adresleri korunmuştur. Uygulama dışından Laravel rota adları çağrılıyorsa `catalog.index` yerine kategori seçimine göre `product.index` veya `category.show`, `catalog.show` yerine `product.show`, `pages.show` yerine `page.show` kullanın. Dağıtımda otomatik sınıf eşlemesini ve varsa rota ve görünüm önbelleklerini yenileyin. Veritabanı değişikliği gerekmez.

## Kurumsal ana sayfa

Yapılandırılmış veri açıkken ana sayfadaki gerçek kategori grupları, ürün ve kategori sayfalarındaki görünür listeler, kataloglar ve web adresi bulunan referanslar JSON-LD ItemList olarak sunulur. Ürün ve katalog sıraları sayfa numarasını, ürün listesi de etkin filtre ve sıralamayı yansıtır. Kategori ağacında yalnızca ekranda gösterilen dallar işaretlenir. Ürün ve kategorinin geçerli özel kanonik adresi varsa liste bu adresi kullanır.

`/` adresi elektrik malzemeleri odaklı Türkçe ana sayfadır. Ana menü, yönetilebilir slaytlar, firma tanıtımı, duyurular, ürün kategorileri, yatay kaydırılabilir referanslar ve alt bilgi içerir. Ana sayfa `resources/views/home/index.blade.php` altında, iç bölümleri `home/partials` içinde yer alır. Kullanıcı onaylı palet ve tipografi [tasarım sisteminde](docs/DESIGN_SYSTEM.md) kayıtlıdır.

### Ana sayfa slaytları

Logo, slayt arka planı ve ürün kartlarının küçük WebP sürümleri `storage/app/public/images/optimized` altında oluşturulur; orijinal dosyalar korunur. Tarayıcı `srcset` ile ekranına uygun sürümü seçer. İlk slaytın ön yüklemesi aynı kaynakları kullanır. Yeni görseller ilk gösterimde hazırlanır; mevcut görselleri dağıtımdan önce hazırlamak için `php artisan images:optimize --no-interaction` çalıştırılabilir. PHP GD WebP desteği ve public diskin yazılabilir olması gerekir; dönüşüm yapılamazsa orijinal bağlantı kullanılır. Küçük dosyalar silinirse yeniden üretilir. Public `.htaccess` statik varlıkları 30 gün, Vite ve içerik adresli görselleri bir yıl önbelleğe alır; sunucuda ilgili Apache/LiteSpeed modüllerinin etkinliği kontrol edilmelidir. HTML yanıtlarına uzun önbellek uygulanmaz.

Ürün kartları 180/240/360/480 px kare, galeri önizlemeleri 88/176/320 px hedef genişliklerde ve doğal oranlarında, detay galerisi 640/1000/1400 px hedef genişliklerde ve görselin doğal oranında hazırlanır. Ürün türevlerine ek kenar boşluğu eklenmez. Galeride seçim değiştiğinde görselin genişlik ve yüksekliği birlikte güncellenir; sabit kare çerçeve görseli kırpmadan ortalar ve geçişte yerleşim yüksekliğini korur. Her sürüm doğrudan orijinalden üretilir; ürün kırpılmaz, ortalanır ve içerik büyütülmez. Tam şeffaf dış boşluklar azaltılır; beyaz zemin otomatik kesilmez. Fotoğrafın içine gömülü geniş beyaz boşluklar için yükleme öncesinde görselin düzenlenmesi gerekir. Büyütme penceresi orijinali kullanır. Referans ve kurumsal logolar kırpılmadan kendi oranlarında sunulur. Yeni ürün yüklemesinde hazırlık veritabanı işlemi tamamlandıktan sonra yapılır; ertelenmiş içe aktarımlarda ilk gösterimde veya `images:optimize` ile hazırlanır. Kuyruk ve `proc_open` gerekmez. Net sonuç için ürünlerde uzun kenarı en az 1400 px olan temiz kaynaklar, logolarda şeffaf PNG/WebP önerilir; ayrı boyutları elle yüklemek gerekmez.

**İçerik Yönetimi → Ana Sayfa Slaytları** bölümünde yayın durumunu, sıralamayı, görseli, metinleri ve iki isteğe bağlı düğmeyi düzenleyebilirsiniz. İlk kurulum mevcut tanıtımı tek kayıt olarak ekler. Başlık boşsa site sloganı, görsel boşsa elektrik panosu kullanılır. JPG, PNG ve WebP dosyaları en fazla 5 MB olabilir. Görseller public diskinde saklanır ve çöp kutusunda korunur.

Yayındaki slaytlar önce sıra numarası, eşitlikte kayıt numarasına göre gösterilir. Birden çok slayt varsa geçiş düğmeleri ve sağ-sol ok tuşları kullanılabilir. Tümü pasifse alan gizlenir. Mevcut kurulumlarda `php artisan migrate` ve `php artisan db:seed --class=SlidePermissionsSeeder` komutlarını çalıştırın. `slides.*` izinlerini ilgili rollere ayrıca atayın.

Beş mevcut Settings grubu kullanılır. Site adı/slogan/tanıtım/telif, logolar/favicon/paylaşım ve varsayılan ürün görselleri, iletişim/saatler, aktif sosyal medya ve SEO alanları panelden yönetilir. Boş iletişim alanlarına sahte bilgiler eklenmez. Harita yayımlanırken yeniden temizlenir; metinler kaçışlanır, telefon/e-posta ve dış bağlantılar denetlenir. İndeksleme ve bakım modu mevcut middleware ile çalışır.

Organization JSON-LD, ana sayfa ve iletişim sayfasında aynı kuruluş kimliğini kullanır. Açıklama, logo, posta adresi ve iletişim bilgileri mevcut ayarlardan alınır. `sameAs` alanında yalnızca etkin ve geçerli sosyal profil bağlantıları yayınlanır. Sosyal medya ayarlarına kuruluşu resmî olarak temsil eden profiller girilmelidir.

İlk kategori eklenene kadar ana sayfadaki kategori örnekleri geçici sunum verisidir. Referans örnekleri de veritabanına yazılmaz. Gerçek stok, fiyat, müşteri veya tamamlanmış proje iddiası içermez. Katalog yalnızca ürün tanıtımı içindir. Ana görsel yapay zekâyla üretilmiş temsili bir elektrik panosudur. Sistem yazı tipleri ve yerel WebP/SVG varlıkları kullanılır; yeni bağımlılık gerekmez. Değişikliklerden sonra `npm run build` çalıştırın.

## Dinamik sayfalar

Panelde **İçerik Yönetimi → Sayfalar** bölümünden ayrı oluşturma/düzenleme sayfaları açılır. Başlık, benzersiz kalıcı bağlantı, yerel Filament zengin metin editörü, yayın durumu ve SEO alanları yönetilir. Yeni sayfalar pasif başlar. Yayındaki sayfalar `/sayfa/{slug}` adresinden açılır; pasif veya silinmiş sayfalar 404 döndürür. Silinen sayfanın slug'ı başka kayıtta kullanılamaz.

**Menüde göster** ve **Footer’da göster** seçenekleri bağımsızdır. Seçenek açık olsa da sayfanın yayında ve silinmemiş olması gerekir. Menü seçimi masaüstü/mobil üst menüyü ve sayfa şablonundaki kurumsal bağlantıları; footer seçimi alt bölümdeki dinamik hızlı bağlantıları belirler. İki seçenek de kapalı bir yayındaki sayfa doğrudan bağlantısıyla açılabilir. Yeni migration mevcut ve yeni sayfalarda iki seçeneği de kapalı başlatır; görünmesini istediğiniz alanları panelden açın. Sütunlar sıralanabilir ve görünürlük filtreleriyle aranabilir. Masaüstü ve mobil menülerde Ana Sayfa, Ürünler ve seçili dinamik sayfalar bulunur. İletişim düğmesi iletişim formuna gider. Alt bölümdeki hızlı bağlantılar Ana Sayfa, Ürünler, İletişim ve seçilmiş sayfaları içerir. Ana sayfa bölümleri korunur.

HTML hem kayıtta hem gösterimde Symfony'nin kurulu HTML temizleyicisi ve Filament RichContentRenderer ile güvenli biçimde işlenir. Temel metin, başlık, liste, alıntı ve bağlantılar desteklenir; dosya ekleme, görsel, iframe, form, özel blok ve serbest CSS desteklenmez. Ziyaretçi şablonu panelin stil dosyalarını yüklemez.

`pages.viewAny`, `pages.view`, `pages.create`, `pages.update`, `pages.delete`, `pages.restore` ve `pages.forceDelete` ayrı izinlerdir. Admin/Viewer rollerine otomatik eklenmez. Yerel sütun yöneticisi, sıralama, yayın/çöp kutusu filtreleri, sıfırlama ve oturumda tercih saklama uygulanır. Geri yükleme ve kalıcı silme policy denetimlidir; toplu yıkıcı eylem eklenmedi.

Mevcut kurulumun güncellenmesi:

```powershell
php artisan migrate --no-interaction
php artisan db:seed --class=PagePermissionsSeeder --no-interaction
php artisan permission:cache-reset --no-interaction
npm run build
```

Bu dar kapsamlı seeder yalnızca yedi sayfa iznini hazırlar, rol atamalarını değiştirmez. Genel `RolesAndPermissionsSeeder` da aynı seeder'ı çağırır; katalog ve slaytlar dahil toplam 60 izin tanımı vardır. Yerel migration ve sayfa izinleri uygulandı; örnek sayfa veya kullanıcı oluşturulmadı.

## İletişim sayfası ve e-posta

Ürün detayındaki **Teklif al** düğmesi `/iletisim?product_id={id}` adresine gider. Form seçili ürünü adı, varsa görseli ve koduyla gösterir. Ürün seçimi kaldırılarak genel iletişim formuna dönülebilir. Ürün hem sayfa açılırken hem gönderim sırasında yayın koşullarına göre doğrulanır. E-posta ürünün kimliğini, adını, bağlantısını ve varsa kodunu içerir. Formun yanında iletişim kanalları ve çalışma saatleri, altında yapılandırılmışsa harita yer alır.

`GET /iletisim` mevcut ContactSettings içindeki telefonlar, WhatsApp, e-posta, faks, adres, yedi günlük saatler ve yeniden temizlenen Google Maps iframe'ini gösterir. Ana sayfa, iletişim ve dinamik sayfalar aynı üst/alt Blade bileşenlerini ve site ayarı composer'ını kullanır. Form `POST /iletisim` adresine gönderilir.

Ad soyad, e-posta, konu ve mesaj zorunlu; telefon isteğe bağlıdır. Alan sınırları, başlık enjeksiyonuna karşı tek satır kontrolleri, CSRF, IP başına dakikada üç deneme, görünmez spam alanı ve oturuma bağlı şifreli form zamanı uygulanır. Form en erken 3 saniyede, en geç 2 saatte gönderilebilir. Hata özeti ve alan hataları Türkçedir; girilen değerler hatalı yanıtta korunur.

Mesajlar senkron Laravel Mail ile doğrudan `ContactSettings.email` adresine gönderilir. Form, varsayılan mailer `log` olsa bile **smtp** mailer'ını kullanır; log üzerinden gönderilmiş gibi başarı göstermez. Gönderici `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME`, yanıt adresi ziyaretçinin e-postasıdır. Alıcı ve gönderici istemci girdisiyle değiştirilemez. SMTP zaman aşımı 15 saniyedir.

Gerçek gönderim için panelde alıcı e-postasını girin ve sunucuda `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, gerekiyorsa `MAIL_SCHEME` / `MAIL_URL` ile `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME` değerlerini yapılandırın. SMTP bilgileri repoya yazılmaz. Alıcı yoksa form gönderimi kapalıdır; eksik/geçersiz alıcı veya SMTP hatası Türkçe yanıtla bildirilir. Testlerde dış sunucuya e-posta gönderilmedi; Mail fake ve bellek taşıyıcısıyla alıcı, gönderici ve Reply-To doğrulandı.

Mesaj tablosu, yönetim modülü veya kuyruk işi oluşturulmaz. Hata durumunda mesaj gövdesi `_old_input` olarak oturuma yazılmaz; veritabanı oturum sürücüsü kullanılsa da form verisi yalnızca yanıt içinde korunur. Başarıdan sonra oturumda yalnızca sabit başarı bildirimi tutulur. SMTP hata kaydı yalnızca hata türünü içerir.

## Teknolojiler

- PHP 8.5 ve Laravel 13
- Filament 5 ve Livewire
- Spatie Laravel Permission 8
- Pest 5 ve Laravel Pint
- Vite 8 ve Tailwind CSS 4
- Composer ve NPM; bağımlılıklar için `composer.lock` ve `package-lock.json` dosyaları esas alınır.

## Mevcut özellikler

- Ayrı kullanıcı, rol ve izin yönetimi kaynakları.
- Kaynak bazında listeleme, görüntüleme, oluşturma, güncelleme ve silme izinleri.
- Süper Yönetici tarafından kullanıcılara rol, rollere izin atama.
- Yönetim paneli erişimi ve işlemler için sunucu tarafında yetki denetimi.
- `Super Admin` rolünün silinmesine ve adının veya guard değerinin değiştirilmesine karşı koruma.
- Son Süper Yönetici hesabının silinmesinin ve rolünün kaldırılmasının engellenmesi.
- Tekrar çalıştırılabilen varsayılan rol ve izin seeder'ı.
- Türkçe panel etiketleri ve doğrulama mesajları.
- Yalnızca ayrılmış yerel MySQL veritabanı `ahmetoglu_app_02` üzerinde çalışan otomatik testler.

## Yedekler ve veri dosyaları

Süper Yönetici, **Yönetim → Yedekler ve Veri Dosyaları → Yedekleme** sekmesinde ad ve kapsam seçip **Yedek oluştur** düğmesine basar. Varsayılan tam kapsam SQL, görseller ve belgeleri içerir. İstek `manual-backups` kuyruğuna gider. Geçmiş tablosunda istek ve bitiş zamanı, durum, arşiv boyutu ve işlem kaydı görünür. Doğrulanmış yeni yedekler buradan indirilebilir. ZIP adı İstanbul saatine göre `YYYY-MM-DD_SS-dd-ss_yedek-adi_ek.zip` biçimindedir. Dosyalar `storage/app/private/backup`, geçmiş kayıtları bu dizinin `.history` alt klasöründedir. Aynı sayfa içe ve dışa aktarma klasörlerindeki XLSX ve CSV dosyalarını listeler.

MySQL veya MariaDB dökümü için ilgili döküm aracı sunucunun `PATH` değişkeninde bulunmalıdır. Laragon kullanırken alternatif olarak `DB_DUMP_BINARY_PATH` ile kurulu veritabanı sürümünün `bin` dizinini belirtin. Örneğin MySQL 8.4.3 için `C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin` kullanılabilir.

### Yerel örnek katalog ve migration düzeni

Tabloların güncel UUID, SEO, görünürlük ve indeks alanları ilgili oluşturma migration dosyalarındadır. Bu düzen canlıya geçiş öncesi başlangıç şemasıdır. Eski ara migration geçmişine sahip ortamlar yerel katalog yenileme komutuyla uyarlanır. Üretimde geçmiş migration dosyalarını geriye dönük birleştirmeyin.

`php artisan db:seed --class=ProductCatalogSeeder --no-interaction` 5 ana kategori, 15 alt kategori ve 200 örnek ürün ekler. Aynı komut tekrar çalıştırıldığında mevcut kayıt kimliklerini ve düzenlenmiş alanları korur. Her üründe iki temsili galeri görseli, sosyal paylaşım görseli, alt metinler, dört teknik özellik, örnek PDF ve SEO alanları bulunur. Görseller projedeki iki örnek varlıktan çoğaltılır. Teknik bilgiler temsilidir.

`php artisan catalog:reset-demo --backup --no-interaction` yerel ortamda önce SQL ve dosya yedeği alır, ürünleri ve kategori ağacını ilişkili medyalarıyla birlikte kalıcı olarak siler, ardından örnek kataloğu oluşturur. Yönetici hesapları, roller, site ayarları ve içerik kayıtları korunur. Bu komut devam eden ürün aktarımı varsa durur. Temiz yerel kurulumda normal seeding de örnek kataloğu oluşturur.

`products.category_id` ürünün tek kategorisini, `categories.parent_id` kategori ağacını tutar. Teknik özellikler ad/değer/sıra listesi olarak `products.specifications` JSON alanında saklanır. Manuel ilgili ürün bağlantısı yoktur; benzer ürünler aynı kategorideki görünür ürünlerden seçilir. `slug_histories` eski adreslerin 301 yönlendirmesi için korunur. Aktarım ve kontrol noktası tabloları değişmemiştir.

`category_product`, `product_attributes`, `related_products`, `catalog_totals`, `content_file_cleanups` ve altı `catalog_parallel_*` trigger kaldırılmıştır. Genel toplam Laravel önbelleğinde 60 saniye saklanır. Arama toplamları görünür kategori kapsamıyla birlikte 32 sabit yuvada en fazla 30 saniye tutulur. İlk arama sayfası dolmuyorsa dönen kayıtlar toplamı verir ve ayrıca sayım yapılmaz. Ürün ve kategori model işlemleri tamamlanınca toplamlar geçersiz kılınır. İşlem içindeki sayımlar doğrudan yapılır. Ham SQL veya dış araçlarla değişiklikten sonra `php artisan cache:clear --no-interaction` çalıştırın ya da en fazla 60 saniyelik sürenin dolmasını bekleyin. Redis, yeni paket veya trigger oluşturma yetkisi gerekmez.

Mevcut eski şema `simplify_product_catalog_storage` geçişiyle kategori ve özellik bilgileri korunarak dönüştürülür. Birden fazla kategoriye bağlı ürün varsa geçiş veri kaybetmemek için durur. Geçiş öncesinde SQL ve dosya yedeği alınmalıdır; kaldırılan manuel ilişkiler için `migrate:rollback` veri kurtarma yöntemi değildir. Geri dönüş, önceki kod ve tam yedekle yapılır. Dosya temizliği artık başarılı işlem sonrasında ve ortak kullanım kontrolüyle yapılır; silme hataları loglanır, kalıcı otomatik tekrar deneme tablosu yoktur.

### Ürün aktarımı

HTTP hata sayfaları ortak site başlığı, menüsü ve alt bilgisiyle gösterilir. Hata layout'u veritabanına bağımlı değildir ve uygulama adını yapılandırmadan alır. Özel hata içerikleri 400, 401, 402, 403, 404, 405, 408, 409, 410, 413, 419, 422, 429, 500, 502, 503 ve 504 durumları için bulunur. Diğer 4xx ve 5xx yanıtları ortak hata görünümünü kullanır. Üretimde APP_DEBUG=false kullanılmalıdır.

Yönetim → Önbellek Yönetimi ekranında Süper Yönetici ayar, uygulama/katalog, yetki, yapılandırma, rota, görünüm, olay, panel bileşeni, ikon ve derlenmiş servis/paket önbelleklerini temizleyebilir. Her bölümde komut ve temizlenen alan açıklanır. Tümünü temizle eylemi optimize:clear çalıştırır. Her eylem onay ister. İşlemden sonra sayfayı yenileyin.

İçe ve dışa aktarma ekranlarında tek bir bölüm seçilir. Seçenekler **Ürünler**, **Ürünler ve medya bilgileri**, **Kategoriler** ve **Site ayarları** şeklindedir. İçe aktarmada dosyanın seçilen bölümü içermesi gerekir.

Cron komutları bölümü yedekleme, içe ve dışa aktarma sekmelerinde sürekli bilgi olarak gösterilir. Komut kopyalanabilir ve uygulamanın sunucudaki tam yolunu içerir. Linux hosting örneğinde PHP CLI yolu /usr/local/bin/php kabul edilir. Farklı PHP CLI yolu kullanan hesaplarda bu bölüm değiştirilmelidir. Cron aralığı sağlayıcının izin verdiği sıklıkta ayarlanır. Komut çıktıları storage/logs altında kuyruk adına göre kaydedilir.

#### Katalog ve site ayarlarını hosting’e taşıma

Panelde **Dışa Aktarma** sekmesinde Excel, CSV veya **ZIP (Excel + CSV)** seçilir. Ürünler **Ürünler** ya da **Ürünler + medya bilgileri** seçeneğiyle çıkarılır. İkinci seçenek ürün satırlarıyla onlara ait görsel kayıtlarını aynı `products` dosyasında birleştirir. Kategoriler ve site ayarları ayrıca seçilebilir. 1.000 satırı aşan çıktılar `_001`, `_002` biçiminde numaralandırılır. ZIP, her parçanın Excel ile CSV sürümünü içerir.

Her parçanın Excel veya CSV sürümünden birini seçin. Kategorileri önce içe aktarın. Görselleri yedekten ilk oluşturuldukları klasörlere geri yükleyin. **Ürünler + medya bilgileri** aktarımı görselin dosya özetini doğrular, kaynak depolama yolunu korur ve medya kaydını hedef ürünün UUID'siyle ilişkilendirir. İçinde medya bulunan bir dosya **Ürünler** seçeneğiyle de içe alınabilir. Teknik belgeler tablo aktarımına dahil edilmez.

Komut satırında tablo dışa aktarımı için `php artisan catalog:package export katalog.zip --tables --no-interaction` çalıştırın. Gerektiğinde `--include=categories --include=products` ile kapsamı seçin. Ürün tablosunun dosya adı `products` ile başlar. ZIP'ten çıkardığınız Excel veya CSV dosyasını hedefin `storage/app/private/import` dizinine yerleştirin ve `php artisan catalog:package import DOSYA_ADI.xlsx --tables --no-interaction` çalıştırın. Önceden hazırlanmış, envanter ve medya dosyaları içeren katalog paketleri Artisan komutunda `--tables` olmadan açılabilir.

Dosya tablolarındaki **Sil** eylemi ilgili dosyayı, yedeklerde ise varsa yedek geçmişini de kaldırır. Aktarım durumundaki **Geçmiş kaydını sil** eylemi seçilen aktarımı, hata kayıtlarını ve aktarımın çalışma veya çıktı dosyalarını siler. İçe aktarma klasöründeki kaynak ZIP veya tablo dosyası dosya tablosundan ayrıca silinebilir. Bekleyen ve çalışan işlemler silinemez.

#### Excel ve CSV ile ürün aktarımı

Sürekli kuyruk işleyicisi çalıştırılamayan hostinglerde ürün, medya ve SEO kuyrukları cron profiliyle çalıştırılabilir. Gereksinimler ve zaman sınırları [hosting belgesinde](docs/deployment/NATRO_DEPLOYMENT.md) açıklanıyor.

Yeni dosyalarda `category_slug` tek bir kategori adresi içerir. Eski `category_slugs` başlığı da okunur; birden fazla kategori içeren satır hata verir. `related_uuids` artık kullanılmaz. Kategori sütunu olmayan güncelleme mevcut kategoriyi korur; kategorisiz yeni kayıt ziyaretçi kataloğunda görünmez. Yönetim formunda kategori zorunludur.

Yedekleme, içe aktarma ve dışa aktarma formları kendi Filament sekmelerinde doğrudan açılır. Dosyalar sekmeye ait tabloda listelenir.

- **İçe Aktarma** sekmesinde tek bir XLSX veya CSV dosyası yükleyin ya da `storage/app/private/import` klasöründen seçin. Eski ürün dosyaları tek çalışma sayfası, en fazla 10 MB ve başlık dışında en fazla 50.000 ürün satırı içerebilir. XLSX dosyasında ürün kodlarını metin olarak biçimlendirin. CSV için UTF-8 kullanın.
- `name` ile `product_code` veya `product_uuid` gerekir. Kodsuz ürünler UUID ile aktarılabilir. Dışa aktarılan dosya ayrıca `media_uuids` ve `image_checksums` sütunlarını içerir. UUID ürünün kalıcı kimliğidir; aynı dosyada kod/UUID tekrarı reddedilir. UUID ile ürün kodu çakışırsa satır durdurulur. Ürün kodu değişmişse eski dosyadaki kodu güncel kodla düzeltin. UUID içermeyen eski dosyalar ürün koduyla eşleştirilir. Çöp kutusundaki ürünler satır hatası olarak gösterilir. İsteğe bağlı alanlar `short_description`, `description`, `is_active`, `is_featured`, `sort_order`, `category_slug` ve `image_paths` alanlarıdır. Durum alanlarında 0 veya 1 kullanın. Kategori adresi mevcut ilişkiyi değiştirir.
- `image_paths` alanına `storage/app/public/images/product` dizinine göre mevcut JPEG, PNG veya WebP dosyasının yolunu yazın. Birden çok görsel ve kategori adresi için satır sonu veya `|` kullanın. `media_uuids` ve `image_checksums` değerleri yollarla aynı sırada olmalıdır. Kayıtlı görselin ürüne ait olduğu ve dosya özeti doğrulanır. Sayısal ID değiştiğinde aynı medya UUID ile yeni yol bulunabilir. Başka ürüne ait görsel, eksik dosya veya değişmiş içerik satır hatası verir.
- Yeni görselleri `storage/app/public/images/product/incoming/ÜRÜN-UUID/` altına yerleştirin ve göreli yolu dosyaya yazın. Yeni ürünün UUID değerini `product_uuid` sütununda belirtin. Yeni bir medya UUID değeri de verilebilir. Başkasının ID klasörü veya UUID klasörü yeni görsel kaynağı olarak kullanılamaz. Tekrarlanan aktarım mevcut görseli çoğaltmaz. Aktarım dosyaları yol, UUID ve dosya özeti bilgilerini taşır.
- Önceki numaralı ürün dışa aktarımlarının XLSX ve CSV parçaları tek dosya olarak içe aktarılabilir. Ürün kodu boş olan kayıtlar UUID ile yeniden içe alınabilir.
- İşlem durumu, yüzde ve hata ayrıntıları ilgili sekmede görüntülenir. Geçerli satırlar kaydedilir. Hatalı satır varsa aktarım başarısız olarak gösterilir. Eksik kategori gibi bir sorun giderildikten sonra **Kaldığı yerden sürdür** ile reddedilen satırlar yeniden işlenebilir. Hata dosya içeriğindeyse dosyayı düzenleyip yeni aktarım başlatın. Paneldeki hata numaraları başlık dahil dosya satır numaralarıdır.
- XLSX/CSV dosyaları SEO alanlarını ve `slug` değerini de taşır. `media_metadata` JSON alanı galeri, sosyal görsel ve belgelerin UUID, dosya özeti, adı, alt metni ve sırasını içerir; kayıtlı medya sahipliği doğrulanmadan uygulanmaz. `specifications` JSON alanı teknik özellikleri ad, değer ve sıralarıyla taşır. Benzer ürünler kategoriden hesaplandığı için aktarım dosyasında manuel ilişki alanı yoktur. Dosyalara görsel veya belge içeriği eklenmez; bu dosyalar tam geri yükleme için SQL ve dosya yedeğinden alınmalıdır. Yeni yedeklerin geri yükleme denetimi ürün/SEO alanlarını ve medya alt metinlerini de karşılaştırır.

Yeni CSV/XLSX çıktıları sürüm 2 biçimindedir: ilk satır `AHMETOGLU-PRODUCTS,2,<biçim>` bilgisini, ikinci satır sütun adlarını içerir; ürünler üçüncü satırdan başlar. Başlıkları ilk satırda olan eski dosyalar da okunur. CSV doğrudan PHP `fgetcsv()`/`fputcsv()` ile işlenir; UTF-8 BOM, çok satırlı alanlar ve virgül/noktalı virgül/sekme/dikey çizgi ayracı desteklenir. Çıktı ayracı virgüldür. Formül kaçışı içe aktarmada geri çevrilir.

XLSX normal değerleri mevcut sütunlarda tutar. Excel'in 32.767 UTF-16 birimlik hücre sınırını aşan, CR içeren veya XML'de korunamayan metinler ek `__chunk_*` sütunlarında 32.760 karakterlik Base64 parçalarıyla taşınır. `__encoded` uzunluk, parça sayısı ve SHA-256 bilgisi içerir; eksik, yanlış sıralı veya değiştirilmiş parçalar satır hatası verir. `__nulls`, boş metni SQL NULL değerinden ayırır. Normal boş hücreye sonradan değer yazılabilir; teknik sütunları silmeyin/değiştirmeyin. Kodlanmış uzun alanları düzenlemek için CSV kullanın. Serbest metindeki boşluklar, Unicode ve satır sonları korunur; kod/UUID gibi kimlik alanları normalleştirilir. HTML açıklamasının mevcut güvenli içerik temizliği sürer.

Detaylı açıklama en fazla 100.000, kısa açıklama 16.000 karakterdir; özellik JSON'unda en fazla 100 özellik ve özellik başına 500 karakter değer desteklenir, `sort_order` isteğe bağlıdır. Her aktarım parçası 10 MB dosya ve XLSX için 100 MB açılmış arşiv sınırına uyar. Sınır aşılırsa parça otomatik küçültülür; tek ürün bile sınırı aşıyorsa işlem açıklamalı hata verir. Toplu ZIP bu parça başına boyut sınırından muaftır ve ürün görsellerinin kendisini içermez. Dosya boyutları ve SHA-256 özetleri denetlenir; ZIP içinde parça envanteri bulunur. Bütün işlem tamamlanmadan çıktılar indirilemez. İndirmede bütünlük yeniden doğrulanır. Önceden kırpılarak kaydedilmiş eski dosyalardaki kayıp içerik geri üretilemez.

Dağıtımda okuyucu ve yazıcı birlikte güncellenmeli, uzun çalışan kuyruk işleyicileri yeniden başlatılmalıdır. Eski uygulama sürümü yeni sürüm 2 dosyalarını okuyamaz; geri dönüşten önce bu dosyaların bekleyen işlerini durdurun veya sürüm 2 okuyucusunu koruyun. Veritabanı migration'ı gerekmez. Güncel Docker ölçümleri ve test sınırları [kapasite belgesindedir](docs/performance/CATALOG_CAPACITY.md).

`composer run dev` aktarım işleyicisini de başlatır. Laragon veya üretimde web sunucusundan ayrı çalışan bir işleyici için aşağıdaki komutu kullanın.

```shell
php artisan queue:work product-transfers --queue=product-transfers --timeout=120 --tries=3 --no-interaction
php artisan queue:work product-media --queue=product-media --timeout=120 --tries=3 --no-interaction
```

İçe aktarma önce çalışma kopyasını her işte en fazla 200 dosya satırı okuyarak kalıcı kontrol noktalarına ayırır; tüm hazırlık bitmeden ürünlere yazmaz. CSV bayt konumu ve başlık bilgisi, XLSX satır konumu mevcut aktarım satırları tablosunda saklanır. Ardından her işte en fazla 25 ürün satırı işler. Her satır ayrı veritabanı işlemiyle kaydedilir; tamamlanan satırlar yeniden oluşturulmaz. Yeni görsellerin özgün dosyaları bu aşamada eklenir, küçük/detay/responsive görseller ayrı `product-media` kuyruğunda üretilir. İşlerin süresi 120 saniye, yeniden alınma süresi 180 saniyedir. Geçici hatalar otomatik yeniden denenir; işleyici veya kuyruk kaybında her iki aktarım sekmesindeki **Kaldığı yerden sürdür** düğmesi tamamlanmamış işleri tekrar kuyruğa alır. Export tamamlanan parçaları yeniden üretmez, dosya özetlerini denetler. Dönüşümler bitmeden import tamamlandı sayılmaz. Başarısız işlemlerin çalışma dosyaları yeniden denemek için korunur. Paket veya migration değişikliği gerekmez; dağıtımda kuyruk işleyicilerini yeniden başlatın. Eski tamamlanmış aktarım kayıtları indirilmeye devam eder. Bu sürümle hazırlanmış yarım işler varsa kodu geri almadan önce bitirin veya durdurun; eski kod yeni kontrol noktası biçimini işlemez.

Panel satır ve görsel sayaçlarını ayrı gösterir. Görsel içeren aktarımda ilk %50 satırları, kalan %50 dönüşümleri temsil eder. İçe aktarma/dönüşümler sürerken yedekleme reddedilir. `composer run dev`, bir ürün işleyicisi ve varsayılan dört görsel işleyicisi başlatır; `PRODUCT_MEDIA_WORKERS` ayarıyla görsel işleyicisi sayısı 1–8 aralığında seçilebilir. Ayrı sunucu işleyicilerinde ikinci komutun birden fazla örneğini bir süreç yöneticisiyle çalıştırın.

5.000 ürünlük performans ve bütünlük testi `php vendor/pestphp/pest/bin/pest --no-tia --compact tests/Feature/LargeCatalogTransferTest.php` ile çalıştırılır. Test yalnızca `ahmetoglu_app_02` veritabanını ve sahte depolama disklerini kullanır; yerel 200 ürünlük kataloğa erişmez. Her üründe farklı 16×16 PNG, alt metin, tüm SEO alanları, kategori ve teknik özellik bulunur. SEO/alt metinler değiştirilip JSON teknik özellikler temizlendikten sonra dosyadan geri alınır; ürün/medya UUID değerleri, dosya yolları ve içerik özetleriyle birlikte önceki durumla karşılaştırılır.

2026-12-20 tarihinde Windows, PHP 8.5.5 ve MySQL 8.4.3 üzerinde tek işleyiciyle ölçülen sonuçlar aşağıdadır. Her işlem ayrı PHP sürecinde, `memory_limit=256M` ile çalışır. Süreler uygulama açılışı ve test verisi hazırlığı hariç kuyruktan alma/işleme süresidir; bellek PHP'nin ayırdığı bellektir, işletim sistemi çalışma kümesi değildir. Küçük test görselleri ve mevcut medyaya referans veren aktarım ölçülmüştür; yeni görsel dönüştürme süresi dahil değildir.

| İşlem | Süre | Tepe bellek | İşlem sonu bellek |
| --- | ---: | ---: | ---: |
| XLSX dışa aktarma | 6,1 sn | 218 MiB | 96 MiB |
| XLSX içe aktarma | 88,6 sn | 84 MiB | 76 MiB |
| CSV dışa aktarma | 5,3 sn | 164 MiB | 94 MiB |
| CSV içe aktarma | 78,1 sn | 68 MiB | 68 MiB |

İşlem sonu temizlik, dışa aktarmanın ardından belleği varsayılan 128 MiB işleyici yeniden başlama sınırının altına indirir. Referans aktarımı testi bu sınırı, 256 MiB tepe bellek sınırını ve toplam aktarım için 1.080 saniyelik bütçeyi denetler. Ölçümler `storage/framework/testing/large-catalog-*.json` dosyalarına yazılır; bu çalışma dosyaları Git'e eklenmez.

Gerçek boyutlu yeni görsellerle yük testi açıkça etkinleştirilir; normal test koşusunda atlanır:

```powershell
$env:RUN_REAL_IMAGE_BENCHMARK = '1'
$env:CATALOG_REAL_IMAGE_PRODUCTS = '5000'
php vendor/pestphp/pest/bin/pest --no-tia --compact tests/Feature/RealImageCatalogTransferTest.php
```

Bu senaryoda iki temsili fotoğraftan ürün başına iki adet 2048×1536 JPEG hazırlanır; 5.000 ürünün kaynak dosyaları yaklaşık 4,9 GiB tutar. Her dosyanın içerik özeti ürün UUID değeriyle ayrılır. Önce 25 satırlık ürün işleri, ardından sekiz ayrı PHP görsel işleyicisi çalıştırılarak bu iki aşamanın süreleri ayrı ölçülür. Küçük, detay ve iki responsive çıktı gerçekten üretilir. Ürün/medya UUID değerleri, alt metinler, tüm SEO alanları ve dosya özetleri denetlenir; XLSX/CSV dışa aktarma ve tekrar içe aktarmada görsellerin çoğalmadığı ve yeniden dönüştürülmediği kontrol edilir. Her işin 120 saniyenin altında kaldığı doğrulanır. Sonuçlar `storage/framework/testing/real-image-catalog-5000.json` dosyasındadır. Kısa pilot için ürün sayısı `5` yapılabilir. Bu test de yalnızca test veritabanı ve disklerini kullanır.

2026-12-20 tarihli tam yük koşusu 165.046 doğrulamayla tamamlandı; 5.000 ürün ve 10.000 medya korundu. 10.000 küçük, 10.000 detay ve 20.000 responsive çıktı üretildi. Yeni aktarım 200 satır işi ve 10.000 görsel işiyle tamamlandı; tüm aşamalardaki en uzun tek iş 22,5 saniyeydi.

| Gerçek görsel senaryosu | Süre |
| --- | ---: |
| Ürün satırları ve özgün görsellerin kaydı | 4 dk 40 sn |
| Sekiz işleyiciyle görsel dönüşümleri | 24 dk 33 sn |
| Yeni ürün importu, iki aşama toplamı | 29 dk 13 sn |
| XLSX dışa / yeniden içe aktarma | 16,8 / 102,0 sn |
| CSV dışa / yeniden içe aktarma | 15,9 / 78,6 sn |

Dönüşüm sırasında işleyicilerden alınan PHP bellek örneklerinde 84 MiB gözlendi; sekiz gerçek PHP sürecinin bir örnekteki toplam işletim sistemi çalışma kümesi yaklaşık 875 MiB idi. Bu koşunun çıkış bellek alanları Laravel 13'ün iş aralarında sayaç sıfırlamasından etkilenmiştir; raporda bu ayrım not edilmiştir. Test aracı sonraki koşular için `JobAttempted` olayından her işin gerçek tepe belleğini toplayacak şekilde güncellendi. Yukarıdaki süreler tek makinenin ölçümüdür; üretimde satır ve görsel işleyicileri eş zamanlı çalışabilir.

### Kalıcı kimlik geçişi ve yedek doğrulama

UUID geçişi mevcut ürün ve medya ID değerlerini, dosya yollarını ve var olan medya UUID değerlerini korur. Yeni ürünler Laravel'in UUID üreticisini, medyalar kurulu Spatie paketinin UUID desteğini kullanır. Yeni medya yazılırken ürün UUID ve SHA-256 dosya özeti kaydedilir. Mevcut dosyaların ilk özetleri dağıtım sırasında aşağıdaki komutla kaydedilmelidir. İlk özet kaydı mevcut dosyayı başlangıç kabul eder. Önceden karışmış dosyaların tarihsel doğruluğu ayrıca incelenmelidir. Sonraki çalıştırmalarda kayıtlı özet değiştirilmez, farklılıklar raporlanır.

```shell
php artisan migrate --no-interaction
php artisan catalog:identity-backfill --no-interaction
php artisan catalog:media-report --no-interaction
```

Yeni ZIP yedekleri kökte `backup-manifest.json` içerir. Envanter yedek UUID’sini, ürün ve medya UUID ilişkilerini, dosya yollarını ve SHA-256 özetlerini taşır. Dosya bağlantılarını taşıyan katalog tabloları, SQL dökümü ve geçici dosya kopyası hazırlanırken korunur. MySQL/MariaDB dökümü tek işlemde alınır. Katalog kilitleri bırakıldıktan sonra ZIP sıkıştırılır ve envanterle karşılaştırılır. Çekim sırasında dosyalar değişirse yedek reddedilir.

Devam eden içe aktarma, dönüşüm veya tamamlanmamış medya yüklemesi varsa ilgili işlem tamamlandıktan sonra yeni yedek isteği verin. Tam yedek, çekim boyunca değişmeyen bekleyen medya silme günlüklerini de arşivler. İşleyici bu günlükleri uygulamaz. Kapsam veritabanı ve yönetilen yüklemelerdir. Kaynak kod, `.env`, bağımlılıklar, önbellekler ve diğer yedekler arşiv dışında kalır.

Kesilen iş başarılı görünmez ve indirilemez. Bir sonraki elle başlatılan iş, önceki yarım çalışmanın özel geçici dizinini temizler. Eski ZIP’ler önceki arşiv olarak görünür ve doğrulama komutuyla denetlenebilir.

Sürekli CLI işleyicisi için `php artisan queue:work manual-backups --queue=manual-backups --timeout=900 --no-interaction` çalıştırın. Sürekli işleyici kullanamayan sunucuda panelden istek verdikten sonra `php artisan queue:hosted manual-backups --no-interaction` komutunu elle çalıştırabilirsiniz. İki işleyici de yalnızca önceden elle oluşturulan istekleri işler. Seçilen dosyaların, SQL dökümünün ve ZIP’in geçici kopyalarına yetecek özel disk alanı bırakın.

Bir ZIP'i doğrulamak için `php artisan catalog:verify-backup "YEDEK.zip" --no-interaction` kullanın. Geri yüklemeyi önce izole ortamda yapın. SQL ve dosyalar yüklendikten sonra `php artisan catalog:verify-backup "YEDEK.zip" --restored --no-interaction` ürün ve medya UUID ilişkilerini, kayıt sayılarını ve asıl dosyaların özetlerini karşılaştırır. Tam SQL yedeği eski sayısal ID yollarını da içerir. Farklı ID'lerle yapılan ürün aktarımında kalıcı UUID eşleştirmesi kullanılır.

## Yerel kurulum

PHP 8.5, Composer, Git ve Vite 8 ile uyumlu Node.js/NPM kurulu olmalıdır. PHP tarafında kullanılan veritabanına uygun PDO sürücüsü ve testler için PDO MySQL desteği gerekir. Web sunucusunun belge kökünü `public` dizinine yönlendirin.

```powershell
git clone https://github.com/Tokuchi61/ahmetoglu.git
cd ahmetoglu
composer install
npm ci
```

Proje kökünde yerel bir `.env` dosyası oluşturun. Ortam dosyaları, örnekleri dahil, Git'e alınmaz. Aşağıdaki asgari ayarları kendi ortamınıza göre düzenleyin; gerçek kimlik bilgilerini yalnızca yerel dosyada veya dağıtım ortamının gizli değişkenlerinde saklayın:

```dotenv
APP_NAME="Ahmetoğlu"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_LOCALE=tr
APP_FALLBACK_LOCALE=tr
APP_FAKER_LOCALE=tr_TR
DB_CONNECTION=sqlite
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

SQLite kullanılacaksa `database/database.sqlite` dosyasını yoksa oluşturun. MySQL kullanacaksanız veritabanını önceden oluşturup yerel `.env` içinde bağlantı ayarlarını tanımlayın. Ardından:

```powershell
php artisan key:generate --no-interaction
php artisan migrate --no-interaction
php artisan db:seed --class=RolesAndPermissionsSeeder --no-interaction
npm run build
```

Geliştirme sunucusu için ayrı terminallerde `php artisan serve` ve `npm run dev` çalıştırılabilir. Aktarım için yukarıdaki ürün ve medya kuyruklarını başlatın. Teknik SEO işleri `database` bağlantısındaki `seo` kuyruğunda çalışır. Üretimde `APP_DEBUG=false` kullanın ve ortamın erişim bilgilerini repoya koymayın.

## İlk yönetici hesabı

Seeder kullanıcı hesabı veya sabit şifre oluşturmaz. `Super Admin`, `Admin` ve `Viewer` rollerini ve kaynak izinlerini hazırlar.

```powershell
php artisan make:filament-user
php artisan permission:assign-role "Super Admin" USER_ID web --no-interaction
```

`USER_ID` yerine oluşturulan kullanıcının veritabanı kimliğini yazın. Yönetim paneli uygulamanın `/admin` yolundadır. Mevcut kullanıcılar için yalnızca rol atama adımı gerekir. Rol ve izin atama işlemleri Süper Yöneticiyle sınırlıdır; `Admin` kullanıcı yönetimi, `Viewer` ise kullanıcıları listeleme ve görüntüleme yetkileriyle başlar.

## Resource tabloları ve çöp kutusu

Panel grupları sırasıyla Ürün Yönetimi, İçerik Yönetimi, Kullanıcı Yönetimi ve Yönetim olarak görüntülenir. Kullanıcılar, roller ve izinler Kullanıcı Yönetimi grubundadır.

Kullanıcı, rol, izin ve sayfa listelerinde **Sütunlar** düğmesiyle görünür sütunlar ve sıraları yönetilir. Filtre ve sütun tercihleri Filament'in yerel oturum mekanizmasıyla her tablo için ayrı saklanır; tarayıcı oturumu sona erdiğinde kalıcılık garantisi yoktur. **Filtreleri sıfırla** eylemi başlangıç görünümüne döner.

Rol oluşturma ve düzenleme açılır pencere yerine ayrı Filament sayfalarında açılır: `/admin/roles/create` ve `/admin/roles/{record}/edit`. İzinler yönetim paneli, kullanıcı, rol ve izin yönetimi ile beş site ayarı kategorisinde gösterilir. Kategorilerdeki yerel onay kutuları çok sütunlu duyarlı düzende sunulur; **Tümünü seç** ve **Seçimi temizle** yalnızca ilgili kategoriyi etkiler. Yeni izin alanları otomatik olarak kendi kategorilerinde görünür. İzin atama alanı yalnızca mevcut `roles.assignPermissions` yetkisine sahip kullanıcılar içindir; diğer yetkili rol editörlerinin mevcut izin atamaları korunur. Başka guard ve çöp kutusundaki roller düzenleme sayfasından açılmaz.

- Kullanıcılar rol ve e-posta doğrulamasına göre filtrelenir.
- Roller izin ve kullanıcı ataması durumuna göre filtrelenir.
- İzinler kaynak grubu ve rol ataması durumuna göre filtrelenir.
- Sayfalar yayın durumuna göre filtrelenir. Dört listede de **Çöp kutusu** filtresi silinmemiş, tüm veya yalnızca silinmiş kayıtları gösterir. Yetki kaynaklarının guard kapsamı korunur.

Silme artık kaydı `deleted_at` ile çöp kutusuna taşır; kimlikler ve rol/izin bağlantıları korunur. **Geri yükle** ve **Kalıcı sil** eylemleri yalnızca silinmiş kayıtlarda görünür; her kaynak için ayrı `users.restore` / `users.forceDelete`, `roles.restore` / `roles.forceDelete` ve `permissions.restore` / `permissions.forceDelete` izinleri kullanılır. Salt silme yetkisi bunları kapsamaz; varsayılan Admin ve Viewer rollerine yeni izinler verilmez. Süper Yönetici ve son aktif Süper Yönetici korumaları geçerlidir. Kalıcı silme geri alınamaz ve ilişki kayıtlarını temizler.

Silinen kullanıcı giriş yapamaz. Silinen roller ve izinler erişim sağlamaz; geri yüklendiklerinde korunan atamalar tekrar geçerli olur ve yetkilendirme önbelleği paket olaylarıyla yenilenir. Kullanıcı e-postaları ve rol/izin tanımlayıcıları çöp kutusundayken de benzersiz kalır; aynı tanımı yeniden oluşturmak yerine geri yükleyin. Seeder tekrar çalıştırıldığında yerleşik rol ve izin tanımları aynı kimliklerle geri yüklenir; kullanıcı hesapları oluşturulmaz veya geri yüklenmez.

Mevcut kurulumlar yeni migration ve izin tanımlarını uygulamalıdır:

```powershell
php artisan migrate --no-interaction
php artisan db:seed --class=RolesAndPermissionsSeeder --no-interaction
php artisan permission:cache-reset --no-interaction
```

Gelecekteki Resource tablolarının standartları `.cursor/rules/project.mdc` içinde tanımlıdır. Ek bağımlılık veya özel arayüz bileşeni kullanılmaz.

Migration mevcut kayıtları silmeden üç tabloya nullable `deleted_at` ekler. Geri alma bu işaretleri kaldıracağı için silinmiş kayıtları yeniden görünür yapabilir; paylaşılan ortamda ileri düzeltme tercih edilir. İlişki sayıları aktif rol, izin ve kullanıcıları sayar.

## Merkezi site ayarları

Site ayarları `spatie/laravel-settings` **3.10.3** ve resmi `filament/spatie-laravel-settings-plugin` **5.12.6** ile yönetilir. Panelin son grubu **Yönetim** altında tek bir **Site Ayarları** gezinme öğesi ve `ManageSiteSettings` sayfası bulunur. Yerel Filament 5 sekmeleri beş bağımsız ayar grubunu aynı arayüzde sunar:

| Sekme | Settings sınıfı | İzin öneki |
| --- | --- | --- |
| Genel Ayarlar | `GeneralSettings` | `settings.general` |
| Kurumsal Kimlik | `BrandingSettings` | `settings.branding` |
| İletişim Ayarları | `ContactSettings` | `settings.contact` |
| Sosyal Medya | `SocialMediaSettings` | `settings.social_media` |
| SEO Ayarları | `SeoSettings` | `settings.seo` |

Her önekin `.view` ve `.update` izinleri ayrıdır; `panel.access` da gereklidir. `.update` tek başına sayfayı görüntüleme yetkisi vermez. Yalnızca `.view` sahibi kullanıcı salt okunur form görür; kaydetme isteği sunucuda da reddedilir. Yetkiler her Livewire kaydında yeniden denetlenir. Süper Yönetici mevcut Gate davranışıyla tüm ayarlara erişir; `Admin` ve `Viewer` rollerine ayar izni otomatik verilmez. İzinler mevcut rol yönetiminden Süper Yönetici tarafından atanır.

Sayfa yolu `/admin/settings`, adlandırılmış rotası `filament.admin.pages.settings` değeridir. `group` sorgu parametresiyle `general`, `branding`, `contact`, `social_media` veya `seo` sekmesi seçilebilir. Varsayılan olarak ilk yetkili sekme açılır. Yetkisiz sekmeler oluşturulmaz; verileri istemciye yüklenmez. Doğrudan bağlantı ve Livewire üzerinden izinsiz/uydurma grup seçimi sunucuda 403 yanıtıyla reddedilir. Eski beş sayfa sınıfı ve `/admin/settings/...` rotaları kaldırılmıştır; eski yer imleri yeni sayfaya güncellenmelidir.

Kaydetme düğmesinin adı aktif grubu belirtir ve yalnızca o grubu doğrulayıp kaydeder. Form durumu `data.general`, `data.branding` gibi ayrı ad alanlarında tutulur; başka sekmenin taslağı veya geçersiz verisi açık grubun kaydını etkilemez. Sekme değiştirildiğinde taslaklar ve henüz kaydedilmemiş görseller oturumdaki sayfa durumunda korunur; sayfa yeniden yüklenirse kaydedilmemiş taslaklar kaybolur. Pasif sekmenin görseli başka grup kaydedilirken kalıcı depolamaya taşınmaz. Görüntüleme yetkisi kaldırılan grupların yüklenmiş taslakları sonraki istekte temizlenir.

Alan düzenleri `app/Filament/Schemas/Settings/` altında tutulur. Sections/Grid yerleşimleri dar ekranlarda tek sütuna iner; logolar ve varsayılan görseller önizlemeli alanlarda, çalışma saatleri yedi kart yerine tek bölümde gün satırlarıyla sunulur. Filament'in yerel klavye odaklı sekmeleri ve açık/koyu tema stilleri kullanılır; özel tema veya bağımlılık eklenmez. Bu arayüz değişikliği mevcut Settings sınıflarını, migration'ları, veritabanı değerlerini ve cache yapılandırmasını değiştirmez; yeni migration gerekmez.

Yeni checkout veya dağıtımda:

```powershell
composer install --no-interaction --prefer-dist
php artisan migrate --no-interaction
php artisan db:seed --class=RolesAndPermissionsSeeder --no-interaction
php artisan settings:clear-cache --no-interaction
php artisan storage:link --no-interaction
```

Şema migration'ı `settings` tablosunu, `database/settings/` içindeki beş settings migration'ı ise tipli özelliklerin başlangıç değerlerini oluşturur. Migration'lar `php artisan migrate` ile birlikte çalışır. İleriye dönük alan değişiklikleri yeni settings migration'ıyla yapılır. Geri alma ayar verilerini silebilir; mevcut kurulumda ileri düzeltme tercih edilir.

Başlangıçta site adı `Ahmetoğlu`, bakım modu kapalı, indeksleme izni kapalı, sosyal platformlar pasif ve haftanın tüm günleri kapalıdır. Gerçek şirket bilgileri ve çalışma saatleri uydurulmaz; isteğe bağlı metinler ve görseller boş bırakılır. Pazartesiden pazara yedi sabit gün vardır. Açık anahtarı etkin olan günlerde açılış ve kapanış saatleri zorunludur. Saatler 24 saat biçimindedir; kapanış aynı gün açılıştan sonra olmalıdır. Kapalı günlerin saatleri `null` kaydedilir. Gece yarısını aşan vardiya modeli bu modülün kapsamında değildir.

Harita alanı yalnızca `https://www.google.com`, `https://google.com` veya `https://maps.google.com` üzerindeki `/maps/embed` ve desteklenen `/maps/embed/v1/...` yollarını kabul eder. Ek etiketler, harici alan adları, kimlik bilgileri ve özel portlar reddedilir. Girilen iframe yeniden oluşturulur; olay işleyicileri, `srcdoc`, kullanıcı stili ve diğer onaysız nitelikler saklanmaz. Sunucu bu adreslere istek göndermez. Diğer metinler Blade'de `{{ }}` ile gösterilmelidir; yalnızca bu kuralla temizlenmiş iframe gerektiğinde HTML olarak kullanılabilir.

Sosyal bağlantılar ilgili platformun HTTPS alan adıyla sınırlıdır; aktif platform için URL zorunludur. Google/Bing alanlarına HTML etiketi yerine yalnızca doğrulama değeri girilir. Meta başlığı, açıklaması, son eki ve doğrulama değerleri Settings sınıfları üzerinden gelecekteki public Blade şablonlarına aktarılmaya hazırdır; başlangıç `welcome` tasarımı bu görevde değiştirilmez.

Bakım ve indeksleme davranışı `HandlePublicSiteSettings` middleware'iyle herkese açık `/` rotasına uygulanır. Bakımda Türkçe mesaj, **503**, `Retry-After: 3600` ve `noindex` başlığı döner. İndeksleme kapalıyken normal public yanıtlara `X-Robots-Tag: noindex, nofollow` eklenir; bu bir erişim güvenliği önlemi değildir. Yeni public rotalar aynı middleware grubuna eklenmelidir. Panel, Livewire ve sağlık kontrolü bu bakım ayarından etkilenmez. Laravel'in `artisan down` bakım modu bağımsızdır.

Kurumsal görseller `public` diskinde `site-branding/` dizininde rastgele dosya adlarıyla saklanır. PNG/JPEG/WebP, en fazla 2 MB ve 4096 × 4096 piksel kabul edilir; favicon yalnızca PNG ve en fazla 512 KB'dir. SVG ve kullanıcı tarafından gönderilen keyfî mevcut dosya yolları reddedilir. Dosyaların sunulması için `storage:link` ve sunucu üzerinde yükleme dizininde betik çalıştırılmaması gerekir. Alanı temizlemek referansı kaldırır; eski dosyalar başka yerlerde kullanılıyor olabileceğinden otomatik silinmez.

Media Library henüz kurulmaz. Beş görsel alanı nullable dosya yolu tutar; disk/dizin `config/settings.php` altında merkezidir. Görsel adreslerine `app(BrandingSettings::class)->imageUrl('site_logo')` üzerinden erişilebilir. Gelecekte Media Library'ye geçilirken mevcut dosyalar kontrollü bir migration ile medya kayıtlarına taşınmalı ve bu erişim noktası uyarlanmalıdır.

Ayarlar tipli sınıflar enjekte edilerek veya `app(GeneralSettings::class)` gibi container üzerinden okunur; tabloya doğrudan yazılmaz. Paket önbelleği varsayılan olarak açık, ömrü 3600 saniye ve ön eki `site` değerindedir; uygulamanın mevcut cache store'unu kullanır. Ortamda `SETTINGS_CACHE_ENABLED` ve isteğe bağlı `SETTINGS_CACHE_STORE` tanımlanabilir. Paket, başarılı `save()` sonrasında ilgili cache kaydını yeniler. Migration ve dağıtım sonrasında `settings:clear-cache` çalıştırılır; uzun ömürlü uygulama süreçleri de yeni kodla yeniden başlatılmalıdır. Composer güncelleme betikleri Boost dosyalarını yenileyebildiğinden bu modülün kurulumu `--no-scripts` ile yapılmış, yalnızca `package:discover` ayrıca çalıştırılmıştır.

## Test ve kod biçimi

```powershell
php vendor/bin/pest --compact
php vendor/bin/pint --dirty --format agent
```

Yalnızca site ayarları kapsamını çalıştırmak için `php artisan test --compact tests/Feature/SiteSettingsTest.php tests/Feature/GoogleMapsEmbedTest.php` kullanılabilir. Modül testleri; grup izinlerini, sekme izolasyonunu ve taslakları, sonradan yetki kaldırılmasını, doğrulamaları, güvenli görsel yüklemelerini, iframe temizlemeyi, önbellek yenilemeyi ve public middleware davranışını kapsar. Gerçek tarayıcıda farklı ekran boyutları ve açık/koyu mod ayrıca kontrol edilmelidir; otomatik onay denetimi bu çalışmada açık Yandex penceresine erişime izin vermediğinden görsel kontrol tamamlanamadı.

`phpunit.xml` yerel MySQL bağlantısını ve `ahmetoglu_app_02` veritabanını zorlar. Bu veritabanını 127.0.0.1 üzerinde 3306 portunda yalnızca testler için oluşturun. **RefreshDatabase test başlangıcında tabloları silip yeniden oluşturabilir.** Uygulama verilerini burada saklamayın. `Tests\TestCase` ortamı, bağlantı ayarlarını ve MySQL tarafından bildirilen etkin veritabanını denetler. Yerel test kimlik bilgilerini Git dışında tutun.

Yeni ve henüz izlenmeyen PHP dosyaları `--dirty` kapsamına girmeyebilir. Bu dosyaları Pint'e açık dosya yollarıyla verin. Kontrol başarısızsa değişikliği tamamlanmış kabul etmeyin veya sürümlemeyin.

### SEO ve paylaşım

Ürün, kategori ve sayfa düzenleme ekranlarında **SEO ve Paylaşım** bölümünü açın. Ana sayfa, ürün listesi ve iletişim için **Site Ayarları → SEO Ayarları** yolunu kullanın. Düzenleme yetkisi ilgili kaydın veya ayar grubunun mevcut yetkisine bağlıdır. Yeni kurulumda veya güncellemede uygulama migration işlemlerini tamamlayın. İki yeni ayar boş başlar ve mevcut başlıklar ile açıklamalar korunur.

- **Arama motorları** sekmesinde özel başlık ve açıklama girebilirsiniz. Özel başlık yoksa önce şablon, sonra içerik adı veya sayfanın varsayılan başlığı kullanılır. Ürün açıklamasında kısa metin, ardından HTML etiketlerinden arındırılmış detay metni kullanılır.
- **Başlık şablonları** altında değişkenlere tıklayarak örneğin “{product_name} {product_code} {separator} {category_name}” oluşturun. Ürünün bağlı olduğu görünür kategorinin adı kullanılır. Şablonlar kod çalıştırmaz.
- **Sosyal medya** sekmesinde ayrı metinler, görsel ve alternatif metin belirlenebilir. Özel görsel yoksa sırasıyla ürünün ilk galeri görseli veya kategori kapağı, ürünler için varsayılan ürün resmi, kurumsal paylaşım görseli ve sistem resmi denenir. JPEG, PNG ve WebP için üst sınır 5 MB ve 5000 × 5000 pikseldir. Sabit sayfa görselleri public diskinin seo dizininde saklanır.
- **Gelişmiş** sekmesinde tercih edilen HTTP veya HTTPS adresi, dizine ekleme, bağlantı takibi ve başlık son eki ayarlanır. Genel indeksleme kapalıysa tüm sayfalara noindex, nofollow uygulanır.
- Önizlemeler Google masaüstü ve mobil, Facebook, WhatsApp, LinkedIn ve X için yerelde hazırlanır. Gerçek sonuç platforma ve arama sorgusuna göre değişebilir. Odak kelimesi yalnızca paneldeki analizi etkiler. Başlık için 30–60, açıklama için 100–160 karakter önerilir. Puan öneri amaçlıdır ve kaydı engellemez.

### Teknik SEO

**Site Ayarları → SEO Ayarları → Teknik SEO** bölümünde site haritası ve Schema.org yayınını ayrı ayrı yönetebilirsiniz. İkisi de başlangıçta açıktır. Genel indeksleme ayarınız korunur. Güncellemede ayar migration dosyasını uygulayın ve sunucuda eski public/robots.txt dosyasının kalmadığını kontrol edin. PHP XMLWriter ve Laravel'e yönlendirilen /robots.txt ile /sitemap.xml istekleri gerekir.

- **Site haritası** ana sayfayı, ürün listesini, iletişimi, yayındaki sayfaları, görünür kategorileri ve ürünleri içerir. Silinen içeriklere, pasif dallara, dizine kapalı veya başka bir adresi tercih eden kayıtlara, arama ve filtre sorgularına yer verilmez. Ürünün kategorisi ve tüm üst kategorileri görünür olmalıdır. Adresler 500 kayıtlık gruplarla okunur. 10.000 adres aşılırsa /sitemap.xml, /sitemap-1.xml ve devamındaki dosyaları listeler.
- **Tarama kuralları** her satırda bir yerel yol öneki kabul eder. Örneğin /sayfa/arsiv ile başlayan yollar hem robots.txt içinde engellenir hem haritadan çıkarılır. /admin ve /livewire varsayılan olarak engellenir. / tek başına tüm siteyi engeller. Bu kurallar erişim yetkisi sağlamaz. Bir sayfada noindex talimatının okunması gerekiyorsa tarama yolunu açık bırakın.
- **Yayın koşulları** bakım modu, genel indeksleme engeli, tüm yolların engellenmesi veya haritanın kapatılması halinde harita adresi 404 döndürür ve robots.txt içindeki harita satırı kaldırılır.
- **Yapılandırılmış veriler** WebSite, Organization, WebPage, ContactPage, CollectionPage, BreadcrumbList, ItemList, Product ve PropertyValue türlerini kullanır. Ürün kodu ve özellikleri yalnızca varsa eklenir. Fiyat, stok, teklif veya yorum üretilmez. Arama sonuçlarındaki görünümü arama motorları belirler.
- **SEO denetimini çalıştır** düğmesi kaydedilmiş verileri inceler. Her bulgu için sayı ve en fazla beş örnek sunulur. Başlık, açıklama, görsel, alternatif metin, canonical, HTTPS ve tarama ayarları denetlenir. Kasıtlı engeller de görünür. Rapor bağlantılara HTTP istekleri göndermez ve arama motorlarının gerçek indeks durumunu ölçmez. Görüntüleme ve düzenleme için mevcut SEO izinleri geçerlidir.

### Katalog performansını ölçme

Katalog ölçümü yalnızca ayrılmış MySQL test veritabanıyla çalışır. Test paketi veritabanını yeniden kurabilir. Uygulama verisi koymayın. PowerShell ile üç tur çalıştırmak için aşağıdaki komutları kullanın.

```powershell
$env:CATALOG_SAMPLES = '100'
try {
    foreach ($round in 1..3) {
        php vendor/bin/pest tests/Feature/CatalogBenchmarkTest.php --compact
        if ($LASTEXITCODE -ne 0) { throw 'Katalog testi başarısız oldu.' }
    }
} finally {
    Remove-Item Env:CATALOG_SAMPLES
}
```

Örnek sayısı belirtilmediğinde her senaryo bir kez çalışır. Çoklu ölçümlerde iki ısınma isteği hariç tutulur. Normal testler süre yerine yanıt, kayıt sayısı, HTML boyutu ve görünürlük sorgusu sayısını denetler. Süre sınırlarını yalnızca aynı koşullardaki karşılaştırmalarda kullanın.

#### 17 Aralık 2026 · Katalog karşılaştırması

5.000 ürün 300 kategoriye dönüşümlü dağıtıldı. Hiyerarşide 10 ana kategori, 50 çocuk ve 240 torun var. İlk 60 ve son 200 üründe ikişer medya kaydı, galeri senaryosunda ilk 48 üründe on ikişer kayıt kullanıldı. Gerçek görsel indirme, ağ ve eş zamanlı ziyaretçiler dahil değildir. Yerel PHP 8.5 ve MySQL üzerinde debug kapalı, oturum ve önbellek bellektedir.

Aşağıda aynı HTTP çekirdeği yöntemiyle, iki ısınma sonrası 20 isteğin medyanı ve p95 değeri milisaniye olarak gösterilir. Önceki sürüm 4bdd990 kaydıdır.

| Senaryo | Önce p50 | Sonra p50 | Önce p95 | Sonra p95 |
|---|---:|---:|---:|---:|
| Düz liste, 12 kart | 132,1 | 51,1 | 156,9 | 60,0 |
| Düz liste, 48 kart | 156,8 | 66,7 | 162,7 | 70,7 |
| Ağaç, 12 kart | 151,6 | 41,1 | 207,9 | 51,4 |
| Ağaç, 48 kart | 200,1 | 63,9 | 211,2 | 65,3 |
| 410. sayfa | 169,2 | 41,7 | 182,8 | 42,7 |
| İlk ana kategori | 160,7 | 25,1 | 166,2 | 26,5 |
| Sonuçsuz arama | 132,8 | 20,9 | 144,3 | 21,6 |
| Ürün detayı | 49,4 | 16,1 | 54,8 | 17,0 |
| Galeri, 12 kart | 168,4 | 42,7 | 175,5 | 44,4 |
| Galeri, 48 kart | 203,3 | 71,9 | 222,0 | 74,0 |

Hiyerarşik genel listede HTML 157.236 bayttan 41.877 bayta, SQL sorgu sayısı 8’den 6’ya, görünüm çizim medyanı 99,4 ms’den 14,9 ms’ye indi. 48 kartlı yoğun galeri senaryosunda istek sırasında ek tepe bellek yaklaşık 3,37 MiB’dan 2,43 MiB’a düştü. Galeri ilişkisi hâlâ tüm görselleri yüklüyor. Sadece kapak yükleme ayrı çalışma konusudur.

Ayrıca Pest üzerinden 10 senaryoda üç turda 100’er ölçüm yapıldı. Hiyerarşik listenin tur medyanları 41,9 / 42,9 / 41,6 ms, p95 değerleri 44,1 / 46,9 / 43,6 ms oldu. Kategori sayfasında en yüksek tur p95 değeri 31,1 ms oldu. Bu testler yerel uygulama sürelerini gösterir.

**İndeks kararı** — Geçici MySQL kopyalarında katalog sırası, tarih, ad, kök kategori ve ters ilişki indeksi denendi. İlk üçü bazı sorgu planlarında fayda sağladı. 100 satır güncellemesinin p95 süreleri sırasıyla 2,96 → 3,58 ms, 2,68 → 3,54 ms ve 2,83 → 4,20 ms oldu. %10 yazma maliyeti sınırı aşıldı. Diğer iki adayda anlamlı okuma kazancı görülmedi. Şema korunuyor. Gerçek veri dağılımı değişirse yeniden ölçün.

**Kilit kontrolü** — İki bağlantıda ad değişikliği sırasında başka bir kategori güncellenebildi. Taşıma sırasında ikinci bağlantı kilit bekledi. İlk işlem tamamlanınca ters yöndeki taşıma döngü doğrulamasına takıldı. Test kayıtları temizlendi.

#### Mimari revizyonun performans karşılaştırması

Aynı yerel test paketinde 5.000 ürün ve 300 kategori kullanıldı. 0.3.0 ve 0.4.0 sütunları her senaryoda 100 ölçümlük üç turun p50 ve p95 değerlerinin ayrı ayrı medyanıdır. Süreler milisaniyedir. “Tekrar” sütunu, revizyon başlamadan hemen önce 0.3.0 üzerinde alınan ek 100 ölçümlük turun p50 değeridir. Her senaryoda SQL sorgu sayısı iki sürümde de aynıdır.

| Senaryo | 0.3.0 p50 | Tekrar | 0.4.0 p50 | 0.3.0 p95 | 0.4.0 p95 | Sorgu |
|---|---:|---:|---:|---:|---:|---:|
| Düz, 12 kart | 43,5 | 44,2 | 44,6 | 45,7 | 48,2 | 6 |
| Düz, 48 kart | 67,0 | 68,9 | 68,1 | 75,1 | 85,0 | 6 |
| Ağaç, 12 kart | 41,9 | 42,5 | 41,9 | 44,1 | 44,8 | 6 |
| Ağaç, 48 kart | 64,7 | 65,4 | 65,0 | 68,3 | 68,7 | 6 |
| 410. sayfa | 42,8 | 42,4 | 42,5 | 47,4 | 55,1 | 6 |
| İlk ana kategori | 25,8 | 25,6 | 26,0 | 29,2 | 29,0 | 6 |
| Sonuçsuz arama | 21,3 | 22,3 | 22,0 | 23,5 | 24,6 | 4 |
| Ürün detayı | 16,5 | 20,2 | 17,0 | 18,1 | 19,7 | 8 |
| Galeri, 12 kart | 33,1 | 39,8 | 34,6 | 37,0 | 42,7 | 6 |
| Galeri, 48 kart | 62,3 | 62,6 | 62,7 | 69,5 | 67,2 | 6 |

12 kartlı hiyerarşik listede medyan aynı kaldı. HTML 41.995 bayttan 41.350 bayta indi. 48 kartlı yoğun galeride yaklaşık ek tepe bellek 2,44 MiB’dan 2,46 MiB’a çıktı. Düz 48 kartta ve 410. sayfada p95 yükseldi. 410. sayfanın yeni tur p95 değerleri 55,1 / 59,4 / 43,7 ms oldu. Tek başına bu sonuçlar değişimin nedenini belirlemeye yetmez. Testler ağ, gerçek görsel indirme, tarayıcı çizimi veya eş zamanlı ziyaretçi yükünü ölçmez.

### Medya ve servis performansı

Yeni ürün görselleri için 480 piksel küçük görsel ve 1400 × 1100 sınırında detay WebP üretilir. Detaydan kaynak genişliğini aşmadan 640 ve 1200 piksel hedefli en fazla iki ek boyut alınır. Kategori küçük ve detay dönüşümlerinin uzun kenar sınırları 360 ve 960 pikseldir. Yeni slaytların mobil ve masaüstü WebP sınırları 768 ve 1920 pikseldir. Slayt yüklemesinde en fazla 5 MB ve 5000 × 5000 piksel kabul edilir.

Mevcut medya dosyaları otomatik olarak silinmez veya yeniden oluşturulmaz. Eski galeri varyantları kullanılabilir. Dönüşümsüz slaytta özgün dosya gösterilir. Dağıtımda ön yüzü `npm run build` ile derleyin ve varsa yapılandırma ve görünüm önbelleklerini yenileyin. Redis, yeni paket veya şema değişikliği gerekmez.

#### 18 Aralık 2026 · 0.4.0 ile karşılaştırma

5.000 ürün, 300 kategori ve aynı on senaryo kullanıldı. Her sürümde senaryo başına 100 isteklik üç turun p50 ve p95 değerlerinin medyanları aşağıda milisaniye cinsinden gösterilmiştir. 0.4.0 için bir önceki tabloda kayıtlı üç tur esas alındı. Değişiklik öncesindeki ilave 1.000 istekli kontrolde hiyerarşik liste 43,5 ms, yoğun galeri 61,5 ms medyan verdi. Ağ ve gerçek tarayıcı indirmeleri bu testlere dahil değildir.

| Senaryo | Önce p50 | Sonra p50 | Önce p95 | Sonra p95 | SQL önce → sonra |
|---|---:|---:|---:|---:|---:|
| Düz, 12 kart | 44,6 | 38,1 | 48,2 | 39,7 | 6 → 5 |
| Düz, 48 kart | 68,1 | 58,3 | 85,0 | 59,8 | 6 → 5 |
| Ağaç, 12 kart | 41,9 | 36,3 | 44,8 | 37,3 | 6 → 5 |
| Ağaç, 48 kart | 65,0 | 56,5 | 68,7 | 58,8 | 6 → 5 |
| 410. sayfa | 42,5 | 36,8 | 55,1 | 38,2 | 6 → 5 |
| İlk ana kategori | 26,0 | 20,3 | 29,0 | 21,4 | 6 → 5 |
| Sonuçsuz arama | 22,0 | 17,2 | 24,6 | 17,6 | 4 → 3 |
| Ürün detayı | 17,0 | 11,6 | 19,7 | 12,3 | 8 → 7 |
| Galeri, 12 kart | 34,6 | 26,6 | 42,7 | 27,9 | 6 → 5 |
| Galeri, 48 kart | 62,7 | 47,8 | 67,2 | 49,0 | 6 → 5 |

48 kartlı yoğun galeride istek başına ek tepe bellek 2,46 MiB’dan 0,98 MiB’a düştü. Yeni sürümde üç tur medyanı 47,8 / 57,9 / 47,7 ms olarak ölçüldü. Sorgu süreleri turlar arasında değişti. Hiyerarşik listenin HTML boyutu 41.350 bayttan 41.442 bayta çıktı. Kategori ağacı, üst menü ve alt bölüm verileri istek içinde tekrar kullanılır. Kalıcı sayfa önbelleği yoktur.

#### SEO modülü sonrası katalog karşılaştırması

Yerel MySQL test veritabanında 5.000 ürün ve 300 kategoriyle her senaryoda iki ısınma ve ardından 100 istek çalıştırıldı. Süreler milisaniye cinsindendir. 0.5.0 için yukarıdaki üç tur, 0.6.0 için her senaryonun üç turundaki p50 ve p95 değerlerinin ayrı ayrı medyanı kullanıldı. Son ürün detayı iyileştirmesinin ardından bu senaryo aynı kategori ağacında üç ayrı detay turuyla yeniden ölçüldü. Diğer satırlar yalnızca detayı etkileyen bu son değişiklikten önceki üç tam turu gösterir.

| Senaryo | 0.5.0 p50 | 0.6.0 p50 | 0.5.0 p95 | 0.6.0 p95 | SQL önce → sonra |
|---|---:|---:|---:|---:|---:|
| Düz, 12 kart | 38,1 | 42,6 | 39,7 | 51,5 | 5 → 5 |
| Düz, 48 kart | 58,3 | 64,3 | 59,8 | 68,4 | 5 → 5 |
| Ağaç, 12 kart | 36,3 | 40,9 | 37,3 | 53,7 | 5 → 5 |
| Ağaç, 48 kart | 56,5 | 63,9 | 58,8 | 71,0 | 5 → 5 |
| 410. sayfa | 36,8 | 41,3 | 38,2 | 43,1 | 5 → 5 |
| İlk ana kategori | 20,3 | 23,4 | 21,4 | 25,5 | 5 → 6 |
| Sonuçsuz arama | 17,2 | 19,6 | 17,6 | 21,8 | 3 → 3 |
| Ürün detayı | 11,6 | 15,2 | 12,3 | 15,8 | 7 → 6 |
| Galeri, 12 kart | 26,6 | 30,1 | 27,9 | 33,1 | 5 → 5 |
| Galeri, 48 kart | 47,8 | 52,5 | 49,0 | 57,1 | 5 → 5 |

Kayıtlı ölçümlere göre liste süreleri yükseldi. Aynı gün değişikliklerden önce 0.5.0 üzerinde alınan ikinci kontrol turunda hiyerarşik liste 46,6 ms, kategori 24,5 ms, ürün detayı 14,1 ms ve yoğun galeri 57,4 ms medyan verdi. İlk kontrolde hiyerarşik liste 74,7 ms idi. Bu değişkenlik nedeniyle farkın tamamını SEO modülüne bağlamak mümkün değil. Testler yerel Laravel yanıtını ölçer. Ağ, tarayıcı çizimi ve eş zamanlı trafik kapsam dışındadır.

Hiyerarşik liste çıktısı 41.442 bayttan 41.557 bayta çıktı. 48 kartlı galerinin ek tepe belleği 0,98 MiB’dan 1,01 MiB’a yükseldi. Kategori sayfası paylaşım görseli için bir ek sorgu çalıştırır. İlgili ürünü bulunmayan test ürününde gereksiz liste sorgusunu kaldırmadan önce üç tur medyanı 25,5 ms idi. Son değişiklikten sonra detay turları 15,2 / 15,1 / 15,4 ms medyan verdi. İlişkili ürün varsa görünürlük denetimi ve kart sorgusu devam eder. Katalog testinde CATALOG_DETAIL_ONLY=1 yalnızca ürün detayını ölçer. CATALOG_SQL_PROFILE=1 detay örneğindeki sorgu sürelerini gösterir.

Ayrı medya kontrolünde yine 13 dosya ve 733.396 bayt üretildi. Tek tekrar 2.131,8 ms sürdü. Önceki üç denemenin ortancası 2.010,9 ms idi. Tek tekrar kalıcı bir hız değişikliğini kanıtlamaz.

#### Teknik SEO sonrası katalog karşılaştırması

0.6.0 ve 0.7.0 için her senaryoda iki ısınma sonrasında 100’er istek içeren üç turun p50 ve p95 değerlerinin ayrı ayrı medyanı kullanıldı. Süreler milisaniye cinsindendir. 0.6.0 değerleri önceki sürümün kayıtlarından alınmıştır. Yerel MySQL örneğinde 5.000 ürün ve 300 kategori vardır. JSON-LD açıktır. Her iki sürümde SQL sorgu sayısı aynıdır.

| Senaryo | 0.6.0 p50 | 0.7.0 p50 | 0.6.0 p95 | 0.7.0 p95 | SQL |
|---|---:|---:|---:|---:|---:|
| Düz, 12 kart | 42,6 | 42,9 | 51,5 | 51,3 | 5 |
| Düz, 48 kart | 64,3 | 65,2 | 68,4 | 67,3 | 5 |
| Ağaç, 12 kart | 40,9 | 40,7 | 53,7 | 45,3 | 5 |
| Ağaç, 48 kart | 63,9 | 63,2 | 71,0 | 66,6 | 5 |
| 410. sayfa | 41,3 | 41,2 | 43,1 | 42,7 | 5 |
| İlk ana kategori | 23,4 | 22,8 | 25,5 | 24,0 | 6 |
| Sonuçsuz arama | 19,6 | 19,2 | 21,8 | 20,4 | 3 |
| Ürün detayı | 15,2 | 15,4 | 15,8 | 16,6 | 6 |
| Galeri, 12 kart | 30,1 | 29,2 | 33,1 | 30,5 | 5 |
| Galeri, 48 kart | 52,5 | 51,6 | 57,1 | 53,4 | 5 |

Değişiklik öncesi 0.6.0 kontrol turunda hiyerarşik liste 41,5 ms, kategori 22,5 ms, ürün detayı 15,6 ms ve yoğun galeri 51,9 ms medyan verdi. Turlar arasında dalgalanma var. Örneğin 48 kartlı düz listede 0.7.0 p95 değerleri 67,3 / 66,7 / 87,2 ms oldu. Küçük süre farkları kalıcı hız kazancı veya kaybı göstermez. Ağ aktarımı, eş zamanlı trafik ve tarayıcı çizimi ölçülmedi.

JSON-LD ile hiyerarşik 12 kartlı liste 41.557 bayttan 43.347 bayta çıktı. 48 kartlı yoğun galeri 106.813 bayttan 111.879 bayta, ek tepe belleği 1,01 MiB’dan 1,04 MiB’a yükseldi. Ayrı medya tekrarında 13 dosya ve 733.396 bayt üretildi. Tek ölçüm 0.6.0 için 2.131,8 ms, 0.7.0 için 2.080,6 ms sürdü.

**Teknik SEO ölçümü** için aynı örneğe üç sabit sayfa dahil edildi. 5.303 adreslik tek denemede XML yanıtı 207,0 ms, 14 sorgu ve 1,65 MiB ek tepe bellek gerektirdi. İsteğe bağlı denetim servisi 832,8 ms, 25 sorgu ve 5,68 MiB ek tepe bellek kullandı. Denetim süresi panelin tarayıcıda açılmasını kapsamaz. Tekrar ölçmek için ayrılmış test veritabanıyla CatalogBenchmarkTest çalıştırılırken TECHNICAL_SEO_BENCHMARK ortam değişkenini 1 yapın.

#### Dosya üretimi

İzole test disklerinde iki örnek ürün görseli ve bir kategori kapağı için orijinaller dahil 26 dosya ve 1.330.776 bayt yerine 13 dosya ve 733.396 bayt üretildi. Üç denemenin ortanca işleme süresi 6.276,2 ms’den 2.010,9 ms’ye indi. Ölçüm slaytları veya mevcut disk içeriğini kapsamaz. Yeni profili ayrılmış test veritabanıyla ölçmek için PowerShell komutları aşağıdadır.

```powershell
$env:MEDIA_BENCHMARK = '1'
try {
    php vendor/bin/pest tests/Feature/MediaPerformanceTest.php --compact
} finally {
    Remove-Item Env:MEDIA_BENCHMARK
}
```

## Geliştirme kuralları

Her geliştirme görevinden önce `VERSION`, `CHANGELOG.md`, varsa `docs/ROADMAP.md`, ilgili proje kuralları ve Laravel Boost yönergeleri okunur; Git durumu ve değişiklik kapsamı incelenir.

Her değişiklikten sonra dosyalar ve farklar gözden geçirilir, ilgili testler ve Pint çalıştırılır, gerekiyorsa değişiklik günlüğü, mevcut yol haritası ve belgeler güncellenir. Tamamlanmamış veya test edilmemiş işler bitmiş olarak işaretlenmez.

Bağımsız Cursor kuralları:

| Dosya | Kapsam |
| --- | --- |
| `.cursor/rules/project.mdc` | Proje kapsamı, dil ve genel ilkeler |
| `.cursor/rules/workflow.mdc` | Görev öncesi ve sonrası zorunlu iş akışı |
| `.cursor/rules/git.mdc` | Güvenli Git kullanımı ve gönderim onayı |
| `.cursor/rules/versioning.mdc` | Semantik sürümleme ve değişiklik günlüğü |
| `.cursor/rules/design.mdc` | İlgili frontend dosyalarına otomatik bağlanan tasarım ilkeleri |

Dört zorunlu genel kuralın ön bilgisinde `alwaysApply: true` bulunur. Ek `design.mdc` kuralı `alwaysApply: false` ve frontend dosya desenleriyle yalnızca ilgili tasarım işlerine bağlanır. Cursor'da projeyi açtıktan sonra genel kuralların **Always Apply**, tasarım kuralının ise ilgili dosyalara otomatik uygulanacak biçimde listelendiğini doğrulayın. Dosya biçiminin denetlenmesi, editör arayüzündeki tanınmanın gözlemlendiği anlamına gelmez. Bu kurallar Laravel Boost tarafından üretilen yönerge ve becerilerden ayrıdır; Boost dosyaları değiştirilerek yönetilmez. Diğer ajan ortamları için `AGENTS.md` genel kurallara yönlendirir; proje kuralı ilgili frontend işlerinde tasarım kuralına başvurur.

Tasarım altyapısı için [tasarım sistemi ilkelerini](docs/DESIGN_SYSTEM.md), [beceri kurulum ve kullanım kaydını](docs/SKILLS.md) ve [paket/lisans referanslarını](docs/PACKAGES.md) okuyun. UI/UX Pro Max `.cursor/skills` altında, Frontend Design ve Web Design Guidelines resmi aracın kullandığı `.agents/skills` altında proje düzeyinde kurulur. Marka renkleri ve tipografi kullanıcı onayı bekler; genel site sayfaları henüz geliştirilmedi.

Kaynak kodu ve teknik tanımlayıcılar İngilizce; belgeler, arayüzler, commit mesajları, sürüm başlıkları ve notları Türkçedir. Özel Cursor kural talimatları İngilizcedir.

## Sürüm ve değişiklik günlüğü yönetimi

[Semantik sürümleme](https://semver.org/lang/tr/) kullanılır. `VERSION` yalnızca `MAJOR.MINOR.PATCH` içerir; başında `v` bulunmaz. Başka bir dosyada uygulama sürümü tutulmaz. Etiketler `vMAJOR.MINOR.PATCH` biçimindedir.

- **MAJOR:** Geriye uyumsuz genel sözleşme değişiklikleri.
- **MINOR:** Geriye uyumlu yeni özellikler. `0.x` geliştirme döneminde uyumsuz değişiklikler de açıklanarak MINOR ile ilerler.
- **PATCH:** Geriye uyumlu hata düzeltmeleri.

Salt okunur işlemler ve basit sorular sürüm artışı gerektirmez. Değişiklikler sürüm kesinleşene kadar `Yayımlanmamış` altında tutulur; tamamlanmamış işler açıkça belirtilir. Kullanılabilen alt başlıklar `Eklenenler`, `Değiştirilenler`, `İyileştirilenler`, `Düzeltilenler`, `Kaldırılanlar` ve `Güvenlik`tir. Boş alt başlıklar kullanılmaz. Sürümler en yeniden eskiye ve `YYYY-MM-DD` biçimindeki gerçek sürüm tarihiyle yazılır.

Sürüm kesinleştirilirken yalnızca tamamlanmış ve doğrulanmış değişiklikler tarihli bölüme taşınır; `VERSION` güncellenir ve aynı commit üzerinde açıklamalı etiket oluşturulur. Yayımlanmış sürümler, etiketler ve günlük kayıtları geriye dönük değiştirilmez; düzeltmeler yeni sürümde kaydedilir.

## Git ve yayımlama iş akışı

Ana dal `main`, `origin` adresi `https://github.com/Tokuchi61/ahmetoglu.git` olarak kullanılır. Var olan geçmiş korunur; force-push ve geçmişi yeniden yazma yapılmaz. Yazar kimliği yalnızca depo içinde yapılandırılır.

Commit öncesinde:

```powershell
git status --short
git diff
git diff --cached --check
git diff --cached
```

Ortam dosyaları, anahtarlar, erişim bilgileri, veritabanları ve dökümleri, yüklenen dosyalar, günlükler ve yerel araç ayarları commit edilmez. `composer.lock`, `package-lock.json` ve dört özel Cursor kuralı commit edilir. Türkçe commit mesajı, yapılan somut değişikliği anlatır.

Sürüm tutarlılığı için:

```powershell
$version = (Get-Content VERSION -Raw).Trim()
git show "v${version}:VERSION"
git show "v${version}:CHANGELOG.md"
git log -1 --oneline "v$version"
```

**Kullanıcının kalıcı talimatı gereği, projeyi değiştiren her görev sonunda tamamlanmış çalışma commit edilip GitHub'a gönderilir; dal gönderimi için yeniden onay sorulmaz.** Önce farklar ve hassas veri kapsamı incelenir, gerekli testler ve Pint başarıyla tamamlanır; uzak referanslar alınır ve yeni geçmiş varsa korunarak bütünleştirilir. Doğrulanmış tamamlanmış çalışma, `https://github.com/Tokuchi61/ahmetoglu.git` adresindeki `origin` deposunun `main` dalına normal push ile gönderilir ve uzak commit doğrulanır. Tamamlanmamış veya başarısız kontrolleri olan iş gönderilmez; engeller açıkça raporlanır. Salt okunur görevler boş commit oluşturmaz. Kullanıcı bu yetkiyi kaldırabilir veya daraltabilir. Etiket gönderimi ve GitHub sürüm yayını ayrıca açık onay gerektirir.

GitHub sürümü oluşturmak ayrıca yayımlama adımıdır. Etiket ve sürüm numarası `VERSION` ile aynı olmalı; Türkçe başlık `Sürüm <sürüm> — <açıklama>` biçiminde, Türkçe sürüm notları ise aynı sürümün değişiklik günlüğü kaydıyla uyumlu olmalıdır. Gönderim veya yayımlama gerçekleşmediyse gerçekleşmiş gibi raporlanmaz.

## Ürün yönetimi

Kurulumda PHP GD ve WebP desteği gerekir. Uygulama adresini protokolüyle birlikte APP_URL içinde tanımlayın. Web sunucusunun belge kökü public olmalıdır. Dağıtımda şu komutları çalıştırın.

```shell
composer install --no-interaction
php artisan migrate --no-interaction
php artisan db:seed --class=CatalogPermissionsSeeder --no-interaction
npm run build
```

**Ürün Yönetimi** grubunda Ürünler ve Kategoriler bulunur. Her kaynağın listeleme, görüntüleme, oluşturma, düzenleme, silme, geri yükleme ve kalıcı silme izinleri ayrıdır. Katalog izinlerini hazırlamak mevcut rollere yetki vermez.

Katalog, kategori ağacını her istek için bir kez bellekte oluşturur. Redis gerekmez. Genel listede 20 ana kategori gösterilir. Daha fazla ana kategoride kategori sayfaları arasında geçiş yapılabilir. Seçilen yol ve doğrudan alt kategoriler açık kalır. Kategori değişince ürün sayfası başa döner, arama ve sıralama korunur. Kullanıcı hesapları yalnızca yönetim paneli içindir.

1. Kategoriyi oluşturun. Üst kategori seçimi isteğe bağlıdır. Ürünü veya alt kategorisi olan bir kategoriyi kalıcı silmeden önce bu kayıtları taşıyın veya kalıcı silin.
2. Ürün adını ve tek kategorisini girin. Kod isteğe bağlıdır ve girilirse benzersiz olmalıdır. Yeni ürünler aktif başlar. Ad alanından çıkınca kalıcı bağlantı otomatik önerilir. Elle düzenleyebilirsiniz. Kayıtlı ürünün adını değiştirmek bağlantısını değiştirmez. Kısa açıklama boşsa kartlarda 200 karakterlik özet, SEO açıklamasında ise detay metninin ilk 160 karakterine kadar bir özet kullanılır. Ürünün, kategorisinin ve tüm üst kategorilerinin aktif olması gerekir. Silinmiş veya pasif bir üst kategori o dalı gizler.
3. Özellikler sekmesi isteğe bağlıdır. Her satır için **Özellik ekle** düğmesine basıp adı ve değeri girin. Örneğin aynı ürüne Renk için Mavi, Boy için 2 Metre yazabilirsiniz. Satırları sıralayabilir veya tek tek kaldırabilirsiniz. Satırlar ürünün kendi specifications JSON alanında, ekranda belirlediğiniz sırayla saklanır.
4. Görseller sekmesinde birden fazla görsel seçebilirsiniz. Sürükleyerek sıralayın ve kaydedin. İlk görsel kapak olarak kullanılır. Kapağı kaldırırsanız sıradaki görsel kapak olur. Galeride JPEG, PNG ve WebP kabul edilir. Dosya başına sınır 5 MB ve 5000 × 5000 pikseldir. Ürünler storage/app/public/images/product/{product_id}/{media_id}/{filename}, kategoriler storage/app/public/images/category/{category_id}/{media_id}/{filename} altında tutulur. Web erişimi için public/storage bağlantısı gerekir. Bağlantı yoksa `php artisan storage:link --no-interaction` çalıştırın. Bu değişiklik eski test görsellerini taşımaz. Dönüşümler ve farklı ekran boyutları için üretilen dosyalar aynı medya klasöründedir. İki dizin de yazılabilir olmalı ve dağıtım sırasında korunmalıdır. Dosyalar herkese açık olduğundan gizli içerik yüklemeyin. Çöp kutusu dosyaları korur. İlerideki yedeklerde iki dizini ve medya kayıtlarını veritabanıyla birlikte koruyun.
5. Ziyaretçiler /urunler, /urunler/{slug} ve /urun/{slug} üzerinden kataloğa ulaşır. Ana sayfada önce öne çıkarılan ürünler, ardından sıra değerine göre diğer ürünler listelenir.

Ana sayfa dışındaki ziyaretçi sayfalarında içerik yolu ve başlık aynı panelde görünür. Ürün ve kategori sayfalarında üst kategorilere bu yoldan ulaşılır. Katalog panelindeki filtreler ad ve kod aramasını (`q`), sıralamayı (`sort`) ve 12, 24 veya 48 ürünlük sayfaları (`per_page`) destekler. Kategori bağlantıları arama ve sıralamayı korur. **Filtreleri temizle** tüm ürünlerin varsayılan görünümüne döner. Ürün kartının tamamı detay sayfasını açar. Ürün galerisinde ve büyütülmüş pencerede ileri ve geri düğmeleri ile küçük görseller bulunur. Büyütülmüş görünümde yakınlaştırma ve dokunarak kaydırma kullanılabilir. Escape, Kapat düğmesi veya pencere dışına tıklama büyük görünümü kapatır. Son seçim korunur.

### Örnek ürün kataloğu

Yerel geliştirme ortamında ürünleri ve kategorileri birlikte oluşturmak için aşağıdaki komutu çalıştırın. Yerel ve test ortamında genel kurulum da bu seeder'ı çağırır.

```shell
php artisan db:seed --class=ProductCatalogSeeder --no-interaction
```

Beş ana kategori ve bunlara bağlı on beş alt kategorinin her birine on aktif örnek ürün eklenir. Toplam 200 ürünün her birinde iki galeri görseli, sosyal paylaşım görseli, dört teknik özellik, örnek PDF ve SEO alanları bulunur. Her kategorinin ilk ürünü öne çıkar. Görseller temsilidir ve her ürüne ayrı medya kaydı olarak kopyalanır.

Komut kategori bağlantısını ve DEMO- ile başlayan ürün kodlarını eşleştirir. Bu değerler değişmediği sürece tekrar çalıştırmak kayıtları çoğaltmaz. Mevcut ürün adlarını ve özelliklerini değiştirmez, çöp kutusundaki kayıtları geri yüklemez. Eksik örnek görselleri yeniden ekleyebilir. İlk çalıştırmada küçük görseller ve farklı ekran boyutları için dosyalar üretildiğinden işlem birkaç dakika sürebilir.

## PDF kataloglar ve firma referansları

İçerik Yönetimi altında Kataloglar ve Referanslar bölümlerini kullanın. Kurulumda php artisan migrate ve php artisan db:seed --class=PublicContentPermissionsSeeder komutları çalıştırılır. Katalog ve referans izinleri ayrı yönetilir. Varsayılan rollere otomatik izin verilmez.

Katalog kaydına isteğe bağlı PNG, JPEG veya WebP kapak görseli yükleyebilirsiniz. Katalogda PDF yükleyebilir, storage/app/public/pdf dizinindeki bir dosyayı seçebilir veya HTTP(S) PDF adresi girebilirsiniz. Panel yüklemeleri 10 MB sınırla özel katalog diskine kaydedilir. Klasör seçimi kaynak dosyayı taşımaz. Yayımlanan yerel dosyalar tarayıcının PDF görüntüleyicisinde açılır. Yazdırma bağlantısı PDF’yi yeni sekmede açar. Destekleyen tarayıcılarda ilk görünüm sayfaya sığdırılır. Uygulama içindeki tam ekran, açık PDF çerçevesini yeniden yüklemeden büyütür. Dış PDF adresleri kaynak sunucuya yönlendirir.

Uygulama adreslerinde IP başına dakika sınırları görüntüleme için 60, ayrı tam ekran PDF adresi için 12, yazdırma için 5 ve indirme için 8 istektir. Dosya istekleri için ortak üst sınır 80’dir. Tarayıcıdaki PDF araçları ve dış sunucudaki işlemler bu sınıra dahil değildir. Genel PDF klasörü web sunucusu tarafından sunuluyorsa doğrudan bağlantılar uygulama sınırından geçmez. Sınırın uygulanması gereken dosyaları özel yükleme seçeneğiyle ekleyin.

Referans kartları firma adı, logo, internet sitesi ve açıklamayı gösterir. Ana sayfada en fazla 12 firma gösterilir. Ana sayfadaki bölüme eklemek için yayındaki referansta **Ana sayfada göster** seçeneğini açın. Seçili ve yayında kayıt yoksa bölüm görünmez. Sıra ve yayın durumu katalog ve referans kayıtlarında panelden yönetilir. Silinen veya değiştirilen özel PDF, kapak ve logo dosyaları başka kayıtta kullanılmıyorsa veritabanı işlemi tamamlandıktan sonra temizlenir. Klasörden bağlanan PDF dosyaları korunur.

Katalog SEO başlığı ve açıklaması katalog formunda yönetilir. Katalog ve referans dizinlerinin SEO metinleri Site Ayarları içindeki SEO bölümündedir. Sayaç tetikleyicileri 30 saniyelik sağlık kontrolüyle doğrulanır. Eksik tetikleyici durumunda doğrudan sayım kullanılır. İletişim formu yapılandırılmış mail sürücüsünü kullanır.

## Yayın öncesi kod ve arayüz düzeltmeleri

Ürün kartları açıklama alanlarını SQL’den yüklemez. Numaralı sayfalama korunur; MySQL üzerinde genel katalogda 100. sayfadan sonra önce indeks üzerinden sayfa kimlikleri seçilir, yalnızca o ürünlerin kart verileri alınır. Arama, kelime içi ve joker karakterleri düz metin olarak arama davranışını korur. Ana sayfada tek kategori ağacı paylaşılır ve en fazla 10 aktif slayt gösterilir.

Ürün, kategori ve sayfa slug değişiklikleri eski adresi güncel adrese 301 ile yönlendirir. Hedef pasif, silinmiş veya görünmeyen bir kategori altındaysa eski adres de 404 döner. Bu özellik kurulumdan sonraki değişikliklerin geçmişini tutar; geçmişte değişmiş adresler tahmin edilmez.

Katalog/referans tablolarında sütun tercihleri, sıralama ve filtreler oturumda korunur. Katalog kaynak filtresi, referans ana sayfa filtresi ve tarih sütunları eklendi. Mobil menü aktif sayfayı gösterir; katalog kartları açıklamayı üç satırla sınırlar. Yeni katalog kapağı, kaydetmeden önce SEO önizlemesinde gösterilir.

Medya dosyaları veritabanı işlemi başarıyla tamamlandıktan sonra silinir. Başka bir katalog, referans veya marka/SEO ayarında bağlı dosyalar korunur. Ürün, kategori, sayfa ve slayt medyası ile yönetilen PDF ve görsel yüklemeleri `storage/app/private/media-lifecycle` altında işlem günlüğü kullanır. `catalog:media-reconcile` başarısız veya kesilmiş işlemleri tekrar değerlendirir. `catalog:media-report` dosyaları değiştirmeden eksik ve kayıtsız medyayı raporlar. Yaşam döngüsü, sınırlamalar ve işletim komutları [medya belgesinde](docs/MEDIA_LIFECYCLE.md) açıklanır.

GitHub kalite akışı MySQL 8.4, PHP 8.5 ve PCOV ile test/kapsam raporu, değişen PHP dosyalarında Pint, Composer/npm güvenlik denetimi ve Vite derlemesi çalıştırır. Kapsam yüzdesi ancak GitHub çalışması tamamlanınca doğrulanabilir; yeni uygulama paketi eklenmedi.

Bekleyen ve çalışan veri işlemleri panelden onay verilerek iptal edilebilir. Çalışan aktarım mevcut güvenli işlem parçasını tamamladıktan sonra durur. Önceden kaydedilen veriler korunur. İptal edilen yedek sonraki kontrol noktasında durur ve başarılı yedek olarak yayımlanmaz.

MySQL/MariaDB hostinginde proc_open kapalıysa SQL yedeği PHP üzerinden oluşturulur. Tablo şemaları ve verileri, görünümler ve tetikleyiciler SQL dosyasına yazılır. Kullanıcının ilgili şema bilgilerini okuyabilmesi gerekir. proc_open açık ortamlarda mevcut mysqldump yöntemi kullanılır.

Yedekleme ekranında **Tam yedek**, **Proje dosyaları**, **Veritabanı** veya **Images klasöründeki tüm resimler** seçeneklerinden birini seçin. Tam yedek proje dosyalarını ve veritabanını birlikte alır. Images seçeneği storage/app/public/images altındaki görsel dosyalarını kapsar. Kod, vendor, yayın dosyaları ve .env arşivde public_html altında korunur. Yedek arşivleri, geçici yedek klasörleri ve storage/logs dışlanır. Arşiv veritabanı ve e-posta parolaları gibi gizli bilgiler içerdiğinden erişimi korumalı bir yerde saklanmalıdır.
