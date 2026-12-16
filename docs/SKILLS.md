# Tasarım Becerileri

## Agent keşfi düzeltmesi — 2026-12-16

Mevcut Codex Agent oturumu `.agents/skills` altındaki iki beceriyi tanırken `.cursor/skills` altındaki UI/UX Pro Max'i başlangıç listesine almadı. [Cursor belgeleri](https://cursor.com/docs/context/skills) iki proje konumunu da destekler; [Codex belgeleri](https://developers.openai.com/codex/skills/) depo kapsamında `.agents/skills` yolunu tanımlar. Üç tasarım becerisi bu ortak konumda birleştirildi; eski konumda kopya veya sembolik bağlantı bırakılmadı.

UI/UX Pro Max'in `name: ui-ux-pro-max` değeri klasör adıyla eşleşir; `description` boş değildir ve 1024 karakter sınırının altındadır. `SKILL.md`, BOM içermeyen geçerli UTF-8 ve YAML frontmatter kullanır. İsteğe bağlı `agents/openai.yaml` keşif için gerekli değildir; eklenmedi. Taşınan 88 dosyanın SHA-256 özetleri karşılaştırıldı; yalnızca `SKILL.md` içindeki proje köküne göre komut yolları güncellendi. Betikler, kataloglar, test verileri, lisans ve metadata korundu. Betiklerin `__file__` tabanlı veri yolları değişiklik gerektirmedi.

Doğrulanmış kaynak commit'i `4c3e245ba35b05be63768977a7e185acb95d77d4` korunur. `skills-lock.json` kaydı mevcut `skills@1.11.0` aracının kilit yazıcısı ve klasör özeti işleviyle eklendi; şema değiştirilmedi. `computedHash`, yerel yol uyarlamasını ve kaynak lisansını içeren kurulu klasörün özetidir. CLI çıktısı depodaki tek bir kaynak `SKILL.md` dosyasına karşılık gelmediği için yanıltıcı bir `skillPath` eklenmedi. Güncellemede sabit commit'ten aynı CLI üretimi ve ortak konuma yol uyarlaması tekrarlanmalıdır.

`SKILL.md` içindeki `../design-system/scripts/generate-tokens.cjs` ifadesi başka bir becerinin token adlandırmasıyla karşılaştırmadır; çalıştırılacak komut veya zorunlu bağımlılık değildir. Ek beceri kurulmaz. Birlikte taşınan bazı upstream testleri kaynak deponun `src/`, `cli/` veya `.claude/` düzenini gerektirir; bu testler korunur, bağımsız kurulumda tümünün geçtiği iddia edilmez.

### Yeni oturumda doğrulama

1. Aynı proje kökünde yeni bir Agent konuşması başlatın. Liste yenilenmezse Cursor'da `Developer: Reload Window` çalıştırın veya Codex'i yeniden başlatın.
2. Cursor'da `/` menüsünde `ui-ux-pro-max` arayın. Codex CLI/IDE'de `/skills` veya `$ui-ux-pro-max` ile seçin; masaüstünde mevcut beceri seçicisini kullanın.
3. Agent'tan başlangıçta keşfedilen beceriler arasında `ui-ux-pro-max` adını ve `.agents/skills/ui-ux-pro-max/SKILL.md` yolunu bildirmesini isteyin. Dosyanın elle okunması otomatik keşif kanıtı değildir.
4. Beceriyi açıkça çağırıp yalnızca `keyboard focus modal` UX aramasını yaptırın; yerel `scripts/search.py` ve `data/` üzerinden sonuç geldiğini doğrulayın. Sayfa veya marka üretimi gerekmez.
5. Frontend dosyalarında `design.mdc` kuralının yeni yolu kullandığını ve üç tasarım becerisinin yinelenmeden listelendiğini kontrol edin.

Bu oturumun başlangıç beceri listesi yeniden oluşturulamadığından yeni oturumda gerçek otomatik keşif ve menü kontrolü ayrıca yapılmalıdır.

### Düzeltmenin doğrulama sonuçları

