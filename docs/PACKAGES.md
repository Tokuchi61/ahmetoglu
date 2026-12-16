# Paketler ve Bileşen Referansları

## Bağımlılık ilkesi

Tasarım becerileri uygulama paketleri değildir. Tasarım becerileri kurulurken `composer.json`, `composer.lock`, `package.json` ve `package-lock.json` değiştirilmedi; üretim veya proje geliştirme bağımlılığı eklenmedi. Kurulum araçlarının geçici önbelleği ve uygulama dışındaki CLI derleme bağımlılıkları dağıtımın parçası değildir.

Kurulu sürümler kurulum incelemesinde `composer show --direct` ve yerel paket dosyaları üzerinden doğrulandı:

| Paket / araç | Doğrulanan sürüm | Rol |
| --- | --- | --- |
| Laravel | 13.47.0 | Uygulama çatısı |
| Filament | 5.12.6 | Yönetim paneli |
| Spatie Media Library | 11.25.0 | Katalog medyası |
| Filament Spatie Media Library eklentisi | 5.12.6 | Görsel alanları |
| Spatie Sluggable | 3.8.1 | Kalıcı bağlantılar |
| Laravel Boost | 2.11.1 | Yönergeler, beceriler ve MCP |
| Tailwind CSS | 4.3.5 | UI yardımcı sınıfları |
| `@tailwindcss/vite` | 4.3.5 | Vite bütünleşmesi |
| Vite | 8.4.4 | Ön yüz derlemesi |
| `skills` | 1.11.0 | Geçici kullanılan resmi beceri kurulum aracı; proje bağımlılığı değil |
| UI/UX Pro Max kaynak CLI'si | 2.5.0 | Sabit resmi commit'ten geçici alanda derlenen kurulum aracı |
| Python | 3.13.0 | UI/UX Pro Max için mevcut yerel çalışma zamanı; yeni kurulmadı |

Bağımlılıkların kesin çözümü Composer ve NPM kilit dosyalarıdır. Bu tablo uygulamanın sürümünü tanımlamaz; uygulama sürümü yalnızca `VERSION` içindedir.

## Tasarım becerilerinin lisansları

