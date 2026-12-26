# Değişiklik Günlüğü

Bu dosya uygulamanın tamamlanmış değişikliklerini sürüm ve tarih bazında kaydeder. Uygulama sürümünün tek kaynağı `VERSION` dosyasıdır. Sürümler en yeniden eskiye sıralanır; tarihler `YYYY-MM-DD` biçiminde ve Europe/Istanbul saat dilimine göre yazılır. Yerel sürüm hazırlığı ile GitHub üzerinde yayımlama ayrı işlemlerdir. Yayımlanmış kayıtlar geriye dönük değiştirilmez.

## [Yayımlanmamış]

### Eklenenler

- Yerel MySQL/MariaDB kataloğundan ayrı temizlik SQL'i, katalog SQL'i, özgün ve dönüştürülmüş görsellerin ZIP'i ve SHA-256 envanteri hazırlayan `catalog:build-publication` komutu eklendi. Ürün/medya UUID sahipliği ve dosya bütünlüğü doğrulanır; eksik dönüşüm veya yarım medya işleminde paket yayımlanmaz. Medya ID'si hedefte otomatik atanırken dosya klasörü korunur.
- Tek model altında seçenek tablosu, marka yerine ürün türüne göre sade kategoriler ve kaynak görsel doğrulaması kararları `docs/CATALOG_PUBLICATION.md` belgesine kaydedildi; temiz yükleme sırası açıklandı.

### Değiştirilenler

- Yönetimdeki veri işlemleri sayfası yalnızca yedeklemeye ayrıldı. Ürün araması açıklamadaki seçenek kodlarını da bulur; etkinlik ve kategori görünürlüğü korunur.
- Katalog yayını yerelde hazırlanan SQL ve görsel ZIP ile yapılır; bu işlem ürün kuyruğu veya cron gerektirmez. Bağımsız yedekleme, SEO ve medya yaşam döngüsü görevleri korunur.

### Kaldırılanlar

- Paneldeki içe/dışa aktarma formları, XLSX/CSV ve katalog ZIP aktarım servisleri, indirme rotası, aktarım komutu, modelleri ve ürün aktarım/görsel kuyrukları kaldırıldı. Yeni migration yalnızca eski aktarım tablolarını ve ilgili bekleyen/başarısız işleri temizler; katalog verisini silmez. Geri alma tablo şemasını yeniden oluşturur, silinen aktarım geçmişini geri getirmez.
- Kullanıcı onayıyla kaldırılan aktarıma ait testler SQL + ZIP geri yükleme, kimlik bütünlüğü, iptal/silme ve eski kuyruk temizliği testleriyle değiştirildi; bağımsız yedekleme ve medya güvenliği kapsamı korundu.

## [1.0.0] - 2026-12-21

### Değiştirilenler

- Uygulamanın ilk kararlı sürümü 1.0.0 olarak yayımlandı. Sürüm bilgisi ve kurulum notları güncellendi.

### Kaldırılanlar

- Ürünlerin kısa açıklama alanı formdan, veritabanından ve yeni aktarım dosyalarından kaldırıldı. Eski aktarım dosyalarında bu alan yok sayılır. Aktarım ve SEO ayarı değişiklikleri ilgili başlangıç migration dosyalarına birleştirildi. Birleştirilmiş şema temiz kurulum içindir.

### Eklenenler

- Referans kartlarının sabit görsel alanı 4:3 oranına indirilerek yüksekliği yüzde 25 azaltıldı; kırpılmadan ortalama ve ortak başlık hizası korundu.

- Referans kartlarının görsel alanı ürün kartları gibi sabit kare çerçeveye alındı. Farklı resim oranları kart yüksekliğini ve başlık hizasını değiştirmez; görseller kırpılmadan ortalanır.

- Ürün galerisi sabit kare çerçevede görselleri kırpmadan ortalar; görsel değişiminde alan yüksekliği korunur. Referans görsellerinin sabit yüksekliği ve iç dolgusu kaldırılarak kart genişliğinde, doğal oranlarında ve en fazla 320 piksel yükseklikte gösterilmesi sağlandı.

- Ürün kartı görselinin kenar birleşimi düzeltildi. Galeri küçük görselleri doğal oranlarında, sabit yükseklikte değişken genişlikle gösterilir; referanslar ana sayfa ve listede kırpılmayan ortak logo alanı kullanır.

- Ürün görsellerine eklenen kenar boşluğu kaldırıldı. Galeri, seçilen görselin doğal en-boy oranını kullanır; referans kartlarındaki yatay ve görsel dolguları azaltıldı.

- Ürün kartlarının görsel alanı kareye çevrildi ve görsellerin iç boşluğu azaltıldı. Referans logoları ana sayfada ve referans listesinde kart genişliğindeki ortak bir alanda kırpılmadan gösterilir.

- Ürün görselleri orijinalden ayrı kart, galeri ve küçük önizleme boyutlarında hazırlanır. Şeffaf kenar boşlukları temizlenir; ürün, logo oranları ve özgün dosyalar korunur. Referans ve kurumsal logolar duyarlı WebP kaynakları kullanır; mevcut görseller `images:optimize` komutuyla hazırlanabilir.

- Ürün, kategori, alt kategori, katalog ve bağlantılı referans listelerinde sayfada görünen kayıtlar sıralı ItemList olarak JSON-LD'ye eklenir. Mevcut kanonik adresler ve gezinme şeması korunur.

- HTTP hata sayfaları Türkçe içeriklerle ortak site layout'una bağlandı. Hata görünümü veritabanına ihtiyaç duymayan menü ve alt bilgiyle oluşturulur.

- Yedeklemeye public_html proje dosyaları kapsamı eklendi. Uygulama kodu, vendor, gizli ortam dosyaları ve yayın dosyaları klasör yapısıyla arşivlenir. Yedek arşivleri, geçici yedek klasörleri ve çalışma günlükleri dışlanır.

- Cron komutları veri işlemleri sayfasında kalıcı bilgi olarak gösterilir. Bekleyen veya çalışan yedek ve aktarım istekleri onaylı iptal eylemiyle durdurulabilir.

- Yedekleme, içe ve dışa aktarma başlatıldıktan sonra sunucunun proje yoluna göre kopyalanabilir cron komutları gösterilir. PHP yolu ve cron aralığı açıklamaları eklendi.

- Yönetim menüsüne Süper Yöneticiye özel Önbellek Yönetimi eklendi. Ayarlar, uygulama, yetki, yapılandırma, rota, görünüm, olay, panel bileşeni ve ikon önbellekleri ayrı ayrı veya birlikte temizlenebilir.

- Katalog ZIP içe ve dışa aktarımında kategori, ürün, medya ve site ayarı kapsamı panelden veya Artisan komutundan seçilebilir. Veri dosyaları, yedek geçmişi ve bitmiş aktarım kayıtları için onaylı silme eylemleri eklendi.

- Kategori ağacı, ürünler, ürün ve kategori medyası, teknik belgeler ve site ayarları için doğrulamalı katalog ZIP aktarımı eklendi. Hedefte medya yolları yeniden kurulur ve ürün sahipliği UUID ile doğrulanır.

- Ürün dışa aktarma tüm kataloğu otomatik olarak en fazla 1.000 ürünlük numaralı XLSX/CSV parçalarına böler; büyük içeriklerde parça boyutu küçültülür. Parçalar ve envanterli ZIP yalnızca doğrulanmış işlem tamamlanınca indirilebilir. Sabit ürün/UUID listesi, parça kontrol noktaları, SHA-256 denetimi ve kaldığı yerden sürdürme eklendi.
- İçe aktarma hazırlığı 200 dosya satırlık devam edilebilir kuyruk işlerine ayrıldı; mevcut 25 ürünlük işleme ve ayrı görsel kuyruğu korundu. Dosya başına satır güvenlik sınırı 50.000 oldu; 10 MB ve XLSX açılmış boyut korumaları sürer. Panelden en fazla 50 dosya birlikte yüklenebilir veya özel klasörden seçilebilir. Mevcut veri ve tablo yapısı değiştirilmedi.

