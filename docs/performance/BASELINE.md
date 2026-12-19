# Başlangıç ölçümü

0.7.0 / 12c173a · MySQL · Pest · 5.000 ürün, 300 kategori, iki ısınma ve 100 istek. Süreler ms, SQL sütunu ortanca toplam sorgu süresi.

~~~text
Düz /urunler p50=41.2 p95=46.9 p99=51.5 ort=42.0 SQL=22.8 ms sorgu=5 HTML=47823 B bellek=0.51 MiB
Düz /urunler?per_page=48 p50=65.0 p95=91.7 p99=100.9 ort=72.0 SQL=23.8 ms sorgu=5 HTML=116491 B bellek=1.06 MiB
Plan category_product range PRIMARY 300 Using where; Using index; Start temporary
Plan products eq_ref PRIMARY 1 Using where; End temporary
Plan category_product range PRIMARY 300 Using where; Using index; Using temporary; Using filesort; Start temporary
Plan products eq_ref PRIMARY 1 Using where; End temporary
Ağaç /urunler p50=38.9 p95=42.9 p99=63.0 ort=40.0 SQL=22.3 ms sorgu=5 HTML=43347 B bellek=0.49 MiB
Ağaç /urunler?per_page=48 p50=61.5 p95=90.0 p99=92.6 ort=67.6 SQL=23.2 ms sorgu=5 HTML=111879 B bellek=1.04 MiB
Ağaç /urunler?page=410 p50=49.1 p95=62.3 p99=63.6 ort=49.9 SQL=28.8 ms sorgu=5 HTML=44018 B bellek=0.50 MiB
Ağaç /urunler/grup-1 p50=23.0 p95=30.2 p99=31.5 ort=24.3 SQL=4.5 ms sorgu=6 HTML=46344 B bellek=0.46 MiB
Ağaç /urunler?q=missing p50=18.8 p95=20.7 p99=22.9 ort=19.1 SQL=9.6 ms sorgu=3 HTML=19035 B bellek=0.31 MiB
Ağaç /urun/item-1 p50=17.2 p95=22.8 p99=24.0 ort=17.6 SQL=6.2 ms sorgu=6 HTML=19543 B bellek=0.37 MiB
Galeri /urunler p50=30.4 p95=37.1 p99=40.6 ort=31.2 SQL=12.2 ms sorgu=5 HTML=43347 B bellek=0.49 MiB
Galeri /urunler?per_page=48 p50=50.1 p95=52.3 p99=55.4 ort=50.4 SQL=12.6 ms sorgu=5 HTML=111879 B bellek=1.04 MiB
Harita 5303 adres 190.5 ms sorgu=14 ek bellek=1.65 MiB
Denetim 5303 adres 605.9 ms sorgu=25 ek bellek=5.33 MiB
~~~
