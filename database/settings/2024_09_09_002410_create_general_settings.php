<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.brand_name', 'Goldenbee');
        $this->migrator->add('general.brand_logo', '/images/logo-goldenbee.png');
        $this->migrator->add('general.brand_logo_light_version', '/images/logo-goldenbee-light-version.png');
        $this->migrator->add('general.brand_logoHeight', '30');
        $this->migrator->add('general.site_active', true);
        $this->migrator->add('general.site_favicon', 'images/logo-goldenbee.png');

        $this->migrator->add('general.site_theme', [
            "primary" => "#FBCB1C",
            "secondary" => "#3be5e8",
            "gray" => "#485173",
            "success" => "#1DCB8A",
            "danger" => "#ff5467",
            "info" => "#6E6DD7",
            "warning" => "#f5de8d",
        ]);

        $this->migrator->add('general.title', '');
        $this->migrator->add('general.description', '');
        $this->migrator->add('general.keywords', '');
        $this->migrator->add('general.canonical', '');
        $this->migrator->add('general.robots', 'noindex, nofollow');
        $this->migrator->add('general.og_type', 'website');
        $this->migrator->add('general.og_url', '');
        $this->migrator->add('general.og_title', '');
        $this->migrator->add('general.og_description', '');
        $this->migrator->add('general.og_image', '');
        $this->migrator->add('general.og_locale', 'vi_VN');
        $this->migrator->add('general.twitter_card', 'summary_large_image');
        $this->migrator->add('general.twitter_url', '');
        $this->migrator->add('general.twitter_title', '');
        $this->migrator->add('general.twitter_description', '');
        $this->migrator->add('general.twitter_image', '');
        $this->migrator->add('general.twitter_site', '');
        $this->migrator->add('general.twitter_creator', '');
        $this->migrator->add('general.author', '');
        $this->migrator->add('general.article_published_time', null);
        $this->migrator->add('general.article_modified_time', null);
    }
};