- Filament dashboard’a dönem filtreli ziyaret ve tekil oturum eğilimi, popüler ürün/kategori/sayfa grafiği, cihaz/tarayıcı dağılımı ve sunucu yanıt süresi eklendi. Laravel 13 uyumlu shetabit/visitor 5.2.1 ziyaretleri tek view_counts tablosunda tutar. Ürün, kategori ve sayfa listelerinde izin kontrollü, sıralanabilir görüntülenme sütunu bulunur.
- İstatistikler için analytics.view izni ve ayrı izin seed’i eklendi. Ziyaret kaydında ham istek/başlık/IP verileri temizlenir; yönetici, bot, ön yükleme ve gizlilik tercihi bildiren trafik dışlanır.
- Ana sayfa için ikon, başlık, açıklama ve isteğe bağlı bağlantı içeren duyurular eklendi. Filament içerik yönetiminde oluşturma, düzenleme, silme, yayın durumu, sıralama, arama, filtreler ve kalıcı sütun tercihleri bulunur. Beş ayrı yönetim izni ve yeni tablo migration dosyası eklendi.
- Mevcut özellikler için onay bekleyen 12 maddelik geliştirme ve özelleştirme planı hazırlandı.

### İyileştirilenler

- Ürün detayında kopyalama onayı düğmenin üzerinde gösterilir. Teknik özellikler ayrı bilgi bloklarına dönüştürüldü. Benzer ürünler beyaz bölümde ikonlu başlıkla sunulur.

- Kategori panelinin başlığındaki tekrarlanan seçili kategori adı kaldırıldı.

- Ürün arama ve sıralama alanlarının odak göstergesi, geniş mavi vurgu yerine ince lacivert çerçeveyle düzenlendi.

- Genel ürün kartlarındaki Öne çıkan rozeti kaldırıldı.

- Ürün kategorileri paneli sürekli açık gösterilir. Ana kategorilerin alt kategorileri başlangıçta görünür ve dallar ayrı ayrı daraltılabilir.

- Genel sayfalarda içerik yolu lacivert bir şeritte daha okunaklı bağlantılarla gösterilir. Beyaz sayfa başlığı alanından görsel olarak ayrılır.

- Alt bilgide alternatif telefonun başlığı kaldırıldı, numara ana telefonla aynı biçimde gösterilir.

- Alt bilgide marka, site bağlantıları, ürün grupları ve iletişim yeniden düzenlendi. Ayarlarda etkin sosyal profiller erişilebilir etiketli ikonlar olarak gösteriliyor.

- Genel site menüsünde İletişim diğer gezinme bağlantılarıyla aynı düzeni kullanır. Aktif sayfa masaüstünde alt çizgiyle, mobilde sol kenar ve zeminle işaretlenir.

- Referans bölümü desensiz lacivert, alt bilgi mat antrasit zeminle sunulur.

- Referanslar marka mavisi, genel site alt bilgisi siyah zeminle gösterilir. Referans şeridinin kenar geçişi daraltılarak kartların görünür alanı artırıldı.

- Referans bölümü beyaz zemine alındı. Yatay şeritteki kartlar iki kenarda kademeli olarak belirip kaybolur.

- Referans şeridi siyaha yakın zeminde, iki yandaki oklarla gezilir. Otomatik kaydırmada son kartın arkasından ilk kart gelir ve liste ters yöne dönmez.

- Referanslar lacivert desene taşındı. Geçişler yumuşak kaydırmayla yapılır ve bölüm fareyle işaretlendiğinde veya klavye odağı içindeyken bekler.

- Ana sayfa referans bölümü açık zemin üzerinde beyaz kartlarla yeniden düzenlendi. Firma logoları daha yüksek bir alanda, özgün en boy oranları korunarak gösteriliyor.

- Ürün grubu başlığı kategori dizininin solunda ortalandı ve tek kalan kategori satıra yayıldı. Referans logolarının alanı büyütüldü, otomatik geçiş için oynatma düğmesi kaldırıldı.

- Ana sayfa referansları kaydırma çubuğu görünmeden otomatik ilerler. Duraklatma ve hareket azaltma tercihleri desteklenir. Referans logoları daha geniş bir alanda gösterilir.

- Ana sayfadaki ürün grupları küçük görseller ve varsa mevcut kategori açıklamasıyla sunulan, mobilde tek sütunlu bir kategori dizini olarak yeniden düzenlendi.

- Ana sayfada boş duyuru alanına açıklama eklendi, Neden Ahmetoğlu bölümü ürün gruplarının önüne alındı ve yatay referans kartları yenilendi.

- Ana sayfadaki ürün grupları açık mavi bir bölümde, eşit görsel alanı ve hizalı başlık satırı olan kartlarla sunulur.

- Tanıtım ve duyurular ana sayfanın diğer bölümleriyle hizalanan tam genişlikte beyaz bir alana taşındı. Tanıtım metni sol sütunun genişliğini kullanır.

- Ana sayfada firma tanıtımı genişletildi ve duyurular masaüstünde 5:2 oranında sağ sütuna alındı. Tanıtımdaki Devamı bağlantısı Hakkımızda sayfasına yönlendirir.

- Slider ile firma tanıtımı arasındaki renk geçişi düzenlendi. Duyurular aynı bölüm içinde ayrı bir sütunda ve sabit ölçülü ikonlarla gösteriliyor.

- Ana sayfada firma tanıtımı ve duyurular birlikte gösterilir. Ürün seçkisi kaldırıldı, ürün grupları yeniden tasarlandı. Referanslar yatay listede gezilir ve sayfa kaydırıldığında sağ altta başa dön düğmesi görünür.

- Ana menü, duyurular, ürün grupları, ürün seçkisi, kurumsal içerik ve referansların genel site yerleşimi yenilendi. Alt bilgide slogan marka alanına taşındı ve uygulama sürümü VERSION dosyasından gösteriliyor.

- Organization şeması mevcut kurumsal ayarlardan açıklama, posta adresi, iletişim noktaları ve etkin sosyal profil bağlantılarını üretir. Ana sayfa ve iletişim sayfası aynı kuruluş kimliğini kullanır. Boş, geçersiz ve tekrarlanan değerler çıkarılır.

- Logo, ana sayfa slaytı ve ürün kapakları orijinalleri korunarak içerik adresli küçük WebP sürümleriyle sunulur. Mobil/masaüstü kaynak seçimi ve ilk görselle eşleşen ön yükleme eklendi. Statik dosyalar 30 gün, içerik adresli dosyalar bir yıl önbelleğe alınır. Mevcut görseller images:optimize komutuyla kuyruksuz hazırlanabilir.

- Cron komutları storage/logs altında yedekleme, içe aktarma ve dışa aktarma için ayrı log dosyalarına ayrıntılı çıktı yazar. Tam log yolu panelde gösterilir.

- Veri işlemlerinin cron komutları çerçeveli, sabit aralıklı yazı tipli ve kopyalanabilir kod alanlarında gösterilir.

- İçe ve dışa aktarmada bölüm ve dosya biçimi seçimleri doğrudan seçilebilir Filament düğmelerine dönüştürüldü.

- 5.000 ve üzeri ürün oluşturan katalog ve aktarım senaryoları isteğe bağlı kapasite koşusuna ayrıldı. Ürün yazmadan dosya satır sınırını doğrulayan test normal pakette çalışmaya devam eder.
- İletişim formunda boş alanların sınır kontrastı artırıldı ve klavye odağı korundu. Natro Sınırsız Pro için cron uyumluluğu, panelden tam yedek alma ve indirilen ZIP’in SHA-256 doğrulama adımları yayın belgesine eklendi.
- Docker’da 5.000 ürün ve 10.000 gerçek boyutlu JPEG ile görsel dönüşümü, XLSX/CSV gidiş-dönüşü ve dosya bütünlüğü ölçüldü. Süre, bellek ve test sınırları kapasite raporuna kaydedildi.

