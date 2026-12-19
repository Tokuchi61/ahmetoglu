# Savunma incelemesi

- Tamamlandı · Orta · ProductFilterRequest ve ProductListingService artık aşırı büyük sayfa girdilerini ilk sayfaya çevirir. Doğrulanmış değer doğrudan sayfalayıcıya verilir. Negatif, sıfır ve taşma sınırı test edildi.
- Tamamlandı · Orta · HandlePublicSiteSettings normal ve bakım yanıtlarında nosniff, SAMEORIGIN ve strict-origin-when-cross-origin gönderir. Farklı alan adından çerçeve içine alma bu sayfalarda engellenir. Statik dosyalar, panel ve sunucu hata yanıtları ayrıca doğrulanmalı.
- Kısmen Tamamlandı · Yüksek · Mevcut rol ve izin, son yönetici, CSRF yapılandırması, iletişim hız sınırı, başlık girdileri, HTML temizleme ve medya kuralları kaynak ve regresyon düzeyinde incelendi. Gerçek sunucu, SMTP ve dış sistemlere istek gönderilmedi.
- Tamamlandı · Orta · catalog:media-report yalnızca ürün ve kategori disklerindeki eksik asılları ve medya kaydı olmayan sayısal klasörleri bildirir. Klasör içinde fazladan tekil dosyaları veya dönüştürme kalitesini denetlemez. Dosya silmez.

Üretim ortamı ve gerçek kullanıcı oturumları denetlenmedi. Bu inceleme sızma testi değildir.
