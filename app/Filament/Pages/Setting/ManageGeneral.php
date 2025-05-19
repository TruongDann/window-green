<?php

namespace App\Filament\Pages\Setting;

use App\Services\FileService;
use App\Settings\GeneralSettings;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Support\Facades\FilamentView;
use Illuminate\Contracts\Support\Htmlable;
use JulioMotol\FilamentPasswordConfirmation\RequiresPasswordConfirmation;
use Riodwanto\FilamentAceEditor\AceEditor;

use function Filament\Support\is_app_url;

class ManageGeneral extends SettingsPage
{
    use HasPageShield,
        RequiresPasswordConfirmation;

    protected static string $settings = GeneralSettings::class;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    public string $themePath = '';

    public string $twConfigPath = '';

    public function mount(): void
    {
        $this->themePath = resource_path('css/filament/admin/theme.css');
        $this->twConfigPath = resource_path('css/filament/admin/tailwind.config.js');

        $this->fillForm();
    }

    protected function fillForm(): void
    {
        $settings = app(static::getSettings());

        $data = $this->mutateFormDataBeforeFill($settings->toArray());

        $fileService = new FileService;

        $data['theme-editor'] = $fileService->readfile($this->themePath);

        $data['tw-config-editor'] = $fileService->readfile($this->twConfigPath);

        $this->form->fill($data);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Cài đặt trang web')
                    ->description(fn() => __('page.general_settings.sections.site.description'))
                    ->icon('heroicon-o-globe-alt')
                    ->schema([
                        Forms\Components\Card::make()
                            ->schema([
                                Forms\Components\Grid::make()
                                    ->schema([
                                        Forms\Components\TextInput::make('brand_name')
                                            ->label(fn() => __('page.general_settings.fields.brand_name'))
                                            ->placeholder('Nhập tên thương hiệu')
                                            ->required()
                                            ->maxLength(255)
                                            ->columnSpan(2),
                                        Forms\Components\Toggle::make('site_active')
                                            ->label(fn() => __('page.general_settings.fields.site_active'))
                                            ->onIcon('heroicon-o-eye')
                                            ->offIcon('heroicon-o-eye-slash')
                                            ->inline(true)
                                            ->required()
                                            ->helperText('Bật/tắt hiển thị website')
                                            ->columnSpan(1),
                                    ])
                                    ->columns(3)
                            ])
                            ->columnSpan('full'),
                        Forms\Components\Card::make()
                            ->schema([
                                Forms\Components\Grid::make()
                                    ->schema([
                                        Forms\Components\Section::make('Logo thương hiệu')
                                            ->description('Upload và cấu hình logo chính của website')
                                            ->compact()
                                            ->schema([
                                                Forms\Components\FileUpload::make('brand_logo')
                                                    ->label(fn() => __('page.general_settings.fields.brand_logo'))
                                                    ->image()
                                                    ->imageEditor()
                                                    ->directory('sites')
                                                    ->visibility('public')
                                                    ->imagePreviewHeight('100')
                                                    ->moveFiles()
                                                    ->required()
                                                    ->columnSpan('full'),
                                                Forms\Components\FileUpload::make('brand_logo_light_version')
                                                    ->label('Logo Thương hiệu chế độ tối')
                                                    ->image()
                                                    ->imageEditor()
                                                    ->directory('sites')
                                                    ->visibility('public')
                                                    ->imagePreviewHeight('100')
                                                    ->moveFiles()
                                                    ->required()
                                                    ->columnSpan('full'),
                                                Forms\Components\TextInput::make('brand_logoHeight')
                                                    ->label(fn() => __('page.general_settings.fields.brand_logoHeight'))
                                                    ->required()
                                                    ->numeric()
                                                    ->suffix('px')
                                                    ->maxValue(200)
                                                    ->minValue(20)
                                                    ->default(40)
                                                    ->helperText('Chiều cao logo (20px - 200px)')
                                                    ->columnSpan('full'),
                                            ])
                                            ->columnSpan(2),
                                        Forms\Components\Section::make('Favicon')
                                            ->description('Upload favicon cho website')
                                            ->compact()
                                            ->schema([
                                                Forms\Components\FileUpload::make('site_favicon')
                                                    ->label(fn() => __('page.general_settings.fields.site_favicon'))
                                                    ->image()
                                                    ->imageEditor()
                                                    ->directory('sites')
                                                    ->visibility('public')
                                                    ->imagePreviewHeight('100')
                                                    ->moveFiles()
                                                    ->acceptedFileTypes(['image/x-icon', 'image/vnd.microsoft.icon', 'image/png'])
                                                    ->helperText('Chấp nhận các file .ico hoặc .png')
                                                    ->required()
                                                    ->columnSpan('full'),
                                            ])
                                            ->columnSpan(1),
                                    ])
                                    ->columns(3)
                            ])
                            ->columnSpan('full'),
                    ])
                    ->columns(1),
                Forms\Components\Tabs::make('Tabs')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('Bảng màu')
                            ->schema([
                                Forms\Components\ColorPicker::make('site_theme.primary')
                                    ->label(fn() => __('page.general_settings.fields.primary')),
                                Forms\Components\ColorPicker::make('site_theme.secondary')
                                    ->label(fn() => __('page.general_settings.fields.secondary')),
                                Forms\Components\ColorPicker::make('site_theme.gray')
                                    ->label(fn() => __('page.general_settings.fields.gray')),
                                Forms\Components\ColorPicker::make('site_theme.success')
                                    ->label(fn() => __('page.general_settings.fields.success')),
                                Forms\Components\ColorPicker::make('site_theme.danger')
                                    ->label(fn() => __('page.general_settings.fields.danger')),
                                Forms\Components\ColorPicker::make('site_theme.info')
                                    ->label(fn() => __('page.general_settings.fields.info')),
                                Forms\Components\ColorPicker::make('site_theme.warning')
                                    ->label(fn() => __('page.general_settings.fields.warning')),
                            ])
                            ->columns(3),
                        Forms\Components\Tabs\Tab::make('Biên tập mã')
                            ->schema([
                                Forms\Components\Grid::make()->schema([
                                    AceEditor::make('theme-editor')
                                        ->label('theme.css')
                                        ->mode('css')
                                        ->height('24rem'),
                                    AceEditor::make('tw-config-editor')
                                        ->label('tailwind.config.js')
                                        ->height('24rem')
                                ])
                            ]),
                        Forms\Components\Tabs\Tab::make('SEO & Metadata')
                            ->schema([
                                Forms\Components\Section::make('Basic SEO')
                                    ->schema([
                                        Forms\Components\TextInput::make('title')
                                            ->label('Title')
                                            ->columnSpan(2),
                                        Forms\Components\Textarea::make('description')
                                            ->label('Description')
                                            ->columnSpan(2),
                                        Forms\Components\TagsInput::make('keywords')
                                            ->label('Keywords')
                                            ->separator(',')
                                            ->columnSpan(2),
                                        Forms\Components\TextInput::make('canonical')
                                            ->label('Canonical URL')
                                            ->columnSpan(1),
                                        Forms\Components\Select::make('robots')
                                            ->label('Robots')
                                            ->options([
                                                'index, follow' => 'Index, Follow',
                                                'noindex, follow' => 'No Index, Follow',
                                                'index, nofollow' => 'Index, No Follow',
                                                'noindex, nofollow' => 'No Index, No Follow',
                                            ])
                                            ->columnSpan(1),
                                    ])
                                    ->columns(2),

                                Forms\Components\Section::make('Open Graph')
                                    ->schema([
                                        Forms\Components\Select::make('og_type')
                                            ->label('Type')
                                            ->options([
                                                'website' => 'Website',
                                                'article' => 'Article',
                                                'profile' => 'Profile',
                                                'book' => 'Book',
                                                'music' => 'Music',
                                                'video' => 'Video',
                                            ])
                                            ->default('website'),
                                        Forms\Components\TextInput::make('og_url')
                                            ->label('URL'),
                                        Forms\Components\TextInput::make('og_title')
                                            ->label('Title'),
                                        Forms\Components\Textarea::make('og_description')
                                            ->label('Description'),
                                        Forms\Components\FileUpload::make('og_image')
                                            ->label('Image')
                                            ->image()
                                            ->directory('seo'),
                                        Forms\Components\Select::make('og_locale')
                                            ->label('Locale')
                                            ->options([
                                                'vi_VN' => 'Tiếng Việt',
                                                'en_US' => 'English (US)',
                                                'en_GB' => 'English (UK)'
                                            ])
                                            ->default('vi_VN'),
                                    ])
                                    ->columns(2),

                                Forms\Components\Section::make('Twitter Card')
                                    ->schema([
                                        Forms\Components\Select::make('twitter_card')
                                            ->label('Card Type')
                                            ->options([
                                                'summary' => 'Summary',
                                                'summary_large_image' => 'Summary Large Image',
                                                'app' => 'App',
                                                'player' => 'Player',
                                            ])
                                            ->default('summary'),
                                        Forms\Components\TextInput::make('twitter_url')
                                            ->label('URL'),
                                        Forms\Components\TextInput::make('twitter_title')
                                            ->label('Title'),
                                        Forms\Components\Textarea::make('twitter_description')
                                            ->label('Description'),
                                        Forms\Components\FileUpload::make('twitter_image')
                                            ->label('Image')
                                            ->image()
                                            ->directory('seo'),
                                        Forms\Components\TextInput::make('twitter_site')
                                            ->label('Site (@username)'),
                                        Forms\Components\TextInput::make('twitter_creator')
                                            ->label('Creator (@username)'),
                                    ])
                                    ->columns(2),

                                Forms\Components\Section::make('Additional Metadata')
                                    ->schema([
                                        Forms\Components\TextInput::make('author')
                                            ->label('Author'),
                                        Forms\Components\DateTimePicker::make('article_published_time')
                                            ->label('Article Published Time'),
                                        Forms\Components\DateTimePicker::make('article_modified_time')
                                            ->label('Article Modified Time'),
                                    ])
                                    ->columns(2),
                            ]),
                        Forms\Components\Tabs\Tab::make('Scripts & Code')
                            ->schema([
                                Forms\Components\Section::make('Header Scripts')
                                    ->description('Thêm các script vào phần HEAD của trang')
                                    ->schema([
                                        AceEditor::make('header_scripts')
                                            ->label('Header Scripts')
                                            ->helperText('Các script sẽ được chèn vào cuối thẻ HEAD')
                                            ->rows(4)
                                            ->columnSpan('full'),
                                    ]),

                                Forms\Components\Section::make('Body Scripts')
                                    ->description('Thêm các script vào phần BODY của trang')
                                    ->schema([
                                        AceEditor::make('body_scripts_top')
                                            ->label('Body Scripts (Top)')
                                            ->helperText('Các script sẽ được chèn ngay sau thẻ mở BODY')
                                            ->rows(4)
                                            ->columnSpan('full'),

                                        AceEditor::make('body_scripts_bottom')
                                            ->label('Body Scripts (Bottom)')
                                            ->helperText('Các script sẽ được chèn trước thẻ đóng BODY')
                                            ->rows(4)
                                            ->columnSpan('full'),
                                    ]),

                                Forms\Components\Section::make('Footer Scripts')
                                    ->description('Thêm các script vào phần FOOTER của trang')
                                    ->schema([
                                        AceEditor::make('footer_scripts')
                                            ->label('Footer Scripts')
                                            ->helperText('Các script sẽ được chèn vào cuối trang')
                                            ->rows(4)
                                            ->columnSpan('full'),
                                    ]),

                                Forms\Components\Section::make('Google Analytics')
                                    ->description('Cấu hình Google Analytics và Tag Manager')
                                    ->schema([
                                        Forms\Components\Grid::make()
                                            ->schema([
                                                Forms\Components\TextInput::make('google_analytics_id')
                                                    ->label('Google Analytics ID')
                                                    ->placeholder('UA-XXXXXXXXX-X or G-XXXXXXXXXX')
                                                    ->helperText('Nhập ID Google Analytics của bạn'),

                                                Forms\Components\Toggle::make('google_analytics_enabled')
                                                    ->label('Kích hoạt Google Analytics')
                                                    ->inline(),
                                            ]),

                                        Forms\Components\Grid::make()
                                            ->schema([
                                                Forms\Components\TextInput::make('google_tag_manager_id')
                                                    ->label('Google Tag Manager ID')
                                                    ->placeholder('GTM-XXXXXXX')
                                                    ->helperText('Nhập ID Google Tag Manager của bạn'),

                                                Forms\Components\Toggle::make('google_tag_manager_enabled')
                                                    ->label('Kích hoạt Google Tag Manager')
                                                    ->inline(),
                                            ]),

                                        Forms\Components\TextInput::make('google_site_verification')
                                            ->label('Google Site Verification')
                                            ->helperText('Mã xác minh Google Search Console')
                                            ->columnSpan('full'),
                                    ])
                            ])
                    ])
                    ->persistTabInQueryString()
                    ->columnSpanFull(),

            ])
            ->columns(3)
            ->statePath('data');
    }

    public function save(): void
    {
        try {
            $data = $this->mutateFormDataBeforeSave($this->form->getState());

            $settings = app(static::getSettings());

            $settings->fill($data);
            $settings->save();

            $fileService = new FileService;
            $fileService->writeFile($this->themePath, $data['theme-editor']);
            $fileService->writeFile($this->twConfigPath, $data['tw-config-editor']);

            Notification::make()
                ->title('Đã cập nhật cài đặt')
                ->success()
                ->send();

            $this->redirect(static::getUrl(), navigate: FilamentView::hasSpaMode() && is_app_url(static::getUrl()));
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public static function getNavigationGroup(): ?string
    {
        return __("menu.nav_group.settings");
    }

    public static function getNavigationLabel(): string
    {
        return __("page.general_settings.navigationLabel");
    }

    public function getTitle(): string|Htmlable
    {
        return __("page.general_settings.title");
    }

    public function getHeading(): string|Htmlable
    {
        return __("page.general_settings.heading");
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __("page.general_settings.subheading");
    }
}
