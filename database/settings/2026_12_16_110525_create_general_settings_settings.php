<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.site_name', 'Ahmetoğlu');
        $this->migrator->add('general.company_legal_name', null);
        $this->migrator->add('general.site_slogan', null);
        $this->migrator->add('general.company_description', null);
        $this->migrator->add('general.copyright_text', null);
        $this->migrator->add('general.maintenance_mode', false);
    }

    public function down(): void
    {
        $this->migrator->delete('general.site_name');
        $this->migrator->delete('general.company_legal_name');
        $this->migrator->delete('general.site_slogan');
        $this->migrator->delete('general.company_description');
        $this->migrator->delete('general.copyright_text');
        $this->migrator->delete('general.maintenance_mode');
    }
};
