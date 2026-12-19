<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('product.per_page', 12);
        $this->migrator->add('product.default_sort', 'catalog');
        $this->migrator->add('product.featured_limit', 4);
        $this->migrator->add('product.related_limit', 4);
        $this->migrator->add('product.show_code', true);
        $this->migrator->add('product.show_attributes', true);
        $this->migrator->add('product.show_quote', true);
        $this->migrator->add('product.show_related', true);
        $this->migrator->add('product.show_share', true);
        $this->migrator->add('product.show_empty_categories', true);
        $this->migrator->add('product.search_enabled', true);
    }

    public function down(): void
    {
        foreach (['per_page', 'default_sort', 'featured_limit', 'related_limit', 'show_code', 'show_attributes', 'show_quote', 'show_related', 'show_share', 'show_empty_categories', 'search_enabled'] as $field) {
            $this->migrator->delete('product.'.$field);
        }
    }
};
