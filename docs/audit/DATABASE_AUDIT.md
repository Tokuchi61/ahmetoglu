# MySQL ve veri erişimi

19 Aralık 2026 · Laravel Boost şeması ve 5.000 ürünlü EXPLAIN incelemesi

| Öncelik | Bulgu ve konum | Karar ve doğrulama | Durum |
|---|---|---|---|
| Yüksek | CategoryTreeService her kategori açıklamasını belleğe alıyordu. | Yalnızca seçili adresin açıklaması alınır. AuditRegressionTest başlığın korunmasını denetler. | Tamamlandı |
| Orta | Category::parentOptions tüm model alanlarını yüklüyordu. | Hiyerarşi için üç sütun ve ham sonuçlar yeterli. Kategori döngüsü kontrolü korunur. | Tamamlandı |
| Orta | ProductListingQuery kısa açıklaması olan kayıtlarda da tam HTML döndürüyordu. | İlk baytı boşluk veya kontrol karakteri olabilecek değerlerde ve NULL durumda ayrıntı korunur. 12 ve 48 kartta sorgu sınırı beş. | Tamamlandı |
| Orta | Liste sorgusunda geçici tablo ve filesort var. | category_product üzerinde PRIMARY range ve products üzerinde PRIMARY eq_ref görüldü. Yeni indeksin faydası kanıtlanamadı. Derin sayfalarda maliyet sürebilir. | Ertelendi |
| Orta | CrawlService harita için model oluşturuyordu. | Eloquent kapsamları uygulandıktan sonra 500 satırlık ham gruplar okunur. Denetimde medya ilişkileri korunur. | Tamamlandı |

Şema değiştirilmedi. Kimlikler, silinmiş kayıtlar ve ilişki kısıtları korunur. Kalıcı katalog önbelleği eklenmedi. Görünürlük, ilişki ve medya değişikliklerinin geç yansıması riski oluşmaması için mevcut istek içi ağaç ve Spatie ayar önbelleği korundu. Eş zamanlı slug yazma yarışı ayrıca ölçülmedi.
