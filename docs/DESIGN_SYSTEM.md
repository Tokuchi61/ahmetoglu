# Tasarım Sistemi

## Durum ve kapsam

Bu belge kurumsal genel site için tasarım kararlarının ve çalışma ilkelerinin kaydıdır. Elektrik malzemeleri sektörüne yönelik ana sayfa Blade ve Tailwind CSS 4 ile uygulanmıştır. Filament yönetim paneli ayrı bir arayüzdür; panelin renk ve yazı tipi seçimleri genel sitenin marka kararı sayılmaz.

## Marka kararları

| Karar | Durum |
| --- | --- |
| Ana sayfa renk paleti ve anlamsal renk rolleri | 2026-12-16 tarihinde kullanıcı tarafından onaylandı |
| Ana sayfa yazı tipi ailesi ve ölçek | Yerel Segoe UI / Arial, 2026-12-16 tarihinde onaylandı |
| Logo, marka varlıkları ve kullanım izinleri | Kullanıcıdan doğrulanacak |
| Hedef kitle ve içerik yönü | Elektrik malzemesi arayan proje sahipleri ve uygulayıcılar; ürün grupları ve iletişim öncelikli |

Onay verilmeden renk kodu, yazı tipi, marka token'ı veya bunları kalıcılaştıran ikinci bir tasarım sistemi oluşturulmaz. Beceri kataloglarındaki örnekler ve öneriler onaylanmış proje kararı değildir. Tasarım sistemi üretme, `--persist` ve token dışa aktarma adımları bu onay sürecinin yerine geçmez.

## Tasarım süreci

1. İşin kapsamını, hedef kullanıcıyı, gerçek içeriği ve beklenen kullanıcı eylemini belirleyin.
2. UI/UX Pro Max ile yalnızca ilgili UX konusunu veya `laravel` / `html-tailwind` uygulama desenini araştırın.
3. Frontend Design ile kuruma özgü görsel yaklaşımı değerlendirin. Renk ve tipografi kararlarını kullanıcıya onaylatın.
4. Onaylanan kararları bu belgede gerekçesi ve tarihiyle kaydedin. Tutarlı renk rolleri, tipografi, boşluklar, içerik genişlikleri ve bileşen durumları tanımlayın.
5. Ayrı bir uygulama talebi kapsamında, mevcut bileşenleri inceleyerek yeniden kullanılabilir Blade bileşenleri geliştirin.
6. Web Design Guidelines'ın birlikte gelen yerel kontrol listesini okuyup erişilebilirlik ve UI incelemesini yapın; mobil ve masaüstü davranışını doğrulayın.

Kurulum ve kullanım ayrıntıları [SKILLS.md](SKILLS.md), referansların lisans ve bağımlılık sınırları [PACKAGES.md](PACKAGES.md) içindedir.

## Uygulama ilkeleri

Genel menü İletişim bağlantısını diğer gezinme bağlantılarıyla aynı biçimde sunar. Aktif sayfa masaüstünde alt çizgiyle, mobilde renkli sol kenarla belirginleşir. Tanıtım ve duyurular slider'ın ardından tam genişlikte beyaz bir bölümde yer alır. İçerik geniş ekranlarda 5:2 oranında yan yana, dar ekranlarda alt alta düzenlenir. Duyuru ikonları sabit ölçülü bir sütunda başlıkla hizalanır. Ürün grupları görselli bağlantılarla, referanslar yatay kaydırılabilen bir listeyle sunulur. Alt bilgide slogan marka alanında, telif ve VERSION dosyasından okunan sürüm bilgisi alt satırda yer alır. Sayfa kaydırıldığında sağ altta başa dön düğmesi gösterilir.

- Laravel 13, Blade ve Tailwind CSS 4 kullanılır; Laravel Boost Tailwind becerisi ve sürüme uygun belgeler izlenir.
- Tekrarlanan UI parçaları mevcut yapı içinde Blade bileşenlerine ayrılır. Bileşen adları, özellikleri ve değişkenler İngilizce; metinler, etiketler ve hata mesajları Türkçedir.
- Genel site, Filament tema dosyalarını, yönetim paneli yerleşimini veya panel renklerini kendiliğinden devralmaz.
- Yerel HTML davranışı ve CSS önceliklidir. Alpine.js yalnızca gerekli etkileşim için değerlendirilir; React, Vue, Bootstrap veya gereksiz paket eklenmez.
- Bileşen referansları hazır bir kurumsal kimlik olarak kopyalanmaz. Gerçek şirket içeriği ve kullanıcı ihtiyacına göre özgün kompozisyon oluşturulur.
- Kanıtsız başarı sayıları, uydurma müşteri logoları, her bölümde aynı kart dizisi, amaçsız gradyanlar ve dekoratif hareketler kullanılmaz.

