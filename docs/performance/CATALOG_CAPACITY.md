# Ürün listeleme ve kapasite · 19 Aralık 2026

Bu rapor önceki çoklu kategori, ayrı özellik ve SQL sayaç yapısının tarihsel ölçümüdür. Güncel yapı tek kategori, JSON özellikler ve Laravel önbelleği kullanır; aşağıdaki trigger/ilişki sorguları güncel kurulum talimatı değildir.

## D01: Hesap tablosunda veri bütünlüğü

CSV yolu PhpSpreadsheet yerine native `fgetcsv()`/`fputcsv()` kullanır. Satırlar akışla okunup mevcut aktarım kontrol noktalarına yazılır; ürünler yine 25 satırlık kuyruk işlerinde kaydedilir. XLSX sürüm 2, normal hücreleri korur; uzun veya XML/satır sonu normalleştirmesinden etkilenebilen metinleri ek sütunlarda doğrulanan Base64 parçalarına ayırır. Parça başına 32.760 ASCII karakter, uzunluk ve SHA-256 kontrolü kullanılır. Ek sütunları belirleyen geçici satır akışı 1 MiB'den sonra diske taşar; PhpSpreadsheet çalışma kitabının belleği ayrıca kullanılır.

Dosya giriş ve çıkışı 10 MB, XLSX açılmış arşivi 100 MB sınırındadır. Sınırı aşan çıktı tamamlanmış dosya olarak yayımlanmaz ve geçici çıktı temizlenir. Parça çözümleyicisi PHP bellek bütçesini önceden denetler. Bu kontroller, sıkıştırılmış dosya boyutunun tek başına PHP nesne belleğini garanti ettiği anlamına gelmez; çok geniş çalışma kitapları için daha küçük seçimler veya CSV tercih edilmelidir.

`tests/Feature/SpreadsheetIntegrityTest.php` seed verisinden bağımsız sınır durumlarını kapsar: 32.766/32.767/32.768/100.000 karakter, çok baytlı Unicode ve emoji, CR/LF/CRLF, boşluklar, formül kaçışları, NULL/boş/sıfır, büyük JSON, sırasız özellikler, kodsuz UUID, kuyruk parçaları arasında UUID tekrarı, mevcut silinmiş kategori ilişkisi, bozuk/eksik/yanlış sıralı parçalar, eski dosyalar, dosya ve bellek bütçeleri. Normal boş SEO hücresinin dışa aktarma sonrası doldurulması da doğrulanır.

PHP 8.5.14, Laravel 13.47.0, Laravel Excel 4.0.8 ile Docker/MySQL üzerinde 5.000 ürün ve 5.000 farklı küçük görsel referansı ayrı PHP işleyicilerinde ölçüldü. Her işleyicinin `memory_limit=256M` sınırı ve işlem sonu 128 MiB bütçesi doğrulandı. Ürün/medya UUID, yol, dosya özeti, alt metin, kategori, SEO ve özellik verilerinin dönüşü; ilerleme yüzdesi ve hatasız tamamlanma karşılaştırıldı.

| İşlem | Süre | PHP tepe belleği | İşlem sonu PHP belleği |
| --- | ---: | ---: | ---: |
| CSV dışa aktarma | 1,42 sn | 58,5 MiB | 58,5 MiB |
| CSV içe aktarma | 80,72 sn | 60,5 MiB | 60,5 MiB |
| XLSX dışa aktarma | 3,38 sn | 199,9 MiB | 90,6 MiB |
| XLSX içe aktarma | 97,62 sn | 81,3 MiB | 74,5 MiB |

Süreler kuyruk işleyişini kapsar; veri hazırlığı ve uygulama başlangıcı hariçtir. Bellek PHP ayırımıdır, işletim sistemi RSS/çalışma kümesi değildir. Yeni görsel dönüştürme, 10.000 gerçek boyutlu görsel veya Natro üzerinde çalışma bu D01 ölçümüne dahil değildir. Bu sonuçlar farklı işletim sistemiyle alınmış tarihsel ölçümlerle doğrudan hız kıyası oluşturmaz. Ölçüm dosyaları `storage/framework/testing/large-catalog-*.json` altında kalır ve Git'e eklenmez.

Genel Pest koşusu `REQUIRE_CATALOG_RESTORE_TEST=1` ile SQL geri yükleme denetimi dahil 425 başarılı test, 7.426 doğrulama ve bir atlanan testle 607,13 saniyede tamamlandı. Atlanan senaryo ayrıca etkinleştirilen gerçek boyutlu görsel yük testidir. Son boş SEO hücresi düzenlemesinden sonra `SpreadsheetIntegrityTest`, `ProductTransfersTest` ve `ResumableProductImportTest` birlikte yeniden çalıştırıldı: 45 test ve 326 doğrulama, 34,46 saniyede başarılı. Bunların 32 adedi yeni D01 sınır/bütünlük senaryosudur. Laravel Pint ve `git diff --check` başarılı.

Yalnızca `ahmetoglu_app_02` veritabanı ve sahte disklerle Docker üzerinde doğrulama yapılır. Yerel katalog veya gerçek kullanıcı kayıtlarına yazılmaz. D02 medya yaşam döngüsü, D03 yedekleme, migration'lar ve paket sürümleri değiştirilmedi. Eski dosyalar okunur; yeni sürüm 2 dosyalar eski uygulama koduyla okunamaz. Dağıtım/geri dönüşte kuyruk işleyicileri ve bekleyen dosyalar birlikte değerlendirilmelidir.

## D02 medya kapasitesi

PHP 8.5.14, GD ve MySQL 8.4 ile Linux Docker üzerinde, ayrı ve 256 MiB PHP sınırı olan işleyiciler kullanıldı. Görseller projedeki temsili fotoğraftan üretildi. Süre yerel dosyayı doğrulama, yazma, veritabanı işlemi ve tüm dönüşümleri kapsar. HTTP yükleme ve uygulama açılışı ölçüm dışında tutuldu. Detay süresine responsive türevler dahildir.

| Girdi | Piksel | Toplam | Küçük / detay | CPU süresi | PHP tepe | Süreç tepe RSS |
| --- | --- | ---: | ---: | ---: | ---: | ---: |
| JPEG, 624 KB | 2048 × 1536 | 533 ms | 73 / 398 ms | 517 ms | 66,5 MiB | 104,1 MiB |
| PNG, 3,56 MB | 2048 × 1536 | 666 ms | 117 / 433 ms | 653 ms | 73,9 MiB | 104,0 MiB |
| WebP, 312 KB | 2048 × 1536 | 539 ms | 78 / 399 ms | 527 ms | 66,5 MiB | 112,5 MiB |
| JPEG, 1,80 MB | 4000 × 3000 | 816 ms | 182 / 528 ms | 802 ms | 106,1 MiB | 142,9 MiB |

Üç eşzamanlı galeri yüklemesi aynı üründe 1,75 sn, üç ayrı üründe 0,80 sn sürdü. Aynı üründeki üç paylaşım görseli işlemi 0,27 sn sürdü ve tek kayıt kaldı. Aynı üründe sıralama ve tekli koleksiyon bütünlüğü için veritabanı kilidi kullanıldığı için dönüşüm süreleri üst üste binmez. 1.011 medya kaydıyla ürün listeleme 71,5 ms ve 11 SQL sorgusu aldı. Ölçüm uygulama rotasını kapsar. 200 medyanın toplu veritabanı silme ve dosya temizliği 673 ms sürdü. Aynı makinede genel test paketi de çalıştığı için değerler tek koşunun gözlemidir.

En uzun aşama WebP detay ve responsive dönüşümüdür. Aynı sahibin yazımları sıralanırken farklı ürünler paralel işlenebilir. Sonuçlar laboratuvar ölçümüdür. Natro ve tarayıcıdan yükleme süreleri ayrıca ölçülmelidir. [Medya yaşam döngüsü](../MEDIA_LIFECYCLE.md).

## D10 — 5.000 ürün ve 10.000 yeni görsel · 20 Aralık 2026

PHP 8.5.14, GD ve MySQL 8.4.13 ile yeni Linux Docker test konteynerleri kullanıldı. Projedeki iki temsili fotoğraftan 2048 × 1536 piksel JPEG dosyalar üretildi ve her ürüne farklı dosya özetine sahip iki özgün dosya atandı. Dosyalar testin özel içe aktarma alanından okundu. Üretim verisi, mevcut yerel katalog ve tarayıcı üzerinden toplu yükleme bu ölçüme dahil değildi.