| Kaynak | İncelenen lisans | Koruma |
| --- | --- | --- |
| [UI/UX Pro Max](https://github.com/nextlevelbuilder/ui-ux-pro-max-skill/blob/4c3e245ba35b05be63768977a7e185acb95d77d4/LICENSE) | Resmi kaynak commit'inde MIT | Kaynak LICENSE beceri klasöründe tutulur |
| [Anthropic Frontend Design](https://github.com/anthropics/skills/blob/c82f95bc9d46711013adb11f692bcd915f559ce0/skills/frontend-design/LICENSE.txt) | Apache-2.0 | Orijinal LICENSE.txt birlikte kuruldu |
| [Vercel Agent Skills](https://github.com/vercel-labs/agent-skills/blob/18e8440f8e9eebe072fe1617bf19af957e942a97/README.md#license) | Resmi README içinde MIT beyanı | Orijinal beceri içeriği, yazar bilgisi ve sabit kaynak kaydı korunur |
| [Vercel Skills CLI](https://github.com/vercel-labs/skills/blob/aa68c188ed117887708f51c7cc051a837e2f955f/LICENSE) | MIT | Yalnızca kurulum aracı olarak kullanıldı |

UI/UX Pro Max'in NPM dağıtımındaki lisans ifadeleri arasındaki fark ve bu nedenle seçilen resmi kaynak kurulumu [SKILLS.md](SKILLS.md) içinde kayıtlıdır. Üçüncü taraf lisans ve telif metinleri çevrilerek değiştirilmez.

## Bileşen kaynakları

Hiçbir bileşen deposu uygulamaya klonlanmadı; HyperUI, Preline ve Flowbite NPM paketleri kurulmadı. Aşağıdaki bağlantılar ve seçim ölçütleri gelecekteki frontend işlerinin referans yapılandırmasıdır. Bu aşamada bileşen kodu kopyalanmadı.

### Birincil: HyperUI

- [Resmi depo](https://github.com/markmead/hyperui)
- [İncelenen kaynak](https://github.com/markmead/hyperui/tree/01d8d6d95a86c2a854d1cec2818bdfd5890b2380): `01d8d6d95a86c2a854d1cec2818bdfd5890b2380`
- [Lisans](https://github.com/markmead/hyperui/blob/01d8d6d95a86c2a854d1cec2818bdfd5890b2380/LICENSE): MIT; Mark Mead telif ve lisans bildirimi korunur.
- İncelenen paket dosyası Tailwind 4 araçlarını kullanır. Seçilen bileşenin sınıfları yine de kurulu Tailwind 4.3.5 ve uygulamanın mevcut CSS yapısıyla doğrulanır.
- Semantik HTML ve Tailwind desenleri gerektiğinde yeniden kullanılabilir Blade bileşenlerine uyarlanır. HyperUI'nin kendi site çatısı, eklentileri, fontları veya paket yapılandırması uygulamaya taşınmaz.

### İsteğe bağlı: Flowbite

- [Resmi depo](https://github.com/themesberg/flowbite)
- [İncelenen kaynak](https://github.com/themesberg/flowbite/tree/86ac513fc4a7d11926692f13cad82dc68d4b90b9): `86ac513fc4a7d11926692f13cad82dc68d4b90b9`
- [Lisans](https://github.com/themesberg/flowbite/blob/86ac513fc4a7d11926692f13cad82dc68d4b90b9/LICENSE.md): MIT; Bergside Inc. telif ve lisans bildirimi korunur.
- İncelenen paket sürümü 5.0.0 ve derleme araçları Tailwind 4 tabanlıdır. Yalnızca açık kaynak depodaki uyumlu bileşenler değerlendirilir; Pro ürünleri bu lisans varsayımıyla kullanılamaz.
- JavaScript eklentisi, tema katmanı veya paket gerektiren bir örnek otomatik alınmaz. Önce yerel HTML/CSS ile, gerekiyorsa mevcut Alpine.js yaklaşımıyla karşılanıp karşılanmadığı değerlendirilir.
- Alt bileşenler, özellikle tarih seçici gibi ayrı lisans dosyası bulunan parçalar, kendi bildirimleriyle ayrıca incelenir.

### İsteğe bağlı ve koşullu: Preline UI

- [Resmi depo](https://github.com/htmlstreamofficial/preline)
- [İncelenen kaynak](https://github.com/htmlstreamofficial/preline/tree/0dfbc35c10360c2608fd134021bc1dbc18d8c8eb): `0dfbc35c10360c2608fd134021bc1dbc18d8c8eb`
- [Resmi lisans metni](https://github.com/htmlstreamofficial/preline/blob/0dfbc35c10360c2608fd134021bc1dbc18d8c8eb/LICENSE), MIT ile birlikte **Preline UI Fair Use License** koşullarını içerir; kaynak yalnızca MIT olarak etiketlenmez.
- Metin; rekabet eden ürünler, türevlerin sunumu, kaynak belirtme ve yeniden dağıtım için ek koşullar içerir. Uygunluk bileşen seçimi ve kullanım senaryosu özelinde değerlendirilir. Koşullar açıkça karşılanamıyorsa HyperUI tercih edilir.
- İncelenen paket sürümü 5.1.0'dır. Kullanılacak örneğin Tailwind 4 ve Blade uyumluluğu ayrıca kontrol edilir. Preline JavaScript paketi, veri öznitelikleriyle çalışan eklentileri veya Pro varlıkları bu referans kaydıyla kurulmuş sayılmaz.

## Her bileşen seçiminde kontrol

Dinamik sayfalar ve iletişim uygulamasında (2026-12-16), HyperUI'nin [Contact Forms](https://www.hyperui.dev/components/marketing/contact-forms/) ve [Inputs](https://www.hyperui.dev/components/application/inputs/) örnekleri etiket ve form yerleşimi referansı olarak incelendi. Örneklerdeki Forms eklentisi kurulmadı; alanların sınır, odak ve boşlukları mevcut Tailwind 4 yardımcılarıyla özgün Blade bileşeninde yazıldı. Yeni bir kod/varlık paketi kopyalanmadı. Filament'in mevcut Symfony HTML temizleyicisi, yerel RichEditor ve Laravel Mail kullanıldı; yeni Composer/NPM bağımlılığı eklenmedi.

Ana sayfa uygulamasında (2026-12-16) HyperUI'nin [Header](https://www.hyperui.dev/components/marketing/headers/) ve [Sections](https://www.hyperui.dev/components/marketing/sections/) sayfaları birincil düzen referansı olarak incelendi. Sabit kaynak inceleme kaydı yukarıdaki `01d8d6d95a86c2a854d1cec2818bdfd5890b2380` commit'idir. Semantik gezinme ve duyarlı görsel/metin yerleşimi esas alındı; önemli bir kod bloğu veya varlık kopyalanmadı. Blade bileşenleri ve SVG ürün temsilleri proje için yazıldı. Preline/Flowbite paketi veya kodu kullanılmadı.

Ana görsel bu çalışma için üretildi ve yerel WebP olarak optimize edildi. Onaylı sistem yazı tipi için başlangıçtaki Bunny/Instrument Sans derleme tanımı kaldırıldı; haricî font isteği eklenmedi. Composer/NPM bağımlılıkları ve kilit dosyaları değişmedi.

1. Bileşenin tam kaynak yolu, kaynak commit'i ve lisansını kaydedin. Depo lisansının ücretli şablon, logo, fotoğraf, font veya diğer varlıklara kendiliğinden uygulanacağını varsaymayın.
2. HTML anlamını, klavye/odak davranışını, mobil yerleşimini ve Tailwind 4 uyumluluğunu inceleyin.
3. Mevcut Blade bileşenini yeniden kullanın veya projeye özgü bir bileşene uyarlayın; kurumsal kimliği onaysız belirlemeyin.
4. Kopyalanan önemli kod parçalarının gerekli telif/lisans bildirimlerini dağıtımda koruyun. Şu anda kod kopyalanmadığı için uygulamaya bileşen lisans dosyaları eklenmedi.
5. Ek bağımlılık gereksinimini gerekçelendirin; React, Vue, Bootstrap, ikinci Alpine çalışma zamanı veya gereksiz UI paketi eklemeyin.
6. İlgili testleri, erişilebilirlik incelemesini ve ön yüz derlemesini yapın. Kullanılan referans ve lisans kararını bu belgeye, tamamlanan değişikliği değişiklik günlüğüne kaydedin.

Referans güncellemeleri yalnızca yeni resmi commit'in lisans ve uyumluluk incelemesinden sonra yapılır. Kaynak bağlantıları güncellendiğinde mevcut bileşenlerin davranışı veya yayımlanmış sürüm kayıtları geriye dönük değiştirilmez.
