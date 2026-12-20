# Test kapsamı

295 Pest testi ve 2.164 doğrulama geçti. Önceki sürümde 292 test vardı. Yeni AuditRegressionTest ile 12 ve 48 kartta en çok beş sorgu, kısa açıklama önceliği, kategori görünürlüğü, anormal sayfa girdisi, bakım başlıkları ve raporun dosyaları koruması sınanır. Yetki, Filament CRUD, ayar önbelleği, sayfa, iletişim, galeri, ürün özellikleri, silme ve geri alma kontrolleri mevcut pakette çalıştı.

180 PHP dosyası sözdizimi denetiminden geçti. Node betiğinin sözdizimi ve 54 istekli kısa yerel çalışması doğrulandı. Xdebug ve PCOV bulunmadığından satır kapsamı ölçülemedi. Test adedi kapsam yüzdesi değildir. Mutasyon testi, eş zamanlı yazma ve giriş yapılmış panel yük testi yapılmadı.

## D02 medya doğrulaması

`MediaLifecycleTest`, gerçek commit ve rollback davranışını izole MySQL üzerinde doğrular. Tekli ve çoklu koleksiyon değiştirme, kalıcı silme, korunan ortak başvurular, geçersiz içerik, disk hatası, dosya konumu değişikliği ve panelden logo değiştirme kapsanır. `MediaLifecycleBenchmarkTest`, ayrı PHP süreçlerinde ani kesintiden kurtarmayı ve gerçek boyutlu görsel işleme ölçümlerini çalıştırır.

Genel Pest koşusunda 462 test geçti, 1 test atlandı ve 1 test eski disk taklidinin özel günlük diskini tanımaması nedeniyle başarısız oldu. Bu koşuda 7.841 doğrulama çalıştı. Taklit gerçek sahte disk ve tek silme hatasıyla güncellendi. `ReadinessRegressionTest` tekrarında 13 test ve 64 doğrulama geçti. Son uygulama koduyla medya, panel ve kuyruk odaklı koşuda 60 test ve 908 doğrulama geçti. Genel koşuda atlanan gerçek görsel senaryosu bu koşuda 8 ürün ve 16 görselle etkinleştirildi. 10.000 görsellik tam kapasite profili bu tur çalıştırılmadı.

## D03 elle yedekleme doğrulaması

D03 başlamadan önce D02 tam paketi Docker üzerinde yeniden çalıştırıldı. 463 test geçti, 1 isteğe bağlı gerçek görsel testi atlandı ve 7.847 doğrulama çalıştı. Son D03 odaklı koşusu 32 başarılı test ve 191 doğrulamayla tamamlandı. İlk tam D03 koşusunda aynı Pest sürecinde çalışan panel test işleyicisi, varsayılan 128 MiB sınırı nedeniyle iki testte 12 koduyla kapandı. Testin işleyici sınırı Pest için ayrılan 512 MiB ile hizalandı.

Son tam D03 koşusunda 471 test geçti, 1 isteğe bağlı gerçek görsel yük testi atlandı ve 7.894 doğrulama çalıştı. Toplam süre 628,58 saniyeydi. Laravel Pint, PHP sözdizimi ve Git fark kontrolleri başarılı.

`ManualBackupTest` ve mevcut veri dosyası testleri panelden başlatmayı, özel arşiv ve indirme yetkisini, işlem geçmişini, SQL ve medya kapsamını, bekleyen silme günlüğünü, tamamlanmamış yüklemeyi, kesilen sıkıştırmayı ve bozuk ZIP’i sınar. Mevcut SQL/medya entegrasyonu, ayrı bağlantıdan yazmanın SQL çekimi sırasında engellendiğini ve ZIP sıkıştırması sırasında devam edebildiğini doğrular. Testler gerçek kullanıcı verileri yerine `ahmetoglu_app_02` ve sahte dosya diskleri kullanır.
