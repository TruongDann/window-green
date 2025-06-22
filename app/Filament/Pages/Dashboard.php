<?php

namespace App\Filament\Pages;

use Filament\Forms\Components\Actions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Section;

use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Actions\Action;

/**
 * Class Dashboard
 *
 * Lớp này đại diện cho trang Dashboard tuỳ chỉnh trong admin panel Filament.
 * Cung cấp form lọc theo khoảng thời gian và phương thức để xoá trạng thái bộ lọc,
 * bao gồm cả dữ liệu session liên quan đến bộ lọc.
 *
 * @package App\Filament\Pages
 */
class Dashboard extends BaseDashboard{

    use HasFiltersForm;

    /**
     * Icon hiển thị trên menu điều hướng.
     *
     * @var string|null
     */
    protected static ?string $navigationIcon = 'heroicon-o-home';

    /**
     * Nhãn hiển thị trên menu điều hướng.
     *
     * @var string|null
     */
    protected static ?string $navigationLabel = 'Thống kê';

    /**
     * Tiêu đề của trang.
     *
     * @var string|null
     */
    protected static ?string $title = 'Thống kê';

    /**
     * Định nghĩa schema cho form lọc trên dashboard.
     *
     * @param Form $form Đối tượng form của Filament.
     *
     * @return Form Form đã được cấu hình với các trường chọn ngày và hành động xoá bộ lọc.
     */
    public function filtersForm(Form $form)
    : Form{
        return $form
            ->schema([
                         Section::make('filter')
                                ->heading('Lọc dữ liệu')
                                ->description('Lọc dữ liệu theo khoảng thời gian')
                                ->schema([
                                             DatePicker::make('startDate')
                                                       ->label('Từ ngày')
                                                       ->reactive(),
                                             DatePicker::make('endDate')
                                                       ->label('Đến ngày')
                                                       ->minDate(fn(callable $get) => $get('startDate')),
                                         ])
                                ->columns(2)
                                ->headerActions([
                                                    // Hành động xoá toàn bộ trường lọc và dữ liệu session liên quan
                                                    Actions\Action::make('clearFilters')
                                                                  ->label('Xoá bộ lọc')
                                                                  ->icon('heroicon-o-x-circle')
                                                                  ->color('danger')
                                                                  ->action(function (){
                                                                      $this->clearFilters();
                                                                  })
                                                ])
                     ]);
    }

    /**
     * Xoá các trường lọc và loại bỏ dữ liệu session liên quan.
     *
     * Phương thức này đặt lại trạng thái bộ lọc và xoá các session key
     * kết thúc bằng '_filters', đảm bảo bộ lọc được xoá hoàn toàn.
     *
     * @return void
     */
    public function clearFilters(){
        // Xoá dữ liệu bộ lọc
        $this->filters = [];

        // Xoá dữ liệu bộ lọc khỏi session
        $sessionFilters = session()
            ->driver()
            ->all();
        foreach ($sessionFilters as $key => $sessionFilter){
            if (str_ends_with($key, '_filters')){
                session()->forget($key);
            }
        }
        session()->save();
    }

}