İlk içe aktarmada 200 satır işi 737,17 saniye, sekiz eşzamanlı işleyicide 10.000 görsel dönüşüm işi 764,74 saniye sürdü. Kuyruk aşamalarının toplamı 1.501,91 saniyeydi. 10.200 işin en uzunu 4,89 saniye ve tek PHP işleyicisindeki en yüksek ayrılmış bellek 82,1 MiB oldu. 10.000 küçük ve 10.000 detay görseli oluşturuldu. İlk aktarım sonunda başarısız iş, ürün-medya UUID uyuşmazlığı ve bekleyen medya yaşam döngüsü günlüğü sayısı sıfırdı. Yük setinden örnek bir JPEG, küçük WebP ve detay WebP test ağı içinden HTTP 200 döndürdü.

Dönüşüm sırasında Docker örneklerinde uygulamanın CPU kullanımı %651’e ulaştı. Bu yaklaşık 6,5 mantıksal çekirdek yükünü gösterir. Aynı örnekte uygulamanın Docker bellek kullanımı 11,39 GiB, MySQL’in bellek kullanımı 520 MiB civarındaydı. Konteyner belleği dosya önbelleğini de içerir. Ayrı bir dönüşüm örneğinde uygulama için yaklaşık 0,75 GiB anonim bellek ve 10,24 GiB dosya belleği kaydedildi. Tam Pest koşusu ayrı bir veritabanıyla aynı Docker makinesinde çalıştığından sonuçlar tek ölçüm koşusunu temsil eder.

| Gidiş-dönüş aşaması | Kuyruk süresi | PHP tepe belleği | Çıktı |
| --- | ---: | ---: | ---: |
| XLSX dışa aktarma | 7,88 sn | 203,77 MiB | 1.740.258 bayt |
| XLSX yeniden içe aktarma | 170,00 sn | 81,71 MiB | |
| CSV dışa aktarma | 5,71 sn | 58,50 MiB | 5.598.242 bayt |
| CSV yeniden içe aktarma | 157,50 sn | 60,50 MiB | |

Tam koşu 1.901,50 saniye sürdü. Kaynak JPEG’ler toplam 5.236.165.000 bayttı ve test diskleri sonunda yaklaşık 12 GiB yer kullandı. Her dosya biçiminden yeniden içe aktarma tamamlandığında ürün verileri, SEO alanları, ürün ve medya UUID’leri, alt metinler, yollar ve özgün, küçük ve detay dosyalarının SHA-256 özetleri aynı kaldı. Yeni bir görsel dönüşümü tetiklenmedi. 170.046 doğrulama yürütüldü ve test işlemi sıfır çıkış koduyla tamamlandı. Pest, test konteynerinde `.env` dosyası bulunmadığı için bir uyarı kaydetti. Uyarı 16 görsellik ayrı koşuda yeniden üretildi. Bu konteynerde boş bir `.env` oluşturulduktan sonra aynı senaryo 318 doğrulamayla geçti.

Aynı Docker makinesinde ayrı bir veritabanı ve test diskleriyle çalışan D02 regresyonunda 200 dosyanın toplu temizliği 636,99 ms sürdü. 1.011 medya kaydıyla katalog listeleme 18,58 ms ve 11 sorgu aldı. Süreç kesintileri ayrı D02 regresyonlarıyla sınandı. 10.000 görsel koşusunun içinde kasıtlı bir kesinti uygulanmadı.

## Proje geneli optimizasyon kontrolü

İnceleme sırası ortak sayfa hazırlığı, SEO/sitemap ve yönetim paneli olarak belirlendi. Ardından kuyruk yapılandırması, dosya sunumu, önbellek ve üretim derlemesi kontrol edildi. Laravel 13.47.0, Filament 5.12.6 ve PHP 8.5.14 Docker ortamı kullanıldı. Laravel Boost belge araması kurulu ana sürümlere göre yapıldı.

Uygulanan değişiklikler aşağıdadır.

- Anasayfa var olan görünür kategori ağacından yararlanır. Görünür kök kategori varsa ayrıca kategori varlık sorgusu çalıştırılmaz. Boş veya gizli kategori durumlarında örnek içerik seçimi korunur.
- Tüm ziyaretçi sayfalarının menü ve alt bağlantıları temel sorgu nesneleriyle okunur. Harita HTML'i yalnızca anasayfa ve iletişimde hazırlanır.
- Ortak SEO çözümleyicisi özel veya kısa açıklama varsa uzun HTML içeriğini dönüştürmez. Ürün kodu ayarı yalnızca onu kullanan başlık şablonunda çözülür. Bu yol ziyaretçi sayfalarını, panel önizlemesini ve teknik denetimi kapsar.
- Teknik denetimde kategori adı mevcut ağaçtan alınır. Ürün medyası ilk galeri görseli ve özel paylaşım koleksiyonuyla sınırlandırılır. Sayfalarda yalnızca paylaşım, kategorilerde paylaşım ve kapak koleksiyonları yüklenir. Belge ve diğer galeri görselleri denetim için yüklenmez.
- Filament ürün kategori filtresi açılışta seçenekleri önceden yüklemek yerine arama üzerinden getirir. Seçilen kategoriyle filtreleme ve filtre sıfırlama test edildi.

Kuyrukların süre/yeniden deneme ayarları, parçalara bölünmüş işler, dosya yanıtlarında akış kullanımı ve mevcut responsive/lazy görsel sunumu incelendi. Bu alanlarda bu tur ek bir uygulama değişikliği yapılmadı. Aktarım/yedekleme yük testleri önceki kapsam kararıyla çalıştırılmadı. Mevcut 200 ürünlü yerel veritabanına yazılmadı.

### Aynı veriyle önce/sonra

Mevcut performans testi genişletildi. `PUBLIC_SITE_BENCHMARK=1`, `TECHNICAL_SEO_BENCHMARK=1`, `CATALOG_SAMPLES=5` ile 5.000 ürün ve 300 kategori kullanıldı. Galerisi olan 260 üründe on ikişer medya kaydı bulunur. Medya kayıtları temsili dosya yolları taşır; bu ölçüm yeni görsel dönüştürme veya gerçek dosya aktarımı yapmaz. Sayfalarda iki ısınma ve beş örnek, SEO üretiminde bir soğuk örnek alındı. Test önbelleği `array` sürücüsüdür.

| İşlem | Önce | Sonra | Sorgu sayısı, önce → sonra |
| --- | ---: | ---: | ---: |
| Anasayfa medyanı | 11,1 ms | 10,8 ms | 10 → 9 |
| İletişim medyanı | 4,5 ms | 4,4 ms | 2 → 2 |
| Referanslar medyanı | 3,7 ms | 3,5 ms | 3 → 3 |
| Katalog belgeleri medyanı | 3,4 ms | 3,6 ms | 3 → 3 |
| Site haritası, 5.305 adres | 52,3 ms | 49,7 ms | 15 → 15 |
| SEO denetimi, 5.305 adres | 454,4 ms | 399,9 ms | 26 → 36 |
| SEO denetimi ek tepe belleği | 10,93 MiB | 5,15 MiB | — |

SEO denetiminin ek PHP tepe belleği yaklaşık %53 azaldı. Ayrı ilk görsel yüklemesi her 500 ürünlük parça için ek sorgu gerektirir. Toplam sorgu sayısı kayıt başına büyümez. Kategori adı kullanan şablonlarda kategori eager-load sorgusu da kaldırılır. Kapak ve özel paylaşım görselinin önceki SEO çıktısıyla aynı kaldığı regresyon testinde karşılaştırılır. Küçük süre farkları tek makine örneklemesinin dalgalanmasını içerir.

### Apache kapasitesi

Ayrı Docker ortamında 10.000 ürün, 500 kategori, 30.000 medya kaydı, veritabanı önbelleği/oturumu ve dört Apache PHP süreci kullanıldı. Her koşuda dokuz ziyaretçi adresine toplam 882 istek gönderildi. Önceki ve yeni kodla ortam ısındıktan sonra alınan kontrol koşusu aşağıdadır.

| Eş zamanlı istemci | Önce p95 | Sonra p95 | Önce istek/sn | Sonra istek/sn |
| ---: | ---: | ---: | ---: | ---: |
| 4 | 42,7 ms | 41,3 ms | 56,6 | 56,7 |
| 20 | 129,1 ms | 134,4 ms | 132,8 | 130,7 |
| 50 | 319,5 ms | 320,4 ms | 142,4 | 142,7 |
| 100 | 668,7 ms | 653,9 ms | 143,5 | 146,6 |
| 4, yük sonrası | 37,3 ms | 36,9 ms | 58,5 | 58,5 |

Her iki koşuda hata sayısı sıfırdı. İlk soğuk koşudaki daha büyük fark ısınmış kontrolde tekrarlanmadı. Sonuçlar genel sayfa hızında büyük bir artış göstermiyor; belirgin kazanım çok görselli SEO denetiminin bellek kullanımındadır. Natro kapasitesi ve tarayıcı LCP değeri bu ölçümlerden çıkarılamaz.