- Genel sayfalarda menü/alt bağlantıları Eloquent nesneleri oluşturmadan okunur; harita HTML'i yalnızca anasayfa ve iletişimde temizlenir. Anasayfa görünür kategori ağacını yeniden kullanarak normal katalogda bir SQL sorgusunu atlar. Filament ürün kategori filtresi seçenekleri aramayla yükler.
- Ortak SEO çözümleyicisi özel açıklama veya kısa açıklama varken uzun içeriği metne dönüştürmez. Teknik denetim ürün başına yalnızca ilk galeri görselini ve özel paylaşım görselini yükler; kategori başlığını mevcut ağaçtan alır. Kapak ve özel paylaşım eşleşmeleri regresyon testiyle doğrulandı. 5.305 adresli çok görselli Docker ölçümünde ek bellek 10,93 → 5,15 MiB, süre 454,4 → 399,9 ms oldu; ek kapak sorguları nedeniyle sorgu sayısı 26 → 36 yükseldi.
- Katalog araması ilk sayfayı doldurmadığında toplamı aynı sorgu sonucundan alır. Tekrarlanan arama toplamları kategori görünürlüğü ve ürün revizyonu dikkate alınarak 32 sabit Laravel önbellek yuvasında en fazla 30 saniye saklanır. Genel toplam ve revizyon tek önbellek okumasıyla alınır. Son sayfayı aşan isteklerde ürün ve kapak sorguları atlanır.

### Değiştirilenler

- MySQL ve MariaDB bağlantılarında yeni tablolar için varsayılan depolama motoru InnoDB olarak ayarlandı.

- Yedekleme ekranında tek seçimli Tam yedek, Proje dosyaları, Veritabanı ve Images klasöründeki tüm resimler seçenekleri eklendi. Tam yedek proje dosyalarıyla SQL veritabanını birlikte kapsar.

- Önbellek Yönetimi açıklamalı Filament bölümleriyle düzenlendi. Derlenmiş servis ve paket manifestlerini temizleme eklendi. Tümünü temizleme eylemi doğrudan optimize:clear çalıştırır.

- İçe ve dışa aktarma ekranları dört tekil bölüme düzenlendi. Ürünler, ürünler ve medya bilgileri, kategoriler veya site ayarları seçilebilir. İçe aktarmada dosya seçilen bölüme göre işlenir.

- Ürün aktarımına **Ürünler** ve **Ürünler + medya bilgileri** seçenekleri eklendi. Medyalı çıktıda ürün ve görsel kayıtları aynı Excel veya CSV parçasında yer alır. İçe aktarma görselleri yedekten geri yüklenen ilk klasöründe doğrulayıp hedef ürüne bağlar.

- Aktarım çıktıları tablo adı ve tarih-saatle adlandırılır. Her tablo en fazla 1.000 satırlık numaralı parçalara ayrılır. ZIP her parçanın Excel ve CSV sürümünü içerir.

- Kategori, ürün, medya kaydı ve site ayarı kapsamı panelde Excel, CSV veya iki tabloyu içeren ZIP ile dışa aktarılır. Tekil Excel veya CSV içe aktarılır. Görsel dosyaları yedekten sağlanır ve teknik belgeler tablo aktarımına dahil edilmez.

- Ürünler tek kategoriye `products.category_id` ile bağlandı; kategori ağacı `categories.parent_id` üzerinde korundu. Teknik özellikler ad, değer ve sıralarıyla `products.specifications` JSON alanına taşındı. Filament formları, kategori filtresi/sıralaması, toplu kategori değiştirme, kopyalama, görünürlük ve yapılandırılmış SEO verileri yeni yapıya uyarlandı.
- Benzer ürünler artık aynı kategorideki görünür ürünlerden otomatik seçilir. XLSX/CSV dosyaları tek `category_slug` ve JSON özellikleri taşır; eski `category_slugs` başlığı desteklenir, çok kategorili satırlar reddedilir. Yedek envanteri ürünün kategori ve JSON özelliklerini kapsar. Slug geçmişi ve aktarım kontrol noktaları korundu.
- SQL sayaçlarının yerine Laravel'in varsayılan önbelleğinde 60 saniyelik genel toplam getirildi. İki sabit anahtar kullanılır; arama/kategori sayımları doğrudan yapılır. Ürün/kategori işlemleri tamamlanınca toplam geçersiz kılınır; işlem içindeki sayımlar önbelleği kirletmez. Önbellek erişimi başarısızsa doğrudan sayım sürer. Yeni paket veya Redis eklenmedi.
- Başlangıç migration ve seed dosyaları sadeleştirildi. Eski şemadaki tek kategori ve sıralı özellikleri koruyan, çok kategorili kayıtta duran geçiş eklendi. Koruma yedekleri alınarak yerel katalog yeniden 20 kategori, 200 ürün, 800 JSON özellik ve 800 ürün medyasıyla oluşturuldu; medya denetimi sıfır bulgu verdi. Natro geçiş ve geri dönüş belgeleri güncellendi.

- Şema değişiklikleri ilgili tablo oluşturma migration dosyalarında birleştirildi. Kullanılmayan özellik şablonu tabloları başlangıç şemasından çıkarıldı. Yerel örnek katalog 5 ana ve 15 alt kategori, 200 ürün, görseller, alt metinler, teknik belgeler ve SEO alanlarıyla yenilendi.

- Yedekler ve veri dosyaları ekranı Filament sekmeleri, formları, dosya tablosu ve aktarım durum bileşenleriyle yenilendi.

- Yedek oluşturma, içe aktarma ve dışa aktarma formları ilgili yönetim sekmelerinde doğrudan gösterilir.

### Eklenenler

- D03 ile Süper Yönetici panelindeki elle yedek istekleri ayrı bir arka plan kuyruğunda işlenir. Zaman, sonuç, dosya boyutu ve işlem adımları özel yedek geçmişinde tutulur. SQL ve seçilen dosyalar korumalı bir aralıkta alınır, ZIP sıkıştırması kilitler bırakıldıktan sonra yapılır. Tamamlanmamış veya bütünlük denetiminden geçmemiş çıktılar başarılı gösterilmez.

- Ürün importu 25 satırlık, kalıcı kontrol noktalarıyla devam eden kuyruk işlerine bölündü. Görsel dönüşümleri ayrı kuyruğa taşındı; panelde dönüşüm sayaçları, hatalar ve kaldığı yerden sürdürme eklendi. Çalışan aktarım/dönüşüm sırasında tutarsız yedek alınması engellendi.
- 5.000 ürün ve 10.000 adet 2048×1536 yeni görsel, sekiz ayrı dönüşüm işleyicisiyle uçtan uca doğrulandı. Küçük/detay/responsive çıktılar üretildi; XLSX/CSV dönüşlerinde UUID, alt metin, SEO ve dosya özetleri korundu. Kesilen kuyruk, tekrarlanan iş, kaynak onarımı ve sayısal medya kimliği değişimi için regresyon testleri eklendi.

- 5.000 ürün ve 5.000 farklı görselle XLSX/CSV aktarımını ayrı kuyruk süreçlerinde ölçen performans testi eklendi. Test; UUID, dosya yolu/özeti, alt metin, SEO, kategori, teknik özellik ve ilişkili ürün bütünlüğünü, yüzde ilerlemesini ve bellek sınırlarını yalnızca ayrılmış test veritabanında doğrular.

- Mevcut ID ve dosya yollarını koruyan ürün UUID geçişi, medya sahipliği ve kalıcı dosya özeti denetimi eklendi. XLSX/CSV aktarımı ürün ve medya UUID değerleriyle eşleşir, yanlış ürüne görsel bağlama ve değişmiş dosyalar satır hatası verir.
- ZIP yedeklerine UUID ve dosya özeti envanteri, değişiklik sırasında tutarsız yedeği reddetme ve arşiv/geri yükleme doğrulama komutları eklendi.

