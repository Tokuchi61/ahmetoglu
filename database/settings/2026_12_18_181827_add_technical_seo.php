<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('seo.sitemap_enabled', true);
        $this->migrator->add('seo.schema_enabled', true);
        $this->migrator->add('seo.robots_disallow', null);
    }

    public function down(): void
    {
        foreach (['sitemap_enabled', 'schema_enabled', 'robots_disallow'] as $field) {
            $this->migrator->delete('seo.'.$field);
        }
    }
};
