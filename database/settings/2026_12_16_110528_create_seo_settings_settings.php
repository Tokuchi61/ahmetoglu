<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('seo.meta_title', null);
        $this->migrator->add('seo.meta_description', null);
        $this->migrator->add('seo.title_suffix', null);
        $this->migrator->add('seo.indexing_enabled', false);
        $this->migrator->add('seo.google_verification_code', null);
        $this->migrator->add('seo.bing_verification_code', null);
        $this->migrator->add('seo.templates', []);
        $this->migrator->add('seo.profiles', []);
        $this->migrator->add('seo.sitemap_enabled', true);
        $this->migrator->add('seo.schema_enabled', true);
        $this->migrator->add('seo.robots_disallow', null);
    }

    public function down(): void
    {
        $this->migrator->delete('seo.meta_title');
        $this->migrator->delete('seo.meta_description');
        $this->migrator->delete('seo.title_suffix');
        $this->migrator->delete('seo.indexing_enabled');
        $this->migrator->delete('seo.google_verification_code');
        $this->migrator->delete('seo.bing_verification_code');
        $this->migrator->delete('seo.templates');
        $this->migrator->delete('seo.profiles');
        $this->migrator->delete('seo.sitemap_enabled');
        $this->migrator->delete('seo.schema_enabled');
        $this->migrator->delete('seo.robots_disallow');
    }
};