Yeni kodla beş eş zamanlı istemcili 30 aşamalık `soak` kontrolünde 1.620 istek hatasız tamamlandı; en yüksek aşama p95 değeri 52,9 ms idi. Vite üretim derlemesi, Composer doğrulaması ve Docker PHP 8.5 platform gereksinimleri geçti. Varlık derlemesi yerel Node/Vite ile yapıldı.

Aktarım ve yedekleme senaryoları hariç genel Pest paketi Docker içindeki ayrılmış `ahmetoglu_app_02` veritabanında 358 test ve 5.572 doğrulamayla geçti; süre 230,74 saniyeydi. Yeni regresyonlar SEO denetiminin kapak/özel paylaşım çıktısını ve panel kategori filtresinin arama/sıfırlama davranışını kapsar. Laravel Pint kontrolü başarılıdır.

## 20 Aralık · sadeleştirilmiş şema kontrolü

### Laravel önbelleği ve arama sayfalaması

Docker üzerinde PHP 8.5.14 ve MySQL 8.4.13 ile 50.000 ürün, 300 kategori ve Laravel `database` önbelleği kullanıldı. Aynı sorgu için iki ısınma ve 20 ölçüm yapıldı. Soğuk koşuda her istekten önce önbellek temizlendi. Aşağıdaki değerler yanıt süresi medyanıdır.

| Arama | Önce, tekrar | Sonra, tekrar | Önce, soğuk | Sonra, soğuk |
| --- | ---: | ---: | ---: | ---: |
| Sonuçsuz | 16,0 ms | 6,4 ms | 16,1 ms | 23,3 ms |
| Geniş eşleşme (`Kablo`) | 48,1 ms | 12,8 ms | 47,6 ms | 54,2 ms |
| Ürün kodu parçası (`PK-497`) | 32,7 ms | 23,1 ms | 33,0 ms | 38,7 ms |
| Ürün adı parçası (`ablo 497`) | 34,0 ms | 23,4 ms | 33,6 ms | 39,2 ms |

Tekrarlanan geniş aramada SQL medyanı 37,6 ms’den 2,1 ms’ye indi. Soğuk aramada toplamı okuma ve önbelleğe yazma maliyeti devam ediyor. Benzersiz aramaların baskın olduğu trafikte yarar bu tekrar senaryosundaki kadar yüksek olmayabilir. Migration, yeni veritabanı tablosu veya arama paketi eklenmedi.

Aynı 5.000 ürün ve 300 kategori senaryosu yapılandırma ve isim düzenlemelerinden sonra yeniden çalıştırıldı. Hiyerarşik 12 kartlı liste medyanı 18,5 ms’den 19,3 ms’ye, 410. sayfa 24,7 ms’den 24,4 ms’ye geldi. İki senaryo da dört SQL sorgusunda kaldı. On istekli yerel örnek, hosting kapasitesini ölçmez.

Yeni yapıda ayrılmış `ahmetoglu_app_02` veritabanında 5.000 ürün ve 300 kategoriyle iki ısınma, ardından senaryo başına 10 istek çalıştırıldı. PHP 8.5.5 / MySQL 8.4.3 / Windows kullanıldı. Genel toplam Laravel önbelleğinde, kategori ve arama toplamları doğrudan sayıldı. Test önbelleği `array` sürücüsüdür; üretimdeki veritabanı önbelleğinin ek maliyetini ölçmez.

| Senaryo | p50 | p95 | SQL sorgusu |
| --- | ---: | ---: | ---: |
| Düz liste, 12 kart | 20,4 ms | 22,2 ms | 4 |
| Hiyerarşik liste, 12 kart | 18,5 ms | 19,2 ms | 4 |
| Hiyerarşik liste, 48 kart | 41,2 ms | 45,4 ms | 4 |
| 410. sayfa | 24,7 ms | 27,9 ms | 4 |
| Kategori | 21,3 ms | 22,6 ms | 6 |
| Sonuçsuz arama | 11,1 ms | 11,8 ms | 3 |
| Ürün detayı ve benzer ürünler | 17,5 ms | 18,7 ms | 6 |

5.000 ürünün XLSX dışa/içe aktarımı 6,1 / 88,6 saniye, CSV aktarımı 5,3 / 78,1 saniye sürdü. Dışa aktarma tepe belleği XLSX için 218 MiB, CSV için 164 MiB; içe aktarmada sırasıyla 84 / 68 MiB ölçüldü. UUID, tek kategori, JSON özellikler, görsel sahipliği/alt metinleri ve SEO alanları korundu. Bu aktarım mevcut küçük görsellere referans verir; yeni görsel dönüştürme süresi değildir.

Bu sonuçlar yerel regresyon kontrolüdür. Eski şema aynı oturumda yeniden ölçülmediği için bağımsız bir önce/sonra hız kazanımı veya Natro kapasite garantisi çıkarılamaz. Aşağıdaki eski ölçümler tarihsel kayıt olarak korunmuştur.

Karşılaştırma kaydı 3c2887d. Windows, PHP 8.5.5, MySQL 8.4.3 ve Nginx 1.28.2 kullanıldı. Süreler ms cinsindendir. Ok işaretinin solu önceki, sağı son ölçümdür. Denemeler yerel ve kısa sürelidir.

## Eş zamanlı HTTP istekleri

Aynı 10.000 ürün, 500 kategori, 100.000 özellik ve 30.000 medya satırı, dört FastCGI süreci. Dokuz ziyaretçi adresi, her döngüden sonra 40 ms bekleme. Eş zamanlı istemciler oturum açmış hesaplar değildir. Her turda 882, iki turda toplam 1.764 istek gönderildi. Her istekte durum kodu ve içerik kontrol edildi.

| İstemci | İstek | Hatalar | Ortalama | p50 | p95 | p95 değişimi | p99 | İstek/sn |
|---|---|---|---|---|---|---|---|---|
| 4 | 54 | 0 → 0 | 96,4 → 68,5 | 107,7 → 61,1 | 142,9 → 109,6 | -23,3% | 158,2 → 111,8 | 27,2 → 33,6 |
| 20 | 54 | 0 → 0 | 377,5 → 274,1 | 403,9 → 293,0 | 517,6 → 371,2 | -28,3% | 541,4 → 396,4 | 39,3 → 51,6 |
| 50 | 360 | 0 → 0 | 1052,2 → 779,8 | 1115,6 → 793,7 | 1215,9 → 945,8 | -22,2% | 1250,3 → 977,2 | 42,4 → 56,0 |
| 100 | 360 | 0 → 0 | 2022,9 → 1440,4 | 2274,9 → 1637,6 | 2474,4 → 1700,2 | -31,3% | 2509,7 → 1717,9 | 41,3 → 58,2 |
| 4 | 54 | 0 → 0 | 91,4 → 65,8 | 92,7 → 62,5 | 134,7 → 99,3 | -26,3% | 135,5 → 111,5 | 28,3 → 34,8 |

Önceki denetimde 20 istemcide 555,5 ms p95 ölçülmüştü. 50 ve 100 için daha önceki raporda ölçüm yoktu. Bu nedenle eski kodla aynı profili tekrar çalıştırdık. Kapasite profili 4 → 20 → 50 → 100 → 4 aşamalarından oluşur. Son satır toparlanmadır. 500 ms hizmet hedefi, 8 saniyelik deney durdurma eşiğinden ayrıdır. İstek zaman aşımı 12 saniye, durdurma sınırı üç hata. Bu değerler yalnızca yeni kapasite profiline özeldir.

50 ve 100 istemcide 500 ms p95 hedefi aşılmıştır. Son durumda 20 istemcide hedef sağlanmıştır. Bu testlerden hosting kapasitesi veya uzun süreli kararlılık sonucu çıkarılmamalıdır.

## Chrome tarayıcı ölçümü

Chrome 159.0.8154.108, önbellek kapalı, yükseklik 900, piksel oranı 1, her durumda üç gezintinin ortancası. 390 px mobil emülasyondur. CPU ve ağ yavaşlatması yoktur. Görsel kayıtlarına test sunucusu aynı 72.940 baytlık WebP dosyasını verir. Üretim görselleri veya telefon donanımı ölçülmedi.

