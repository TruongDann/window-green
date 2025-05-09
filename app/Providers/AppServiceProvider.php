<?php

namespace App\Providers;

use App\Settings\MailSettings;
use Filament\Tables\Table;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Guava\FilamentKnowledgeBase\Enums\TableOfContentsPosition;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Opcodes\LogViewer\Facades\LogViewer;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

        Table::configureUsing(function (Table $table): void {
            $table
                ->emptyStateHeading('Không có dữ liệu')
                ->defaultPaginationPageOption(10)
                ->paginated([10, 25, 50, 100])
                ->extremePaginationLinks()
                ->defaultSort('created_at', 'desc');
        });

        // Tối ưu xác thực LogViewer bằng cách cache role
        LogViewer::auth(function ($request) {
            static $isAuthorized = null;
            
            if ($isAuthorized === null) {
                $user = auth()?->user();
                $role = $user?->roles?->first()?->name;
                $isAuthorized = $role === config('filament-shield.super_admin.name');
            }
            
            return $isAuthorized;
        });

        // Đăng ký render hooks với lazy loading
        $this->registerFilamentViewHooks();
        
        // Tối ưu việc load mail settings với try-catch và cache
        $this->loadMailSettings();
    }
    
    /**
     * Đăng ký các render hooks cho Filament
     */
    protected function registerFilamentViewHooks(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::FOOTER,
            fn(): View => view('filament.components.panel-footer'),
        );
        
        FilamentView::registerRenderHook(
            PanelsRenderHook::USER_MENU_BEFORE,
            fn(): View => view('filament.components.button-website'),
        );
    }
    
    /**
     * Load mail settings với caching
     */
    protected function loadMailSettings(): void
    {
        try {
            // Sử dụng singleton để tránh khởi tạo nhiều lần
            $this->app->singleton(MailSettings::class);
            
            // Sử dụng cache để tránh load lại settings mỗi request
            $settings = $this->app->make(MailSettings::class);
            
            // Chỉ load settings nếu chưa được load
            if (!config('mail.settings_loaded')) {
                $settings->loadMailSettingsToConfig();
                config(['mail.settings_loaded' => true]);
            }
        } catch (\Exception $e) {
            // Sử dụng log channel riêng nếu có thể để tối ưu logging
            Log::channel('system')->error('Failed to load mail settings: ' . $e->getMessage());
        }
    }
}