- Yedekleme, içe aktarma ve dışa aktarma tek yönetim sayfasında sekmelere taşındı. XLSX ve CSV ürün dosyaları yüklenebilir veya özel klasörden seçilebilir. Kuyruk işlemleri 5.000 satıra kadar ilerleme ve satır hatalarını gösterir. Dışa aktarılan dosyalar Süper Yönetici panelinden indirilebilir.

- Süper Yönetici paneline SQL, görsel ve yüklenen belge seçimiyle özel klasöre ZIP yedeği oluşturma ve yedek, içe aktarma, dışa aktarma dosyalarını listeleme eklendi.

### Düzeltilenler

- Özel favicon seçilmediğinde A harfi ve şimşek simgeli yerel favicon kullanılır. Masaüstü yayın paketindeki örnek görsel, Windows komutları, demo komutu, factory dosyaları ve üretilmiş paket önbellekleri temizlendi.

- Ürün, referans ve katalog kartları görsel bulunmadığında ortak CSS simgesiyle Resim yok metnini gösterir. Yayın paketinde manifest dışındaki eski build dosyaları temizlendi.

- Duyuru, kategori gezinmesi, hata sayfası, iletişim, slayt ve Excel testleri güncel davranışı doğruluyor. Ürün listesindeki beş sorguluk katalog sınırı, ziyaret yazımı ve kullanılan oturum sürücüsünün sorgularından ayrı sınanıyor.

- Ürün kodu ve paylaşım bağlantısının HTTP üzerinde kopyalanabilmesi için yedek yöntem eklendi. Teknik özellikler geniş ekranlarda iki sütuna alındı ve benzer ürünler açık mavi zeminle ayrıldı.

- Kategori sayfalarında arama ve sıralama formunu fazladan satıra taşıyan Tüm kategoriler bağlantısı kaldırıldı.

- Ürün kategori panelinde tüm alt seviyeler başlangıçta gösterilir. Dal oklarının iç içe açık/kapalı durumlardan etkilenmesi düzeltildi ve kategori sütunu genişletildi.

- Alt bilgide logo altındaki varsayılan açıklama geri getirildi. Ayarlarda kayıtlı farklı bir alternatif telefon varsa iletişim alanında gösterilir.

- Referans şeridi kartlara hizalanarak atlamak yerine kesintisiz kaydırılır. Referansların açık mavi zemini lacivert alt bilgiden ayrılır.

- Referansların otomatik ilerlemesi hareket azaltma tercihinde animasyonsuz çalışır. Referans bölümünün zemini ürün gruplarından ayrıştırıldı.

- proc_open kapalı MySQL hostinglerinde SQL yedeği aynı PHP işlemi içinde oluşturulur. Toplu yedek seçim düğmelerinin otomatik yenilemedeki yüklenme hedefi düzeltildi.

- Veri işlemlerindeki otomatik durum yenilemesinin yerel seçim ve cron kopyalama düğmelerini geçici olarak devre dışı bırakması giderildi.

- Cron kod alanı Filament bölümünün tam genişliğini kullanacak şekilde düzenlendi. Kopyalama düğmesi ve durum mesajı ayrı satıra alındı.

- Cron komutları tarayıcının pano erişimi kısıtlı olduğunda alternatif yöntemle kopyalanır. Başarısızlıkta komut seçilir ve elle kopyalama bilgisi gösterilir.

- Cron komutlarının gösterimi, escapeshellarg fonksiyonu kapalı hostinglerde sayfanın açılmasını engellemeyecek şekilde düzeltildi.

- Site ayarları içe aktarıldığında, işlem tamamlandıktan sonra önbellekteki eski ayar değerleri temizlenir.

- Ürün tablosunun dosya adı `products` önekiyle oluşturulur. Eski bir işleyicinin biçim bilgisini bozduğu aktarım yeniden çalıştırıldığında yeni bir aktarım başlatılması gerektiği gösterilir.

- Excel ile ürün aktarımında medya UUID'si mevcutsa eski sunucunun sayısal medya yolu yerine UUID eşleşmesi kullanılır.

- Hatalı satır içeren ürün aktarımı başarısız olarak işaretlenir. Hata giderildikten sonra aktarım geçmişinden yalnızca reddedilen satırlar tekrar kuyruğa alınabilir.

- Özel kanonik adresi olmayan ürünlerin kanonik bağlantısı `APP_URL` ve ürün rotasından oluşturulur. Yeni örnek ürünlere ortama özgü kanonik adres kaydedilmez.

- D02 kapsamında medya silme işlemleri veritabanı commit’inden sonra dosyaları temizler. Geri alınan yüklemeler temizlenir ve önceki dosyalar korunur. Kesinti ve disk hatalarını yeniden denemek için özel medya işlem günlüğü, zamanlanmış uzlaştırma ve genişletilmiş medya raporu eklendi. Ürün, kategori, sayfa ve slayt medyasıyla yönetilen katalog, referans, marka ve SEO dosyaları kapsandı. Görsel yüklemeleri içerik, uzantı, piksel boyutu ve bellek bütçesi açısından doğrulanır.

- D01: CSV içe/dışa aktarma native PHP akışına taşındı; Excel hücre sınırından kaynaklanan sessiz kırpılma giderildi. Sürüm 2 XLSX çıktıları uzun ve normalleştirmeye duyarlı alanları doğrulanan Base64 parça sütunlarında taşır; eski CSV/XLSX başlıkları okunmaya devam eder. NULL/boş/sıfır, Unicode, satır sonları, büyük özellik JSON'u ve UUID ile kodsuz ürün eşleşmesi korunur. Açıklama/form doğrulamaları hizalandı; yinelenen UUID ve bozuk parçalar reddedilir. Dosya boyutu sınırını aşan çıktı yayımlanmaz. Şema, paketler, D02 medya yaşam döngüsü ve D03 yedekleme değiştirilmedi. Yeni çıktı biçimi eski uygulama okuyucusuyla uyumsuz olduğundan 0.x sürümlemesinde sonraki sürüm MINOR olmalıdır; `VERSION` yayın hazırlığına kadar değiştirilmedi.

- XLSX/CSV dosyasında başlık eki ve özel paylaşım bayrakları boş bırakıldığında yeni ürün varsayılanları, mevcut üründe ise kayıtlı seçimler korunur. Boş hücreler kuyruk işini durdurmaz.
- İlk kurulum mevcut uygulama anahtarını korur ve MySQL/PHP 8.5 profiliyle hazırlanır. GitHub CI varlıkları HTTP testlerinden önce derler ve Linux üzerinde SQL geri yükleme kontrolünü zorunlu çalıştırır.
- Paylaşımlı hostingde ürün, medya ve SEO kuyrukları için süre sınırı ve çakışma kilidi olan cron profili eklendi. Aktarım çalışma dosyası ancak tamamlanma işlemi commit edildikten sonra silinir.
- Dışa aktarmada medya sahipliği ve dosya özeti her medya için bir kez doğrulanır. SEO önbelleği başarılı işlemden sonra geçersiz kılınır. Panelde izin etiketleri ve dosya listeleme sorguları ortaklaştırıldı.

- Büyük ürün aktarımları sonunda döngüsel referanslar ve PHP bellek önbelleği temizlenir. 5.000 ürünlük dışa aktarma sonrasında kalan bellek XLSX için 158 MiB'den 100 MiB'ye, CSV için 152 MiB'den 98 MiB'ye indirildi.

- XLSX/CSV aktarımında eksik kalan SEO alanları, kalıcı adres, medya alt metinleri ve sıraları, teknik özellikler ve ilişkili ürün UUID değerleri korundu. Hatalı medya bilgisi olan satırların mevcut görselleri silmesi engellendi. Yedek geri yükleme denetimine ürün alanları ve medya alt metinleri eklendi; 200 ürünle kuyruklu XLSX/CSV dönüşü ve SQL/dosya geri yükleme testleri eklendi.

- Alt bilgi logosu büyütüldü ve şeffaf logo doğrudan alt bilgi zemini üzerinde gösterildi.

- Ürün detayında kısa açıklamanın ayrı gösterimi kaldırıldı. Detaylı açıklama gösterilmeye devam eder.