| Genişlik | Adres | TTFB | FCP | LCP | CLS | Yükleme | Son aktarım (bayt) |
|---|---|---|---|---|---|---|---|
| 1440 | /urunler | 184,1 → 144,8 | 216,0 → 184,0 | 240,0 → 184,0 | 0,0 → 0,0 | 200,3 → 164,2 | 1020846 |
| 1440 | /urunler?per_page=48 | 109,1 → 74,6 | 140,0 → 160,0 | 164,0 → 160,0 | 0,0 → 0,0 | 134,7 → 99,0 | 1306378 |
| 1440 | /urun/item-1 | 62,1 → 61,7 | 80,0 → 80,0 | 80,0 → 80,0 | 0,0 → 0,0 | 74,7 → 74,8 | 344417 |
| 390 | /urunler | 99,4 → 67,4 | 120,0 → 96,0 | 428,0 → 96,0 | 0,0 → 0,0 | 113,1 → 80,9 | 434926 |
| 390 | /urunler?per_page=48 | 126,8 → 75,4 | 156,0 → 112,0 | 460,0 → 112,0 | 0,0 → 0,0 | 143,9 → 95,4 | 500738 |
| 390 | /urun/item-1 | 60,8 → 61,6 | 88,0 → 92,0 | 88,0 → 92,0 | 0,0 → 0,0 | 71,6 → 74,5 | 344417 |

Chrome PerformanceObserver ve Navigation Timing kullanıldı. Sayfa yükleme olayından sonra bir saniye gözlem yapıldı. Hatalı kaynak, görünmeyen ilk görsel ve yatay taşma kontrol edildi. INP, gerçek kullanıcı verisi ve Lighthouse puanı ölçülmedi. Üç gezintilik örneklemde küçük farklar gürültü olabilir.

## Laravel ve SQL

5.000 ürün ve 300 kategori ile önceki ve yeni 100 istekli tur karşılaştırıldı. İki ısınma isteği ölçüm dışındadır. Son sütun 50.000 ürünle yapılan ayrı 10 istekli ölçek kontrolüdür. Tarayıcı ve eş zamanlı yük sonuçlarıyla birleştirilmemelidir.

| Adres | p50 | p95 | SQL ortancası | Sorgu | 50 bin p50 |
|---|---|---|---|---|---|
| Düz /urunler | 42,2 → 30,8 | 65,1 → 37,9 | 23,1 → 11,8 | 5 | 133,9 |
| Düz /urunler?per_page=48 | 63,9 → 52,2 | 91,3 → 55,7 | 23,5 → 12,2 | 5 | 148,4 |
| Ağaç /urunler | 40,2 → 28,3 | 58,2 → 30,0 | 23,2 → 11,6 | 5 | 123,7 |
| Ağaç /urunler?per_page=48 | 61,7 → 50,6 | 86,4 → 52,8 | 23,3 → 12,4 | 5 | 143,9 |
| Ağaç /urunler?page=410 | 40,9 → 41,9 | 56,0 → 43,9 | 23,5 → 24,8 | 5 | 141,7 |
| Ağaç /urunler/grup-1 | 22,3 → 22,4 | 23,7 → 23,8 | 4,4 → 4,5 | 6 | 42,5 |
| Ağaç /urunler?q=missing | 18,5 → 18,5 | 19,5 → 19,2 | 9,5 → 9,6 | 3 | 96,0 |
| Ağaç /urun/item-1 | 14,9 → 14,5 | 16,3 → 15,2 | 5,3 → 5,0 | 6 | 36,9 |
| Galeri /urunler | 28,9 → 26,8 | 41,3 → 28,5 | 12,1 → 10,2 | 5 | 130,4 |
| Galeri /urunler?per_page=48 | 50,8 → 49,2 | 53,3 → 51,1 | 12,7 → 11,2 | 5 | 152,4 |

## Sorgu ve dağıtım kararı

Varsayılan katalogda etkinlik, silinme, öne çıkarılma, sıra ve kimlik alanları için products_catalog_order indeksi eklendi. İlk denemede yoğun galeri aşamasında MySQL bir satır tahmin edip tam tarama ve filesort seçti. Bu nedenle sadece MySQL'deki filtresiz katalog sıralamasında bu indeks belirtilir. Satır sorgusu ilk görünür kategori eşleşmesinde durur. Toplam sorgusu çoklu kategori bağlarını tekilleştirir. Sayfalama, arama, açık kategori koşulu ve silinmiş kayıt kuralları korunur. Derin sayfalarda atlanan kayıtların ve tüm katalogda kesin sayımın maliyeti sürer.

Yeni kodu trafiğe açmadan önce migration çalıştırılmalıdır. Geri dönüşte önce eski kod etkinleştirilmelidir. İndeks ek disk alanı ve yazma maliyeti getirir. Sürüm geçişi öncesi gerçek veriyle doğrulayın.

## Yazma maliyeti

10.000 satırlık iki geçici MySQL tablosunda yalnızca yeni indeks farklıydı. İlk 100 ürünün sıra değeri tek sorguda artırıldı. İki ısınmadan sonra 40 turda tablo sırası dönüşümlü değiştirildi. Medyan 0,71 → 0,97 ms, p95 3,23 → 3,86 ms oldu. Önceki değerlendirmelerdeki %10 yazma maliyeti hedefi aşıldı. Ziyaretçi ağırlıklı katalogda okuma kazancı ve 100 satırlık toplu güncellemede 1 ms altındaki mutlak fark nedeniyle indeks korundu. Geçici tablo sonucu kalıcı üretim tablosunun yazma süresini garanti etmez.

296 Pest testi ve 2.172 doğrulama başarılı. Çoklu kategorilerde tekil toplam, sayfalama sınırları, silinmiş veya pasif kayıtlar ve ilk kartın görsel önceliği sınandı.

## 0.8.0 sürüm karşılaştırması

### 5.000 ürün ve 300 kategori

0.7.0 için 12c173a kaydına ait README değerleri kullanıldı. 0.8.0 için aynı yöntemle her senaryoda iki ısınma ve 100 ölçüm içeren üç turun ortancası alındı. Ara sütunu, önceki iki optimizasyonun uygulandığı ea0eac3 kaydındaki tek turu gösterir. Tüm süreler ms cinsindendir. Varsayılan ürün ayarlarıyla sorgu sayıları değişmedi.

| Senaryo | 0.7.0 p50 | Ara p50 | 0.8.0 p50 | 0.7.0 p95 | 0.8.0 p95 | 0.8.0 SQL p50 | Sorgu |
|---|---:|---:|---:|---:|---:|---:|---:|
| Düz /urunler | 42,9 | 30,8 | 35,4 | 51,3 | 45,9 | 13,2 | 5 |
| Düz /urunler?per_page=48 | 65,2 | 52,2 | 55,5 | 67,3 | 68,4 | 13,4 | 5 |
| Ağaç /urunler | 40,7 | 28,3 | 30,6 | 45,3 | 38,4 | 12,6 | 5 |
| Ağaç /urunler?per_page=48 | 63,2 | 50,6 | 53,4 | 66,6 | 62,6 | 13,3 | 5 |
| Ağaç /urunler?page=410 | 41,2 | 41,9 | 44,4 | 42,7 | 48,1 | 26,1 | 5 |
| Ağaç /urunler/grup-1 | 22,8 | 22,4 | 24,3 | 24,0 | 26,8 | 4,8 | 6 |
| Ağaç /urunler?q=missing | 19,2 | 18,5 | 19,9 | 20,4 | 22,1 | 10,1 | 3 |
| Ağaç /urun/item-1 | 15,4 | 14,5 | 15,8 | 16,6 | 17,4 | 5,3 | 6 |
| Galeri /urunler | 29,2 | 26,8 | 28,5 | 30,5 | 32,1 | 10,6 | 5 |
| Galeri /urunler?per_page=48 | 51,6 | 49,2 | 52,2 | 53,4 | 55,7 | 11,9 | 5 |

Medya dönüşümünde her iki sürümde de 13 dosya ve 733.396 bayt üretildi. Tek ölçüm 2.080,6 → 2.070,1 ms oldu. Ürün detayının HTML boyutu ara kayda göre 19.543 → 21.433 bayta çıktı. İlk turda 5.303 adreslik site haritası 68,8 → 89,3 ms, teknik denetim 599,3 → 641,5 ms sürdü.

### 50.000 ürün

Bu bölümde, HTTP yükünde ve Chrome testinde başlangıç noktası ea0eac3 kaydıdır. İlk 0.7.0 raporunda bu ölçümler yoktu. Her satırda 10 örnek vardır. Bu sayıda p95 en yavaş örnektir.

