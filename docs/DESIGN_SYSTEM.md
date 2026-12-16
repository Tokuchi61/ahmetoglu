# Tasarım Sistemi

## Durum ve kapsam

Bu belge kurumsal genel site için tasarım kararlarının ve çalışma ilkelerinin kaydıdır. Henüz genel site sayfası, marka paleti veya tipografi uygulanmadı. Mevcut Filament yönetim paneli ayrı bir arayüzdür; panelin renk ve yazı tipi seçimleri genel sitenin marka kararı sayılmaz.

## Onay bekleyen marka kararları

| Karar | Durum |
| --- | --- |
| Kurumsal renk paleti ve anlamsal renk rolleri | Kullanıcı onayı bekleniyor |
| Yazı tipi ailesi, ağırlıkları ve tipografik ölçek | Kullanıcı onayı bekleniyor |
| Logo, marka varlıkları ve kullanım izinleri | Kullanıcıdan doğrulanacak |
| Hedef kitle, içerik öncelikleri ve kurumsal görsel yön | Sayfa tasarımından önce netleştirilecek |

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

- Laravel 13, Blade ve Tailwind CSS 4 kullanılır; Laravel Boost Tailwind becerisi ve sürüme uygun belgeler izlenir.
- Tekrarlanan UI parçaları mevcut yapı içinde Blade bileşenlerine ayrılır. Bileşen adları, özellikleri ve değişkenler İngilizce; metinler, etiketler ve hata mesajları Türkçedir.
- Genel site, Filament tema dosyalarını, yönetim paneli yerleşimini veya panel renklerini kendiliğinden devralmaz.
- Yerel HTML davranışı ve CSS önceliklidir. Alpine.js yalnızca gerekli etkileşim için değerlendirilir; React, Vue, Bootstrap veya gereksiz paket eklenmez.
- Bileşen referansları hazır bir kurumsal kimlik olarak kopyalanmaz. Gerçek şirket içeriği ve kullanıcı ihtiyacına göre özgün kompozisyon oluşturulur.
- Kanıtsız başarı sayıları, uydurma müşteri logoları, her bölümde aynı kart dizisi, amaçsız gradyanlar ve dekoratif hareketler kullanılmaz.

## Duyarlılık ve erişilebilirlik

Mobil öncelikli yerleşim, okunabilir uzun içerik, yatay taşmanın önlenmesi, klavye erişimi ve görünür odak temel gereksinimlerdir. Anlamsal HTML, başlık sırası, form etiketleri, yardımcı metinler, hata bildirimleri, görsel alternatifleri, renk dışı durum göstergeleri ve azaltılmış hareket tercihleri kontrol edilir. Etkileşimler yalnızca fare, hover veya sürükleme ile kullanılabilir bırakılmaz.

Kontrast ve erişilebilirlik, gerçek arayüz ve onaylı renkler üzerinden ölçülür. Henüz sayfa geliştirilmediğinden bu belge herhangi bir sayfanın erişilebilirlik denetiminden geçtiğini iddia etmez.

## SEO ve performans

Sayfa geliştirildiğinde Türkçe başlık ve açıklamalar, anlamlı bağlantılar, doğru başlık hiyerarşisi, uygun canonical bilgisi ve erişilebilir görseller değerlendirilir. Görsellere boyut verilir; gerektiğinde duyarlı görsel kaynakları ve gecikmeli yükleme kullanılır. JavaScript ve üçüncü taraf istekleri en aza indirilir. Yazı tipi yüklemesi, lisansı ve performansı ancak onaylı tipografi seçildikten sonra ele alınır.

## Karar kaydı

Henüz onaylanmış marka kararı bulunmuyor. Gelecekteki kararlar burada tarih, kapsam ve onay bilgisiyle kaydedilecektir. Beceri kurulumu kamuya açık site geliştirmesini başlatmaz.
