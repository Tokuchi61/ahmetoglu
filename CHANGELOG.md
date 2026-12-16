# Değişiklik Günlüğü

Bu dosya uygulamanın tamamlanmış değişikliklerini sürüm ve tarih bazında kaydeder. Uygulama sürümünün tek kaynağı `VERSION` dosyasıdır. Sürümler en yeniden eskiye sıralanır; tarihler `YYYY-MM-DD` biçiminde ve Europe/Istanbul saat dilimine göre yazılır. Yerel sürüm hazırlığı ile GitHub üzerinde yayımlama ayrı işlemlerdir. Yayımlanmış kayıtlar geriye dönük değiştirilmez.

## [Yayımlanmamış]

### Düzeltilenler

- UI/UX Pro Max, tüm destek dosyaları ve doğrulanmış kaynak commit'i korunarak ortak Agent keşif konumu `.agents/skills/ui-ux-pro-max` altına taşındı; komut yolları, Git kapsamı, beceri kilidi ve tasarım belgeleri güncellendi. Yeni oturumda otomatik keşif doğrulama adımları belgelendi.

### Eklenenler

- İçerik Yönetimi altına ana sayfa slaytları eklendi. Görsel, metin, iki bağlantı, sıralama, yayın durumu, çöp kutusu ve yedi ayrı izin desteklenir. Mevcut tanıtım ilk slayt olarak korunur.

- Katalogda ürün adı veya koduyla arama, sıralama, sayfa boyutu, Türkçe sayfalama ve filtreleri temizleme eklendi. Kategori ağacı masaüstünde solda, mobilde açılır bölümde gösterilir.
- Ürün detayına küçük resimler, büyütme, yakınlaştırma, ileri ve geri düğmeleri, dokunmatik kaydırma ve klavye desteği eklendi. Teknik özellikler galeri ve ürün bilgisinin altına taşındı.
- Teklif al düğmesi seçili ürünü iletişim formuna taşır. E-postaya yalnızca sunucuda doğrulanan ürünün bilgileri eklenir.

- İsteğe bağlı ProductCatalogSeeder ile üç kategori, her birine 15 ürün, ürün başına iki özellik ve aynı sırada iki temsili görsel eklendi. Kategori kapakları ve öne çıkan ürünler de oluşturulur. Tekrar çalıştırmada kayıtların çoğalmaması için Pest testi eklendi.

- Ürün Yönetimi altında hiyerarşik kategoriler ve ürünler için iki kaynak, 14 izin, filtreler, sütun tercihleri, işlem sahipleri ve çöp kutusu eklendi.
- Ürün formunda isteğe bağlı ve sıralanabilir özellikler ayrı product_attributes tablosuna bağlandı. Aynı ürüne birden fazla ad–değer satırı ve galeri görseli eklenebilir.
- Spatie Sluggable, Media Library ve Filament medya eklentisiyle benzersiz bağlantılar, kapaklar, sıralı galeri ve medya kimliği başına ayrı dizinler eklendi. Kurulum ve saklama adımları README içinde açıklandı.
- Ana sayfa ve alt bölüm kategori verilerine bağlandı. Katalog, kategori ve ürün detay sayfaları pasif veya silinmiş dalları gizler. Katalog için Pest kapsamı genişletildi.

