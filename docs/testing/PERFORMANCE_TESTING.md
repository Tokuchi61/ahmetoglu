# Performans testini tekrarlama

1. Pest için yalnızca ayrılmış yerel ahmetoglu_app_02 kullanılmalı. Testler tabloları yeniden oluşturur. Katalog ölçümü için ayrı terminal sürecinde `RUN_CATALOG_CAPACITY_TESTS=1`, `CATALOG_SAMPLES=100`, `CATALOG_EXPLAIN=1` ve `TECHNICAL_SEO_BENCHMARK=1` ayarlayıp `php vendor/bin/pest tests/Feature/CatalogBenchmarkTest.php --compact` çalıştırın.
2. HTTP testi için yalnızca boş, yerel ahmetoglu_app_benchmark veritabanını kullanın. Proje kökünde ayrı bir PowerShell 7 sürecinde APP_ENV=benchmark, DB_CONNECTION=mysql, DB_HOST=127.0.0.1, DB_PORT=3306, DB_DATABASE=ahmetoglu_app_benchmark, MAIL_MAILER=array ve CACHE_STORE=array ayarlayın. DB_URL veya önbellekteki bağlantı ayarlarının hedefi değiştirmediğini doğrulayın. Geliştirme veritabanına ölçüm verisi eklemeyin.
3. Yalnızca bu ortamda php artisan migrate --no-interaction ve BENCH_SIZE=large ile php artisan db:seed --class=PerformanceSeeder --no-interaction çalıştırın. Dolu tablolar reddedilir. small, medium ve large sırasıyla 1.000, 5.000 ve 10.000 ürün oluşturur. Büyük profil 500 kategori, 100.000 özellik, 30.000 dosyasız medya kaydı, 500 sayfa ve 100 sentetik kullanıcı içerir.
4. Yeni bir süreçte pwsh -NoProfile -File tests/Performance/Run-Local.ps1 -ProfileName stress çalıştırın. Laragon yolu farklıysa -NginxDirectory verin. 18761–18765 yerel portları boş olmalı. Betik yalnızca geçici ölçüm sunucusuna GET gönderir. Sütunlar istemci, istek, hata, ortalama, p50, p95, p99, başlık medyanı ve istek/sn şeklindedir. Üç hata veya 3 saniyeyi aşan aşama p95 değeri durdurma sebebidir.
5. smoke, normal, spike, soak ve breakpoint kısa yerel profillerdir. k6 sürelerini taklit etmez. Performans veritabanı yeniden kullanım için korunur. Üretime taşımayın.

## Ek katalog ölçümleri

- Normal Pest koşusunda büyük katalog oluşturma ve aktarım senaryoları atlanır. Bu senaryoları çalıştırmak için `RUN_CATALOG_CAPACITY_TESTS=1` ile `php vendor/bin/pest --group=catalog-capacity --no-tia` kullanın. 10.000 gerçek boyutlu görsel senaryosu ayrı olarak `RUN_REAL_IMAGE_BENCHMARK=1` ile `php vendor/bin/pest --group=catalog-real-images --no-tia` komutuyla açılır.
- D02 için `php vendor/bin/pest --no-tia --compact tests/Feature/MediaLifecycleBenchmarkTest.php tests/Feature/MediaLifecycleTest.php` komutunu Docker/Linux üzerinde çalıştırın. Testler `ahmetoglu_app_02` ve sahte medya diskleriyle sınırlıdır. Ayrı 256 MiB PHP süreçleri gerçek boyutlu JPEG, PNG ve WebP yükler. Ölçüm yerel dosya doğrulamasından başlayıp kayıt, dönüşüm ve commit’e kadar sürer. CPU süresi, PHP tepe belleği, Linux süreç tepe belleği, dönüşüm süreleri, eşzamanlı yükleme, ürün listeleme ve 200 medyanın temizliği kaydedilir. Ölçüm çıktısı `storage/framework/testing/media-lifecycle-benchmark.json` dosyasıdır.

