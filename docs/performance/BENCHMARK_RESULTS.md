# Son katalog ölçümü

Pest, 5.000 ürün ve 300 kategori. Her rotada iki ısınma sonrası 100 istek. SQL toplamının ortancası ve PHP ek tepe belleği ayrı hesaplanır. Zaman birimi ms.

~~~text
Düz /urunler p50=42.2 p95=65.1 p99=67.0 ort=46.6 SQL=23.1 ms sorgu=5 HTML=47823 B bellek=0.51 MiB
Düz /urunler?per_page=48 p50=63.9 p95=91.3 p99=101.6 ort=68.0 SQL=23.5 ms sorgu=5 HTML=116491 B bellek=1.06 MiB
Plan category_product range PRIMARY 300 Using where; Using index; Start temporary
Plan products eq_ref PRIMARY 1 Using where; End temporary
Plan category_product range PRIMARY 300 Using where; Using index; Using temporary; Using filesort; Start temporary
Plan products eq_ref PRIMARY 1 Using where; End temporary
Ağaç /urunler p50=40.2 p95=58.2 p99=62.1 ort=44.3 SQL=23.2 ms sorgu=5 HTML=43347 B bellek=0.49 MiB
Ağaç /urunler?per_page=48 p50=61.7 p95=86.4 p99=90.7 ort=64.5 SQL=23.3 ms sorgu=5 HTML=111879 B bellek=1.04 MiB
Ağaç /urunler?page=410 p50=40.9 p95=56.0 p99=60.7 ort=42.6 SQL=23.5 ms sorgu=5 HTML=44018 B bellek=0.50 MiB
Ağaç /urunler/grup-1 p50=22.3 p95=23.7 p99=27.2 ort=22.7 SQL=4.4 ms sorgu=6 HTML=46344 B bellek=0.46 MiB
Ağaç /urunler?q=missing p50=18.5 p95=19.5 p99=19.9 ort=18.7 SQL=9.5 ms sorgu=3 HTML=19035 B bellek=0.31 MiB
Ağaç /urun/item-1 p50=14.9 p95=16.3 p99=21.4 ort=15.3 SQL=5.3 ms sorgu=6 HTML=19543 B bellek=0.37 MiB
Galeri /urunler p50=28.9 p95=41.3 p99=42.8 ort=31.5 SQL=12.1 ms sorgu=5 HTML=43347 B bellek=0.49 MiB
Galeri /urunler?per_page=48 p50=50.8 p95=53.3 p99=54.5 ort=51.1 SQL=12.7 ms sorgu=5 HTML=111879 B bellek=1.04 MiB
Harita 5303 adres 69.6 ms sorgu=14 ek bellek=0.48 MiB
Denetim 5303 adres 613.5 ms sorgu=25 ek bellek=5.70 MiB
~~~