- Ürün grubu ve ürün kodu satırlarına ok ayıracı, ürün kodu etiketine ikon eklendi.

- Ürün grubu ve ürün kodu aynı düzende hizalandı. Kopyala düğmesi kodun sağına taşındı. Teknik özellikler ve WhatsApp ile sor kısayolları kaldırıldı.

- Ürün adı bilgi kartının başına taşındı. Ürün grubu ve teknik özellikler farklı ikonlarla ayrıldı. Teklif ve diğer işlemler aynı sırada, kod kopyalama kodun yanında ve paylaşım ayrı pencerede gösterilir.

- Büyütülmüş ürün galerisinde pencerenin ve yakınlaştırılan görsel alanının kaydırma çubukları gizlendi.

- Ürün galerisinde ve büyütülmüş görünümde küçük resim şeridinin kaydırma çubuğu gizlendi. İleri ve geri düğmeleri seçili görseli şeritte görünür tutar.

- İletişim sayfasında alternatif telefon, WhatsApp ve faks satırlarına ikon eklendi. Yalnızca bu bilgiler mevcutsa boş durum mesajı gizlenir.

- İletişim ayarlarında çalışma günü anahtarı açıldığında saat alanları etkinleşir. Kayıtlı açık ve kapalı günler panelde doğru gösterilir.

- Ürün kartlarından kullanılmayan açıklama sorguları kaldırıldı; derin MySQL sayfalamasında indeks üzerinden kimlik seçimi eklendi. Ana sayfa kategori ağacı paylaşıldı ve aktif slayt sayısı 10 ile sınırlandı.
- Admin ve hata yanıtları ortak güvenlik başlıkları kapsamına alındı. Sayaç desteği kontrolünde hata olursa gerçek sayıma dönülüyor.
- Başarısız dosya silmeleri için kalıcı tekrar deneme ve ortak dosya koruması eklendi. Kurumsal/SEO görselleri ve medya raporu kapsamı genişletildi.
- Ürün, kategori ve sayfalarda slug geçmişi ve görünürlük kontrollü 301 yönlendirmesi eklendi.
- Site haritası parçaları ve teknik SEO raporu önbelleğe alındı; ağır denetim veritabanı kuyruğuna taşındı. Redis kullanılmıyor.
- Katalog oluşturma kapak önizlemesi, kart açıklamaları, mobil aktif menü ve katalog/referans tablo yönetimi tamamlandı.
- Yük aracı izole şemayı ve görünümleri hazırlar; önbellek ve oturum sürücüleri seçilebilir. GitHub kalite ve kapsam raporu akışı eklendi.

- Katalog PDF doğrulaması servis katmanına taşındı. Site haritasına katalog ve referans dizinleri eklendi. Katalog SEO alanları, sayaç tetikleyici sağlık kontrolü ve işlem sonrası kullanılmayan dosya temizliği eklendi.
- İletişim gönderimi yapılandırılmış mail sürücüsünü kullanıyor. Ana sayfa referansları 12 kayıtla sınırlandırıldı.

- İletişim sayfasındaki Hemen ara, WhatsApp ve Yol tarifi kısayol grubu kaldırıldı.

- Dinamik sayfa gövdesinin ilk içerik öğesindeki fazladan üst boşluk giderildi.

- Dinamik sayfa metnindeki ortalanmış dar sütun kaldırıldı. İçerik panel genişliğini kullanıyor.

- Katalog araç çubuğundaki yerleşim hatası giderildi. Dar masaüstünde filtre paneli, geniş ekranda hizalı sütunlar kullanılıyor.

- Masaüstü katalog araç çubuğunda arama, sıralama ve sayfa boyutu aynı satıra hizalandı.

- Etkin filtre ve kategori bilgileri görünür hâle getirildi. Galeriye yükleniyor durumu ve tekrar deneme eklendi. PDF büyütme odak yönetimi, form geri dönüşü ve Türkçe dosya istek sınırı sayfası düzenlendi.

- Ziyaretçi arayüzü 320, 390 ve 1440 piksel genişlikte kontrol edildi. Mobil ve masaüstü PDF tam ekranında yeniden indirme oluşmadığı doğrulandı.

- Mobil katalog filtreleri açılır alana taşındı. Filtre temizleme kategori seçimini koruyor. Ana sayfada ürünler kurumsal metinden önce gösteriliyor.
- Sayfalama, metin okuma genişliği, iletişim kısayolları ve PDF işlem açıklamaları iyileştirildi. Mobil menü açık durumu erişilebilirlik bilgisine bağlandı.

- Yönetim formlarındaki galeri, kapak, logo ve paylaşım görselleri geniş sütuna veya tam genişlikteki panele taşındı.

- Yönetim form alanları ve SEO önizlemeleri duyarlı sütunlara ayrıldı. Katalog ve referans listelerine yetki kontrollü Sil eylemi eklendi.

- Kategori ve sayfa yönetiminde içerik ile SEO sekmeleri ayrıldı. Sayfa yayın ayarları geniş ekranda sağ sütuna taşındı.
- Katalog, referans ve slayt düzenleme formlarında duyarlı iki sütunlu Filament yerleşimi kullanıldı.

- Ana sayfaya seçili ve yayımlanmış referansları gösterme seçeneği eklendi. Katalog ve referans formları Filament bölümlerine ayrıldı.
- Katalog ve referans kartları ortak panellere alındı. Dinamik sayfanın gövdesinde tekrar eden ilk başlık gizlendi.

### Katalog Görünümü

- Katalog kapak görseli yükleme alanı eklendi. Katalog ve referans kartları yenilendi.
- PDF araçları sayfa başlığına taşındı. Görüntüleyici sayfaya sığdırma isteğiyle açılıyor ve tam ekranda mevcut PDF korunuyor.

### Eklenenler

- İçerik Yönetimi altında PDF katalog ve firma referansı yönetimi eklendi. Ziyaretçiler için Kataloglar ve Referanslar sayfaları açıldı.
- PDF görüntüleme, tam ekran, yazdırma ve indirme adreslerine IP başına istek sınırları eklendi.

### Arayüz

- Zorunlu alanlar, galeri kontrolleri, sayfalama ve üst menü logosu güncellendi.

### Değiştirilenler

- Ürün detayındaki kategori, paylaşım, teklif ve özellik arayüzleri yenilendi. Katalog kartları ve sayfalama sadeleştirildi. Galeride görselin tamamı gösteriliyor.

### Düzeltilenler

- Protokolsüz yerel uygulama adreslerinde genel depolama bağlantılarının sayfa adresine eklenmesi önlendi.

- Katalog kartları sıkılaştırıldı, panellerde ortak renk geçişi kullanıldı ve açılır galeriye koyu arka plan eklendi.

- Harita, katalog listesi ve ürün bilgi panelleri ortak yüzey düzenine alındı. Dinamik sayfa gövdesi genişletildi ve ürün kartlarında yinelenen başlıklar temizlendi.

- Genel site zeminleri, iletişim panelleri ve form geri bildirimleri güncellendi. İletişim haritası uzatıldı, sosyal bağlantılara erişilebilir simgeler eklendi ve İletişim ana menüye taşındı.

### Kaldırılanlar

- `category_product`, `product_attributes`, `related_products`, `catalog_totals`, `content_file_cleanups` tabloları ve altı `catalog_parallel_*` SQL trigger kaldırıldı. Eski özellik modeli/factory'si, manuel ürün eşleştirme alanı ve saatlik dosya temizliği komutu çıkarıldı. Dosyalar başarılı işlem sonrasında ortak kullanım kontrolüyle silinir; silme hataları loglanır.

- Ana sayfanın iletişim bölümü ve dinamik sayfaların kurumsal yan menüsü kaldırıldı.

## [0.9.0] - 2026-12-19

### Değiştirilenler