| Senaryo | p50 | p95 | SQL p50 | Sorgu |
|---|---:|---:|---:|---:|
| Düz /urunler | 133,9 → 167,0 | 171,7 → 192,2 | 108,5 → 142,3 | 5 |
| Düz /urunler?per_page=48 | 148,4 → 160,4 | 195,1 → 167,1 | 107,7 → 115,7 | 5 |
| Ağaç /urunler | 123,7 → 180,7 | 181,1 → 198,4 | 106,2 → 158,9 | 5 |
| Ağaç /urunler?per_page=48 | 143,9 → 156,0 | 154,2 → 162,3 | 104,9 → 113,9 | 5 |
| Ağaç /urunler?page=410 | 141,7 → 152,1 | 184,8 → 155,5 | 119,7 → 131,9 | 5 |
| Ağaç /urunler/grup-1 | 42,5 → 45,9 | 44,9 → 61,5 | 24,2 → 26,2 | 6 |
| Ağaç /urunler?q=missing | 96,0 → 104,3 | 99,9 → 107,6 | 86,9 → 93,3 | 3 |
| Ağaç /urun/item-1 | 36,9 → 40,4 | 37,7 → 41,8 | 27,1 → 28,2 | 6 |
| Galeri /urunler | 130,4 → 138,8 | 137,0 → 190,2 | 112,8 → 119,5 | 5 |
| Galeri /urunler?per_page=48 | 152,4 → 162,1 | 156,3 → 167,8 | 113,8 → 120,3 | 5 |

İlk ağaç sayfasında 57 ms artışın 52,7 ms kadarı SQL ortancaları arasındaki farka denk geliyor. Sorgu sayısı sabit kaldı. Yeni ayarlarda boş kategorileri gizlemek ek bir sorgu gerektirir. Bu seçenek ölçümde kapalıydı.

### 10.000 ürünle yerel HTTP yükü

Aynı dört FastCGI sürecinde 882 isteğin tamamı geçti. İki yoğunlukta da gecikme arttı ve saniyelik istek kapasitesi azaldı.

| İstemci | İstek | p50 | p95 | p99 | İstek/sn |
|---|---:|---:|---:|---:|---:|
| 4 | 54 | 61,1 → 76,4 | 109,6 → 234,9 | 111,8 → 323,0 | 33,6 → 27,6 |
| 20 | 54 | 293,0 → 316,5 | 371,2 → 497,4 | 396,4 → 549,1 | 51,6 → 43,1 |
| 50 | 360 | 793,7 → 834,2 | 945,8 → 1.011,5 | 977,2 → 1.038,7 | 56,0 → 53,8 |
| 100 | 360 | 1.637,6 → 1.728,9 | 1.700,2 → 1.825,2 | 1.717,9 → 1.880,0 | 58,2 → 54,7 |
| 4 (son) | 54 | 62,5 → 65,5 | 99,3 → 116,4 | 111,5 → 120,0 | 34,8 → 32,4 |

### Chrome 159

Yukarıdaki tarayıcı profiliyle altı senaryoda üçer gezinti yapıldı. 18 gezintide de CLS sıfırdı. Yatay taşma, ilk görsel yükleme hatası veya kaynak yanıtlarında HTTP hatası saptanmadı. Masaüstü ürün detayında LCP ortancası 64 ms arttı. Mobil emülasyonda aynı fark 4 ms oldu. Küçük örneklem ve yerel ortam nedeniyle süreler canlı siteyi temsil etmez.

| Genişlik | Adres | TTFB | LCP | Yükleme | Aktarım (bayt) |
|---|---|---:|---:|---:|---:|
| 1440 | /urunler | 144,8 → 142,9 | 184,0 → 184,0 | 164,2 → 166,0 | 1020846,0 → 1021614,0 |
| 1440 | /urunler?per_page=48 | 74,6 → 73,1 | 160,0 → 164,0 | 99,0 → 101,5 | 1306378,0 → 1307146,0 |
| 1440 | /urun/item-1 | 61,7 → 77,6 | 80,0 → 144,0 | 74,8 → 97,7 | 344417,0 → 347090,0 |
| 390 | /urunler | 67,4 → 64,4 | 96,0 → 92,0 | 80,9 → 78,8 | 434926,0 → 435694,0 |
| 390 | /urunler?per_page=48 | 75,4 → 81,1 | 112,0 → 124,0 | 95,4 → 104,1 | 500738,0 → 501506,0 |
| 390 | /urun/item-1 | 61,6 → 66,7 | 92,0 → 96,0 | 74,5 → 82,2 | 344417,0 → 347090,0 |

## 0.8.0 sonrası SQL ve ürün detayı · 19 Aralık 2026

Başlangıç kaydı 6b747c2. Karşılaştırmada aynı yerel MySQL, varsayılan ürün ayarları ve aynı katalog senaryoları kullanıldı. Süreler ms cinsindendir. Negatif fark, sürenin kısaldığını gösterir.

### Sorgu planı

- Genel toplam, ara tabloda benzersiz kimlikler üretmek yerine görünür kategori bağlantılarını ürünlerle birleştirip benzersiz ürünleri sayar. Beş kısa denemede 5.000 ürün için yalnız sayımın ortancası 11,36 → 9,04 ms oldu. Her sayfada güncel toplam alınır.
- Detayda MySQL, products_slug_unique üzerinden tek ürüne erişir. İlgili kayıt kontrolü, related_products birincil anahtarında ilk bağlantıda durur. Bağlantı varsa ayrı sorgu yalnız görünür ürünleri getirir. İlgili ürünler kapalıysa bağlantı kontrolü yapılmaz.
- Ürünün kategori kimlikleri bir kez okunur ve istekte oluşturulan görünür ağaçtan çözümlenir. Ürün görünmüyorsa medya ve özellikler yüklenmez. Test verisindeki detay sorgusu sayısı altı olarak kaldı.
- Ana sayfa ürünleri indeksli katalog sırasından seçilir. Yeni veritabanı indeksi, kalıcı önbellek veya sunucu ayarı gerekmez.

### 5.000 ürün

Her senaryoda iki ısınmayı izleyen 100 istek ve üç tur kullanıldı. Tabloda tur sonuçlarının ortancaları yer alır.

| Senaryo | 0.8.0 p50 | Yeni p50 | Fark | p95 | SQL p50 | Yeni sorgu sayısı |
|---|---:|---:|---:|---:|---:|---:|
| Düz /urunler | 35,4 | 30,7 | -13,3% | 45,9 → 38,8 | 13,2 → 10,8 | 5 |
| Düz /urunler?per_page=48 | 55,5 | 52,7 | -5,0% | 68,4 → 57,3 | 13,4 → 11,3 | 5 |
| Ağaç /urunler | 30,6 | 27,8 | -9,2% | 38,4 → 29,5 | 12,6 → 10,5 | 5 |
| Ağaç /urunler?per_page=48 | 53,4 | 50,6 | -5,2% | 62,6 → 56,6 | 13,3 → 11,2 | 5 |
| Ağaç /urunler?page=410 | 44,4 | 42,5 | -4,3% | 48,1 → 45,4 | 26,1 → 24,6 | 5 |
| Ağaç /urunler/grup-1 | 24,3 | 24,1 | -0,8% | 26,8 → 26,4 | 4,8 → 4,7 | 6 |
| Ağaç /urunler?q=missing | 19,9 | 19,8 | -0,5% | 22,1 → 21,7 | 10,1 → 10,2 | 3 |
| Ağaç /urun/item-1 | 15,8 | 12,0 | -24,1% | 17,4 → 13,0 | 5,3 → 1,6 | 6 |
| Galeri /urunler | 28,5 | 28,7 | 0,7% | 32,1 → 31,4 | 10,6 → 11,0 | 5 |
| Galeri /urunler?per_page=48 | 52,2 | 52,7 | 1,0% | 55,7 → 56,7 | 11,9 → 12,0 | 5 |

### 50.000 ürün

Karşılaştırma tablosunda her sürüm için senaryo başına tek tur ve 10 ölçüm kullanıldı. Bu boyutta p95 en yavaş örneğe karşılık gelir. Özellikle SQL süreleri önbellek ve yerel makine yüküne duyarlıdır.

| Senaryo | 0.8.0 p50 | Yeni p50 | Fark | p95 | SQL p50 | Yeni sorgu sayısı |
|---|---:|---:|---:|---:|---:|---:|
| Düz /urunler | 167,0 | 127,6 | -23,6% | 192,2 → 161,6 | 142,3 → 99,0 | 5 |
| Düz /urunler?per_page=48 | 160,4 | 137,6 | -14,2% | 167,1 → 166,6 | 115,7 → 93,1 | 5 |
| Ağaç /urunler | 180,7 | 115,2 | -36,2% | 198,4 → 153,7 | 158,9 → 95,7 | 5 |
| Ağaç /urunler?per_page=48 | 156,0 | 136,2 | -12,7% | 162,3 → 140,5 | 113,9 → 94,0 | 5 |
| Ağaç /urunler?page=410 | 152,1 | 124,9 | -17,9% | 155,5 → 132,6 | 131,9 → 107,1 | 5 |
| Ağaç /urunler/grup-1 | 45,9 | 44,0 | -4,1% | 61,5 → 45,9 | 26,2 → 25,0 | 6 |
| Ağaç /urunler?q=missing | 104,3 | 100,7 | -3,5% | 107,6 → 105,9 | 93,3 → 90,7 | 3 |
| Ağaç /urun/item-1 | 40,4 | 11,9 | -70,5% | 41,8 → 13,2 | 28,2 → 1,5 | 6 |
| Galeri /urunler | 138,8 | 106,1 | -23,6% | 190,2 → 113,5 | 119,5 → 88,5 | 5 |
| Galeri /urunler?per_page=48 | 162,1 | 130,3 | -19,6% | 167,8 → 131,4 | 120,3 → 88,5 | 5 |

