<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('social_media.facebook_url', null);
        $this->migrator->add('social_media.facebook_active', false);
        $this->migrator->add('social_media.instagram_url', null);
        $this->migrator->add('social_media.instagram_active', false);
        $this->migrator->add('social_media.youtube_url', null);
        $this->migrator->add('social_media.youtube_active', false);
        $this->migrator->add('social_media.x_url', null);
        $this->migrator->add('social_media.x_active', false);
    }

    public function down(): void
    {
        $this->migrator->delete('social_media.facebook_url');
        $this->migrator->delete('social_media.facebook_active');
        $this->migrator->delete('social_media.instagram_url');
        $this->migrator->delete('social_media.instagram_active');
        $this->migrator->delete('social_media.youtube_url');
        $this->migrator->delete('social_media.youtube_active');
        $this->migrator->delete('social_media.x_url');
        $this->migrator->delete('social_media.x_active');
    }
};