- Katalog sürüm sayaçları eş zamanlı yazmalarda beklemeyi azaltmak için 16 satıra dağıtıldı.
- Ürün detayında ekran genişliğine uygun galeri görseli önceden yükleniyor. Tailwind taraması genel site kaynaklarına odaklanıyor.
- Yerel kapasite aracı rota ve yapılandırma önbelleğiyle en az bağlantılı PHP sürecini kullanıyor. Yazma yükü ve Chrome LCP ölçümleri genişletildi.

### Eklenenler

- MySQL üzerinde sınırlı katalog ve arama toplamı önbelleği, değişiklik tetikleyicileri ve eş zamanlı sayım koruması eklendi.
- PHP-FPM havuz örneği, bellek ölçümleri, ilk ve tekrarlanan arama profilleri ile Chrome görsel indirme kontrolü eklendi.

### İyileştirilenler

- Genel ürün araması katalog sırasını, adı ve kodu içeren indeksi kullanıyor. İlk ürün kapağı ürün ve kategori listelerinde önceden isteniyor.

- Genel katalog toplamında görünür kategori bağlantıları üzerinden benzersiz ürünler sayılıyor. Ana sayfa ürün seçkisi katalog sıralama indeksini ve kart alanlarını kullanıyor.
- Ürün detayında kategori ağacı yeniden kullanılıyor. Ürün görünürlüğü doğrulandıktan sonra medya ve özellikler yükleniyor. İlgili ürün bağlantıları ve teklif formundaki ürünler indeks üzerinden aranıyor.
- Katalog testleri ürün detayının sorgu planını, çok kategorili ürünlerin toplamını ve kategori görünürlüğünü denetliyor. Yerel yük aracına Nginx ile PHP arasındaki bekleme ölçümü ve sekiz süreçli deney seçeneği eklendi.

## [0.8.0] - 2026-12-19

### Eklenenler

- Ürün Ayarları sekmesinden katalog sıralaması, sayfa boyutu, ürün sayıları, arama ve görünürlük yönetilebilir.
- Panelde pasif ürün kopyası oluşturma, toplu durum ve kategori değişikliği, öne çıkarma, sıralama ve SEO kontrolü eklendi.
- Özellik adı önerileri, görsel bazlı alternatif metinler ve sıralanabilir PDF teknik belgeleri eklendi.
- Ürün sayfasına WhatsApp ile soru sorma, sosyal paylaşım, kod ve bağlantı kopyalama ile yazdırma araçları eklendi.
- Yükseltme adımları, tasarım kuralları, yönetim testleri ve kapasite karşılaştırması güncellendi.
- Katalog sıralaması için geri alınabilir bileşik indeks, 50.000 ürünlü ölçek kontrolü, yerel Chrome ölçümü ve 50–100 istemcili kapasite profili eklendi.
- Katalog için salt okunur medya raporu, ayrı ölçüm verisi üreticisi, yerel yük testi ve sorgu sayısı kontrolleri eklendi.

### Değiştirilenler

- İlgili ürünlerde varsayılan sınır dört oldu. Boş kategorileri gizleme seçildiğinde görünür alt dallar korunur, boş adresler site haritasından çıkar.
- Ürün kodu ve özelliklerin görünürlüğü yapılandırılmış verilere de uygulanır.

### İyileştirilenler

- Genel listede toplam hesabı ve sıralı ürün seçimi ayrıldı. İlk ürün kartının görseline yükleme önceliği verildi. Çok kategorili ürünler ve sayfa sınırları için test eklendi.
- Site haritası için yalnızca gerekli sütunlar ham satırlar halinde okunur. Kategori ağacı ve ürün kartlarında gereksiz veri aktarımı azaltıldı.
- İlgili ürün seçimi arama sırasında sınırlı sayıda sonuç getirir. Katalog ölçümlerine p99, ortalama ve isteğe bağlı EXPLAIN eklendi.

### Güvenlik

- Ürün ayarları ve toplu işlemler için üç ayrı izin eklendi. Toplu düzenlemede kayıt yetkisi ve son kategori kontrol edilir. PDF dosyaları tür, uzantı ve boyut açısından doğrulanır.

- Geçersiz ve taşmaya neden olabilecek sayfa değerleri ilk sayfaya döner. Ziyaretçi ve bakım yanıtlarına çerçeve, içerik türü ve yönlendiren adres politikaları eklendi.

## [0.7.0] - 2026-12-18

### Eklenenler

- XML site haritası etkin, görünür ve dizine uygun içeriklerden oluşturulur. 10.000 adres aşılırsa parçalar ve bir harita dizini üretilir.
- Altı sayfa türüne Schema.org JSON-LD eklendi. Ürün özellikleri, ürün listeleri, gezinme yolu ve firma bilgileri mevcut verilerden hazırlanır.
- Site Ayarları → SEO Ayarları bölümüne tarama engelleri, site haritası ve yapılandırılmış veri seçenekleri eklendi.
- İsteğe bağlı teknik denetim, tercih edilen adresleri, tarama engellerini, yinelenen metinleri ve eksik görselleri örnek adreslerle raporlar.
- Teknik SEO özellikleri için yetki, çıktı, güvenlik ve performans testleri eklendi.

### Değiştirilenler

- robots.txt artık paneldeki yol kurallarını ve yayımlanan harita adresini kullanır. Genel indeksleme kapalıyken sayfalardaki noindex talimatı korunur.

### Kaldırılanlar

- Dinamik rotayı engelleyen sabit public/robots.txt dosyası kaldırıldı.

### Güvenlik

- Tarama ayarları yalnızca yerel yol kabul eder. Denetim mevcut SEO görüntüleme yetkisini gerektirir. JSON-LD içinde HTML etiketleri güvenli biçimde kodlanır.

## [0.6.0] - 2026-12-18

### Eklenenler

- Ürün, kategori ve sayfalara SEO ve Paylaşım bölümü eklendi. Ana sayfa, ürün listesi ve iletişim için site ayarlarında bağımsız profiller oluşturuldu.
- Google masaüstü ve mobil sonuçları ile Facebook, WhatsApp, LinkedIn ve X paylaşımları kaydetmeden önizlenebilir. Panel otomatik değerlerin kaynağını, karakter sayılarını, isteğe bağlı odak kelimesi analizini ve 100 üzerinden öneri puanını gösterir.
- İçerik türlerine özel başlık şablonları, paylaşım metinleri, görsel ve alternatif metin alanları, tercih edilen adres ve kayıt bazında tarama tercihleri eklendi.
- Yönetim paneli ve ziyaretçi çıktısı için Pest kontrolleri, kullanım kılavuzu ve performans karşılaştırması eklendi.

### Değiştirilenler

- Yönetim paneli ve ziyaretçi sayfaları aynı SEO servisini kullanır. Open Graph ve X kartları özel paylaşım görseli yoksa ürünün ilk galeri görselini veya kategori kapağını kullanır.
- SEO başlığına genel son ek yalnızca bir kez eklenir. Her içerik için kapatılabilir.

### İyileştirilenler

- Ürün detayında ilgili ürün yoksa liste sorgusu atlanır. Kategori ve ilgili ürün kartları yalnızca ihtiyaç duydukları alanları okur.
- Kategori ağacında SEO alanları yalnızca seçilen kategori için doldurulur. Performans testi artık ürün detayını tek başına ölçebilir ve sorgu sürelerini gösterebilir.

### Düzeltilenler

- Dinamik sayfalarda başlık son eki tanımlıyken oluşabilen tanımsız değişken hatası giderildi.

### Güvenlik

- Genel indeksleme kısıtı kayıt ayarlarına üstün gelir. Robots etiketi ve HTTP yanıt başlığı aynı kısıtları bildirir.
- Şablonlar yalnızca izin verilen değişkenleri işler. Tercih edilen adreslerde HTTP ve HTTPS doğrulanır. Paylaşım görsellerinin türü, boyutu ve çözünürlüğü denetlenir. Taslaklar dış platformlara gönderilmez.

## [0.5.0] - 2026-12-18

### Eklenenler

