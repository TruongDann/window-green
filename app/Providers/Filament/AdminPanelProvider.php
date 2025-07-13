<?php

namespace App\Providers\Filament;

use App\Livewire\MyProfileExtended;
use App\Modules\Quotation\Models\Quotation;
use App\Settings\GeneralSettings;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use JulioMotol\FilamentPasswordConfirmation\FilamentPasswordConfirmationPlugin;
use Modules\ProductBrand\App\Filament\ProductBrandPlugin;
use Modules\Unit\App\Filament\UnitPlugin;
use Modules\WindowCustomer\App\Filament\WindowCustomerPlugin;
use Modules\WindowDepartment\App\Filament\WindowDepartmentPlugin;
use Modules\WindowProduct\App\Filament\WindowProductPlugin;
use Modules\WindowProject\App\Filament\WindowProjectPlugin;
use TomatoPHP\FilamentMediaManager\FilamentMediaManagerPlugin;
use Filament\Support\Enums\Platform;
use Jeffgreco13\FilamentBreezy\BreezyCore;
use Leandrocfe\FilamentApexCharts\FilamentApexChartsPlugin;
use Modules\Category\App\Filament\CategoryPlugin;
use Modules\ExcelNote\App\Filament\ExcelNotePlugin;
use Modules\Quotation\App\Filament\QuotationPlugin;
use Modules\User\App\Filament\UserPlugin;


class AdminPanelProvider extends PanelProvider
{
    public function boot(): void
    {
        Filament::serving(function () {
            app()->setLocale('vi');
        });
    }
    /**
     * @throws \Exception
     */
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->registration()
            ->favicon(fn(GeneralSettings $settings) => Storage::url($settings->site_favicon))
            ->brandName(fn(GeneralSettings $settings) => $settings->brand_name)
            ->brandLogo(fn(GeneralSettings $settings) => Storage::url($settings->brand_logo_light_version))
            ->brandLogoHeight(fn(GeneralSettings $settings) => $settings->brand_logoHeight . 'px')
            ->colors(fn(GeneralSettings $settings) => $settings->site_theme)
            ->databaseNotifications()->databaseNotificationsPolling('30s')
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->sidebarCollapsibleOnDesktop()
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                // Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authGuard('web')
            ->authMiddleware([
                Authenticate::class,
            ])
            ->navigationGroups([
                'Nội dung',
                'Bình luận',
                'Cấu hình web',
                'Đơn hàng',
                'Quản lý đa ngôn ngữ',
                'Phân quyền',
                'Cấu hình thông tin',
                'Cấu hình hệ thống',
                'Biểu mẫu'
            ])
            ->plugins([
                FilamentShieldPlugin::make()
                    ->gridColumns([
                        'default' => 2,
                        'sm' => 1
                    ])
                    ->sectionColumnSpan(1)
                    ->checkboxListColumns([
                        'default' => 1,
                        'sm' => 2,
                        'lg' => 3,
                    ])
                    ->resourceCheckboxListColumns([
                        'default' => 1,
                        'sm' => 2,
                    ]),
                BreezyCore::make()
                    ->myProfile(
                        shouldRegisterUserMenu: true,
                        shouldRegisterNavigation: false,
                        hasAvatars: true,
                        slug: 'my-profile',
                        navigationGroup: 'Settings'
                    )
                    // *** Khi nào cần xác thực 2 lớp (Lưu ý trong model user thêm TwoFactorAuthenticatable)
                    // ->enableTwoFactorAuthentication(
                    //     force: true,
                    // )
                    ->myProfileComponents([
                        'personal_info' => MyProfileExtended::class,
                    ]),
                FilamentMediaManagerPlugin::make(),
                FilamentPasswordConfirmationPlugin::make(),
                CategoryPlugin::make(),
                UserPlugin::make(),
                //    Module of Green Window project
                WindowCustomerPlugin::make(),
                WindowDepartmentPlugin::make(),
                UnitPlugin::make(),
                ProductBrandPlugin::make(),
                QuotationPlugin::make(),
                WindowProductPlugin::make(),
                WindowProjectPlugin::make(),
                FilamentApexChartsPlugin::make(),
                ExcelNotePlugin::make()
            ])
            // ->spa()
            ->maxContentWidth('full')
            ->globalSearchFieldSuffix(fn(): ?string => match (Platform::detect()) {
                Platform::Windows, Platform::Linux => 'CTRL+K',
                Platform::Mac => '⌘K',
                default => null,
            })
        ;
    }
}
