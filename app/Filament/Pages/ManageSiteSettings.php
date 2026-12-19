<?php

namespace App\Filament\Pages;

use App\Filament\Schemas\Settings\BrandingSettingsSchema;
use App\Filament\Schemas\Settings\ContactSettingsSchema;
use App\Filament\Schemas\Settings\GeneralSettingsSchema;
use App\Filament\Schemas\Settings\ProductSettingsSchema;
use App\Filament\Schemas\Settings\SeoSettingsSchema;
use App\Filament\Schemas\Settings\SocialMediaSettingsSchema;
use App\Services\ManagedFileService;
use App\Services\Seo\CrawlCacheService;
use App\Services\Seo\TechnicalAuditService;
use App\Settings\BrandingSettings;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\ProductSettings;
use App\Settings\SeoSettings;
use App\Settings\SocialMediaSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Spatie\LaravelSettings\Settings;
use Throwable;
use UnitEnum;

class ManageSiteSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Yönetim';

    protected static string $settings = GeneralSettings::class;

    protected static ?string $title = 'Site Ayarları';

    protected static ?string $slug = 'settings';

    protected ?string $subheading = 'Site bilgilerini sekmelerden yönetin. Kaydetme işlemi yalnızca açık sekmeyi günceller.';

    #[Url(as: 'group')]
    public ?string $activeGroup = null;

    /** @var array<string> */
    #[Locked]
    public array $loadedGroups = [];

    /** @return array<string, array{label: string, settings: class-string<Settings>, schema: class-string, icon: Heroicon, action: string}> */
    protected static function groups(): array
    {
        return [
            'general' => ['label' => 'Genel Ayarlar', 'settings' => GeneralSettings::class, 'schema' => GeneralSettingsSchema::class, 'icon' => Heroicon::OutlinedBuildingOffice2, 'action' => 'Genel ayarları kaydet'],
            'branding' => ['label' => 'Kurumsal Kimlik', 'settings' => BrandingSettings::class, 'schema' => BrandingSettingsSchema::class, 'icon' => Heroicon::OutlinedPhoto, 'action' => 'Kurumsal kimliği kaydet'],
            'contact' => ['label' => 'İletişim Ayarları', 'settings' => ContactSettings::class, 'schema' => ContactSettingsSchema::class, 'icon' => Heroicon::OutlinedPhone, 'action' => 'İletişim ayarlarını kaydet'],
            'social_media' => ['label' => 'Sosyal Medya', 'settings' => SocialMediaSettings::class, 'schema' => SocialMediaSettingsSchema::class, 'icon' => Heroicon::OutlinedShare, 'action' => 'Sosyal medya ayarlarını kaydet'],
            'product' => ['label' => 'Ürün Ayarları', 'settings' => ProductSettings::class, 'schema' => ProductSettingsSchema::class, 'icon' => Heroicon::OutlinedCube, 'action' => 'Ürün ayarlarını kaydet'],
            'seo' => ['label' => 'SEO Ayarları', 'settings' => SeoSettings::class, 'schema' => SeoSettingsSchema::class, 'icon' => Heroicon::OutlinedMagnifyingGlass, 'action' => 'SEO ayarlarını kaydet'],
        ];
    }

    #[Unexposed]
    public static function canAccess(): bool
    {
        return Gate::allows('panel.access') && collect(array_keys(static::groups()))
            ->contains(fn (string $group): bool => Gate::allows("settings.{$group}.view"));
    }

    #[Unexposed]
    public function mount(): void
    {
        $this->activeGroup ??= collect(array_keys(static::groups()))
            ->first(fn (string $group): bool => Gate::allows("settings.{$group}.view"));

        $this->authorizeGroup($this->activeGroup);

        parent::mount();
    }

    #[Unexposed]
    public function hydrate(): void
    {
        $this->authorizeGroup($this->activeGroup);

        foreach (array_keys($this->data ?? []) as $group) {
            if (! array_key_exists($group, static::groups()) || ! Gate::allows("settings.{$group}.view")) {
                unset($this->data[$group]);
            }
        }

        $this->loadedGroups = array_values(array_filter($this->loadedGroups, fn (string $group): bool => Gate::allows("settings.{$group}.view")));
    }

    #[Unexposed]
    public function updatingActiveGroup(?string $group): void
    {
        $this->authorizeGroup($group);
    }

    #[Unexposed]
    public function updatedActiveGroup(): void
    {
        $this->cacheSchema('form', null);
        $this->resetValidation();
        $this->fillForm();
    }

    protected function authorizeGroup(?string $group, bool $update = false): void
    {
        Gate::authorize('panel.access');
        abort_unless(is_string($group) && array_key_exists($group, static::groups()), 403);
        Gate::authorize("settings.{$group}.view");

        if ($update) {
            Gate::authorize("settings.{$group}.update");
        }
    }

    /** @return list<Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('technicalAudit')->label('SEO denetimini çalıştır')->visible(fn (): bool => $this->activeGroup === 'seo')->authorize('settings.seo.view')
                ->modalHeading('Teknik SEO denetimi')->modalSubmitAction(false)->modalCancelActionLabel('Kapat')
                ->modalContent(function (TechnicalAuditService $audit): View {
                    $this->authorizeGroup('seo');

                    return view('filament.seo.audit', $audit->preview());
                }),
        ];
    }

    protected function activeSettings(): Settings
    {
        $this->authorizeGroup($this->activeGroup);

        return app(static::groups()[$this->activeGroup]['settings']);
    }

    protected function fillForm(): void
    {
        $this->authorizeGroup($this->activeGroup);

        if (in_array($this->activeGroup, $this->loadedGroups, true)) {
            return;
        }

        $data = $this->activeSettings()->toArray();
        $this->form->fill($this->activeGroup === 'contact' ? ContactSettingsSchema::forForm($data) : $data);
        $this->loadedGroups[] = $this->activeGroup;
    }

    #[Unexposed]
    public function canEdit(): bool
    {
        return static::canAccess() && array_key_exists($this->activeGroup ?? '', static::groups())
            && Gate::allows("settings.{$this->activeGroup}.view") && Gate::allows("settings.{$this->activeGroup}.update");
    }

    #[Unexposed]
    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->columns(1)->statePath('data.'.$this->activeGroup);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Ayar grupları')->livewireProperty('activeGroup')->columnSpanFull()
                ->tabs(fn (): array => collect(static::groups())
                    ->filter(fn (array $group, string $key): bool => Gate::allows("settings.{$key}.view"))
                    ->map(fn (array $group, string $key): Tab => Tab::make($group['label'])->icon($group['icon'])
                        ->schema(fn (): array => $this->activeGroup === $key ? $group['schema']::components() : []))
                    ->all()),
        ]);
    }

    #[Exposed]
    public function save(): void
    {
        $this->authorizeGroup($this->activeGroup, update: true);

        try {
            $this->beginDatabaseTransaction();
            $this->callHook('beforeValidate');
            $data = $this->form->getState();
            $this->callHook('afterValidate');

            if ($this->activeGroup === 'contact') {
                $data = ContactSettingsSchema::sanitize($data);
            }

            $this->callHook('beforeSave');
            $settings = $this->activeSettings();
            $before = $settings->toArray();
            $settings->fill(Arr::only($data, array_keys($before)))->save();
            app(ManagedFileService::class)->changedSettings($before, $settings->toArray());
            app(CrawlCacheService::class)->invalidate();
            $this->callHook('afterSave');
        } catch (Halt $exception) {
            $exception->shouldRollbackDatabaseTransaction() ? $this->rollBackDatabaseTransaction() : $this->commitDatabaseTransaction();

            return;
        } catch (Throwable $exception) {
            $this->rollBackDatabaseTransaction();

            throw $exception;
        }

        $this->commitDatabaseTransaction();
        $this->rememberData();
        $this->getSavedNotification()?->send();
    }

    #[Unexposed]
    public function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->label(static::groups()[$this->activeGroup]['action'])->icon(Heroicon::OutlinedCheck);
    }

    #[Unexposed]
    public function getSavedNotificationTitle(): ?string
    {
        return 'Ayarlar başarıyla kaydedildi.';
    }

    /** @return array<string, string> */
    protected function getMessages(): array
    {
        return array_merge(parent::getMessages(), [
            'required' => ':attribute alanı zorunludur.',
            'max' => ':attribute izin verilen en uzun değeri aşıyor.',
            'email' => 'Geçerli bir e-posta adresi girin.',
            'url' => 'Geçerli bir bağlantı girin.',
            'boolean' => ':attribute doğru veya yanlış olmalıdır.',
            'date_format' => 'Saati SS:DD biçiminde girin.',
            'string' => ':attribute metin olmalıdır.',
        ]);
    }
}