- Ürün galerisi ekran genişliğine ve piksel yoğunluğuna uygun görseli seçer. Slaytlar için mobil ve masaüstü WebP dönüşümleri eklendi.
- Gerçek örnek dosyalarla medya dönüşümlerini, depolama sınırlarını, çoklu ürün kapaklarını ve eski slayt uyumluluğunu sınayan Pest kontrolleri eklendi.

### Değiştirilenler

- Yeni ürün görsellerinde en fazla iki ek ekran genişliği üretilir. Kategori görselleri küçük ve detay boyutlarıyla sınırlıdır. Mevcut medya kayıtları ve dosyaları korunur.
- Büyük galeri önce detay boyutunu gösterir. Yakınlaştırma sırasında özgün dosyaya geçilir. Eski dönüşümleri bulunmayan slaytlarda yüklenen görsel kullanılmaya devam eder.
- Slayt yüklemelerine mevcut 5 MB sınırına ek olarak 5000 × 5000 piksel sınırı getirildi.

### İyileştirilenler

- Ana sayfa, liste, ilgili ürünler ve teklif önizlemesinde yalnızca sıralamadaki ilk ürün görseli yüklenir. Ürün detayında tam galeri korunur.
- Kategori ağacı yalnızca gereken Eloquent modellerini oluşturur. Katalog ve ana sayfada alt menü mevcut kategori verisini tekrar kullanır. Dinamik bağlantılar menü ve alt bölümdeki görünürlüklerine göre sorgulanır.
- Kart özeti yalnızca bir kez hesaplanır. Kullanılmayan sabit ana görsel ön yüklemesi kaldırıldı.

## [0.4.0] - 2026-12-17

### Eklenenler

- Ürün, kategori, ana sayfa ve dinamik sayfalara ayrı servisler eklendi. Liste verisini ortak hazırlayan `ProductListingService` ve filtreleri doğrulayan `ProductFilterRequest` oluşturuldu.
- Proje kurallarına controller, servis, sorgu, Filament ve Blade dosyalarının sorumlulukları ve isimlendirme standardı eklendi.
- Ziyaretçi adresleri, geçersiz filtreler, görünürlük ve ürün özelliği hatasında işlem geri alma için testler eklendi.

### Değiştirilenler

- Ürün ve kategori isteklerini `ProductController` ve `CategoryController`, dinamik sayfaları `PageController` karşılar. Dış adresler aynı kaldı. Eski iç rota adlarının yerini `product.index`, `product.show`, `category.show` ve `page.show` aldı.
- Blade görünümleri alanlarına ayrıldı. Ortak yerleşim, ürün kartları ve arayüz bileşenleri kendi klasörlerine taşındı. İletişim formunun hata ve hız sınırı yanıtları yeni görünümü kullanır.
- Filament ürün, kategori, sayfa ve slayt formlarıyla tabloları kaynaklarına ayrıldı. Yerleşik kayıt, ilişki, yetki ve çöp kutusu davranışları korundu.

### Kaldırılanlar

- Eski katalog controller'ı ve birleşik katalog görünümü, modele göre dallanan form ve tablo sınıfları ve kullanılmayan Laravel karşılama görünümü kaldırıldı.

## [0.3.0] - 2026-12-17

### Eklenenler

- 5.000 ürün ve 300 kategorili on senaryoda süre, SQL, HTML ve bellek ölçen tekrarlanabilir Pest testi eklendi. Karşılaştırma ve çalıştırma adımları README içinde yer alıyor.
- Kategori yolu, görünürlük sorgusu sayısı, filtreler, taşıma ve kilit davranışı için regresyon testleri eklendi.

### Değiştirilenler

- Katalogda 20 ana kategori ayrı sayfalanır. Seçili yol ve doğrudan alt kategoriler açık kalır. Kategori sayfaları arasında mobil menü açık tutulur.
- Ürün listeleme sorguları ayrı bir sınıfa taşındı. Kategori görünürlüğü istek boyunca bellekte paylaşılan bir ağaçtan hesaplanır. Yeni bir altyapı hizmeti veya veritabanı güncellemesi gerekmez.

### İyileştirilenler

- Çok kategorili ürünlerin tekil listelenmesi korunarak tekrarlanan dal sorguları azaltıldı. Yerel hiyerarşik katalog ölçümünde 12 kartlı liste medyanı 151,6 ms’den 41,1 ms’ye düştü.
- Üst kategori değişmeyen kayıtlarda tüm ağaç kilitlenmez. Başka bir kategoriye bağlama işlemlerinde kilit ve döngü denetimi korunur.

### Güvenlik

- PKSA-m2sm-vwsc-j9wy uyarısı için `guzzlehttp/guzzle` 8.8.0’dan 8.8.1’e güncellendi. Dağıtımda `composer install` ile kilit dosyasını uygulayın.

## [0.2.0] - 2026-12-16

Bu sürümle kurumsal site, ürün kataloğu ve içerik yönetimi kullanıma açıldı. Yönetim panelindeki izin sayısı 60’a ulaştı.

**Yükseltme notu** — Ayar sayfaları artık `/admin/settings` adresinde. Ara geliştirme sürümlerini kullananlar, veritabanını güncellemeden önce özellik şablonlarını ve hazır tanımları yedeklemelidir. Bu kayıtlar geri alınamaz. Ürünlere kaydedilmiş özellikler korunur. Eski test görselleri yeni depolama dizinine otomatik taşınmaz.

### Eklenenler

- Türkçe kurumsal ana sayfa, mobil menü, ürün grupları, kurumsal tanıtım, ürün seçkisi, referanslar ve iletişim bölümleri eklendi. Örnek içerikler işaretlendi.
- İçerik Yönetimi altında ana sayfa slaytları için görsel, metin, iki isteğe bağlı düğme, yayın durumu, sıralama, önizleme ve çöp kutusu eklendi. Mevcut tanıtım ilk slayt olarak korundu.
- Dinamik sayfalar için HTML editörü, benzersiz bağlantı, SEO alanları ve üst menü ile alt bölümde birbirinden bağımsız gösterim seçenekleri eklendi. Yayımlanan sayfalara `/sayfa/{slug}` adresinden erişilebilir.
- `/iletisim` sayfasına Türkçe iletişim formu, çalışma saatleri, iletişim kanalları, sosyal hesaplar ve harita eklendi. Mesajlar SMTP üzerinden ayarlardaki alıcıya gönderilir.
- Site Ayarları altında genel bilgiler, kurumsal kimlik, iletişim, sosyal medya ve SEO için beş sekme eklendi. Her sekmenin görüntüleme ve güncelleme izinleri ayrıdır. Bakım modu ve arama motoru indeksleme ayarları ziyaretçi sitesine bağlandı.
- Ürün Yönetimi altında çok seviyeli kategoriler, birden fazla kategoriye bağlanabilen ürünler, öne çıkarma, sıralama, SEO, işlem sahipleri ve çöp kutusu eklendi. Pasif veya silinmiş kategorilerin alt dalları gizlenir.
- Ürün formuna sıralanabilir, isteğe bağlı özellikler eklendi. Her ürünün ad ve değer çiftleri `product_attributes` tablosunda bağımsız saklanır.
- Spatie Sluggable, Media Library ve Filament medya eklentisiyle benzersiz bağlantılar, görsel yükleme, önizleme ve sıralama desteği eklendi. Her medya kaydı ayrı dizinde saklanır.
- Kataloğa kategori ağacı, ürün adına veya koduna göre arama, sıralama, sayfa boyutu seçimi, Türkçe sayfalama ve filtreleri temizleme eklendi.
- Ürün detayına küçük görseller, büyütme, yakınlaştırma, yön düğmeleri, dokunmatik kaydırma ve klavye desteği eklendi. “Teklif al” düğmesi seçili ürünü iletişim formuna taşır.
- İsteğe bağlı `ProductCatalogSeeder` ile üç kategoride 45 görselli örnek ürün oluşturulabilir. Tekrar çalıştırıldığında kayıtlar çoğalmaz.
- Kullanıcı, rol ve izin listelerine sütun yönetimi, oturumda saklanan tercihler, filtreler, sıralama, çöp kutusu, geri yükleme ve kalıcı silme eklendi.
- Tasarım sistemi, paket ve lisans belgeleri, üç tasarım becerisi ve `design.mdc` kuralı projeye eklendi.

