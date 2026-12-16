<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('contact.phone', null);
        $this->migrator->add('contact.alternative_phone', null);
        $this->migrator->add('contact.whatsapp', null);
        $this->migrator->add('contact.email', null);
        $this->migrator->add('contact.fax', null);
        $this->migrator->add('contact.address', null);
        $this->migrator->add('contact.google_maps_embed', null);
        $this->migrator->add('contact.working_hours', [
            'monday' => [
                'opening_time' => null,
                'closing_time' => null,
                'is_closed' => true,
            ],
            'tuesday' => [
                'opening_time' => null,
                'closing_time' => null,
                'is_closed' => true,
            ],
            'wednesday' => [
                'opening_time' => null,
                'closing_time' => null,
                'is_closed' => true,
            ],
            'thursday' => [
                'opening_time' => null,
                'closing_time' => null,
                'is_closed' => true,
            ],
            'friday' => [
                'opening_time' => null,
                'closing_time' => null,
                'is_closed' => true,
            ],
            'saturday' => [
                'opening_time' => null,
                'closing_time' => null,
                'is_closed' => true,
            ],
            'sunday' => [
                'opening_time' => null,
                'closing_time' => null,
                'is_closed' => true,
            ],
        ]);
    }

    public function down(): void
    {
        $this->migrator->delete('contact.phone');
        $this->migrator->delete('contact.alternative_phone');
        $this->migrator->delete('contact.whatsapp');
        $this->migrator->delete('contact.email');
        $this->migrator->delete('contact.fax');
        $this->migrator->delete('contact.address');
        $this->migrator->delete('contact.google_maps_embed');
        $this->migrator->delete('contact.working_hours');
    }
};