İlk denemelerde MySQL yoğun galeri aşamasında ürün tablosunun satır sayısını bir olarak tahmin etti ve sayımı ürünlerden başlattı. 12 kartta üç deneme 150,5 / 151,7 / 151,5 ms sürdü. Son sorguda JOIN_ORDER ile kategori bağlantılarından başlanması istendi. EXPLAIN bu aşamada category_product indeks taramasını ve products birincil anahtar aramasını doğruladı. Aynı test 106,1 ms sürdü. Çok az aktif ürün veya ürün başına çok fazla kategori bulunan farklı veri dağılımlarında plan yeniden kontrol edilmelidir.

### Yük altında bekleme

10.000 ürünlü izole Nginx ortamında her profil 882 istek içerir. 50 ve 100 istemcili aşamalarda 360’ar istek gönderildi. Arşiv satırı önceki rapordan gelir. Tekrar satırı 0.8.0 koduyla zamanlama ölçümü eklenerek alındı. Kodun etkisi için dört süreçli tekrarı ve dört süreçli yeni sonucu karşılaştırın.

| Deneme | İstemci | p50 | p95 | p99 | İstek/sn | Bekleme p50 | Kalan TTFB p50 |
|---|---:|---:|---:|---:|---:|---:|---:|
| 0.8.0 arşiv | 50 | 834,2 | 1011,5 | 1038,7 | 53,8 | — | — |
| 0.8.0 arşiv | 100 | 1728,9 | 1825,2 | 1880,0 | 54,7 | — | — |
| 0.8.0 tekrar | 50 | 810,5 | 935,0 | 961,6 | 55,5 | 738,8 | 66,8 |
| 0.8.0 tekrar | 100 | 1674,6 | 1818,0 | 1867,8 | 56,1 | 1603,7 | 66,1 |
| Yeni, 4 süreç | 50 | 890,8 | 979,2 | 1010,0 | 52,2 | 817,9 | 69,8 |
| Yeni, 4 süreç | 100 | 1829,9 | 2006,1 | 2050,6 | 51,7 | 1754,4 | 71,6 |
| Yeni, 8 süreç | 50 | 443,4 | 623,9 | 648,2 | 92,9 | 361,3 | 77,8 |
| Yeni, 8 süreç | 100 | 914,6 | 1189,2 | 1232,9 | 94,2 | 830,0 | 80,3 |

Bekleme, Nginx’in FastCGI parametrelerini oluşturduğu an ile PHP isteğinin başlangıcı arasındaki yaklaşık süredir. Aktarım ve zamanlayıcı farklarını da içerir. İstemcinin ilk bayt süresinden her istek için bu değer çıkarıldı. Kalan süre PHP, SQL ve yanıt iletimini içerir. Ayrı ayrı hesaplanan ortancalar birebir toplanamaz.

Yerel deneyi tekrarlamak için hazırlanan ölçüm veritabanında aşağıdaki komutları sırayla çalıştırın. Varsayılan dört süreçtir.

```powershell
pwsh -NoProfile -File tests/Performance/Run-Local.ps1 -ProfileName capacity -Workers 4
pwsh -NoProfile -File tests/Performance/Run-Local.ps1 -ProfileName capacity -Workers 8
```

### Chrome 159

Aynı masaüstü ve mobil emülasyon profillerinde üçer gezintinin ortancası kullanıldı. 18 gezintide de CLS sıfırdı. Yatay taşma, ilk görsel yükleme sorunu veya HTTP kaynak hatası kaydedilmedi.

| Genişlik | Adres | TTFB | LCP | Yükleme |
|---|---|---:|---:|---:|
| 1440 | /urunler | 142,9 → 147,3 | 184,0 → 200,0 | 166,0 → 185,2 |
| 1440 | /urunler?per_page=48 | 73,1 → 88,1 | 164,0 → 128,0 | 101,5 → 109,4 |
| 1440 | /urun/item-1 | 77,6 → 60,7 | 144,0 → 92,0 | 97,7 → 74,8 |
| 390 | /urunler | 64,4 → 76,3 | 92,0 → 104,0 | 78,8 → 89,9 |
| 390 | /urunler?per_page=48 | 81,1 → 89,2 | 124,0 → 124,0 | 104,1 → 109,2 |
| 390 | /urun/item-1 | 66,7 → 60,3 | 96,0 → 88,0 | 82,2 → 74,4 |

### Değerlendirme

- 5.000 ürünle detay sayfası %24,1 hızlandı. Yoğun galeri listelerindeki medyan süreler 0,2 ve 0,5 ms arttı. 50.000 ürünlü tek turda detay süresi %70,5 azaldı. Sonuçsuz arama hâlâ yaklaşık 100 ms sürüyor.
- Chrome’da ürün detayı LCP değeri masaüstünde 52 ms, mobil emülasyonda 8 ms düştü. İlk 12 kartlı listede ise sırasıyla 16 ve 12 ms artış var. Üç gezinti gerçek kullanıcı trafiğini temsil etmez.
- Her yük profilinde 882 istek hatasız tamamlandı. Aynı dört süreçle 100 istemcide p95, 0.8.0 tekrarına göre %10,3 yükseldi. Bekleme ortancası 150,7 ms arttı. Tekil SQL kazanımı karma HTTP yükünde kapasite artışı sağlamadı.
- Yeni kodda sekiz süreç, dört sürece göre 100 istemcide p95 değerini %40,7 düşürdü. Saniyelik istek sayısı 51,7’den 94,2’ye çıktı. Yerel ölçümde ana sınırlama PHP süreçlerinin önündeki beklemeydi. Gerçek sunucuda süreç sayısını değiştirmeden önce CPU, bellek ve MySQL bağlantı kapasitesi birlikte ölçülmelidir. Canlı sunucuya ayar uygulanmadı.

## Redis olmadan katalog, arama ve kapasite · 19 Aralık 2026

Önceki değerler 8f8b636 kaydına aittir. Varsayılan ayarlar, aynı PHP ve MySQL ortamı ve aynı veri üreticileri kullanıldı. Süreler ms cinsindendir. Yüzde fark p50 süresine aittir. Negatif değer daha kısa süre demektir. Yeni genel liste ve arama ölçümleri iki ısınmanın ardından alınır. İlk arama maliyeti ayrıca ölçüldü.

### 5.000 ürün

Her senaryo üç kez çalıştırıldı. Her turda 100 isteğin p50 ve p95 değerleri alındı. Tabloda üç turun ortancası var.

| Senaryo | Önceki p50 | Yeni p50 | Fark | p95 | SQL p50 | Yeni sorgu sayısı |
|---|---:|---:|---:|---:|---:|---:|
| Düz /urunler | 30,7 | 21,2 | -30,9% | 38,8 → 29,8 | 10,8 → 1,9 | 5 |
| Düz /urunler?per_page=48 | 52,7 | 43,5 | -17,5% | 57,3 → 47,8 | 11,3 → 2,4 | 5 |
| Ağaç /urunler | 27,8 | 18,9 | -32,0% | 29,5 → 20,1 | 10,5 → 1,8 | 5 |
| Ağaç /urunler?per_page=48 | 50,6 | 41,8 | -17,4% | 56,6 → 45,2 | 11,2 → 2,5 | 5 |
| Ağaç /urunler?page=410 | 42,5 | 32,6 | -23,3% | 45,4 → 34,3 | 24,6 → 15,2 | 5 |
| Ağaç /urunler/grup-1 | 24,1 | 23,1 | -4,1% | 26,4 → 24,1 | 4,7 → 4,5 | 6 |
| Ağaç /urunler?q=missing | 19,8 | 10,3 | -48,0% | 21,7 → 14,1 | 10,2 → 0,9 | 3 |
| Ağaç /urun/item-1 | 12,0 | 11,3 | -5,8% | 13,0 → 14,4 | 1,6 → 1,5 | 6 |
| Galeri /urunler | 28,7 | 19,6 | -31,7% | 31,4 → 22,5 | 11,0 → 2,6 | 5 |
| Galeri /urunler?per_page=48 | 52,7 | 42,6 | -19,2% | 56,7 → 53,9 | 12,0 → 3,5 | 5 |

### 50.000 ürün

Senaryo başına bir turda 10 örnek kullanıldı. Bu ölçekte p95 en yavaş örnektir. Kategoriye özel sorgular önbelleğe alınmıyor. Sayfa numarası büyüdükçe atlanan satırların maliyeti devam ediyor.

