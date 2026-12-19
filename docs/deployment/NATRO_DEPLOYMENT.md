# Natro yayın hazırlığı

Yayın yapılmadı. Panelde kullanılabilir PHP sürümü, XMLWriter, PDO MySQL, mbstring, fileinfo, görsel sürücüsü ve sembolik bağlantı desteğini hosting hesabında doğrulayın. Web kökü yalnızca public dizini olmalı. storage ve bootstrap/cache uygulama kullanıcısına yazılabilir olmalı. Ürün dosyaları storage/app/public/images/product altında kalır.

## Yayın komutları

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

Bağlantı zaten varsa yeniden oluşturmayın. Filament bileşenleri değişirse önce filament:optimize-clear çalıştırın. Geri dönüşte önceki sürümü ve onun derlenmiş varlıklarını etkinleştirin, sürüme ait önbellekleri yeniden üretin. Güncel sürüm katalog SEO alanları, dosya temizliği bekleyenleri ve slug geçmişi için yeni migration içerir; kodu açmadan önce tüm geçişleri tamamlayın. Veritabanını otomatik geri sarmayın.

## Katalog sayacı ve arama

Yeni kodu etkinleştirmeden önce migration çalıştırılmalıdır. MySQL 8.4 üzerinde products_search_cover indeksi ürün durumu, silinme tarihi, katalog sırası, ürün adı ve kodunu içerir. İndeks kurulumu için boş disk alanı ve yazma yoğunluğunu kontrol edin. Dizin ve tetikleyiciler her yazma işlemine ek maliyet getirir. Yoğun içe aktarımları kısa işlemlere bölün.

Katalog toplamları aynı MySQL veritabanında tutulur. Genel toplam için tek satır, arama toplamları için 64 satır ve 17 sürüm satırı vardır. Bir arama aynı yuvaya denk gelen diğer aramanın yerini alabilir. Anahtarın tamamı ve görünür kategori kimlikleri kontrol edilir. Arama metni saklanmaz. Kategoriye özel sayfalarda doğrudan sayım yapılır.

Tetikleyici oluşturma yetkisi yoksa sayaç tablosu boş kalır, uygulama doğrudan sayım yapar. Kurulumda ve geri yüklemede altı tetikleyici ile 82 satırı birlikte doğrulayın. Eksik tetikleyicilerle eski sayaçları taşımayın. Veritabanı yedeğine tetikleyicileri ekleyin. TRUNCATE, elle veri aktarımı veya tetikleyicisiz geri yükleme sonrasında trafik açılmadan önce aşağıdaki komutla mevcut toplamları geçersiz kılın. Normal panel işlemlerinde buna gerek yoktur.

~~~sql
UPDATE catalog_totals SET revision = revision + 1 WHERE id = 0;
~~~

Geri dönüşte önce önceki uygulama sürümünü etkinleştirin. Ardından bu geçişin down işlemi tetikleyicileri, sayaç tablosunu ve arama indeksini kaldırır.

## PHP-FPM kapasitesi

Yönetilen sunucularda havuz ayarları sağlayıcının denetimindedir. [Örnek PHP 8.5 havuzu](ahmetoglu-fpm.conf) ayrı bir Linux uygulama kullanıcısı ve Unix soketi içindir. Nginx için aynı soketi seçin, kullanıcı ve grup adlarını uyarlayın. clear_env etkin olduğu için gerekli ortam değerlerini Laravel yapılandırmasında veya güvenli havuz ayarlarında sağlayın. Havuz değişikliğini önce ayrı bir test ortamında php-fpm8.5 -t ile doğrulayın.

Örnek havuz dört süreçle başlar, iki ile dört arasında boş süreç tutar, en fazla sekiz sürece çıkar ve her süreci 500 istekten sonra yeniler. PHP bellek sınırı istek başına 256 MiB olarak ayarlanmıştır. Bu değer işletim sisteminin fiziksel bellek sınırı değildir. Özellikle yüksek çözünürlüklü görsel dönüşümleri için ayrıca ölçüm yapın.

- İşletim sistemi, MySQL, web sunucusu, OPcache ve güvenlik payını toplam bellekten çıkarın. Kalan bütçeyi yoğun yükte ölçülen süreç başına özel bellek tüketiminin p95 değerine bölüp aşağı yuvarlayın.
- Elde edilen sınırı CPU ve kullanılabilir MySQL bağlantı kapasitesiyle karşılaştırın. En düşük güvenli sınırı kullanın. Dört ve sekiz süreçle aynı yükü karşılaştırın. Yük altında bekleme, bellek baskısı ve 5xx yanıtlarını izleyin.
- Windows ölçümleri PHP-CGI ile yapıldı. PHP-FPM havuz dosyası canlı sunucuya kurulmadı. Windows çalışma kümesi ve özel bellek ölçümlerini Linux kapasite sınırı olarak kullanmayın.

0.9.0 geçişi ürün değişikliklerini bağlantı kimliğine göre 16 sayaç satırına dağıtır. Satır 0 el ile geçersiz kılma için kullanılır. Geçiş sırasında katalog yazmalarını duraklatın ve uygulamayı geçiş tamamlandıktan sonra etkinleştirin. İzole Nginx aracı en az bağlantı ilkesini ve Laravel yapılandırma ve rota önbelleğini kullanır. Önceki sunucu profili için -Baseline seçeneği bulunur.

## Uygulama düzeltmelerinin kurulumu

Yeni geçişler yalnızca tablo/alan ekler; mevcut ürünleri, görselleri veya test kayıtlarını dönüştürmez. content_file_cleanups başarısız dosya silmelerini saklar; content:cleanup-files kullanılan dosyaları koruyarak yeniden dener. Komut saatlik zamanlayıcıya bağlıdır. Mevcut dosyalar için toplu temizlik çalıştırılmaz.

Site haritası parçaları ve teknik SEO sonuçları varsayılan Laravel önbellek sürücüsünde beş dakika saklanır. İçerik ve panel ayar değişiklikleri önbelleği geçersiz kılar. Ham SQL veya dış aktarım sonrasında php artisan seo:refresh-cache --no-interaction kullanılabilir. Büyük teknik denetim admin isteğinde çalışmaz; database bağlantısının seo kuyruğuna gönderilir. İşleyici: php artisan queue:work database --queue=seo --timeout=60 --tries=3. Zamanlayıcı da beş dakikada bir önbelleği hazırlayabilir. Redis gerekmez. Kanonik alan adı yayın ayarlarıyla uyumlu olmalıdır.

Güvenlik başlıkları admin, ziyaretçi ve hata yanıtlarını kapsar. CSP, temel adresi, form hedefini, nesne kaynağını ve çerçevelemeyi aynı kaynakla sınırlar; script-src için nonce tabanlı bir politika bu değişikliğin parçası değildir. Native PDF araçlarının işlemleri uygulama istek sınırıyla sayılamaz.

Yedekten dönüş, canlı izleme, gerçek hosting provası ve MFA bu çalışma kapsamında yapılmadı; kullanıcı kararıyla ertelendi.