## Duyarlılık ve erişilebilirlik

Mobil öncelikli yerleşim, okunabilir uzun içerik, yatay taşmanın önlenmesi, klavye erişimi ve görünür odak temel gereksinimlerdir. Anlamsal HTML, başlık sırası, form etiketleri, yardımcı metinler, hata bildirimleri, görsel alternatifleri, renk dışı durum göstergeleri ve azaltılmış hareket tercihleri kontrol edilir. Etkileşimler yalnızca fare, hover veya sürükleme ile kullanılabilir bırakılmaz.

Kontrast ve erişilebilirlik gerçek arayüz ve onaylı renkler üzerinden değerlendirilir. Ana sayfada anlamsal başlıklar, içerik atlama bağlantısı, görünür odak, yerel details/summary mobil menü, azaltılmış hareket desteği ve görsel boyutları kullanılır. Bunlar tam bir WCAG uygunluk belgesi değildir.

## SEO ve performans

Teknik SEO denetimi, SEO ayarlarının üst bölümündeki düğmeyle açılır. Raporda adres sayıları ve açılır örnek listeleri bulunur. Her bulgu için en fazla beş örnek gösterilir. Uzun adresler dar ekranlarda satıra bölünür.

Yönetim panelinde SEO alanları arama motorları, sosyal medya ve gelişmiş seçenekler olarak gruplanır. Önizleme ve öneriler geniş alanda yan yana, dar alanda alt alta görünür. Platformlar klavyeyle seçilebilir. Etkin seçenek ve puan metinle belirtilir. Kartlar temsili örneklerdir. Ziyaretçi görünümüne analiz bileşenleri veya platform betikleri eklenmez.

Sayfa geliştirildiğinde Türkçe başlık ve açıklamalar, anlamlı bağlantılar, doğru başlık hiyerarşisi, uygun canonical bilgisi ve erişilebilir görseller değerlendirilir. Görsellere boyut verilir; gerektiğinde duyarlı görsel kaynakları ve gecikmeli yükleme kullanılır. JavaScript ve üçüncü taraf istekleri en aza indirilir. Yazı tipi yüklemesi, lisansı ve performansı ancak onaylı tipografi seçildikten sonra ele alınır.

## Karar kaydı

### İç sayfa başlıkları ve ürün galerisi

Ana sayfa dışında ziyaretçi sayfaları ortak içerik yolu ve başlık panelini kullanır. Ürün listesinin arama, sıralama, sayfa boyutu ve temizleme araçları panelin ikinci satırındadır. Dar ekranlarda seçim alanları alt alta yerleşir. Ürün kartlarında görsel, varsa öne çıkan etiketi, kod, ürün adı, kısa açıklama ve alt kenara hizalanmış inceleme bağlantısı bulunur.

Galeri okları ana görselin üzerinde ve büyütülmüş görünümde bulunur. Açık renkli pencere karartılmış sayfanın ortasında açılır. Küçük resimler altta ortalanır, seçili görsel kapanışta korunur. Yakınlaştırma ve kapatma düğmeleri pencere başlığındadır.

### Ürün kataloğu ve teklif akışı

Üst bilgi şeridi kaldırıldı. Katalogda arama ve sıralama araçları ürün listesinin üzerindedir. Kategoriler geniş ekranlarda solda, küçük ekranlarda açılır bölümde görünür. Ürün detayında galeri ve ürün bilgileri geniş ekranda yan yana, küçük ekranda alt alta yer alır. Teknik özellikler iki bölümün altındadır. Büyük görsel için yerel dialog bileşeni, küçük resimler, yön tuşları ve kapatıldığında odağı geri verme davranışı kullanılır.

