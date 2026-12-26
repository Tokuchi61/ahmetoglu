# Medya yaşam döngüsü

Filament panelde yükleme ve düzenleme yetkisini kaynak politikalarından alır. Geçici Livewire yüklemeleri imzalı istek ve hız sınırı kullanır. Spatie yükleyicisi ürün galerileri ve PDF belgeleri, kategori kapakları, paylaşım görselleri ve slaytları yönetir. Katalog PDF ve kapakları, referans logoları, marka ve profil SEO görselleri mevcut disk ve dizinlerinde saklanır.

## Doğrulama ve dönüşüm

- JPEG, PNG ve WebP dosyalarının uzantısı, içerikten belirlenen MIME, piksel boyutu ve açılabilirliği denetlenir. Spatie yüklemelerinde sınır 5 MiB ve 5000 × 5000 pikseldir. Yönetilen alanlarda formdaki boyut sınırları geçerlidir. Görsel belleği için piksel sayısına dayalı bir ön kontrol uygulanır. Gerçek süreç belleği PHP, GD ve kullanılan kodeğe göre ayrıca değişir.
- PDF kontrolü uzantı, MIME, dosya başlığı ve boyutu kapsar. PDF yapısının tamamı ve etkin içerik ayrıca ayrıştırılmaz. Ürün belgeleri mevcut genel adreslerden servis edilir. Katalog PDF teslimi mevcut denetimli rotaları kullanır.
- GD ile mevcut WebP küçük görsel, detay ve responsive çıktıları üretilir. En boy oranı korunur. GD yeniden kodlamasıyla çıkan türevler orijinal JPEG metadata’sını taşımaz. Özgün dosya ve SHA-256 özeti korunur. Özgün dosyanın konumu ve sahibi değiştirilemez. Görünen ad, alt metin ve sıralama düzenlenebilir.
- AVIF ve animasyonlu dosyalar yeni bir yükleme biçimi olarak açılmadı. Animasyonun kareleri korunarak dönüştürülmesi doğrulanmadı. Panel dönüştürmeleri eşzamanlıdır. Yerelden katalog yayınında özgün dosyalar ve hazırlanmış dönüşümler SQL + ZIP paketinde taşınır; ürün aktarım kuyruğu yoktur. Ağ aktarım süresi ve paylaşımlı hostingin kodek desteği Docker ölçümünden çıkarılamaz.

## Commit, rollback ve kesinti

Spatie’nin standart silme gözlemcisi dosyayı medya satırının silinmesiyle birlikte siliyordu. Filament işlemi geri alınırsa satır geri dönebiliyor, dosya ise kayıp kalıyordu. Görsel yüklemesinde asıl dosya veritabanı commit’inden önce yazıldığı için ters yönde sahipsiz dosya da oluşabiliyordu. Yönetilen dosya yollarında önceki temizleme callback’i disk hatasından sonra tekrar denenmiyordu.

Yükleme, dosya yazımından önce özel işlem günlüğü oluşturur. Spatie yazımı, aynı sahibin paralel yüklemelerinin sıralanmasını sağlayan veritabanı işlemi içinde yürür. Geri alınan yüklemeler temizlenir ve kaynak dosya commit’e kadar korunur. Silme günlüğü medya satırı silinmeden yazılır. Asıl dosya ve türevleri ancak commit sonrasında, medya satırı ve yönetilen dosya başvuruları kontrol edilerek temizlenir. Çöp kutusunda medya korunur. Günlük yazılamadığında Spatie işlemi durur. Dosya silme hatasında günlük kalır.

Temizleme yalnızca günlüğe kaydedilmiş işlemleri işler. Kayıtsız dosya ve klasörler gözden geçirme için raporlanır. Düzenlenebilir HTML içindeki serbest metin bağlantıları, harici siteler ve CDN kopyaları veritabanı ilişkisi sayılmaz. Dışarıda paylaşılmış bir URL’nin korunması gerektiğinde kayıt silme kararı ayrıca değerlendirilmelidir.

## İşletim

```shell
php artisan catalog:media-report --no-interaction
php artisan catalog:media-reconcile --no-interaction
php artisan queue:restart --no-interaction
```

`catalog:media-report` asıl dosya, özet, medya sahibi, kayıtlı dönüşüm ve kayıtsız dizinleri denetler. `catalog:media-reconcile` varsayılan olarak her çalışmada 200 günlüğe bakar. Ani kesintiden kalan yükleme günlükleri için 24 saat bekler. Mevcut Laravel zamanlayıcısı uzlaştırmayı beş dakikada bir çalıştırır. Başarısız günlükler tekrar deneme ve inceleme için özel depolamada kalır.

Dağıtımda mevcut disk yollarını ve `storage/app/private/media-lifecycle` dizinini koruyun. Web ve CLI kullanıcılarının aynı özel depolamaya yazabildiğini, GD’nin JPEG/PNG/WebP desteğini ve zamanlayıcıyı doğrulayın. Sürekli işleyicileri yeniden başlatın. Veritabanı şeması ve paket sürümleri bu değişiklikte aynıdır. Geri dönüşten önce bekleyen günlükleri inceleyin. Eski kod bunları işlemeyeceği için özel dizini koruyun. Uygulama yayınlanmadan önceki eksik dosyalar raporla tespit edilir ve varsa güvenilir kopyadan geri yüklenir.

Test komutları ve kapasite koşulları [test belgesinde](testing/PERFORMANCE_TESTING.md), süre ve bellek ölçümleri [kapasite raporunda](performance/CATALOG_CAPACITY.md) yer alır.
