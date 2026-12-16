<?php

namespace App\Filament\Schemas\Settings;

use App\Rules\GoogleMapsEmbed;
use App\Settings\ContactSettings;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;

class ContactSettingsSchema
{
    /** @return array<Component> */
    public static function components(): array
    {
        return [
            Grid::make(['default' => 1, 'lg' => 2])->schema([
                Section::make('İletişim kanalları')->icon(Heroicon::OutlinedPhone)->compact()
                    ->description('Ziyaretçilerin şirketinize ulaşabileceği telefon ve e-posta bilgileri.')
                    ->columns(['default' => 1, 'md' => 2])->schema([
                        self::phoneInput('phone', 'Telefon numarası'),
                        self::phoneInput('alternative_phone', 'Alternatif telefon'),
                        self::phoneInput('whatsapp', 'WhatsApp numarası'),
                        self::phoneInput('fax', 'Faks numarası'),
                        TextInput::make('email')->rule('string')->label('E-posta adresi')->email()->maxLength(255)->columnSpanFull(),
                    ]),
                Section::make('Adres ve konum')->icon(Heroicon::OutlinedMapPin)->compact()
                    ->description('Şirket adresi ve Google Haritalar yerleştirme bilgisi.')->schema([
                        Textarea::make('address')->rule('string')->label('Şirket adresi')->maxLength(1000)->rows(2),
                        Textarea::make('google_maps_embed')->rule('string')->label('Google Maps iframe kodu')->maxLength(10000)
                            ->rule(new GoogleMapsEmbed)->rows(2)
                            ->helperText('Google Haritalar → Paylaş → Harita yerleştirme kodunu yapıştırın.'),
                    ]),
            ]),
            Section::make('Haftalık çalışma saatleri')->icon(Heroicon::OutlinedClock)->compact()
                ->description('Açık günlerin saatlerini 24 saat biçiminde girin. Kapalı günlerde saatler kaydedilmez.')
                ->schema(collect(ContactSettings::weekdays())->map(fn (string $label, string $day): Group => Group::make()
                    ->statePath('working_hours.'.$day)->schema([
                        Grid::make(['default' => 2, 'md' => 12])->schema([
                            Text::make($label)->weight(FontWeight::Medium)->columnSpan(['default' => 1, 'md' => 3]),
                            Toggle::make('is_closed')->label('Kapalı')->required()->live()->inline(false)->columnSpan(['md' => 3])
                                ->extraAttributes(['aria-label' => $label.' kapalı']),
                            TimePicker::make('opening_time')->label('Açılış saati')->seconds(false)->format('H:i')
                                ->columnSpan(['md' => 3])
                                ->extraInputAttributes(['aria-label' => $label.' açılış saati'])
                                ->rules(['date_format:H:i'])
                                ->required(fn (Get $get): bool => ! $get('is_closed'))
                                ->disabled(fn (Get $get): bool => (bool) $get('is_closed'))->dehydrated()
                                ->dehydrateStateUsing(fn (?string $state, Get $get): ?string => $get('is_closed') ? null : $state),
                            TimePicker::make('closing_time')->label('Kapanış saati')->seconds(false)->format('H:i')
                                ->columnSpan(['md' => 3])
                                ->extraInputAttributes(['aria-label' => $label.' kapanış saati'])
                                ->required(fn (Get $get): bool => ! $get('is_closed'))
                                ->disabled(fn (Get $get): bool => (bool) $get('is_closed'))->dehydrated()
                                ->rules(fn (Get $get): array => $get('is_closed') ? ['date_format:H:i'] : ['date_format:H:i', 'after:data.contact.working_hours.'.$day.'.opening_time'])
                                ->validationMessages(['after' => 'Kapanış saati açılış saatinden sonra olmalıdır.'])
                                ->dehydrateStateUsing(fn (?string $state, Get $get): ?string => $get('is_closed') ? null : $state),
                        ]),
                    ]))->values()->all()),
        ];
    }

    protected static function phoneInput(string $field, string $label): TextInput
    {
        return TextInput::make($field)->rule('string')->label($label)->tel()->maxLength(30)
            ->regex('/\A\+?(?=(?:[ ()-]*[0-9]){7,15}[ ()-]*\z)[0-9][0-9 ()-]*\z/D')
            ->validationMessages(['regex' => 'Geçerli bir telefon numarası girin.']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function sanitize(array $data): array
    {
        $data['google_maps_embed'] = filled($data['google_maps_embed'] ?? null)
            ? GoogleMapsEmbed::sanitize($data['google_maps_embed']) : null;

        $data['working_hours'] = collect(ContactSettings::weekdays())->mapWithKeys(fn (string $label, string $day): array => [
            $day => collect($data['working_hours'][$day])->only(['opening_time', 'closing_time', 'is_closed'])->all(),
        ])->all();

        return $data;
    }
}
