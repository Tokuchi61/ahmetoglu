# Yayın kontrolü

- [ ] Ortam üretim, debug kapalı, HTTPS ve güvenli oturum çerezi etkin. Gerçek alan adı ve robots tercihleri kontrol edildi.
- [ ] PHP uzantıları, OPcache, yürütme süresi ve bellek sınırı doğrulandı. İstek boyutu birden çok 5 MB görseli karşılıyor.
- [ ] Veritabanı, tüm medya, yapılandırma ve önceki sürüm için geri dönüş provası yapıldı.
- [ ] Önbellek ve oturum sürücüleri, geçici yükleme temizliği, günlük döndürme ve disk kotası doğrulandı. Redis ve sürekli işçi gerekmiyor.
- [ ] SMTP teslimi, zamanlanmış görev varsa cron, panel yetkileri, public/storage ve statik dosya sıkıştırması doğrulandı.
- [ ] Önbellek süresi uzun tutulan dosyalar yalnızca sürümlenmiş varlıklar. Gerçek cihaz ve bağlantı üzerinden ziyaretçi ve panel kontrolü tamamlandı.
- [ ] Ölçüm dizini, yapılandırma önbellekleri, yerel loglar ve test verileri yayına dahil edilmedi.