- Dinamik sayfalara bağımsız “Menüde göster” ve “Footer’da göster” seçenekleri, tablo sütunları ve görünürlük filtreleri eklendi. Yalnızca yayında ve silinmemiş seçili sayfalar ilgili alanda görünür; iki seçenek de kapalı başlar. Mevcut içerik ve doğrudan sayfa adresleri korunur.
- Menü/footer seçimi, yayın ve çöp kutusu koşulları ile panelde kayıt işlemleri için yedi senaryo eklendi. Tam paket 229 test / 1349 doğrulama ile geçti; Pint ve üretim derlemesi başarılı. Görünürlük migration'ı yerelde uygulandı.
- Sayfalar grubuna ayrı oluşturma/düzenleme sayfaları, benzersiz slug, temizlenen yerel HTML editörü, pasif başlangıç, SEO alanları, filtre/sıralama/sütun tercihleri ve izin denetimli çöp kutusu içeren PageResource eklendi. Aktif ve silinmemiş içerikler `/sayfa/{slug}` adresinden yayımlanır ve ortak gezinmede görünür.
- Yedi bağımsız sayfa izni ve rol atamalarına dokunmayan PagePermissionsSeeder eklendi; toplam tanım 39 oldu. Yerel pages migration'ı ve yalnızca bu izin seeder'ı uygulandı.
- `/iletisim` sayfası mevcut ContactSettings verileri ve Türkçe formuyla eklendi. Mesajlar Laravel Mail'in SMTP taşıyıcısıyla ayarlardaki alıcıya doğrudan gönderilir; yapılandırılmış gönderici korunur, ziyaretçi Reply-To olur. Mesaj tablosu, yönetim modülü veya kuyruk eklenmedi.
- İletişim formuna sunucu doğrulaması, CSRF, dakikada üç deneme, gizli spam alanı, oturuma bağlı süre denetimi, güvenli hata özeti ve Türkçe bildirimler eklendi. Hatalı form girdileri veritabanı oturumuna yazılmaz. HTML kayıt ve gösterimde temizlenir; yeni paket kurulmadı.
- Yeni sayfa/iletişim davranışları ve tablo tercihleri için 32 senaryo eklendi. Tam paket 222 test / 1304 doğrulama ile geçti; Pint ve üretim derlemesi başarılı. Gerçek dış SMTP gönderimi yapılmadı; gönderici/alıcı/Reply-To test taşıyıcısıyla doğrulandı.
- Elektrik malzemeleri sektörüne yönelik Türkçe kurumsal ana sayfa; onaylı lacivert/mavi/sarı palet, yerel tipografi, özgün WebP ana görsel, temsili SVG ürünler, dokuz içerik bölümü ve yeniden kullanılabilir Blade bileşenleri eklendi. Ürün ve referans örnekleri açıkça işaretlendi; tamamlanmamış arka uç modülü veya bağımlılık eklenmedi.
- Ana sayfa mevcut beş Spatie Settings grubuna bağlandı: marka görselleri, kurumsal metinler, iletişim/saatler, güvenli harita, aktif sosyal bağlantılar ve SEO metaverileri. Mevcut bakım ve indeksleme davranışı korundu; mobil menü, klavye odağı ve azaltılmış hareket desteği eklendi.
- Ana sayfa içerik/ayar entegrasyonu ve güvenli çıktı için Pest senaryoları eklendi. Tam paket 190 test / 1106 doğrulama ile geçti; Pint ve üretim derlemesi başarılı. 1440 px masaüstü ile 390/320 px mobil görünüm, yatay taşma, menü/Escape/bağlantı davranışı ve çalışma saatleri tarayıcıda doğrulandı.
- Kullanıcı, rol ve izin listelerine yerel Filament sütun yöneticisi, göster/gizle ve sütun sıralama, oturumda kalıcı tercihler, ilgili filtreler ve filtre sıfırlama eklendi. Sayısal alanlar, ilişki sayıları ve tarihler sıralanabilir hale getirildi.
- Kullanıcı, rol ve izin modellerine SoftDeletes; mevcut kayıtları koruyan migration; çöp kutusu filtresi, ayrı geri yükleme/kalıcı silme izinleri ve Türkçe yerel eylemler eklendi. Yerel Permission modeli Spatie yapılandırmasına bağlandı.
- Sütun/filtre tercihlerinin kalıcılığı, sıralama, çöp kutusu, geri yükleme, kalıcı silme, guard kapsamı, bağlantıların korunması ve yetkilendirme önbelleği için 37 yeni Pest senaryosu eklendi. Tam paket 181 test / 1020 doğrulama ile geçti.
- Spatie Laravel Settings ve resmi Filament 5 eklentisiyle Genel Ayarlar, Kurumsal Kimlik, İletişim Ayarları, Sosyal Medya Ayarları ve SEO Ayarları sayfaları; beş tipli Settings sınıfı, settings migration'ları ve önbellek yapılandırması.
- Her ayar grubuna ayrı görüntüleme/güncelleme izinleri, Türkçe alanlar ve bildirimler, yedi günlük çalışma saatleri ve Media Library geçişine hazırlanmış güvenli görsel alanları.
- Herkese açık site için yönetim panelinden bağımsız bakım modu ve arama motoru indeksleme yanıt başlığı.
- Ayar izinleri, salt okunur erişim, sekme izolasyonu ve taslaklar, önbellek yenileme, görsel yüklemeleri, iframe temizleme, çalışma saatleri ve bakım/indeksleme davranışları için 97 Pest senaryosu. Tam test paketi 144 test / 690 doğrulama ile geçti.
- UI/UX Pro Max, Anthropic Frontend Design ve Vercel Web Design Guidelines becerileri, incelenen resmi kaynaklardan proje düzeyinde kuruldu; sabit kaynak kayıtları ve gerekli lisans dosyaları korundu.
- İlgili frontend dosyalarına otomatik bağlanan bağımsız `design.mdc` kuralı eklendi; Blade/Tailwind 4, erişilebilirlik, özgün kurumsal tasarım ve marka onayı sınırları tanımlandı.
- Türkçe tasarım sistemi, beceri kurulum/güncelleme ve paket/lisans belgeleri oluşturuldu. HyperUI birincil; Flowbite ve koşullu Preline isteğe bağlı bileşen referansları olarak kaydedildi.

