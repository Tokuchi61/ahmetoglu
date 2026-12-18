<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('seo.templates', []);
        $this->migrator->add('seo.profiles', []);
    }

    public function down(): void
    {
        $this->migrator->delete('seo.templates');
        $this->migrator->delete('seo.profiles');
    }
};
