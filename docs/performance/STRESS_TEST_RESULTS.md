# Sınırlı yerel yük testi

Nginx 1.28.2, dört PHP 8.5 FastCGI süreci, MySQL, Windows ve Node fetch. Her turda dokuz GET rotası, her basamakta 54 istek, 40 ms bekleme. Her iki turda da 324 isteğin tamamı durum ve metin kontrolünü geçti. Ortalama, yüzdelikler ve ilk başlığa kadar geçen yaklaşık süre ms cinsindendir. Son sütunda artış daha yüksek verim demektir.

| İstemci | Ortalama | p50 | p95 | p99 | Başlık p50 | İstek/sn |
|---|---|---|---|---|---|---|
| 1 | 149.3 → 83.7 (-43.9%) | 87.6 → 85.3 (-2.6%) | 785.1 → 118.8 (-84.9%) | 1256.3 → 136.5 (-89.1%) | 87.1 → 84.7 (-2.8%) | 5.1 → 7.7 (51.0%) |
| 4 | 104.2 → 102.7 (-1.4%) | 106.5 → 113.9 (6.9%) | 152.3 → 155.2 (1.9%) | 179.5 → 205.3 (14.4%) | 105.5 → 112.7 (6.8%) | 25.9 → 26.5 (2.3%) |
| 10 | 205.1 → 205.2 (0.0%) | 191.9 → 196.1 (2.2%) | 322.8 → 301.8 (-6.5%) | 372.5 → 392.0 (5.2%) | 191.4 → 195.2 (2.0%) | 35.0 → 36.2 (3.4%) |
| 20 | 408.4 → 403.0 (-1.3%) | 436.2 → 450.1 (3.2%) | 560.3 → 555.5 (-0.9%) | 611.6 → 589.2 (-3.7%) | 435.5 → 449.4 (3.2%) | 36.2 → 36.6 (1.1%) |
| 4 | 98.9 → 98.1 (-0.8%) | 108.3 → 109.7 (1.3%) | 147.1 → 141.2 (-4.0%) | 149.6 → 152.8 (2.1%) | 107.6 → 109.4 (1.7%) | 27.2 → 27.5 (1.1%) |
| 1 | 83.0 → 83.8 (1.0%) | 86.3 → 87.5 (1.4%) | 115.3 → 124.8 (8.2%) | 149.8 → 181.3 (21.0%) | 85.6 → 86.8 (1.4%) | 7.7 → 7.6 (-1.3%) |

İlk turda derlenmiş görünüm ve dosya önbellekleri soğuktu. Son tur bu verileri kullandı. İlk satır doğrudan hız kazancı sayılmamalı. Son tek istemcili aşamada toparlanma gözlendi. 20 istemcide p95 500 ms hedefi karşılanmadı. PHP süreçlerinin tur sonundaki toplam CPU süresi 13,45 → 13,09 saniye, çalışma kümesi yaklaşık 252 → 252 MiB idi. Bunlar tepe yük değildir.

Bu kısa koşu kapasite garantisi vermez. Görseller yerine sentetik kayıtlar kullanıldı. Uzun süreli bellek büyümesi, ağ aktarımı, eş zamanlı yönetim paneli ve 50–100 istemcili yük ölçülmedi.