### Değiştirilenler

- Ana sayfa dışındaki ziyaretçi sayfalarına ortak başlık ve içerik yolu paneli eklendi. Katalog filtreleri aynı panelde toplandı. Ürün kartları ve kategori bağlantıları yenilendi.
- Ürün galerisinin ana görseline yön düğmeleri eklendi. Büyük görsel, kapatma ve yakınlaştırma düğmeleri ve ortalanmış küçük görsellerle açılır pencerede gösterilir.

- Üst bilgi şeridi kaldırıldı. İletişim formu, iletişim kanalları, çalışma saatleri, sosyal hesaplar ve harita yeniden düzenlendi.

- Ürünler masaüstü ve mobil üst menüye ve alt bölümün hızlı bağlantılarına eklendi. Üst menüdeki ayrı iletişim bağlantısı kaldırıldı ve düğme “İletişim” olarak kısaltıldı.
- Sayfalar İçerik Yönetimi grubuna taşındı. Yetki Yönetimi grubunun adı Kullanıcı Yönetimi oldu. Site Ayarları en alttaki Yönetim grubuna taşındı.
- Otomatik testler yerel MySQL üzerinde ahmetoglu_app_02 veritabanına geçirildi. Test başlangıcında bağlantı ve seçili veritabanı doğrulanır.

- Ürün ve kategori görselleri, dönüşümleri ve farklı ekran boyutları için üretilen dosyalar artık `storage/app/public/images` altında saklanır ve `/storage/images` üzerinden sunulur. Eski test dosyaları ve medya kayıtları değiştirilmedi.

- Yeni ürünler aktif başlar. Ürün kodu isteğe bağlıdır ve boşsa gösterilmez. Addan düzenlenebilir kalıcı bağlantı önerilir. Kısa açıklama boşsa detay içeriğinden güncel düz metin özeti alınır.
- Ürün kapağı ve galerisi tek sıralanabilir alanda birleşti. İlk görsel kapak olur. Mevcut kapaklar dosya yolu değişmeden ilk sıraya alınır. Kategori görselleri korunur.