| Senaryo | Önceki p50 | Yeni p50 | Fark | p95 | SQL p50 | Yeni sorgu sayısı |
|---|---:|---:|---:|---:|---:|---:|
| Düz /urunler | 127,6 | 21,1 | -83,5% | 161,6 → 24,0 | 99,0 → 1,8 | 5 |
| Düz /urunler?per_page=48 | 137,6 | 44,2 | -67,9% | 166,6 → 47,8 | 93,1 → 2,4 | 5 |
| Ağaç /urunler | 115,2 | 21,5 | -81,3% | 153,7 → 26,9 | 95,7 → 2,1 | 5 |
| Ağaç /urunler?per_page=48 | 136,2 | 42,7 | -68,6% | 140,5 → 54,6 | 94,0 → 2,5 | 5 |
| Ağaç /urunler?page=410 | 124,9 | 32,9 | -73,7% | 132,6 → 34,5 | 107,1 → 15,6 | 5 |
| Ağaç /urunler/grup-1 | 44,0 | 44,8 | 1,8% | 45,9 → 60,8 | 25,0 → 24,8 | 6 |
| Ağaç /urunler?q=missing | 100,7 | 10,0 | -90,1% | 105,9 → 10,2 | 90,7 → 0,9 | 3 |
| Ağaç /urun/item-1 | 11,9 | 11,4 | -4,2% | 13,2 → 12,8 | 1,5 → 1,5 | 6 |
| Galeri /urunler | 106,1 | 19,8 | -81,3% | 113,5 → 21,7 | 88,5 → 2,6 | 5 |
| Galeri /urunler?per_page=48 | 130,3 | 42,7 | -67,2% | 131,4 → 44,3 | 88,5 → 3,6 | 5 |

### 50.000 üründe arama

Eski kodla ayrıca ölçülen arama profili sonuçları aşağıdadır. Her aramada 10 ölçüm kullanıldı. Soğuk sütununda her istekten önce yalnızca toplamlar geçersiz kılındı. MySQL tamponları ve işletim sistemi önbelleği temizlenmedi. Sıcak sütununda önceki aramanın toplamı kullanıldı. Süreler p50 değeridir.

| Arama | Önceki | Soğuk | Sıcak | SQL önceki | SQL soğuk | SQL sıcak |
|---|---:|---:|---:|---:|---:|---:|
| Ağaç /urunler?q=missing | 101,4 | 25,8 | 10,2 | 91,1 | 16,2 | 0,9 |
| Ağaç /urunler?q=Kablo | 256,7 | 106,5 | 19,5 | 238,3 | 87,7 | 1,9 |
| Ağaç /urunler?q=PK-497 | 195,0 | 48,8 | 50,2 | 176,9 | 30,7 | 25,5 |
| Ağaç /urunler?q=ablo%20497 | 196,1 | 49,9 | 33,1 | 177,7 | 31,7 | 14,8 |

Arama adı ve kodu içinde eşleşmeye devam eder. Yüzde ve alt çizgi kullanıcı girdisinde düz metindir. İndeks aktiflik, silinme, katalog sırası, ad ve kodu kapsar. Başında joker bulunan desenler hâlâ tarama gerektirebilir. Toplam önbelleği kartları saklamaz. Dizin disk tüketimini ve güncelleme maliyetini artırır. Sürüm satırı yoğun eş zamanlı yazmalarda bekleme yaratabilir. Testler ziyaretçi okumalarına odaklandı.

### PHP süreçleri ve kuyruk

10.000 ürün, 500 kategori, 100.000 özellik ve 30.000 medya kaydı. Dört ve sekiz süreçle 882’şer istek gönderildi. Her iki profilde de hata sayısı sıfırdı. 50 ve 100 istemcili aşamaların her biri 360 istek içerdi.

| Deneme | İstemci | p50 | p95 | p99 | İstek/sn | Bekleme p50 | Kalan TTFB p50 |
|---|---:|---:|---:|---:|---:|---:|---:|
| Önceki, 4 süreç | 50 | 890,8 | 979,2 | 1010,0 | 52,2 | 817,9 | 69,8 |
| Önceki, 4 süreç | 100 | 1829,9 | 2006,1 | 2050,6 | 51,7 | 1754,4 | 71,6 |
| Önceki, 8 süreç | 50 | 443,4 | 623,9 | 648,2 | 92,9 | 361,3 | 77,8 |
| Önceki, 8 süreç | 100 | 914,6 | 1189,2 | 1232,9 | 94,2 | 830,0 | 80,3 |
| Yeni, 4 süreç | 50 | 749,0 | 909,7 | 994,4 | 59,1 | 681,2 | 61,8 |
| Yeni, 4 süreç | 100 | 1526,4 | 1707,5 | 1742,6 | 60,1 | 1463,2 | 62,1 |
| Yeni, 8 süreç | 50 | 363,2 | 489,5 | 517,5 | 113,8 | 298,0 | 62,0 |
| Yeni, 8 süreç | 100 | 755,1 | 897,5 | 933,0 | 113,0 | 692,1 | 63,5 |

PHP-CGI süreçlerinde istek başına 256 MiB sınır kullanıldı. Aşağıdaki değerler Windows işlem sayaçlarından alınmıştır. Çalışma kümesi sütunu tek bir sürecin en yüksek değeridir. Özel bellek sütunu tur sonunda tüm süreçlerin toplamıdır.

| Süreç | En yüksek çalışma kümesi (MiB) | Toplam özel bellek (MiB) |
|---|---:|---:|
| 4 | 63,8 | 77,7 |
| 8 | 63,2 | 153,5 |

Yerel ortamda PHP-FPM bulunmadığı için Linux havuz dosyasının INI yapısı ve parametre sınırları kontrol edildi. FPM ile çalışma ve gerçek sunucu bellek kapasitesi doğrulanmadı. Kurulum ve boyutlandırma notları [yayın belgesinde](../deployment/NATRO_DEPLOYMENT.md) yer alır.

### Chrome

Aynı altı senaryoda üçer gezinti yapıldı. Toplam 18 gezintinin CLS değeri sıfırdı. Listeye ait 12 gezintide ön yükleme adresi ilk kartın görüntüsüyle eşleşti ve o görsel için tek indirme kaydedildi. Yerel ölçümde ağ veya CPU yavaşlatması yoktur. İlk bayt ve LCP’deki farklar hem sunucu hem tarayıcı değişikliklerini içerir.

| Genişlik | Adres | TTFB | LCP | Yükleme |
|---|---|---:|---:|---:|
| 1440 | /urunler | 147,3 → 120,4 | 200,0 → 192,0 | 185,2 → 169,4 |
| 1440 | /urunler?per_page=48 | 88,1 → 66,8 | 128,0 → 164,0 | 109,4 → 84,3 |
| 1440 | /urun/item-1 | 60,7 → 59,7 | 92,0 → 120,0 | 74,8 → 79,5 |
| 390 | /urunler | 76,3 → 61,9 | 104,0 → 92,0 | 89,9 → 75,3 |
| 390 | /urunler?per_page=48 | 89,2 → 68,6 | 124,0 → 108,0 | 109,2 → 87,9 |
| 390 | /urun/item-1 | 60,3 → 58,4 | 88,0 → 92,0 | 74,4 → 79,2 |

### Sonuç ve sınırlar

- Tekrarlanan 12 kartlı ağaç listesi 5.000 üründe %32, 50.000 üründe %81,3 daha kısa sürdü. 50.000 üründe önbellek dışındaki kategori sayfası 44,0 → 44,8 ms oldu. 5.000 üründe ürün detayı p95 değeri 13,0 → 14,4 ms yükseldi.
- 100 istemcide aynı süreç sayısıyla p95 dört süreçte %14,9, sekiz süreçte %24,5 azaldı. Sekiz süreçte tur sonundaki toplam özel bellek yaklaşık iki katına çıktı. Kuyruk hâlâ gecikmenin en büyük bölümünü oluşturuyor.
- Mobil 12 ve 48 kartlı listelerin LCP medyanı 12 ve 16 ms azaldı. Masaüstünde 48 kartlı listede 36 ms, ürün detayında 28 ms artış görüldü. Üçer yerel ölçümden canlı kullanıcı deneyimi hakkında kesin sonuç çıkarılamaz.
- Katalog ölçümünde CATALOG_COLD=1 toplamların her istekte yeniden hesaplanmasını sağlar. CATALOG_SEARCH_PROFILE=1 arama senaryolarını seçer. 50.000 ürün için CATALOG_LARGE=1 ve 10 örnek için CATALOG_SAMPLES=10 kullanıldı. Yalnızca ayrılmış test veritabanında çalıştırılmalıdır.