Teklif formunda ürün seçimi görünür ve kaldırılabilir. İletişim sayfasında form önce gelir. İletişim kanalları, çalışma saatleri, sosyal bağlantılar ve harita site ayarlarına bağlıdır.

### Menü ve footer görünürlüğü — 2026-12-16

Dinamik sayfalar üst menü ve footer için ayrı seçilir; yayın durumu her iki alanın ön şartıdır. Üst menüde Ana Sayfa, Ürünler ve seçilmiş dinamik sayfalar yer alır. İletişim, masaüstünde menünün yanında ve mobilde menü listesinin altında tek bir düğme olarak gösterilir. Alt bölümdeki hızlı bağlantılar Ürünler sayfasını içerir. Sabit ana sayfa bölüm bağlantıları ve Kurumsal açılır menüsü kaldırıldı. Mobil menü aynı seçimleri gösterir; masaüstünde uzun bağlantılar satıra sarılır. Footer hızlı bağlantıları da sabit bölüm kısayollarını içermez. Ana sayfa bölümleri ve mevcut marka kararları korundu. 390 px mobil ve 1440 px masaüstü incelemesinde üst menünün yeni içeriği, taşma ve Escape ile kapatma davranışı doğrulandı.

### Dinamik sayfalar ve iletişim — 2026-12-16

Ana sayfa için onaylanmış palet ve sistem tipografisi korundu; yeni marka kararı alınmadı. Üst/alt alanlar ortak Blade bileşenlerine çıkarıldı. İletişim sayfasında içerik yolu ve kısa başlık alanının altında solda iletişim/saatler, sağda form bulunur; mobilde tek sütuna iner. Dinamik içerik solda okunabilir metin alanında, kurumsal bağlantılar sağdaki yardımcı panelde sunulur. HTML metinleri yalnızca `.page-content` altında biçimlendirilir; Filament teması veya Typography paketi yüklenmez.

UI/UX Pro Max'in `contact form error summary` sorgusundaki odaklanabilir hata özeti, alan bağlantıları ve hata sonrası girdi koruma önerileri uygulandı. Frontend Design ile mevcut teknik ve sade yön sürdürüldü. Web Design Guidelines üzerinden etiketler, otomatik tamamlama, zorunlu alan açıklamaları, odak, gönderim bildirimi ve dış bağlantılar incelendi. Ürün/kategori modülü veya sahte referans eklenmedi.

İletişim sayfası 1440, 390 ve 320 px genişliklerde incelendi; yatay taşma ve etiketsiz alan gözlenmedi. Mobil formun görünür odağı ve boş alıcı durumundaki Türkçe bildirim doğrulandı; tarayıcı konsolunda hata yoktu. Gerçek içerikli dinamik sayfa ve SMTP gönderimi Pest üzerinden doğrulandı; yerel veritabanına deneme sayfası eklenmedi.

### Ana sayfa — 2026-12-16

Kullanıcı elektrik malzemeleri sektörünü doğruladı; beyaz/açık gri zemin, lacivert `#142B45`, elektrik mavisi `#165DDE`, sınırlı sarı `#F4C542` ve yerel Segoe UI/Arial seçimini “Evet, bu tasarımı uygula” yanıtıyla onayladı. Karar ana sayfa kapsamındadır; ayrıca kurumsal logo üretilmedi. Logo ayarı boşsa geçici yıldırım işareti ve site adı gösterilir.

Kompozisyon: geniş elektrik panosu görseli ve sol hizalı başlık; altı ürün kategorisi; görsel/metin kurumsal bölümü; dört örnek ürün; teknik çizgili lacivert değer önerisi alanı; örnek uygulama alanları; iletişim ve footer. Başlıklar 30–74 px aralığında duyarlı ölçeklenir, içerik genişliği 80 rem ile sınırlıdır. Sürekli hareket, süs amaçlı metrik ve sahte müşteri logosu kullanılmaz.

UI/UX Pro Max'in `electrical supply corporate catalog` sorgusundan hiyerarşi, kontrast, belirgin CTA ve azaltılmış hareket önerileri alındı. Kataloğun farklı renk ve fontları yerine onaylı seçimler uygulandı; otomatik token çıktısı kalıcılaştırılmadı. Frontend Design ile görsel odak elektrik panosuna taşındı; Web Design Guidelines ile gezinme, odak, görsel yükleme ve hareket davranışı incelendi.

