# Natro yayın hazırlığı

Yayın yapılmadı. Panelde kullanılabilir PHP sürümü, XMLWriter, PDO MySQL, mbstring, fileinfo, görsel sürücüsü ve sembolik bağlantı desteğini hosting hesabında doğrulayın. Web kökü yalnızca public dizini olmalı. storage ve bootstrap/cache uygulama kullanıcısına yazılabilir olmalı. Ürün dosyaları storage/app/public/images/product altında kalır.

Medya etkinleştirilirken GD’nin JPEG, PNG ve WebP desteğini hem web hem CLI PHP’de doğrulayın. Özel `storage/app/private/media-lifecycle` dizinini dağıtımlar arasında koruyun ve web/CLI kullanıcılarının yazma izinlerini denetleyin. Laravel zamanlayıcısı medya uzlaştırmasını beş dakikada bir çalıştırır. Ayrıntılar [medya yaşam döngüsü belgesindedir](../MEDIA_LIFECYCLE.md).

## Sınırsız Pro hesabında yayın provası

Natro’nun yayımladığı paylaşımlı hosting sözleşmesinin 4.4.8 maddesi cron girişleri için en az 15 dakika aralık belirtir. 4.4.5 maddesi bağımsız, gözetimsiz süreçleri kısıtlar. Aşağıdaki bir dakikalık uygulama profilini ancak Natro seçilen hesapta hem bu aralığa hem de kuyruk alt süreçlerine izin verdiğini doğrularsa kullanın. Aksi durumda sağlayıcının desteklediği ayrı bir süreç yöneticisi veya işleyici çalıştırabilen hosting planı gerekir. [Natro paylaşımlı hosting sözleşmesi](https://www.natro.com/sozlesmeler/tum-sozlesmeler?command=pdf&id=82#page=8)

Prova için yalnızca geçici katalog verisi bulunan bir kurulum kullanın.

1. Panelde web PHP sürümünü kontrol edin. SSH veya cron ortamında kullanılacak PHP çalıştırılabilir dosyasını `php -v`, `php --ini` ve `php -m` ile doğrulayın. Aynı CLI ile `composer check-platform-reqs --no-dev` çalıştırın. ZIP, PDO MySQL, XML ailesi, mbstring, fileinfo, görsel sürücüsü ve GD biçim desteğini kontrol edin. Sürekli işleyici kullanılacaksa CLI PCNTL desteğini de kontrol edin.
2. CLI üzerinden `proc_open` ile zararsız bir alt süreç başlatıp sıfır çıkış kodu aldığınızı görün. `mysqldump --version` veya `mariadb-dump --version` ile istemci yolunu doğrulayın ve uygulama hesabının prova veritabanında SQL dökümü üretebildiğini kontrol edin. Sağlayıcıdan cron ve arka plan süreçlerinin gerçek süre, CPU ve bellek sınırlarını öğrenin.
3. Web ve CLI kullanıcısının `storage` ve `bootstrap/cache` alanına yazabildiğini, `storage/app/private/backup` dizininin web üzerinden doğrudan açılamadığını ve iki sürecin aynı dosyaları gördüğünü doğrulayın. Panelde disk ve inode kullanımını kaydedin. SQL dökümü, geçici ZIP ve tamamlanan ZIP için eşzamanlı boş alan bulunmalıdır.
4. Bir ürün görseli ve teknik belge içeren prova verisiyle yönetim panelinde **Yedekler ve veri dosyaları → Yedekleme** bölümünden SQL, görseller ve belgeler seçiliyken elle yedek isteği açın. İşleyicinin kuyruğu aldığını ve geçmiş kaydının başarılı duruma geçtiğini izleyin. Süre, dosya boyutu ve işlem günlüğünü kaydedin.
5. ZIP’i yetkili yönetim panelinden indirin. İndirilen dosya üzerinde `php artisan catalog:verify-backup /tam/yol/yedek.zip --no-interaction` çalıştırın. Sıfır çıkış kodunu ve yedek UUID’sini kaydedin. Arşivde SQL, görseller, belgeler ve envanter bulunduğunu kontrol edin. Komut, envanterdeki dosya özetlerini doğrular. İndirme aktarımını ayrıca karşılaştırmak için kaynak ve indirilen ZIP’in SHA-256 değerini Linux’ta `sha256sum`, Windows’ta `Get-FileHash -Algorithm SHA256` ile ölçün.

Gönderim provasında yapılandırılmış SMTP üzerinden bir iletişim formu mesajını onaylı test posta kutusuna gönderin. Gelen veya spam kutusunda teslimi, göndereni ve yanıt adresini doğrulayın. SMTP bağlantı hatasında panel veya sunucu günlüğünü ve kullanıcıya gösterilen hata yanıtını kontrol edin.

Hesaba özgü CLI, uzantı, cron, izin, kota ve panelden indirme kontrolleri gerçek Natro hesabında tamamlanmalıdır.

## Yayın komutları

İlk kurulumda `config/environment.example` şablonundan `.env` oluşturun. MySQL hesabını, gerçek HTTPS adresini, `APP_ENV=production` ve `APP_DEBUG=false` ayarlarını girin. `php artisan app:ensure-key --no-interaction` yalnızca boş anahtarı üretir. Sonraki dağıtımlarda mevcut anahtarı taşıyın. Web ve CLI PHP sürümü 8.5 olmalıdır. Hostingde Node yoksa `public/build` çıktısını derleme ortamından dağıtın.

Yedek ve geri dönüş kopyası doğrulandıktan sonra ayrı sürüm dizininde çalıştırılacak komutlar aşağıdadır. Node derlemesi yerelde yapılabilir.

~~~sh
composer install --no-dev --optimize-autoloader --no-interaction
composer check-platform-reqs
npm ci
npm run build
php artisan migrate --force --no-interaction
php artisan storage:link --no-interaction
php artisan config:cache
php artisan route:cache
php artisan event:cache
php artisan view:cache
php artisan filament:optimize
~~~

Bağlantı zaten varsa yeniden oluşturmayın. Filament bileşenleri değişirse önce filament:optimize-clear çalıştırın. Geri dönüşte önceki sürümü ve onun derlenmiş varlıklarını etkinleştirin, sürüme ait önbellekleri yeniden üretin. Güncel sürüm tek kategori ve JSON özellik yapısına geçiş içerir; kodu açmadan önce tüm geçişleri tamamlayın. Veritabanını otomatik geri sarmayın.

## Ürün, medya ve SEO kuyrukları

**Cron bulunan paylaşımlı hosting.** PHP CLI `proc_open` çağrısına ve arka plan süreçlerine izin veriyorsa `QUEUE_HOSTED_WORKERS=true` ayarlayın. Cron panelinde her dakika `artisan schedule:run --no-interaction` komutunu PHP 8.5 CLI ile çalıştırın. Her kuyruk ayrı süreçte başlar. Aynı kuyruğun ikinci cron işleyicisi kilitle engellenir. İşleyici boş kuyrukta durur veya yaklaşık 25 saniye sonra yeni iş almayı bırakır. Dış süreç sınırı ürün ve medya için 135 saniye, SEO için 75 saniyedir. Bu sınır PCNTL gerektirmez. Zorla sonlanan bir iş, veritabanı rezervasyonu dolduktan sonra yeniden alınabilir.

**Süreç yöneticisi bulunan hosting.** `QUEUE_HOSTED_WORKERS=false` kullanın. PHP CLI’da PCNTL etkinleşince şu üç komutu süreç yöneticisine ekleyin:

~~~sh
php artisan queue:work product-transfers --queue=product-transfers --timeout=120 --memory=224 --tries=3 --no-interaction
php artisan queue:work product-media --queue=product-media --timeout=120 --memory=224 --tries=3 --no-interaction
php artisan queue:work database --queue=seo --timeout=60 --memory=224 --tries=3 --no-interaction
~~~

Elle başlatılan yedekler için aşağıdaki komutlardan birini kullanın. İlk komut sürekli bir işleyici açar. İkinci komut, panelde verilen istekleri elle başlatılan sınırlı bir CLI oturumunda işler.

~~~sh
php artisan queue:work manual-backups --queue=manual-backups --timeout=900 --no-interaction
php artisan queue:hosted manual-backups --no-interaction
~~~

Yedek isteği zamanlayıcıdan oluşturulmaz. Web ve CLI süreçleri aynı özel dosya alanını görmelidir. Yedek işleyicisini, medya ve özel depolamaya erişen sunucuda çalıştırın. Birden fazla işleyici aynı dizini kullanıyorsa dosya sistemi süreçler arası kilitlemeyi desteklemelidir. SQL dökümü için PHP CLI `proc_open`, ZIP uzantısı ve MySQL/MariaDB istemcisi gerekir. Yedek işinin PHP sınırı 900, dış süreç sınırı 915 ve kuyruk rezervasyonu 960 saniyedir. Medya çok büyükse mevcut kapsam seçimleriyle işi bölün. Natro hesabında bu sürelerin ve disk kotasının desteklendiğini ölçün.

Ürün ve medyanın rezervasyon süresi 180 saniyedir. SEO rezervasyonu cron profilinde 75 saniyeden uzun olmalıdır. Kuyruk PHP bellek sınırını iş yüküne göre belirleyin. Yerel 5.000 ürünlük XLSX ölçümünde dışa aktarma yaklaşık 218 MiB tepe belleğe ulaştı. Sürekli işleyicileri dağıtımdan sonra `php artisan queue:restart --no-interaction` ile yeniden başlatın. Cron profilinde yeni tur güncel sürüm dizininden açılmalıdır.

Tek sunucuda `QUEUE_CATALOG_LOCK_STORE=file` kullanın. Birden fazla web veya kuyruk sunucusunda `QUEUE_CATALOG_LOCK_STORE=database` kullanarak aynı `cache_locks` tablosunu ve önbellek önekini paylaşın. Medya ve özel aktarım dizinleri de ortak olmalıdır. Cron ve sürekli işleyici profillerinden birini seçin. `php artisan schedule:list --no-interaction` ile cron kayıtlarını doğrulayın.

## Katalog sayımı ve arama

Ürün tek kategoriye products.category_id ile bağlıdır; products.specifications teknik özelliklerin JSON listesidir. Yeni kurulumlar category_product, product_attributes, related_products, catalog_totals ve content_file_cleanups tablolarını oluşturmaz. SQL trigger kullanılmaz; CREATE TRIGGER yetkisi, Redis veya yeni paket gerekmez. Mevcut eski kurulumda geçiş, eski altı catalog_parallel_* trigger'ını bir kez kaldırır; bu işlem eski trigger'ları silme yetkisine sahip veritabanı hesabıyla yapılmalıdır.

Genel toplam varsayılan Laravel önbelleğinde 60 saniye saklanır. Arama toplamları görünür kategori kapsamıyla birlikte 32 sabit yuvada en fazla 30 saniye saklanır. Ürün ve kategori model değişiklikleri başarılı işlem sonrasında toplamları geçersiz kılar. Ham SQL veya dışarıdan geri yükleme sonrasında trafik açılmadan önce `php artisan cache:clear --no-interaction` çalıştırın. Aramasız kategoriye özel toplamlar doğrudan sayılır. Önbellek erişimi başarısız olursa katalog sorgudan çalışmaya devam eder.

Geçiş öncesinde SQL ve dosya yedeğini doğrulayın ve katalog yazmalarını/kuyrukları duraklatın. Mevcut tek kategori bağlantıları ve sıralı özellikler korunarak taşınır. Çok kategorili ürün varsa geçiş durur; önce her ürün için tek kategori belirleyin. Kaldırılan manuel ilgili ürün bağlantıları geri üretilmez. Geri dönüşte eski uygulama koduyla birlikte geçiş öncesi tam yedeği geri yükleyin; migrate:rollback bu verileri kurtarmaz. catalog:reset-demo yalnızca yerel/test ortamı içindir, üretimde çalıştırılmaz.

## PHP-FPM kapasitesi

Yönetilen sunucularda havuz ayarları sağlayıcının denetimindedir. [Örnek PHP 8.5 havuzu](ahmetoglu-fpm.conf) ayrı bir Linux uygulama kullanıcısı ve Unix soketi içindir. Nginx için aynı soketi seçin, kullanıcı ve grup adlarını uyarlayın. clear_env etkin olduğu için gerekli ortam değerlerini Laravel yapılandırmasında veya güvenli havuz ayarlarında sağlayın. Havuz değişikliğini önce ayrı bir test ortamında php-fpm8.5 -t ile doğrulayın.

Örnek havuz dört süreçle başlar, iki ile dört arasında boş süreç tutar, en fazla sekiz sürece çıkar ve her süreci 500 istekten sonra yeniler. PHP bellek sınırı istek başına 256 MiB olarak ayarlanmıştır. Bu değer işletim sisteminin fiziksel bellek sınırı değildir. Özellikle yüksek çözünürlüklü görsel dönüşümleri için ayrıca ölçüm yapın.

- İşletim sistemi, MySQL, web sunucusu, OPcache ve güvenlik payını toplam bellekten çıkarın. Kalan bütçeyi yoğun yükte ölçülen süreç başına özel bellek tüketiminin p95 değerine bölüp aşağı yuvarlayın.
- Elde edilen sınırı CPU ve kullanılabilir MySQL bağlantı kapasitesiyle karşılaştırın. En düşük güvenli sınırı kullanın. Dört ve sekiz süreçle aynı yükü karşılaştırın. Yük altında bekleme, bellek baskısı ve 5xx yanıtlarını izleyin.
- Windows ölçümleri PHP-CGI ile yapıldı. PHP-FPM havuz dosyası canlı sunucuya kurulmadı. Windows çalışma kümesi ve özel bellek ölçümlerini Linux kapasite sınırı olarak kullanmayın.

## Uygulama düzeltmelerinin kurulumu

Eski içerik dosyaları yalnızca kayıt işlemi başarıyla tamamlanınca ve başka kayıt/ayar tarafından kullanılmıyorsa silinir. Silme hataları loglanır; otomatik kalıcı tekrar deneme ve saatlik temizlik komutu kaldırılmıştır. Slug geçmişi ve görünürlük kontrollü 301 yönlendirmeleri korunmuştur.

Site haritası parçaları ve teknik SEO sonuçları varsayılan Laravel önbellek sürücüsünde beş dakika saklanır. İçerik ve panel ayar değişiklikleri önbelleği geçersiz kılar. Ham SQL veya dış aktarım sonrasında php artisan seo:refresh-cache --no-interaction kullanılabilir. Büyük teknik denetim admin isteğinde çalışmaz; database bağlantısının seo kuyruğuna gönderilir. İşleyici: php artisan queue:work database --queue=seo --timeout=60 --tries=3. Zamanlayıcı da beş dakikada bir önbelleği hazırlayabilir. Redis gerekmez. Kanonik alan adı yayın ayarlarıyla uyumlu olmalıdır.

Güvenlik başlıkları admin, ziyaretçi ve hata yanıtlarını kapsar. CSP, temel adresi, form hedefini, nesne kaynağını ve çerçevelemeyi aynı kaynakla sınırlar; script-src için nonce tabanlı bir politika bu değişikliğin parçası değildir. Native PDF araçlarının işlemleri uygulama istek sınırıyla sayılamaz.

Yedekten dönüş, canlı izleme, gerçek hosting provası ve MFA bu çalışma kapsamında yapılmadı; kullanıcı kararıyla ertelendi.