- Standart 5.000 ürün için CATALOG_SAMPLES=100, CATALOG_EXPLAIN=1 kullanın. Ayrı PowerShell sürecinde CATALOG_LARGE=1 ve CATALOG_SAMPLES=10 ile aynı Pest senaryosunu 50.000 üründe çalıştırın. Bu büyük profilde yalnızca katalog ölçülür.
- HTTP ve Chrome için önce yerel ölçüm veritabanına indeks migration dosyasını uygulayın. Başlangıç ölçümünü eski sürüm ve eski şema üzerinde, sonuç ölçümünü yeni sürüm ve yeni şema üzerinde alın. Aynı anda yalnızca bir ölçüm çalıştırın.
- pwsh -NoProfile -File tests/Performance/Run-Local.ps1 -ProfileName capacity komutu 4, 20, 50, 100 ve tekrar 4 istemciyle çalışır. 50 ve 100 aşamalarında 360’ar, diğerlerinde 54’er istek gönderilir. Bu profil için p95 kesme sınırı 8 saniye, istek zaman aşımı 12 saniyedir. Diğer profillerin sınırları korunur.
- pwsh -NoProfile -File tests/Performance/Run-Local.ps1 -ProfileName browser komutu Windows üzerinde standart Program Files dizinindeki Chrome'u geçici profille çalıştırır. Ölçüm doğrudan yerel sunucuda yapılır. Dış ağ ve CPU kısıtlaması simüle edilmez. İlk görsel, yatay taşma, HTTP kaynak hataları ve tarayıcı zamanlamaları kontrol edilir.
- Deneme ortamı Vite üretim dosyalarını ve örnek görseli yerel diskte sunar. Önce npm run build çalıştırın. Bu ayarlar yalnızca ölçüm sunucusu içindir.

## Kapasite senaryoları ayrıldıktan sonraki normal Pest ölçümü

PHP 8.5.14 ve MySQL 8.4 ile izole Docker ortamında tek Pest süreci kullanıldı. `--no-tia --profile --compact` ile 468 test ve 6.354 doğrulama geçti. Beş kapasite senaryosu atlandı. Toplam süre 590,37 saniyeydi. Önceki tek başına D03 koşusu 628,58 saniye sürmüştü. Aynı anda görsel yük testi çalıştırılan D10 koşusu 1.684,50 saniyeydi. Koşuların kapsamı ve eşzamanlı yükü farklıdır.

Konteyner CPU sayaçlarının koşu süresindeki farkı PHP için 134,71 CPU-saniyesi, MySQL için 97,71 CPU-saniyesiydi. Bir mantıksal çekirdek üzerinden ortalama kullanım sırasıyla %22,8 ve %16,6 oldu. 39 Docker örneğinde görülen en yüksek bellek PHP için 441,5 MiB, MySQL için 614,4 MiB idi. En uzun test, SQL ve dosyaları kapsayan yedekleme regresyonuydu (40,13 saniye).

### HTTP ve CPU karşılaştırması

Önceden hazırlanmış izole veritabanındaki 10.000 ürün ve 30.000 medya kaydı yeniden kullanıldı. Yeni ürün oluşturulmadı. Dört Apache işleyicisi, veritabanı önbelleği ve oturumuyla dokuz ziyaretçi adresine tur başına 882 istek gönderildi. Bir ısınmadan sonra güncel sürüm iki kez, önceki ölçümün a0eac06 sürümü aynı ortamda bir kez ölçüldü. Tüm turlar hatasızdı.

| İstemci | Tarihsel p95 | Eski sürümün yeni ölçümü | Güncel p95, iki tur |
| ---: | ---: | ---: | ---: |
| 4 | 41,3 ms | 44,5 ms | 47,8 / 49,5 ms |
| 20 | 134,4 ms | 163,3 ms | 164,9 / 169,3 ms |
| 50 | 320,4 ms | 406,3 ms | 423,4 / 406,9 ms |
| 100 | 653,9 ms | 846,2 ms | 845,3 / 851,5 ms |
| Yük sonrası 4 | 36,9 ms | 48,7 ms | 44,0 / 47,4 ms |

100 istemcide güncel aktarım hızı 114,8 / 113,0 istek/sn, eski sürümün yeni ölçümü 114,0 istek/sn oldu. Tarihsel sonuçtan yavaşlık eski sürümde de tekrarlandı. Bu örnekler uygulama değişikliğine bağlı belirgin bir performans kaybı göstermiyor. Aynı 882 istekte güncel PHP/MySQL CPU süreleri 11,14 / 4,87 saniye, eski sürümde 11,22 / 4,98 saniyeydi. Ölçüm süresi Docker komut başlangıcını da kapsadı.

Aynı medya senaryosunun önceki ve yeni CPU süreleri JPEG için 518,50 → 509,85 ms, PNG için 673,09 → 647,66 ms, WebP için 562,74 → 519,22 ms, 4000 × 3000 JPEG için 858,63 → 752,42 ms oldu. Süreç tepe RSS değerleri yaklaşık 105–143 MiB aralığında kaldı. 1.011 medya kaydındaki listeleme 29,49 → 16,28 ms ve 11 sorgu, 200 dosya temizliği 491,78 → 539,25 ms ölçüldü. Tek koşudaki bu değişimler için kalıcı hızlanma iddiası yapılmaz.
