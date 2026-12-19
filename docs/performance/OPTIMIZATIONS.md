# İyileştirme kararları

- Yüksek öncelik · CrawlService harita üretiminde Eloquent nesne maliyeti kaldırıldı. 5.303 adres için 14 sorgu korunarak 190,5 ms yerine 69,6 ms ölçüldü. Model olaylarını gerektiren denetim akışı ayrıdır.
- Orta öncelik · Kategori ağacında seçilmeyen açıklamalar, seçeneklerde gereksiz sütunlar ve özetli ürünlerde uzun HTML azaltıldı. Ürün formunda ilgili ürün seçenekleri arama sırasında getirilir.
- Kısmen Tamamlandı · Katalog sorgu sayıları sabit. 12 kartlı düz ve hiyerarşik liste p95 artışları nedeniyle tekrar ölçüm öncelikli. Gerçek veriyle sıcak koşulda dönüşümlü turlar ve sorgu planları karşılaştırılmalı. Önbellek veya yeni indeks eklenmedi.
- Ertelendi · K6, Lighthouse, PHPStan ve ek geliştirme paketleri kurulmadı. Yerel yük aracı yalnızca izole GET istekleri yapar. Tarayıcıya aktarılan gerçek medya boyutu bilinmiyor.