## 0.9.0 · 19 Aralık 2026

Önceki kayıt 917b34b. Süreler ms cinsindendir. Yeni ölçümler yalnızca yerel MySQL, Chrome, Nginx ve Windows PHP-CGI ortamını kapsar.

### Yazma işlemleri

Her bağlantı ayrı 20 ürünü güncelledi. Her işlem geri alındı. Üç turda bağlantı başına 60 işlem ölçüldü. Sütunlar tur ortancalarını gösterir. Bağlantılar 16 sayaç satırına dağıtılır. Aynı satıra düşen bağlantılar sıraya girebilir.

| Bağlantı | p50 | p95 | İşlem/sn |
|---|---:|---:|---:|
| 1 | 5,0 → 4,2 | 6,9 → 6,1 | 179,4 → 205,4 |
| 4 | 9,7 → 6,2 | 14,5 → 8,7 | 369,2 → 579,3 |
| 8 | 20,1 → 7,1 | 29,2 → 17,1 | 370,8 → 928,6 |

### 5.000 ürün

Üç tur ve tur başına 100 örnek kullanıldı.

| Senaryo | Önceki p50 | Yeni p50 | Fark | p95 | SQL p50 | Yeni sorgu sayısı |
|---|---:|---:|---:|---:|---:|---:|
| Düz /urunler | 21,2 | 20,9 | -1,4% | 29,8 → 25,3 | 1,9 → 1,9 | 5 |
| Düz /urunler?per_page=48 | 43,5 | 44,1 | 1,4% | 47,8 → 48,9 | 2,4 → 2,6 | 5 |
| Ağaç /urunler | 18,9 | 19,6 | 3,7% | 20,1 → 21,1 | 1,8 → 1,9 | 5 |
| Ağaç /urunler?per_page=48 | 41,8 | 43,0 | 2,9% | 45,2 → 49,3 | 2,5 → 2,6 | 5 |
| Ağaç /urunler?page=410 | 32,6 | 33,3 | 2,1% | 34,3 → 36,2 | 15,2 → 15,5 | 5 |
| Ağaç /urunler/grup-1 | 23,1 | 23,5 | 1,7% | 24,1 → 25,1 | 4,5 → 4,6 | 6 |
| Ağaç /urunler?q=missing | 10,3 | 10,2 | -1,0% | 14,1 → 11,1 | 0,9 → 1,0 | 3 |
| Ağaç /urun/item-1 | 11,3 | 11,9 | 5,3% | 14,4 → 13,6 | 1,5 → 1,5 | 6 |
| Galeri /urunler | 19,6 | 20,3 | 3,6% | 22,5 → 22,1 | 2,6 → 2,7 | 5 |
| Galeri /urunler?per_page=48 | 42,6 | 43,4 | 1,9% | 53,9 → 45,7 | 3,5 → 3,8 | 5 |

### 50.000 ürün

Senaryo başına 10 örnek kullanıldı.

| Senaryo | Önceki p50 | Yeni p50 | Fark | p95 | SQL p50 | Yeni sorgu sayısı |
|---|---:|---:|---:|---:|---:|---:|
| Düz /urunler | 21,1 | 20,5 | -2,8% | 24,0 → 25,6 | 1,8 → 2,0 | 5 |
| Düz /urunler?per_page=48 | 44,2 | 42,7 | -3,4% | 47,8 → 43,6 | 2,4 → 2,6 | 5 |
| Ağaç /urunler | 21,5 | 18,9 | -12,1% | 26,9 → 21,8 | 2,1 → 2,0 | 5 |
| Ağaç /urunler?per_page=48 | 42,7 | 40,6 | -4,9% | 54,6 → 43,9 | 2,5 → 2,7 | 5 |
| Ağaç /urunler?page=410 | 32,9 | 33,7 | 2,4% | 34,5 → 35,6 | 15,6 → 17,0 | 5 |
| Ağaç /urunler/grup-1 | 44,8 | 45,1 | 0,7% | 60,8 → 48,2 | 24,8 → 26,2 | 6 |
| Ağaç /urunler?q=missing | 10,0 | 10,0 | 0,0% | 10,2 → 10,4 | 0,9 → 1,0 | 3 |
| Ağaç /urun/item-1 | 11,4 | 11,2 | -1,8% | 12,8 → 11,4 | 1,5 → 1,5 | 6 |
| Galeri /urunler | 19,8 | 19,5 | -1,5% | 21,7 → 20,5 | 2,6 → 2,7 | 5 |
| Galeri /urunler?per_page=48 | 42,7 | 42,1 | -1,4% | 44,3 → 42,8 | 3,6 → 3,9 | 5 |

### Eş zamanlı HTTP yükü

Önceki kayıt ile aynı 10.000 ürünlü veri seti kullanıldı. Yeni sunucu profili Laravel ayar ve rota önbelleği ile Nginx least_conn içerir. Her süreç profilinde 882 istek gönderildi.

| PHP süreci | İstemci | p95 | İstek/sn |
|---|---:|---:|---:|
| 4 | 50 | 909,7 → 649,3 | 59,1 → 78,8 |
| 4 | 100 | 1707,5 → 1290,7 | 60,1 → 77,4 |
| 8 | 50 | 489,5 → 336,1 | 113,8 → 149,8 |
| 8 | 100 | 897,5 → 679,7 | 113,0 → 151,0 |

### Chrome

Her senaryo beş kez gezildi. Tarayıcı önbelleği kapalıydı. LCP ve ilk bayt değerleri ortancadır. İlk ürün görseliyle ön yükleme adresinin aynı olduğu ve tek indirme yapıldığı kontrol edildi. Örnek galeri dosyaları yerel ölçüm sunucusundan gelir.

| Genişlik | Adres | İlk bayt | LCP |
|---|---|---:|---:|
| 1440 | /urunler | 62,5 → 46,6 | 92,0 → 128,0 |
| 1440 | /urunler?per_page=48 | 70,0 → 67,1 | 108,0 → 100,0 |
| 1440 | /urun/item-1 | 58,3 → 42,2 | 84,0 → 68,0 |
| 390 | /urunler | 58,5 → 53,2 | 88,0 → 80,0 |
| 390 | /urunler?per_page=48 | 66,2 → 66,1 | 104,0 → 100,0 |
| 390 | /urun/item-1 | 58,8 → 42,0 | 88,0 → 64,0 |

Masaüstünde 12 kartlı listenin LCP medyanı 36 ms arttı. 48 kartlı liste 8 ms, detay 16 ms iyileşti. CSS aktarımı derleme çıktısında 94,2 kB’den 51,0 kB’ye düştü. Soğuk Kablo araması 106,5 → 105,5 ms sürdü. Canlı hosting kapasitesi ölçüm kapsamı dışındadır.


## Yayın hazırlığı düzeltmeleri

Yerel MySQL 8.4, Nginx ve dört Windows PHP-CGI süreci kullanıldı. İzole ölçüm şeması güncellendi ve Blade görünümleri ısıtıldı. Mevcut katalog kayıtları ve görseller korundu. Son turda önbellek ve oturum sürücüleri veritabanıydı. İstemciler kendi oturum çerezlerini sakladı.

| Eş zamanlı istemci | İstek | Hata | p50 | p95 | İstek/sn |
|---:|---:|---:|---:|---:|---:|
| 50 | 360 | 0 | 738,0 ms | 837,1 ms | 61,7 |
| 100 | 360 | 0 | 1.477,5 ms | 1.703,7 ms | 61,7 |

Önceki 0.9.0 tablosundaki dört süreçli p95 değerleri 649,3 ve 1.290,7 ms idi. Oturum ve önbellek sürücüleri farklı olduğundan bu fark doğrudan kod gerilemesi olarak ölçülemez. Son turda PHP öncesi bekleme p95 değeri 50 istemcide 772,8 ms, 100 istemcide 1.635,7 ms ölçüldü.

5.000 ürünlü test süreci ölçümünde her senaryo için 10 örnek kullanıldı. 410. sayfanın toplam medyanı 32,7 → 29,3 ms, SQL medyanı 15,7 → 11,8 ms oldu. Hiyerarşik 12 kartlı liste 18,5 → 19,2 ms, ürün detayı 11,3 → 11,6 ms ölçüldü. 48 kartlı galeri 41,6 → 55,1 ms ile bu turda yavaşladı. Soğuk site haritası ve teknik denetim 5.305 adres için sırasıyla 118,7 ve 680,4 ms sürdü. Tekrar sitemap isteğinin katalog sorgularını çalıştırmadığı regresyon testiyle doğrulandı.

Windows tarayıcı erişimi URL politikası nedeniyle durduruldu. Bu tur için yeni mobil ve masaüstü görsel onayı veya LCP ölçümü bulunmuyor.
