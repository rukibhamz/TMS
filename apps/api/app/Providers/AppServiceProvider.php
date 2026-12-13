<?php

namespace App\Providers;

use App\Services\Evidence\EvidenceStorageInterface;
use App\Services\Evidence\LocalEvidenceStorage;
use App\Services\Evidence\SharePointEvidenceStorage;
use App\Services\Settings\SystemSettingsService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use SocialiteProviders\Manager\SocialiteWasCalled;
use SocialiteProviders\Microsoft\Provider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(EvidenceStorageInterface::class, function (): EvidenceStorageInterface {
            if (filled(config('services.sharepoint.site_id'))) {
                return new SharePointEvidenceStorage;
            }

            return new LocalEvidenceStorage;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(function (SocialiteWasCalled $event): void {
            $event->extendSocialite('microsoft', Provider::class);
        });

        try {
            if (Schema::hasTable('system_settings')) {
                $this->app->make(SystemSettingsService::class)->applyMicrosoftRuntimeConfig();
            }
        } catch (Throwable) {
            // Database may be unavailable during early boot / package discovery.
        }
    }
}
