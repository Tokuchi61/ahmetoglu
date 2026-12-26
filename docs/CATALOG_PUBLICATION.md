# Yerelden katalog yayını

Ürünler yerel yönetim panelinde oluşturulur ve kontrol edilir. Hosting yayını için SQL ve görsel ZIP birlikte hazırlanır. Panelde ürün içe/dışa aktarma, Excel/CSV yükleme ve ürün aktarım kuyrukları bulunmaz. Bu yayın yöntemi cron gerektirmez. Bağımsız site bakımı, SEO ve yedekleme görevleri bu değişikliğin dışındadır.

## Katalog düzeni

- Aynı modelin güç, akım, ölçü, kutup, renk veya benzeri seçenekleri tek ürünün açıklamasındaki seçenek tablosunda, kendi ürün kodu ve özellikleriyle tutulur. Farklı işlev veya yapıya sahip modeller birleştirilmez; katalogda olmayan seçenek kombinasyonları üretilmez.
- Kategoriler marka adına göre ayrılmaz. Ürün türüne göre sade bir ağaç kullanılır; marka ve seri ürün bilgisinde yer alır. Hazırlanan katalog için hedef 6 ana ve 18 alt kategoridir.
- Görsel eşleştirmesinde ürün kodu ve işlev doğrulanır. Üreticinin doğrulanmış yüksek çözünürlüklü görseli veya PDF içindeki özgün görsel kullanılır. Teknik tablo ekran görüntüsü ürün fotoğrafı sayılmaz. Düşük çözünürlüklü kaynak büyütülerek kaliteli diye sunulmaz. Kesin eşleştirilemeyen ürünler inceleme için taslak tutulur.
- Site ürün vitrini olarak kalır; fiyat, stok, sepet ve sipariş eklenmez.

## Paket hazırlama

Yerel proje dizininde, her seferinde yeni bir çıktı klasörü seçerek çalıştırın:

```powershell
php artisan catalog:build-publication "C:/Users/Selman/Desktop/kataloglar/yayin-2026-12-26" --no-interaction
```

Komut yerel MySQL/MariaDB ortamında çalışır. Yerel katalog kayıtlarını değiştirmez. Asıl dosya özetlerini, ürün/medya UUID sahipliğini ve yerelde üretilmiş görsel dönüşümlerini doğrular. Eksik veya bozuk medya varsa tamamlanmış paket yayımlamaz. Silinmiş kayıtlar da korunur; etkin olmayan ürünler SQL'de etkinleştirilmez.

Çıktılar:

1. `00_ESKI_KATALOG_VERILERINI_SIL.sql`: mevcut ürünleri, kategori ağacını ve bunlara ait medya, eski adres ve görüntülenme kayıtlarını siler. Hesaplar, roller, site ayarları, sayfalar, referanslar ve katalog PDF kayıtları korunur. Fiziksel dosyaları silmez.
2. `01_KATALOG.sql`: kategori, ürün, seçenek açıklamaları, teknik özellikler, SEO ve bağlı medya kayıtları.
3. `02_GORSELLER_VE_BELGELER.zip`: özgün görseller, WebP küçük/detay dönüşümleri, duyarlı görseller ve varsa ürün belgeleri.
4. `03_DOGRULAMA.json`: kayıt sayıları, ürün/medya UUID bağlantıları, dosya ve paket SHA-256 değerleri.
5. `04_KURULUM.txt`: bu kılavuzun paket içindeki kopyası.

Medya ID'si hostingde otomatik atanır. Ürün UUID'si ve kayıtlı depolama klasörü korunur; diğer içeriklerin medya ID'leriyle çakışmaz. Yerel kullanıcı ID'leri taşınmaz.

Ürün araması açıklamadaki seçenek kodlarını da kapsar. 5.000 ürün ve 300 kategoriyle aynı arama kapasite testi değişiklik öncesi ve sonrasında beşer örnekle çalıştırıldı. Dört arama senaryosunda sayfa medyanı önce 47,1–70,4 ms, sonra 45,8–70,4 ms ölçüldü. Açıklama araması bazı sorgularda SQL süresini 8,0 ms'den 15,1 ms'ye çıkardı; sorgu sayısı değişmedi. Bu ölçüm bir hız kazanımı iddiası değildir; uzun açıklamalar, ağ ve eşzamanlı kullanıcı yükü bu küçük örneklemde ölçülmedi.

## Hostingde temiz kurulum veya yenileme

1. Hosting veritabanını ve dosyalarını yedekleyin. Siteyi bakım moduna alın; katalog yazma işlemlerini durdurun. Aynı uygulama sürümünü ve şemasını kullanın. Yeni kodu yükleyip `php artisan migrate --force --no-interaction` çalıştırın. Eski aktarım işleyicilerini durdurun; migration eski aktarım tablolarını ve ilgili kuyruk kayıtlarını kaldırır.
2. ZIP'i **`storage/app/public`** içine açın. Sonuç `storage/app/public/images/product/...`, `images/category/...`, `images/optimized/...` ve varsa `documents/product/...` olmalıdır. Ek bir ZIP klasörü katmanı oluşturmayın. FTP ile açılmış dosyalar da bu konuma yüklenebilir. `public/storage` bağlantısı aynı dizini göstermelidir.
3. phpMyAdmin'de doğru veritabanını seçin. Önce **00** temizlik SQL'ini, ardından aynı paketin **01** katalog SQL'ini çalıştırın. İlk dosya ürün ve kategori verilerini kalıcı siler. SQL dosyalarını web klasörüne yüklemeyin. İşlem hata verirse siteyi açmadan hatayı giderin ve yedekten geri dönün.
4. `php artisan optimize:clear`, `php artisan settings:clear-cache` ve `php artisan seo:refresh-cache --no-interaction` çalıştırın. Siteyi açıp ürün, kategori, arama ve galeriyi kontrol edin. Bu katalog yayını için ürün işleyicisi veya cron eklemeyin.
5. Yeniden yayınlamada yeni paketin SQL ve ZIP dosyalarını birlikte kullanın; **00 → 01** sırasını yineleyin. Eski görseller yedek ve doğrulama tamamlandıktan sonra ayrıca temizlenebilir; temizlik SQL'i fiziksel dosya silmez.
