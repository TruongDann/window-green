<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\HtmlString;
use Modules\Quotation\App\Models\Quotation;
use Modules\WindowProject\App\Enums\ProjectStatusEnum;
use Modules\WindowProject\App\Models\Project;

/**
 * Class DashboardQuotationStatsWidget
 *
 * Lớp widget thống kê báo giá trên dashboard.
 * Hiển thị tổng số báo giá, số báo giá mới, số báo giá đã được chấp nhận,
 * số báo giá mới đã được chấp nhận, tổng doanh thu và doanh thu mới theo bộ lọc ngày.
 *
 * @package App\Filament\Widgets
 */
class DashboardQuotationStatsWidget extends BaseWidget{

    use InteractsWithPageFilters;

    /**
     * Tiêu đề của widget.
     *
     * @var string|null
     */
    protected ?string $heading = 'Thống kê báo giá';

    /**
     * Mô tả của widget.
     *
     * @var string|null
     */
    protected ?string $description = 'Tổng quan về các báo giá trong hệ thống.';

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
    protected static ?int $sort = 1;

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


        // Lấy tổng số báo giá, doanh thu từ các báo giá đã được chấp nhận
        return [
            // Lấy tổng số báo giá
            $this->totalQuotationStat(),

            // Lấy số lượng báo giá mới trong khoảng thời gian đã chọn
            $this->filterQuotationStat($startDate, $endDate, $startDateDescription, $endDateDescription),


            // Lấy tổng số báo giá đã được chấp nhận
            $this->totalAcceptedQuotationStat(),

            // Lấy số lượng báo giá đã được chấp nhận trong khoảng thời gian đã chọn
            $this->filterAcceptedQuotationStat($startDate, $endDate, $startDateDescription, $endDateDescription),


            // Lấy tổng doanh thu từ các báo giá đã được chấp nhận
            $this->totalRevenue(),

            // Lấy tổng doanh thu từ các báo giá đã được chấp nhận trong khoảng thời gian đã chọn
            $this->filterRevenueStat($startDate, $endDate, $startDateDescription, $endDateDescription),
        ];
    }

    /**
     * Tạo đối tượng thống kê tổng số báo giá.
     *
     * @return Stat Đối tượng thống kê.
     */
    private function totalQuotationStat()
    : Stat{
        return Stat::make('total-quotation', Quotation::count())
                   ->label('Tổng số báo giá')
                   ->description('Tổng số báo giá hiện có trong hệ thống')
                   ->color('success')
                   ->icon('heroicon-o-document-text')
                   ->chart(
                       Quotation::query()
                                ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                                ->groupBy('date')
                                ->orderBy('date', 'asc')
                                ->limit(30)
                                ->get()
                                ->mapWithKeys(fn($item) => [$item->date => $item->count])
                                ->toArray()
                   );
    }

    /**
     * Lấy dữ liệu thống kê số báo giá theo bộ lọc ngày.
     *
     * @param string|null $startDate            Ngày bắt đầu lọc.
     * @param string|null $endDate              Ngày kết thúc lọc.
     * @param string      $startDateDescription Mô tả ngày bắt đầu.
     * @param string      $endDateDescription   Mô tả ngày kết thúc.
     *
     * @return array Mảng dữ liệu thống kê.
     */
    private function getFilterQuotation($startDate, $endDate, $startDateDescription, $endDateDescription){

        // Nếu không có ngày bắt đầu hoặc kết thúc, sử dụng mô tả mặc định
        $filterQuotationDescription = (!$startDate && !$endDate) ? ' trong tháng hiện tại' : " theo bộ lọc đã chọn.<br />{$startDateDescription}<br />{$endDateDescription}";
        $filterQuotationIcon        = (!$startDate && !$endDate) ? 'heroicon-o-document-text' : 'heroicon-o-funnel';
        $filterQuotation            = Quotation::query()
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
            'filterQuotation'            => $filterQuotation,
            'filterQuotationDescription' => $filterQuotationDescription,
            'filterQuotationIcon'        => $filterQuotationIcon,
        ];
    }

    /**
     * Tạo đối tượng thống kê số báo giá mới theo bộ lọc ngày.
     *
     * @param string|null $startDate            Ngày bắt đầu lọc.
     * @param string|null $endDate              Ngày kết thúc lọc.
     * @param string      $startDateDescription Mô tả ngày bắt đầu.
     * @param string      $endDateDescription   Mô tả ngày kết thúc.
     *
     * @return Stat Đối tượng thống kê.
     */
    private function filterQuotationStat($startDate, $endDate, $startDateDescription, $endDateDescription)
    : Stat{
        $filterQuotationData        = $this->getFilterQuotation($startDate, $endDate, $startDateDescription, $endDateDescription);
        $filterQuotation            = $filterQuotationData['filterQuotation'] ?? 0;
        $filterQuotationDescription = $filterQuotationData['filterQuotationDescription'] ?? '';
        $filterQuotationIcon        = $filterQuotationData['filterQuotationIcon'] ?? 'heroicon-o-funnel';

        // Thống kê số báo giá theo bộ lọc ngày
        return Stat::make('filter-quotation', $filterQuotation)
                   ->label('Số lượng báo giá mới')
                   ->description(new HtmlString("Số lượng báo giá mới {$filterQuotationDescription}"))
                   ->color('warning')
                   ->icon($filterQuotationIcon)
                   ->chart(
                       Quotation::query()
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
                                ->toArray()
                   );


    }

    /**
     * Tạo đối tượng thống kê tổng số báo giá đã được chấp nhận.
     *
     * @return Stat Đối tượng thống kê.
     */
    private function totalAcceptedQuotationStat()
    : Stat{
        return Stat::make('total-accepted-quotation', Project::whereNotNull('accepted_quotation_id')
                                                             ->count())
                   ->label('Tổng số báo giá đã được chấp nhận')
                   ->description('Tổng số báo giá đã được chấp nhận')
                   ->color('success')
                   ->icon('heroicon-o-check-circle')
                   ->chart(
                       Project::whereNotNull('accepted_quotation_id')
                              ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                              ->groupBy('date')
                              ->orderBy('date', 'asc')
                              ->limit(30)
                              ->get()
                              ->mapWithKeys(fn($item) => [$item->date => $item->count])
                              ->toArray()
                   );

    }

    /**
     * Tạo đối tượng thống kê tổng doanh thu từ các báo giá đã được chấp nhận.
     *
     * @return Stat Đối tượng thống kê.
     */
    private function totalRevenue()
    : Stat{
        return Stat::make('total-revenue', number_format(Project::whereNotNull('accepted_quotation_id')
                                                                ->where('status', ProjectStatusEnum::COMPLETED)
                                                                ->with('quotation')
                                                                ->get()
                                                                ->sum(fn($project) => $project->quotation?->final_amount)))
                   ->label('Tổng doanh thu')
                   ->description('Tổng doanh thu từ các báo giá đã được chấp nhận')
                   ->color('success')
                   ->icon('heroicon-o-currency-dollar')
                   ->chart(
                       Project::whereNotNull('accepted_quotation_id')
                              ->where('status', ProjectStatusEnum::COMPLETED)
                              ->with('quotation')
                              ->get()
                              ->groupBy(fn($project) => $project->created_at->format('Y-m-d'))
                              ->mapWithKeys(fn($group, $date) => [
                                  $date => $group->sum(fn($project) => $project->quotation?->final_amount ?? 0)
                              ])
                              ->sortKeys()
                              ->take(30)
                              ->toArray());
    }

    /**
     * Lấy dữ liệu thống kê số báo giá đã được chấp nhận theo bộ lọc ngày.
     *
     * @param string|null $startDate            Ngày bắt đầu lọc.
     * @param string|null $endDate              Ngày kết thúc lọc.
     * @param string      $startDateDescription Mô tả ngày bắt đầu.
     * @param string      $endDateDescription   Mô tả ngày kết thúc.
     *
     * @return array Mảng dữ liệu thống kê.
     */
    private function getFilterAcceptedQuotation($startDate, $endDate, $startDateDescription, $endDateDescription){

        // Nếu không có ngày bắt đầu hoặc kết thúc, sử dụng mô tả mặc định
        $filterAcceptedQuotationDescription = (!$startDate && !$endDate) ? ' trong tháng hiện tại' : " theo bộ lọc đã chọn.<br />{$startDateDescription}<br />{$endDateDescription}";
        $filterAcceptedQuotationIcon        = (!$startDate && !$endDate) ? 'heroicon-o-check-circle' : 'heroicon-o-funnel';
        $filterAcceptedQuotation            = Project::whereNotNull('accepted_quotation_id')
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
            'filterAcceptedQuotation'            => $filterAcceptedQuotation,
            'filterAcceptedQuotationDescription' => $filterAcceptedQuotationDescription,
            'filterAcceptedQuotationIcon'        => $filterAcceptedQuotationIcon,
        ];
    }

    /**
     * Tạo đối tượng thống kê số báo giá mới đã được chấp nhận theo bộ lọc ngày.
     *
     * @param string|null $startDate            Ngày bắt đầu lọc.
     * @param string|null $endDate              Ngày kết thúc lọc.
     * @param string      $startDateDescription Mô tả ngày bắt đầu.
     * @param string      $endDateDescription   Mô tả ngày kết thúc.
     *
     * @return Stat Đối tượng thống kê.
     */
    private function filterAcceptedQuotationStat($startDate, $endDate, $startDateDescription, $endDateDescription)
    : Stat{
        $filterAcceptedQuotationData        = $this->getFilterAcceptedQuotation($startDate, $endDate, $startDateDescription, $endDateDescription);
        $filterAcceptedQuotation            = $filterAcceptedQuotationData['filterAcceptedQuotation'] ?? 0;
        $filterAcceptedQuotationDescription = $filterAcceptedQuotationData['filterAcceptedQuotationDescription'] ?? '';
        $filterAcceptedQuotationIcon        = $filterAcceptedQuotationData['filterAcceptedQuotationIcon'] ?? 'heroicon-o-funnel';

        return Stat::make('filter-accepted-quotation', $filterAcceptedQuotation)
                   ->label('Số lượng báo giá mới đã được chấp nhận')
                   ->description(new HtmlString("Số lượng báo giá mới đã được chấp nhận {$filterAcceptedQuotationDescription}"))
                   ->color('warning')
                   ->icon($filterAcceptedQuotationIcon)
                   ->chart(
                       Project::whereNotNull('accepted_quotation_id')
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
                              ->toArray()
                   );
    }

    /**
     * Lấy dữ liệu thống kê doanh thu theo bộ lọc ngày.
     *
     * @param string|null $startDate            Ngày bắt đầu lọc.
     * @param string|null $endDate              Ngày kết thúc lọc.
     * @param string      $startDateDescription Mô tả ngày bắt đầu.
     * @param string      $endDateDescription   Mô tả ngày kết thúc.
     *
     * @return array Mảng dữ liệu thống kê.
     */
    private function getFilterRevenue($startDate, $endDate, $startDateDescription, $endDateDescription){
        // Nếu không có ngày bắt đầu hoặc kết thúc, sử dụng mô tả mặc định
        $filterRevenueDescription = (!$startDate && !$endDate) ? ' trong tháng hiện tại' : " theo bộ lọc đã chọn.<br />{$startDateDescription}<br />{$endDateDescription}";
        $filterRevenueIcon        = (!$startDate && !$endDate) ? 'heroicon-o-currency-dollar' : 'heroicon-o-funnel';
        $filterRevenue            = Project::whereNotNull('accepted_quotation_id')
                                           ->where('status', ProjectStatusEnum::COMPLETED)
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
                                           ->with('quotation')
                                           ->get()
                                           ->sum(fn($project) => $project->quotation?->final_amount);

        return [
            'filterRevenue'            => $filterRevenue,
            'filterRevenueDescription' => $filterRevenueDescription,
            'filterRevenueIcon'        => $filterRevenueIcon,
        ];


    }

    /**
     * Tạo đối tượng thống kê doanh thu mới theo bộ lọc ngày.
     *
     * @param string|null $startDate            Ngày bắt đầu lọc.
     * @param string|null $endDate              Ngày kết thúc lọc.
     * @param string      $startDateDescription Mô tả ngày bắt đầu.
     * @param string      $endDateDescription   Mô tả ngày kết thúc.
     *
     * @return Stat Đối tượng thống kê.
     */
    private function filterRevenueStat($startDate, $endDate, $startDateDescription, $endDateDescription)
    : Stat{
        $filterRevenueData        = $this->getFilterRevenue($startDate, $endDate, $startDateDescription, $endDateDescription);
        $filterRevenue            = $filterRevenueData['filterRevenue'] ?? 0;
        $filterRevenueDescription = $filterRevenueData['filterRevenueDescription'] ?? '';
        $filterRevenueIcon        = $filterRevenueData['filterRevenueIcon'] ?? 'heroicon-o-funnel';

        return Stat::make('filter-revenue', number_format($filterRevenue))
                   ->label('Tổng doanh thu mới')
                   ->description(new HtmlString("Tổng doanh thu {$filterRevenueDescription}"))
                   ->color('warning')
                   ->icon($filterRevenueIcon)
                   ->chart(
                       Project::whereNotNull('accepted_quotation_id')
                              ->where('status', ProjectStatusEnum::COMPLETED)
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
                              ->with('quotation')
                              ->get()
                              ->groupBy(fn($project) => $project->created_at->format('Y-m-d'))
                              ->mapWithKeys(fn($group, $date) => [
                                  $date => $group->sum(fn($project) => $project->quotation?->final_amount ?? 0)
                              ])
                              ->sortKeys()
                              ->take(30)
                              ->toArray()

                   );
    }
}