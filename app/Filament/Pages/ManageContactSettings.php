<?php

namespace App\Filament\Pages;

use App\Rules\GoogleMapsEmbed;
use App\Settings\ContactSettings;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageContactSettings extends SiteSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string $settings = ContactSettings::class;

    protected static ?string $title = 'İletişim Ayarları';

    protected static ?string $slug = 'settings/contact';

    protected static ?int $navigationSort = 3;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->phoneInput('phone', 'Telefon numarası'),
                $this->phoneInput('alternative_phone', 'Alternatif telefon numarası'),
                $this->phoneInput('whatsapp', 'WhatsApp numarası'),
                TextInput::make('email')->rule('string')->label('E-posta adresi')->email()->maxLength(255),
                $this->phoneInput('fax', 'Faks numarası'),
                Textarea::make('address')->rule('string')->label('Şirket adresi')->maxLength(1000)->rows(3),
                Textarea::make('google_maps_embed')->rule('string')->label('Google Maps iframe kodu')->maxLength(10000)
                    ->rule(new GoogleMapsEmbed)->columnSpanFull()
                    ->helperText('Google Haritalar → Paylaş → Harita yerleştirme bölümündeki iframe kodunu yapıştırın.'),
                ...collect(ContactSettings::weekdays())->map(fn (string $label, string $day): Section => Section::make($label)
                    ->statePath('working_hours.'.$day)->columns(3)->columnSpanFull()
                    ->schema([
                        Toggle::make('is_closed')->label('Kapalı')->required()->live(),
                        TimePicker::make('opening_time')->label('Açılış saati')->seconds(false)->format('H:i')
                            ->rules(['date_format:H:i'])
                            ->required(fn (Get $get): bool => ! $get('is_closed'))
                            ->disabled(fn (Get $get): bool => (bool) $get('is_closed'))->dehydrated()
                            ->dehydrateStateUsing(fn (?string $state, Get $get): ?string => $get('is_closed') ? null : $state),
                        TimePicker::make('closing_time')->label('Kapanış saati')->seconds(false)->format('H:i')
                            ->required(fn (Get $get): bool => ! $get('is_closed'))
                            ->disabled(fn (Get $get): bool => (bool) $get('is_closed'))->dehydrated()
                            ->rules(fn (Get $get): array => $get('is_closed') ? ['date_format:H:i'] : ['date_format:H:i', 'after:data.working_hours.'.$day.'.opening_time'])
                            ->validationMessages(['after' => 'Kapanış saati açılış saatinden sonra olmalıdır.'])
                            ->dehydrateStateUsing(fn (?string $state, Get $get): ?string => $get('is_closed') ? null : $state),
                    ]))->values()->all(),
            ]);
    }

    protected function phoneInput(string $field, string $label): TextInput
    {
        return TextInput::make($field)->rule('string')->label($label)->tel()->maxLength(30)
            ->regex('/\A\+?(?=(?:[ ()-]*[0-9]){7,15}[ ()-]*\z)[0-9][0-9 ()-]*\z/D')
            ->validationMessages(['regex' => 'Geçerli bir telefon numarası girin.']);
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['google_maps_embed'] = filled($data['google_maps_embed'] ?? null)
            ? GoogleMapsEmbed::sanitize($data['google_maps_embed']) : null;

        $data['working_hours'] = collect(ContactSettings::weekdays())->mapWithKeys(fn (string $label, string $day): array => [
            $day => collect($data['working_hours'][$day])->only(['opening_time', 'closing_time', 'is_closed'])->all(),
        ])->all();

        return $data;
    }
}
