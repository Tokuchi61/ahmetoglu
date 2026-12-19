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