- Resmi `skills@1.11.0 list --agent cursor` üç beceriyi ortak konumda doğru kaynaklarıyla listeledi. Aynı aracın frontmatter ayrıştırıcısı adı ve 495 karakterlik açıklamayı başarıyla okudu; UTF-8, BOM yokluğu, tüm çalıştırılabilir komut yolları ve kilit özeti doğrulandı.
- 88 dosya Git'teki önceki kurulumla karşılaştırıldı; yalnızca giriş dosyasındaki beklenen yol uyarlaması farklıdır. Boost becerileri/yönergeleri ve bağımlılık dosyaları değiştirilmedi.
- `validate_data.py`: 12 alan kataloğu, 23 yığın kataloğu ve `ui-reasoning.csv` başarılı. UX ve Laravel aramaları sonuç döndürdü; `test_core.py` 43, `test_search_cli_options.py` 12 test ile geçti.
- Python testlerinin ilk sandbox denemesinde geçici dosyalara hard link oluşturulması engellendi; aynı testler izinli çalıştırmada geçti. `skill-creator` içindeki `quick_validate.py`, mevcut Python ortamında PyYAML bulunmadığı için çalışmadı; paket kurulmadı. Bunun yerine mevcut resmi beceri aracının YAML ayrıştırıcısı ve ek yerel kontroller kullanıldı.
- Laravel testlerinin ilk sandbox denemesi autoload dosyasını açamadı; izinli tekrar çalıştırma ayrılmış SQLite bellek veritabanında **47 test / 199 doğrulama** ile geçti. Laravel Pint başarılı oldu.
- Bu düzeltme bir sonraki sürüm için PATCH kapsamındadır; sürüm sonlandırılmadığından `VERSION` değiştirilmedi. GitHub'a gönderim veya sürüm yayını yapılmadı.

## Kapsam

Üç tasarım becerisi proje düzeyinde kuruldu. Global beceri kurulumu veya üretim bağımlılığı eklenmedi. Laravel Boost'un mevcut beş becerisi, yönergeleri ve MCP yapılandırması korunur. Kaynak beceri talimatları ve lisans metinleri özgün dillerinde tutulur; proje kullanım belgeleri Türkçedir.

## Kurulu beceriler