### Değiştirilenler

- Sayfalar İçerik Yönetimi grubuna, Site Ayarları en alttaki Yönetim grubuna taşındı. Yetki Yönetimi grubunun adı Kullanıcı Yönetimi oldu.
- Rol oluşturma ve düzenleme ayrı sayfalara taşındı. İzinler kategorilere ayrıldı ve toplu seçim desteği kazandı.
- Ürünler üst menüye ve alt bölümdeki hızlı bağlantılara eklendi. İletişim düğmesinin adı “İletişim” oldu. Ana sayfa dışındaki sayfalarda başlık ve gezinme yolu ortak bir panelde toplandı.
- Yeni ürünler aktif başlar. Ürün kodu isteğe bağlıdır. Ürün adından düzenlenebilir bir bağlantı önerilir. Kısa açıklama boşsa detay metninden özet üretilir.
- Kapak ve galeri tek alanda birleşti. İlk görsel ürün kapağı olur. Ürün ve kategori görselleri artık `storage/app/public/images` altında saklanır ve `/storage/images` üzerinden sunulur.
- Otomatik testler ayrılmış MySQL veritabanı `ahmetoglu_app_02` üzerine taşındı. Testler başlamadan önce bağlantı ve veritabanı adı doğrulanır.
- Filament liste standartları ve doğrulanmış çalışmaların GitHub’daki `main` dalına gönderilmesi proje kurallarına eklendi. Etiket gönderimi ve GitHub sürüm yayını ayrı onay gerektirir.

### İyileştirilenler

- Ürün kartları, kategori bağlantıları ve filtre alanı yenilendi. Kategoriler masaüstünde solda, mobilde açılır bölümde yer alır. Teknik özellikler galeri ve ürün bilgilerinin altında gösterilir.
- Ana sayfa ve alt bölüm kategori verilerine bağlandı. Ortak sayfa bileşenleri, sayfaya özel SEO adresleri, klavye odağı ve azaltılmış hareket desteği geliştirildi.
- Site ayarlarında sekmeler arasında taslaklar korunur. Yalnızca etkin sekme kaydedilir. Görsel önizlemeleri ve haftalık çalışma saatleri düzenlendi.
- Yerleşik rol ve izinler yeniden oluşturulurken silinmiş tanımlar aynı kimlikle geri yüklenir. Varsayılan rollere yeni yönetim izinleri verilmez.
- Kurulum, depolama, yetkilendirme ve dağıtım belgeleri güncellendi. Panel, site ayarları, içerik, iletişim, katalog ve slayt yönetimi için Pest kapsamı genişletildi.

### Düzeltilenler

- UI/UX Pro Max becerisi destek dosyalarıyla birlikte ortak keşif dizini `.agents/skills/ui-ux-pro-max` altına taşındı. Komut yolları, beceri kilidi ve belgeler güncellendi.
- Dar ekranlarda katalog sıralama metninin kesilmesi giderildi.

### Kaldırılanlar

- Özellik şablonları, hazır özellik tanımları, bu iki tablo ve ilgili 14 izin kaldırıldı. Geri alma işlemi yalnızca boş tabloları oluşturur.
- Beş ayrı ayar sayfası, eski sayfa rotaları ve kullanılmayan ortak sayfa tabanı kaldırıldı.
- Üst bilgi şeridi, yinelenen iletişim bağlantısı ve menülerdeki sabit bölüm kısayolları kaldırıldı.

### Güvenlik

- `PKSA-255c-td5d-vgjc` için `nette/php-generator` 4.2.5 sürümüne yükseltildi. Katalog görsellerine biçim, boyut ve piksel sınırları getirildi.
- Geri yükleme ve kalıcı silme ayrı izinlere bağlandı. Son aktif Süper Yönetici ve sistem rolü korumaları kalıcı silmeye genişletildi. Silinen kullanıcıların panel erişimi ve silinen rol veya izinlerden gelen yetkiler engellendi.
- Ayar kayıtlarında sunucu tarafı izin denetimi, harita adresi kısıtlamaları, sosyal bağlantı doğrulaması ve görsel yolları için koruma eklendi. Dinamik sayfaların HTML içeriği kayıtta ve gösterimde temizlenir.
- İletişim formuna CSRF koruması, dakikada üç deneme sınırı, gizli spam alanı ve süre denetimi eklendi. Ürün bilgileri sunucuda doğrulanır. Hatalı girdiler veritabanı oturumuna yazılmaz. SMTP zaman aşımı 15 saniyeyle sınırlandı.

## [0.1.0] - 2026-12-16

### Eklenenler

- Laravel 13, Filament 5 ve Spatie Laravel Permission 8 tabanlı yönetim paneli altyapısı.
- Kullanıcı, rol ve izinler için ayrı Filament kaynakları; kullanıcıya rol ve role izin atama işlemleri.
- Kaynak bazında listeleme, görüntüleme, oluşturma, güncelleme ve silme izinleri ile Laravel Gate ve Policy kontrolleri.
- `Super Admin`, `Admin` ve `Viewer` varsayılan rolleri ve tekrar çalıştırılabilen rol/izin seeder'ı.
- Kullanıcı modeline rol desteği ve yönetim paneli erişim denetimi.
- Rol yönetimi, izinler, erişim kontrolü, yetki yükseltme engelleri ve Süper Yönetici korumaları için Pest testleri.
- Tek sürüm kaynağı olan `VERSION`, semantik sürümleme düzeni ve açıklamalı Git etiketi iş akışı.
- Git için `main` ana dalı ve `https://github.com/Tokuchi61/ahmetoglu.git` adresindeki `origin` yapılandırması.
- Her görevde uygulanacak dört bağımsız Cursor kuralı: proje, geliştirme iş akışı, Git ve sürüm yönetimi.
- Kurulum, ilk yönetici hesabı, testler, yetki modeli ve onaylı yayımlama adımlarını açıklayan Türkçe proje belgesi.

### Değiştirilenler

- Başlangıç README içeriği projeye özgü Türkçe kullanım ve geliştirme belgesiyle değiştirildi.
- Laravel Boost yönergeleri korunarak `AGENTS.md` üzerinden bağımsız proje kurallarına yönlendirme eklendi.
- Değişiklik günlüğünün Git arşivlerinde yer alması sağlandı.

### İyileştirilenler

- Yönetim panelinin gezinme, form ve tablo etiketleri, doğrulama mesajları ve bildirimleri Türkçeleştirildi.
- Rol izinleri değiştirildiğinde yetkilendirme önbelleğinin yenilenmesi ve kaynakların `web` guard kapsamıyla sınırlandırılması sağlandı.

- İlk sürüm öncesinde kod biçimi ve gereksiz satır sonu boşlukları denetlendi.

### Güvenlik

- Yetkisiz panel erişimleri ve kaynak işlemleri sunucu tarafında sınırlandırıldı; rol ve izin atamaları yalnızca Süper Yöneticiye açıldı.
- `Super Admin` rolünün silinmesi, adının veya guard değerinin değiştirilmesi engellendi.
- Son Süper Yönetici hesabının silinmesi ve rolünün kaldırılması işlem ve kilit kontrolleriyle engellendi.
- Otomatik testler yalnızca ayrılmış SQLite bellek veritabanında çalışacak şekilde sınırlandırıldı; güvensiz bağlantılarda başlangıç engeli eklendi.
- `.gitignore`; ortam dosyaları, anahtarlar, veritabanları, dökümler, günlükler, yüklenen dosyalar ve yerel araç ayarlarını dışlayacak şekilde güçlendirildi. Composer ve NPM kilit dosyaları ile dört özel Cursor kuralı sürüm kontrolüne dahil edildi.
- GitHub'a gönderim ve sürüm yayımlama için açık kullanıcı onayı şartı belirlendi; force-push ve yayımlanmış geçmişin yeniden yazılması yasaklandı.