Ana görsel bu çalışma için yapay zekâyla üretildi; gerçek Ahmetoğlu tesisi olduğu iddia edilmez. Yerel WebP olarak sunulur. Ürün çizimleri projeye özel SVG temsilleridir. Ürün, kategori ve referans içerikleri geçicidir; fiyat, stok, garanti, müşteri veya tamamlanmış proje iddiası içermez.

Tarayıcı incelemesinde 1440 px masaüstü ve 390/320 px mobil genişlikler kontrol edildi. Mobil taşma gözlenmedi; menü açma, Escape ile kapatma ve odağı geri verme, bölüm bağlantısı sonrası menü kapatma ve çalışma saatlerini açma doğrulandı. Tarayıcı konsolunda hata yoktu. WebP 179.750 bayt; üretim CSS'i yaklaşık 77 kB, JavaScript 0,31 kB (sıkıştırma öncesi). Bu çalışma uyumlu bir özellik eklemesidir; sürüm sonlandırılmadığı için `VERSION` değişmedi.

### Katalogda kategori gezinmesi

Masaüstünde sol menü açık, mobilde açılır bölüm olarak başlar. Ana kategoriler 20’şer gösterilir. Seçili dal ve doğrudan çocukları görünür kalır. Kategori sayfaları arasında geçiş yapıldığında mobil menü açık tutulur. Bağlantılar JavaScript olmadan da kullanılabilir.

### Görünüm dosyaları

Ziyaretçi sayfaları `resources/views` altında `home`, `product`, `category`, `page` ve `contact` dizinlerinden açılır. Sayfaya özgü bölümler ilgili alanın `partials` dizinindedir. Ürün ve kategori listesi aynı `product.partials.listing` görünümünü kullanır. Ana sayfadaki örnek kart ve gerçek ürün kartı ayrı bileşenlerdir.

Ortak iskelet `components/layouts/app.blade.php` içindedir. Üst ve alt menüler `components/site`, genel arayüz öğeleri `components/ui`, tekrar kullanılan ürün öğeleri `components/product` altında bulunur. Bir görünümün adı değiştiğinde `PublicSiteComposer` kaydını, e-posta bağlantılarını ve iletişim formunun hata yanıtlarını kontrol edin.

### Görsel teslimi

Ürün kartları kapak küçük görselini, ana sayfadaki kategori kartları kategori küçük görselini kullanır. Ürün detayındaki ana görselde `srcset` ve `sizes` birlikte güncellenir. Ürün ve kategori listelerinde yalnızca ilk kartın görseli yüksek öncelikli yüklenir. Sonraki kartlar ve galeri küçük görselleri gecikmeli yüklenir. Galeri penceresinde detay dönüşümü, yakınlaştırmada asıl görsel kullanılır. Dönüşüm bulunmadığında özgün görsel kullanılabilir.

İlk slayt yüksek indirme önceliğine sahiptir. Sonraki slaytlar gecikmeli yüklenir. Yeni slaytlarda 640 piksele kadar mobil WebP, daha geniş ekranlarda masaüstü WebP seçilir. Siteye ait varsayılan pano görseli yalnızca gerektiğinde yüklenir.

## Ürün araçları

Detay sayfasında teklif ve teknik özellik bağlantılarının altında metin düğmeleri bulunur. WhatsApp sorusu yalnızca geçerli numara varsa gösterilir. Paylaşım bağlantıları açılır bölümde gruplanır. Kopyalama sonucu ekran okuyuculara bildirilir. Pano erişimi yoksa kullanıcıya seçilebilir metin sunulur. Baskıda gezinme ve etkileşim araçları gizlenir. PDF listesinde belge adı, biçim ve boyut birlikte verilir. Galeri görselinin alternatif metni boşsa ürün adı kullanılır.

## Katalog kapak yüklemesi

Ürün ve kategori listelerinde ilk kartın küçük kapak görseli sayfanın başında yüksek öncelikle istenir. Kart ve ön yükleme aynı dosyayı kullanır. İlk ürünün görseli yoksa yapılandırılmış varsayılan görsel seçilir. Boş sonuçta veya görsel yoksa ön yükleme üretilmez. Diğer kartlar gecikmeli yüklenir.

