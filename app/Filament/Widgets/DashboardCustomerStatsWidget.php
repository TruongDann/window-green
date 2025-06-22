<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\HtmlString;
use Modules\WindowCustomer\App\Models\Customer;

/**
 * Class DashboardCustomerStatsWidget
 *
 * Lớp widget thống kê khách hàng trên dashboard.
 * Hiển thị tổng số khách hàng và số khách hàng mới theo bộ lọc ngày.
 *
 * @package App\Filament\Widgets
 */
class DashboardCustomerStatsWidget extends BaseWidget{

    use InteractsWithPageFilters;

    /**
     * Tiêu đề của widget.
     *
     * @var string|null
     */
    protected ?string $heading = 'Thống kê khách hàng';

    /**
     * Mô tả của widget.
     *
     * @var string|null
     */
    protected ?string $description = 'Tổng quan về thống kê khách hàng';

    /**
     * Lấy số lượng cột hiển thị cho widget.
     *
     * @return int Số cột.
     */
    protected function getColumns()
    : int{
        return 2;
    }

    /**
     * Thứ tự sắp xếp của widget.
     *
     * @var int|null
     */
    protected static ?int $sort = 2;

    /**
     * Lấy danh sách các thống kê sẽ hiển thị trên widget.
     *
     * @return array Mảng các đối tượng Stat.
     */
    protected function getStats()
    : array{

        // Lấy giá trị filter ngày bắt đầu và kết thúc
        $startDate = $this->filters['startDate'] ?? NULL;
        $endDate   = $this->filters['endDate'] ?? NULL;
        // Chuẩn bị mô tả cho bộ lọc ngày
        $startDateDescription = $startDate ? "Từ ngày: " . date('d-m-Y', strtotime($startDate)) : '';
        $endDateDescription   = $endDate ? "Đến ngày: " . date('d-m-Y', strtotime($endDate)) : '';


        return [
            // Thống kê tổng số khách hàng
            $this->totalCustomerStat(),

            // Thống kê số khách hàng mới trong tháng hiện tại hoặc theo bộ lọc
            $this->filterCustomerStat($startDate, $endDate, $startDateDescription, $endDateDescription),

        ];
    }

    /**
     * Tạo đối tượng thống kê tổng số khách hàng.
     *
     * @return Stat Đối tượng thống kê.
     */
    private function totalCustomerStat()
    : Stat{
        return Stat::make('total-customer', Customer::count())
                   ->label('Tổng số khách hàng')
                   ->description('Tổng số khách hàng hiện có trong hệ thống')
                   ->color('success')
                   ->icon('heroicon-o-users')
                   ->chart(
                       Customer::query()
                               ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                               ->groupBy('date')
                               ->orderBy('date', 'asc')
                               ->limit(30)
                               ->get()
                               ->mapWithKeys(fn($item) => [$item->date => $item->count])
                               ->toArray());
    }

    /**
     * Lấy dữ liệu thống kê số khách hàng theo bộ lọc ngày.
     *
     * @param string|null $startDate            Ngày bắt đầu lọc.
     * @param string|null $endDate              Ngày kết thúc lọc.
     * @param string      $startDateDescription Mô tả ngày bắt đầu.
     * @param string      $endDateDescription   Mô tả ngày kết thúc.
     *
     * @return array Mảng dữ liệu thống kê.
     */
    private function getFilterCustomer($startDate, $endDate, $startDateDescription, $endDateDescription){
        // Nếu không có ngày bắt đầu hoặc kết thúc, sử dụng mô tả mặc định
        $fillterCustomerDescription = (!$startDate && !$endDate) ? ' trong tháng hiện tại' : " theo bộ lọc đã chọn.<br />{$startDateDescription}<br />{$endDateDescription}";

        $fillterCustomerLabel = (!$startDate && !$endDate) ? ' trong tháng hiện tại' : ' theo bộ lọc';

        $filterCustomerIcon = (!$startDate && !$endDate) ? 'heroicon-o-user-plus' : 'heroicon-o-funnel';
        // Đếm số khách hàng theo bộ lọc ngày
        $filterCustomer = Customer::query()
                                  ->when($startDate, function ($query) use ($startDate){
                                      $query->whereDate('created_at', '>=', $startDate);
                                  }, function ($query){
                                      // Nếu không có ngày bắt đầu, lấy từ đầu tháng hiện tại
                                      $query->whereDate('created_at', '>=', now()->startOfMonth());
                                  })
                                  ->when($endDate, function ($query) use ($endDate){
                                      $query->whereDate('created_at', '<=', $endDate);
                                  }, function ($query){
                                      // Nếu không có ngày kết thúc, lấy đến ngày hiện tại
                                      $query->whereDate('created_at', '<=', now());
                                  })
                                  ->count();

        return [
            'filterCustomer'             => $filterCustomer,
            'fillterCustomerDescription' => $fillterCustomerDescription,
            'filterCustomerIcon'         => $filterCustomerIcon,
        ];
    }

    /**
     * Tạo đối tượng thống kê số khách hàng mới theo bộ lọc ngày.
     *
     * @param string|null $startDate            Ngày bắt đầu lọc.
     * @param string|null $endDate              Ngày kết thúc lọc.
     * @param string      $startDateDescription Mô tả ngày bắt đầu.
     * @param string      $endDateDescription   Mô tả ngày kết thúc.
     *
     * @return Stat Đối tượng thống kê.
     */
    private function filterCustomerStat($startDate, $endDate, $startDateDescription, $endDateDescription)
    : Stat{
        $filterCustomerData         = $this->getFilterCustomer($startDate, $endDate, $startDateDescription, $endDateDescription);
        $filterCustomer             = $filterCustomerData['filterCustomer'] ?? 0;
        $fillterCustomerDescription = $filterCustomerData['fillterCustomerDescription'] ?? '';
        $filterCustomerIcon         = $filterCustomerData['filterCustomerIcon'] ?? 'heroicon-o-funnel';

        // Thống kê số khách hàng theo bộ lọc ngày
        return Stat::make('filter-customer', $filterCustomer)
                   ->label('Số lượng khách hàng mới')
                   ->description(new HtmlString("Số lượng khách hàng mới {$fillterCustomerDescription}"))
                   ->color('warning')
                   ->icon($filterCustomerIcon)
                   ->chart(
                       Customer::query()
                               ->when($startDate, function ($query) use ($startDate){
                                   $query->whereDate('created_at', '>=', $startDate);
                               }, function ($query){
                                   // Nếu không có ngày bắt đầu, lấy từ đầu tháng hiện tại
                                   $query->whereDate('created_at', '>=', now()->startOfMonth());
                               })
                               ->when($endDate, function ($query) use ($endDate){
                                   $query->whereDate('created_at', '<=', $endDate);
                               }, function ($query){
                                   // Nếu không có ngày kết thúc, lấy đến ngày hiện tại
                                   $query->whereDate('created_at', '<=', now());
                               })
                               ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                               ->groupBy('date')
                               ->orderBy('date', 'asc')
                               ->limit(30)
                               ->get()
                               ->mapWithKeys(fn($item) => [$item->date => $item->count])
                               ->toArray());
    }

}