# Ölçüm karşılaştırması

İlk ve son çalışma aynı veri dağılımı ve ölçüm koduyla yapıldı. Her satırda önceki ve sonraki değer ile göreli değişim gösterilir. Zamanlar ms, bellek MiB. Pozitif süre farkı yavaşlamadır. Tek turun uç değerlerinden kesin neden çıkarılamaz.

| Senaryo | p50 | p95 | p99 | Ortalama | SQL | Sorgu | HTML bayt | Bellek |
|---|---|---|---|---|---|---|---|---|
| Düz /urunler | 41.2 → 42.2 (2.4%) | 46.9 → 65.1 (38.8%) | 51.5 → 67.0 (30.1%) | 42.0 → 46.6 (11.0%) | 22.8 → 23.1 (1.3%) | 5 → 5 (0.0%) | 47823 → 47823 (0.0%) | 0.51 → 0.51 (0.0%) |
| Düz /urunler?per_page=48 | 65.0 → 63.9 (-1.7%) | 91.7 → 91.3 (-0.4%) | 100.9 → 101.6 (0.7%) | 72.0 → 68.0 (-5.6%) | 23.8 → 23.5 (-1.3%) | 5 → 5 (0.0%) | 116491 → 116491 (0.0%) | 1.06 → 1.06 (0.0%) |
| Ağaç /urunler | 38.9 → 40.2 (3.3%) | 42.9 → 58.2 (35.7%) | 63.0 → 62.1 (-1.4%) | 40.0 → 44.3 (10.7%) | 22.3 → 23.2 (4.0%) | 5 → 5 (0.0%) | 43347 → 43347 (0.0%) | 0.49 → 0.49 (0.0%) |
| Ağaç /urunler?per_page=48 | 61.5 → 61.7 (0.3%) | 90.0 → 86.4 (-4.0%) | 92.6 → 90.7 (-2.1%) | 67.6 → 64.5 (-4.6%) | 23.2 → 23.3 (0.4%) | 5 → 5 (0.0%) | 111879 → 111879 (0.0%) | 1.04 → 1.04 (0.0%) |
| Ağaç /urunler?page=410 | 49.1 → 40.9 (-16.7%) | 62.3 → 56.0 (-10.1%) | 63.6 → 60.7 (-4.6%) | 49.9 → 42.6 (-14.6%) | 28.8 → 23.5 (-18.4%) | 5 → 5 (0.0%) | 44018 → 44018 (0.0%) | 0.50 → 0.50 (0.0%) |
| Ağaç /urunler/grup-1 | 23.0 → 22.3 (-3.0%) | 30.2 → 23.7 (-21.5%) | 31.5 → 27.2 (-13.7%) | 24.3 → 22.7 (-6.6%) | 4.5 → 4.4 (-2.2%) | 6 → 6 (0.0%) | 46344 → 46344 (0.0%) | 0.46 → 0.46 (0.0%) |
| Ağaç /urunler?q=missing | 18.8 → 18.5 (-1.6%) | 20.7 → 19.5 (-5.8%) | 22.9 → 19.9 (-13.1%) | 19.1 → 18.7 (-2.1%) | 9.6 → 9.5 (-1.0%) | 3 → 3 (0.0%) | 19035 → 19035 (0.0%) | 0.31 → 0.31 (0.0%) |
| Ağaç /urun/item-1 | 17.2 → 14.9 (-13.4%) | 22.8 → 16.3 (-28.5%) | 24.0 → 21.4 (-10.8%) | 17.6 → 15.3 (-13.1%) | 6.2 → 5.3 (-14.5%) | 6 → 6 (0.0%) | 19543 → 19543 (0.0%) | 0.37 → 0.37 (0.0%) |
| Galeri /urunler | 30.4 → 28.9 (-4.9%) | 37.1 → 41.3 (11.3%) | 40.6 → 42.8 (5.4%) | 31.2 → 31.5 (1.0%) | 12.2 → 12.1 (-0.8%) | 5 → 5 (0.0%) | 43347 → 43347 (0.0%) | 0.49 → 0.49 (0.0%) |
| Galeri /urunler?per_page=48 | 50.1 → 50.8 (1.4%) | 52.3 → 53.3 (1.9%) | 55.4 → 54.5 (-1.6%) | 50.4 → 51.1 (1.4%) | 12.6 → 12.7 (0.8%) | 5 → 5 (0.0%) | 111879 → 111879 (0.0%) | 1.04 → 1.04 (0.0%) |

Harita 190,5 → 69,6 ms (%63,5 düşüş), bellek 1,65 → 0,48 MiB. Denetim 605,9 → 613,5 ms (%1,3 artış). Aynı 5.303 adres tarandı. Hiyerarşik 12 kartta p95 artışı var. Ara turda düzenli ifade SQL medyanını 22,3 → 25,0 ms yaptı. Son sürümde 23,2 ms ölçüldü. Başlangıçta ve son turda EXPLAIN aynı erişim türlerini gösterdi. Genel hızlanma iddiası için tekrar gerekir.

CSS 93.807 ve JS 4.182 bayt olarak kaldı. Görsel dosyalar değiştirilmedi. Gerçek aktarım boyutu, Lighthouse, tarayıcı deneyimi ve satır kapsamı ölçülmedi. HTTP karşılaştırması için [yük raporuna](STRESS_TEST_RESULTS.md) bakın.
