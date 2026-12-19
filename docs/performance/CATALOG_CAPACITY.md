# Ürün listeleme ve kapasite · 19 Aralık 2026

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
