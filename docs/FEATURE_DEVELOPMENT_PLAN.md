# Mevcut Özellikleri Geliştirme ve Özelleştirme Planı

Bu belge onay bekleyen önerileri içerir. Her madde bağımsız olarak onaylanabilir. Bu çalışma kapsamında duyurular modülü oluşturulur. Aşağıdaki ek geliştirmeler, ilgili madde onaylandığında uygulanır.

## Önerilen uygulama sırası

| Kod | Öncelik | Alan | Öneri | Tamamlanma ölçütü |
| --- | --- | --- | --- | --- |
| G01 | 1 | Yayın hazırlığı | Panelde eksik firma, logo, iletişim, sosyal bağlantı ve SEO ayarlarını gösteren bir hazırlık listesi | Her kontrol kaynağını ve düzenleme bağlantısını gösterir. Gerçek SMTP teslimi ayrı bir yönetici eylemiyle onaylı alıcıya denenir. |
| G02 | 1 | Kuyruk ve işlemler | Mevcut aktarım, medya ve yedekleme kayıtlarından iş durumu özeti | Bekleyen, çalışan ve hatalı işler görülebilir. İzinler ve mevcut tekrar deneme kuralları korunur. Natro sınırları hesap açıldıktan sonra doğrulanır. |
| G03 | 1 | Ürün düzenleme | Filament ürün formunda zorunlu bilgi, medya ve SEO alanlarının tamamlanma özeti | Eksik alan ilgili bölüme yönlendirir. Taslak kaydetme ve yayın kuralları açık olur. İsteğe bağlı alanlar yayını kendiliğinden engellemez. |
| G04 | 2 | Medya yönetimi | Görsel sırası, kapak, alt metin ve eksik dönüşüm durumunu tek görünümde düzenleme | Ürün ve medya UUID eşleşmesi korunur. Başarısız kayıtta eski görsel kaybolmaz. Dönüşüm yenileme yalnızca seçilen dosyalarda çalışır. |
| G05 | 2 | İçe ve dışa aktarma | Başlık eşleme önizlemesi, örnek satır doğrulama ve indirilebilir hata listesi | Yönetici ürün yazmadan eşleme sonucunu görür. Hatalı satırların yeniden gönderiminde mevcut kontrol noktaları ve UUID kuralları kullanılır. |
| G06 | 2 | SEO yönetimi | Mevcut denetim bulgularına göre filtreleme ve seçili alanlarda toplu düzenleme önizlemesi | Değişecek değerler onaydan önce gösterilir. Özel canonical ve paylaşım alanları yönetici seçimiyle korunur. |
| G07 | 2 | Ana sayfa | Bölüm görünürlüğü ve sırası, duyuru sayısı ve ürün seçkisi ayarları | Filament ayarları üzerinden düzenlenir. Boş bölümler düzgün kapanır. Mobil görünüm ve mevcut renkler korunur. |
| G08 | 2 | Duyurular | Yayın başlangıç/bitiş tarihi, duyuru önizlemesi ve mevcut ürün/katalogdan bağlantı seçimi | Yayın sınırları uygulama saat dilimiyle test edilir. Silinen veya pasif hedefler için açık davranış belirlenir. |
| G09 | 3 | Katalog ve referanslar | Dosya kullanılabilirliği, kapak/alternatif metin ve bağlantı durumu denetimi | Hatalı dosya veya bağlantı düzenleme ekranında işaretlenir. Harici hedeflere toplu istek için süre ve sıklık sınırı konur. |
| G10 | 3 | Elle yedekleme | Geçmişte arama/filtreleme, boyut ve doğrulama özeti | Yalnızca yetkili kullanıcı indirme ve silme yapar. Saklama süresi veya toplu silme ayrıca onaylanır. |
| G11 | 3 | Yönetim paneli | Role uygun başlangıç ekranı ve kaydedilmiş tablo görünümü seçenekleri | Her kullanıcı yalnız yetkili olduğu modülleri görür. Sütun, sıralama ve filtre tercihlerinin kapsamı açık olur. |
| G12 | 3 | Ziyaretçi deneyimi | Ürün araması, kategori gezinmesi ve teklif akışının ölçümle iyileştirilmesi | Önce mevcut davranış ölçülür. Aynı veri ve yükle p95, sorgu ve bellek karşılaştırılır. Telefon görünümü ve klavye erişimi doğrulanır. |

## Uygulama yaklaşımı

Her madde için önce mevcut ekran, veri ve iş kuralları incelenir. Ardından en küçük uygulanabilir kapsam ve gerekiyorsa şema değişikliği belirlenir. Filament 5, Laravel 13 ve mevcut paketler önceliklidir. Yeni bağımlılık gereksinimi ayrıca gerekçelendirilir.

G01 ve G02, hosting ve içerik hazırlığının görünür olmasını sağlar. G03–G06 ürün, medya ve veri yönetimine odaklanır. G07 ve G08 ziyaretçi sunumunu özelleştirir. G09–G12 günlük yönetim ve ölçülebilir ziyaretçi iyileştirmelerini kapsar.

## Kabul ve doğrulama

Her geliştirme için izinli ve izinsiz erişim, doğrulama, kayıt hatası ve mevcut iş akışlarına uyum kontrol edilir. Ön yüz değişiklikleri masaüstü ve telefonda, yönetim ekranları açık ve koyu temada incelenir. Kapasite testleri açıkça etkinleştirilir. Normal Pest koşusunda 5.000 ürün veya 10.000 görsel oluşturulmaz.

Veri taşıması gerekiyorsa mevcut kayıtları koruyan geçiş ve geri dönüş koşulları uygulamadan önce açıklanır. Canlı hesap veya gerçek gönderim gerektiren kontrollerin sonucu ayrıca kaydedilir. Yalnızca testlerle doğrulanan tamamlanmış değişiklikler yayımlanır.