- Masaüstü ve mobil üst menüden sabit kurumsal tanıtım, ürün grupları ve referans bağlantıları kaldırıldı. Ana Sayfa, Ürünler ve menü için seçilen dinamik sayfalar doğrudan listelenir.
- Footer hızlı bağlantıları Ana Sayfa, Ürünler, İletişim ve footer için seçilmiş sayfalarla sınırlandı; sabit bölüm kısayolları kaldırıldı.
- Üst/alt site alanları ve ayar hazırlığı ana sayfa, iletişim ve dinamik sayfalarda ortaklaştırıldı. Canonical/OG adresleri geçerli sayfaya göre üretilir. SMTP zaman aşımı 15 saniye olarak sınırlandı.
- Rol oluşturma ve düzenleme, açılır pencerelerden ayrı yerel Filament sayfalarına taşındı. İzinler kategorili, duyarlı onay kutusu bölümlerinde kategori bazlı tümünü seç/temizle eylemleriyle düzenlendi; mevcut izin atama yetkisi, guard kapsamı ve korunan rol kuralları korundu.
- Gelecekteki Filament Resource'ları için tablo, filtre, tercih kalıcılığı ve izin denetimli SoftDeletes standartları mevcut Cursor proje kuralına eklendi. Rol/izin seeder'ı 32 izin tanımıyla, çöp kutusundaki yerleşik tanımları aynı kimlikle geri yükleyerek tekrar çalışabilir.
- Kullanıcının kalıcı talimatıyla, doğrulanmış proje değişikliklerinin görev sonunda commit edilip GitHub'a otomatik gönderilmesi iş akışına eklendi. Gönderim hedefi açık kullanıcı onayıyla `Tokuchi61/ahmetoglu` deposunun `main` dalı olarak sabitlendi; bu hedef için tekrar onay istenmez; etiket ve sürüm yayımlama için ayrı onay şartı korunur.
- Beş ayrı ayar sayfası, yerel Filament 5 Tabs kullanan tek “Site Ayarları” sayfasında birleştirildi. Bölümler, duyarlı sütunlar, simgeler, açıklamalar, görsel önizlemeleri ve kompakt haftalık saat satırları eklendi; aktif gruba özel kaydetme eylemi ve sekmeler arası taslak koruması uygulandı.
- Grup görüntüleme/güncelleme izinleri birleşik sayfada korundu; izinsiz sekmeler ve verileri yüklenmez. Grup bazında sunucu doğrulaması, kayıt izolasyonu, taslak görseller ve yetki kaldırma senaryoları yeni testlerle kapsandı. Settings sınıfları, migration'lar, kayıtlı değerler ve bağımlılıklar değiştirilmedi.
- Rol/izin seeder'ı on yeni ayar iznini tekrar çalıştırılabilir biçimde oluşturacak şekilde genişletildi; varsayılan Admin ve Viewer rollerine ek yetki verilmedi. Kurulum, kullanım ve dağıtım adımları README içinde belgelendi.
- Git dışlama kuralları yalnızca yeni tasarım kuralını ve istenen becerileri sürüm kontrolüne alacak şekilde güncellendi; beceri kilit dosyası eklendi.
- Proje kuralları ve README, tasarım iş akışına yönlendirecek şekilde güncellendi. Laravel Boost becerileri, yönergeleri, MCP yapılandırması ve uygulama bağımlılıkları korundu.

### Güvenlik

- PKSA-255c-td5d-vgjc için nette/php-generator 4.2.5 sürümüne yükseltildi. Katalog yüklemelerine dosya biçimi, boyut ve piksel sınırları eklendi.

- Geri yükleme ve kalıcı silme işlemleri ayrı policy/izinlerle sınırlandırıldı; varsayılan Admin/Viewer yetkileri genişletilmedi. Son aktif Süper Yönetici ve sistem rolü korumaları kalıcı silmede de uygulanır. Silinen kullanıcıların panel erişimi engellenir; silinen rol ve izinler erişim vermez.
- Ayar kayıtlarında sunucu tarafında izin denetimi, salt okunur erişim, Google Maps iframe izin listesi ve temizleme, sosyal URL/doğrulama kodu kontrolleri ve görsel dosya yolu manipülasyonuna karşı koruma eklendi. İndeksleme ve sosyal platformlar güvenli başlangıç için kapalıdır.