Genel sayfa zemini için mevcut mist rengi, içerik kartları için beyaz ve ana sayfada bölüm ayrımı için açık mavi kullanılır. İletişim formunda başarılı gönderim, hata ve bilgi durumları simge ve metinle gösterilir. Sosyal medya simgeleri en az 44 piksel tıklama alanına ve erişilebilir ada sahiptir.

Kategori filtresi, kartlar ve sayfalama ortak katalog panelinde yer alır. Harita ve ürün bilgileri beyaz panellerde sunulur. Ürün kartında ürün adı ve detay bağlantısı görünür. Açıklama ürün detayında yer alır.

Ürün kartlarında kare görsel alanı kullanılır; ürün ve logolar kırpılmadan, oranları korunarak gösterilir. Referans logoları ana sayfada ve referans listesinde ürün kartlarındaki gibi sabit kare alanda ortalanır. Görsel oranı alan yüksekliğini veya başlık hizasını değiştirmez; görseller kırpılmadan sığdırılır ve ek iç dolgu kullanılmaz. Kart metni logodan ayrı dolguyla hizalanır. Ürün türevlerinde ek kenar boşluğu yoktur. Detay galerisi sabit kare çerçeve kullanır. Seçilen görsel doğal oranı korunarak çerçevenin ortasına sığdırılır; görsel geçişinde alanın yüksekliği değişmez. Başlık en fazla iki satır kaplar. Genel paneller beyaz yüzeye döner ve renk geçişi sayfa başlığında kalır. Galeri önizlemesi görselin tamamını ekrana sığdırır. Küçük görseller ayrı şeritte sabit yükseklikte ve doğal oranlarına göre değişen genişliklerle gruplanır. Açılır galeride görüntü orantılı biçimde çerçeveye sığar ve çevresi koyu görünür.

PDF kartlarında görüntüleme ile dosya erişimi ayrı düğmelerdir. Referans kartlarında logo alanı resimden bağımsız sabit kare oranını korur; kart gövdesi ve bağlantılar ortak hizalama düzenini korur. Galeri küçük görselleri ileri ve geri düğmeleri arasında, büyütülmüş görünümde daha kompakt bir şeritte yer alır. Formlarda zorunluluk etiketi alanın yanında görünür.

Katalog kartları isteğe bağlı kapak görselini sabit yükseklikte ve kırpmadan gösterir. Kapaksız kartlarda PDF simgesi bulunur. Görüntüleyici araçları sayfa başlığında, tam ekrandan çıkış düğmesi açık PDF çerçevesinin üstündedir.

Katalog ve referans kartları beyaz yüzeyi korur. Kart grupları açık gri, kenarlıklı bir panelde sunulur. Ana sayfa ve referans dizini aynı firma kartını kullanır.

Yönetim formlarında kategori ve sayfa SEO alanları ayrı sekmede yer alır. Sayfa içeriği geniş sütunda, yayın ayarları sağ sütunda gösterilir. Katalog, referans ve slayt formlarında geniş ekranda içerik ve dosya alanları iki sütuna ayrılır. Dar ekranda alanlar tek sütunda sıralanır.

Yönetim formunda ilişkili alanlar aynı sütunda gruplanır ve paneller üstten hizalanır. SEO alanları ve canlı önizleme tam genişlikte alt alta gösterilir. Görsel yükleme alanları geniş sol sütunu veya tam genişlikteki paneli kullanır. Tekrarlanan ürün özelliklerinde ad ve değer aynı satırı paylaşır.

Mobilde katalog araması görünür kalır ve sıralama seçenekleri açılır panelde sunulur. Uzun kurumsal metinler 72 karakter genişliğiyle sınırlandırılır. Yazılı sayfalama düğmeleri içerik genişliğine göre boyutlanır. İletişim kısayolları formun üstünde bulunur.

Katalog filtreleri etkinse mobilde açık kalır ve seçili değerler başlıkta özetlenir. Görsel hatalarında tekrar deneme sunulur. PDF sayfa içi tam ekranda arka içerik etkileşime kapanır. Ürün kartlarının tam adı erişilebilir ad ve yerel başlık ipucuyla korunur.
