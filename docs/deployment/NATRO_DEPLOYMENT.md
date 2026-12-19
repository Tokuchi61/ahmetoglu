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

Bağlantı zaten varsa yeniden oluşturmayın. Filament bileşenleri değişirse önce filament:optimize-clear çalıştırın. Geri dönüşte önceki sürümü ve onun derlenmiş varlıklarını etkinleştirin, sürüme ait önbellekleri yeniden üretin. Bu çalışma yeni migration içermez. Veritabanını otomatik geri sarmayın.
