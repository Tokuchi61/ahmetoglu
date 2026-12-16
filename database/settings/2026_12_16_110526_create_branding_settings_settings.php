<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('branding.site_logo', null);
        $this->migrator->add('branding.footer_logo', null);
        $this->migrator->add('branding.favicon', null);
        $this->migrator->add('branding.default_social_image', null);
        $this->migrator->add('branding.default_product_image', null);
    }

    public function down(): void
    {
        $this->migrator->delete('branding.site_logo');
        $this->migrator->delete('branding.footer_logo');
        $this->migrator->delete('branding.favicon');
        $this->migrator->delete('branding.default_social_image');
        $this->migrator->delete('branding.default_product_image');
    }
};