| Beceri | Görevi | Proje yolu | Resmi kaynak ve sabit commit |
| --- | --- | --- | --- |
| UI/UX Pro Max | Tasarım sistemi araştırması, UX ve yığına uygun öneriler | `.agents/skills/ui-ux-pro-max/` | [nextlevelbuilder/ui-ux-pro-max-skill](https://github.com/nextlevelbuilder/ui-ux-pro-max-skill/tree/4c3e245ba35b05be63768977a7e185acb95d77d4), `4c3e245ba35b05be63768977a7e185acb95d77d4` |
| Anthropic Frontend Design | Görsel kimlik, özgün kompozisyon ve tasarım kalitesi | `.agents/skills/frontend-design/` | [anthropics/skills](https://github.com/anthropics/skills/tree/c82f95bc9d46711013adb11f692bcd915f559ce0/skills/frontend-design), `c82f95bc9d46711013adb11f692bcd915f559ce0` |
| Vercel Web Design Guidelines | Erişilebilirlik ve arayüz incelemesi | `.agents/skills/web-design-guidelines/` | [vercel-labs/agent-skills](https://github.com/vercel-labs/agent-skills/tree/18e8440f8e9eebe072fe1617bf19af957e942a97/skills/web-design-guidelines), `18e8440f8e9eebe072fe1617bf19af957e942a97` |

Her klasörde geçerli `name` ve `description` alanlarını içeren `SKILL.md` bulunur. [Cursor beceri belgeleri](https://cursor.com/docs/context/skills), proje düzeyinde hem `.agents/skills` hem `.cursor/skills` konumlarını tanımlar. Güncel resmi `skills` aracı Cursor hedefi için ortak `.agents/skills` yolunu kullanır. Aynı becerinin iki konumda kopyası oluşturulmadı; Windows sembolik bağlantısı gerekmez.

## İnceleme ve kurulum kaydı

İnceleme tarihi: **2026-12-16**.

### UI/UX Pro Max

Resmi deponun README ve MIT lisansı; CLI giriş noktası, `init` komutu, şablon üreticisi, Cursor platform şablonu, derleme betiği ve Python araçlarının dosya/ağ davranışları incelendi.

NPM'deki `ui-ux-pro-max-cli@2.15.0` paketinin `package.json` lisansı MIT iken dağıtılmış README içinde `CC-BY-NC-4.0` ifadesi bulundu. Bu çelişkili dağıtım kurulmadı. Bunun yerine yukarıdaki MIT lisanslı resmi kaynak commit'inin `cli/package.json` içinde **2.5.0** olarak belirtilen CLI'si kullanıldı.

Resmi depo, uygulama dışında geçici bir alana seyrek checkout ile alındı. CLI bağımlılıkları yalnızca bu geçici alanda `npm ci --ignore-scripts --no-audit --no-fund` ile hazırlandı ve resmi `node scripts/build.mjs` betiğiyle derlendi. Ardından boş bir geçici proje içinde:

```powershell
node <incelenen-cli>/dist/index.js init --ai cursor --offline --dry-run
node <incelenen-cli>/dist/index.js init --ai cursor --offline
```

Resmi CLI altı ek beceri de ürettiğinden ilk kurulumda uygulamaya yalnızca üretilen `.cursor/skills/ui-ux-pro-max` klasörü alındı. Agent keşfi düzeltmesinde bu klasör bütünüyle `.agents/skills/ui-ux-pro-max` konumuna taşındı. Resmi MIT `LICENSE` dosyası aynı klasöre eklendi. Banner, marka, slayt veya başka tasarım becerileri uygulamaya kurulmadı. Veri kataloglarındaki farklı yığınlara ait örnekler, bu yığınların uygulamaya kurulduğu anlamına gelmez.

Bu yöntem resmi Cursor çıktısını korurken istenmeyen becerileri ve üretim bağımlılıklarını uygulamadan uzak tutar. Yeni bir makinede repodaki beceri dosyaları kullanılabilir; CLI'nin veya geçici derleme bağımlılıklarının kurulması gerekmez.

### Frontend Design ve Web Design Guidelines

`skills@1.11.0` kurulum aracının resmi kaynakları, MIT lisansı, NPM dağıtımı, kopyalama ve yol kontrolleri, kaynak indirme, kilit dosyası ve telemetri davranışları incelendi. Beceri dosyaları ve başvurulan yerel referanslar kurulumdan önce okundu.

Kullanılan resmi kurulum komutları:

```powershell
$env:DISABLE_TELEMETRY = '1'
npx --yes --ignore-scripts skills@1.11.0 add https://github.com/anthropics/skills/tree/c82f95bc9d46711013adb11f692bcd915f559ce0/skills/frontend-design --skill frontend-design --agent cursor --copy --yes --no-gitignore
npx --yes --ignore-scripts skills@1.11.0 add https://github.com/vercel-labs/agent-skills/tree/18e8440f8e9eebe072fe1617bf19af957e942a97/skills/web-design-guidelines --skill web-design-guidelines --agent cursor --copy --yes --no-gitignore
```

Bu değişken yalnızca kurulum sürecinde kullanıldı; sistem veya proje ortam dosyalarına yazılmadı. Araç telemetrisi ve harici beceri-audit istekleri gönderilmedi; kaynak incelemesi yerel olarak yapıldı. Kaynak commit'leri ve içerik özetleri aracın ürettiği `skills-lock.json` dosyasında tutulur. Bu dosyanın şeması elle değiştirilmez.

Frontend Design'ın Apache-2.0 lisansı `LICENSE.txt` ile birlikte kuruldu. Vercel deposunun README içindeki MIT beyanı [sabit kaynak kaydından](https://github.com/vercel-labs/agent-skills/blob/18e8440f8e9eebe072fe1617bf19af957e942a97/README.md#license) doğrulandı.

## Kullanım

Frontend işi başlamadan `.cursor/rules/design.mdc` ve [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md) okunur. UX kararları UI/UX Pro Max, görsel yaklaşım Frontend Design, son erişilebilirlik/UI incelemesi Web Design Guidelines ile ele alınır. Laravel Boost'un `tailwindcss-development` becerisi teknik uygulama kurallarının kaynağıdır.

Cursor Agent içinde `/ui-ux-pro-max`, `/frontend-design` veya `/web-design-guidelines` ile açık çağrı yapılabilir; becerilerin açıklamaları bağlama göre otomatik seçimi de destekler. Yeni kurulumdan sonra projeyi yeniden açın veya editör penceresini yeniden yükleyip yeni bir Agent konuşması başlatın.

UI/UX Pro Max için Python 3 standart kütüphanesi yeterlidir; `pip` paketi gerekmez. Bu makinede doğrulanan yorumlayıcı `C:\laragon\bin\python\python-3.13\python.exe` ve sürümü 3.13.0'dır. Genel `python` komutu Windows uygulama takma adına gidiyorsa doğrudan bu yorumlayıcıyı kullanın:

```powershell
& C:/laragon/bin/python/python-3.13/python.exe .agents/skills/ui-ux-pro-max/scripts/search.py "keyboard focus modal" --domain ux --json -n 1
& C:/laragon/bin/python/python-3.13/python.exe .agents/skills/ui-ux-pro-max/scripts/search.py "blade components" --stack laravel --json -n 1
```

Başka bir makinede komutun yorumlayıcı kısmını o makinedeki gerçek Python 3 yoluyla değiştirin. Renk veya yazı tipi üretmeyen bu sorgular kurulum doğrulamasında kullanıldı. Marka onayı olmadan tasarım sistemi kalıcılaştırma veya token üretme komutları çalıştırılmaz.

Web Design Guidelines incelemesinde önce `references/command.md` okunur; güncel kurallar için ağdan otomatik veri çekilmez. Birlikte gelen referans `vercel-labs/web-interface-guidelines` deposunun `434b7f91364665f2f733b310ec54809bf8f37937` commit'ine bağlıdır. LF satır sonlarıyla SHA-256 özeti:

```text
d246b026f4f29b5823a9cc857f9edf3d2507002e055e32040cadeaf3b38e0234
```

Windows Git checkout'u CRLF üretebildiğinden ham dosya özeti farklı olabilir; LF'ye normalize edilen içerik resmi beceride belirtilen özetle eşleşir.

## Talimat çakışmalarını önleme

- Kullanıcı talebi, onaylı marka kararları, proje yığını ve Laravel Boost kuralları önceliklidir.
- React, Next.js, GSAP veya mobil uygulamaya özgü örnekler bağımlılık kurma talimatı değildir. Browser arayüzlerinde Blade, HTML ve Tailwind 4 karşılıkları kullanılır.
- Vercel kontrol listesindeki React özellik adları HTML/Blade davranışına uyarlanır; Türkçe metinlerde İngilizce başlık yazım kuralları uygulanmaz.
- UI/UX Pro Max içindeki `web` veri alanı yerel mobil uygulama kurallarını da kapsar; web sitesinde `ux`, `laravel` ve `html-tailwind` sorguları tercih edilir.
- Kaynak beceriler proje tercihlerine göre yeniden yazılmaz. Projeye özgü sınırlar `design.mdc` içinde tutulur.
- Renk ve tipografi kullanıcı onayı bekler; genel site Filament temasından bağımsızdır. Bu kurulumda sayfa geliştirilmedi.

## Güncelleme süreci

1. `VERSION`, `CHANGELOG.md`, mevcut kurallar ve Git durumunu okuyun. İlgili resmi deponun yeni commit'ini, lisansını, dosyalarını ve kurulum kodunu geçici bir alanda inceleyin.
2. Yeni sürüm/commit'i açıkça sabitleyin. `latest`, tüm becerileri kuran seçenekler ve körlemesine toplu güncelleme kullanmayın.
3. UI/UX Pro Max için resmi CLI'yi geçici alanda derleyip `--dry-run` uygulayın; yalnızca hedef beceri çıktısını alın. Canlı proje üzerinde `--force`, `--global` veya `--ai all` kullanmayın.
4. Diğer iki beceri için yukarıdaki `skills add` komutlarında kaynak commit'ini bilinçli olarak güncelleyin. Hedef, beceri adı ve `--copy --no-gitignore` seçenekleri korunur. Beklenmeyen dosyalar varsa kurulumu durdurun.
5. Kaynak farklarını ve yerel değişiklikleri inceleyin; lisansları, referans özetlerini, `skills-lock.json` ve bu kaydı güncel tutun. Boost dosyalarının özetlerini önce/sonra karşılaştırın.
6. Keşif, Python aramaları, ilgili testler ve Pint kontrollerini tekrarlayın. Değişiklikleri `Yayımlanmamış` altında kaydedin; tamamlanmamış UI doğrulamasını tamamlandı olarak yazmayın.
7. Türkçe commit hazırlayın. Sürüm sonlandırılmadıkça `VERSION` değişmez. Kullanıcının kalıcı onayıyla, doğrulanmış tamamlanmış çalışma iş sonunda `Tokuchi61/ahmetoglu` deposunun `main` dalına gönderilir; bu hedef için tekrar onay sorulmaz; etiket gönderimi ve yeni sürüm yayını ayrıca onay gerektirir.

## Doğrulama ve elle yapılacak kontrol

Dosya yolları, beceri isimleri, açıklamalar, tekrar etmeyen yerleşim, kaynak eşleşmeleri, yerel referans özeti ve Python aramaları denetlenir. Resmi `skills list --agent cursor`, üç ortak beceriyi proje kapsamında kaynaklarıyla listeler. Kopya kurulumda bağlantı kurulmadığını belirten çıktı, sembolik bağlantı kullanılmamasıyla uyumludur.

Cursor arayüzü bu oturumda erişilebilir değilse gerçek otomatik etkinleşme veya `/` menüsünde görünme testi yapılmış sayılmaz. Kullanıcı projeyi Cursor'da açıp üç becerinin listelendiğini, açık çağrıyla yüklendiğini ve Blade/CSS dosyası üzerinde `design.mdc` kuralının bağlandığını doğrulamalıdır. Bu kontrol sırasında sayfa üretmek veya marka kararı almak gerekmez.

### Bu kurulumda alınan sonuçlar

- Üç yeni becerinin keşif meta verisi, isim/klasör eşleşmesi ve desteklenen proje yolları doğrulandı; mevcut beş Boost becerisiyle birlikte sekiz benzersiz beceri bulundu.
- Resmi CLI çıktısı ve kaynak dosyaları karşılaştırıldı; Vercel referansının LF özeti resmi kayıtla eşleşti.
- Mevcut Boost becerileri, `AGENTS.md`, `CLAUDE.md`, `boost.json` ve `.cursor/mcp.json` dosyalarının kurulum öncesi/sonrası SHA-256 özetleri aynı kaldı.
- `design.mdc` dosya desenlerinin Blade, CSS, JavaScript ve tasarım belgesini kapsadığı; backend model dosyasını kapsamadığı doğrulandı.
- İki yerel Python araması başarılı oldu. Mevcut Pest paketi **47 test / 199 doğrulama** ile geçti; Laravel Pint başarılı oldu.
- Uygulama kodu, Composer/NPM bağımlılık dosyaları, yayımlanmış sürüm kaydı ve `VERSION` değiştirilmedi. Yeni çalışma `Yayımlanmamış` altında kayıtlıdır.
- Erişilebilir uygulamalar içinde Cursor bulunmadı; bu nedenle editör menüsünden keşif ve gerçek etkinleştirme kontrolü elle yapılmayı bekliyor. Yeni bir Cursor Agent konuşmasında beceriler çağrılarak doğrulanmalıdır.