### Kaldırılanlar

- Özellik şablonları ve hazır özellik tanımları panelden kaldırıldı. Yeni migration bu iki tablonun içeriğini ve ilgili 14 izni kaldırır. Ürünlere kaydedilmiş özellikler ve görseller korunur. Geri alma yalnızca boş tabloları yeniden oluşturur.

- Eski beş Filament ayar sayfası, kullanılmayan ortak sayfa tabanı ve eski sayfa rotaları kaldırıldı. Yeni tek giriş `/admin/settings` yoludur.

## [0.1.0] - 2026-12-16

### Eklenenler

- Laravel 13, Filament 5 ve Spatie Laravel Permission 8 tabanlı yönetim paneli altyapısı.
- Kullanıcı, rol ve izinler için ayrı Filament kaynakları; kullanıcıya rol ve role izin atama işlemleri.
- Kaynak bazında listeleme, görüntüleme, oluşturma, güncelleme ve silme izinleri ile Laravel Gate ve Policy kontrolleri.
- `Super Admin`, `Admin` ve `Viewer` varsayılan rolleri ve tekrar çalıştırılabilen rol/izin seeder'ı.
- Kullanıcı modeline rol desteği ve yönetim paneli erişim denetimi.
- Rol yönetimi, izinler, erişim kontrolü, yetki yükseltme engelleri ve Süper Yönetici korumaları için Pest testleri.
- Tek sürüm kaynağı olan `VERSION`, semantik sürümleme düzeni ve açıklamalı Git etiketi iş akışı.
- Git için `main` ana dalı ve `https://github.com/Tokuchi61/ahmetoglu.git` adresindeki `origin` yapılandırması.
- Her görevde uygulanacak dört bağımsız Cursor kuralı: proje, geliştirme iş akışı, Git ve sürüm yönetimi.
- Kurulum, ilk yönetici hesabı, testler, yetki modeli ve onaylı yayımlama adımlarını açıklayan Türkçe proje belgesi.

### Değiştirilenler

- Başlangıç README içeriği projeye özgü Türkçe kullanım ve geliştirme belgesiyle değiştirildi.
- Laravel Boost yönergeleri korunarak `AGENTS.md` üzerinden bağımsız proje kurallarına yönlendirme eklendi.
- Değişiklik günlüğünün Git arşivlerinde yer alması sağlandı.

### İyileştirilenler

- Yönetim panelinin gezinme, form ve tablo etiketleri, doğrulama mesajları ve bildirimleri Türkçeleştirildi.
- Rol izinleri değiştirildiğinde yetkilendirme önbelleğinin yenilenmesi ve kaynakların `web` guard kapsamıyla sınırlandırılması sağlandı.

- İlk sürüm öncesinde kod biçimi ve gereksiz satır sonu boşlukları denetlendi.

### Güvenlik

- Yetkisiz panel erişimleri ve kaynak işlemleri sunucu tarafında sınırlandırıldı; rol ve izin atamaları yalnızca Süper Yöneticiye açıldı.
- `Super Admin` rolünün silinmesi, adının veya guard değerinin değiştirilmesi engellendi.
- Son Süper Yönetici hesabının silinmesi ve rolünün kaldırılması işlem ve kilit kontrolleriyle engellendi.
- Otomatik testler yalnızca ayrılmış SQLite bellek veritabanında çalışacak şekilde sınırlandırıldı; güvensiz bağlantılarda başlangıç engeli eklendi.
- `.gitignore`; ortam dosyaları, anahtarlar, veritabanları, dökümler, günlükler, yüklenen dosyalar ve yerel araç ayarlarını dışlayacak şekilde güçlendirildi. Composer ve NPM kilit dosyaları ile dört özel Cursor kuralı sürüm kontrolüne dahil edildi.
- GitHub'a gönderim ve sürüm yayımlama için açık kullanıcı onayı şartı belirlendi; force-push ve yayımlanmış geçmişin yeniden yazılması yasaklandı.
