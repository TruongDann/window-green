<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\HtmlString;
use Modules\Quotation\App\Models\Quotation;
use Modules\Quotation\App\Models\QuotationStatus;
use Modules\WindowProject\App\Enums\ProjectStatusEnum;
use Modules\WindowProject\App\Models\Project;

/**
 * Class DashboardQuotationStatsWidget
 *
 * Lớp widget thống kê báo giá trên dashboard.
 * Hiển thị tổng số báo giá, số báo giá mới, số báo giá đã được chấp nhận,
 * số báo giá mới đã được chấp nhận, tổng doanh số và doanh số mới theo bộ lọc ngày.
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

        // Lấy tổng số báo giá, doanh số từ các báo giá đã được chấp nhận
        return [
            // Lấy tổng số báo giá
            $this->totalQuotationStat(),

            // Lấy số lượng báo giá mới trong khoảng thời gian đã chọn
            $this->filterQuotationStat($startDate, $endDate, $startDateDescription, $endDateDescription),

            // Lấy tổng số báo giá đã được chấp nhận
            $this->totalAcceptedQuotationStat(),

            // Lấy số lượng báo giá đã được chấp nhận trong khoảng thời gian đã chọn
            $this->filterAcceptedQuotationStat($startDate, $endDate, $startDateDescription, $endDateDescription),

            // Lấy tổng doanh số từ các báo giá đã được chấp nhận
            $this->totalSales(),

            // Lấy tổng doanh số từ các báo giá đã được chấp nhận trong khoảng thời gian đã chọn
            $this->filterSalesStat($startDate, $endDate, $startDateDescription, $endDateDescription),

            // Lấy thống kê số lượng báo giá theo trạng thái
            // $this->totalQuotationByStatusStat(),
            //    array to Stat
            ...$this->totalQuotationByStatusStat(),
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
            ->label('Tổng số báo giá được tính doanh số')
            ->description('Tổng số báo giá đã được chấp nhận để tính doanh số')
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
     * Tạo đối tượng thống kê tổng doanh số từ các báo giá đã được chấp nhận.
     *
     * @return Stat Đối tượng thống kê.
     */
    private function totalSales()
    : Stat{
        $projectList = Project::whereNotNull('accepted_quotation_id')
                              ->where('status', ProjectStatusEnum::COMPLETED)
                              ->with('quotation')
                              ->get();
        // dd($projectList);
        $totalAmountQuotation = 0;
        foreach ($projectList as $project){
            $quotation = $project->quotation;
            if ($quotation && $quotation->final_amount){
                // Kiểm tra xem final_amount có phải là mảng hay không
                if (is_array($quotation->final_amount)){
                    // Nếu là mảng, lấy giá trị mặc định hoặc tổng các giá trị
                    $totalAmountQuotationValue = $quotation->final_amount['default'] ?? array_sum($quotation->final_amount);
                }
                else{
                    // Nếu không phải mảng, sử dụng giá trị trực tiếp
                    $totalAmountQuotationValue = $quotation->final_amount;
                }
            }
            else{
                // Nếu không có báo giá hoặc final_amount, đặt giá trị là 0
                $totalAmountQuotationValue = 0;
            }

            // Cộng dồn doanh số từ báo giá đã được chấp nhận
            $totalAmountQuotation += $totalAmountQuotationValue;
        }

        return Stat::make('total-revenue', number_format($totalAmountQuotation))
                   ->label('Tổng doanh số')
                   ->description('Tổng doanh số (VND) từ các báo giá đã được chấp nhận')
                   ->color('success')
                   ->icon('heroicon-o-currency-dollar')
                   ->chart(
                   // chart with quotation's final_amount is json
                       Project::whereNotNull('accepted_quotation_id')
                              ->where('status', ProjectStatusEnum::COMPLETED)
                              ->with('quotation')
                              ->get()
                              ->groupBy(fn($project) => $project->created_at->format('Y-m-d'))
                           ->mapWithKeys(function ($group, $date){
                               $totalAmount = 0;
                               foreach ($group as $project){
                                   $quotation = $project->quotation;
                                   if ($quotation && $quotation->final_amount){
                                       // Kiểm tra xem final_amount có phải là mảng hay không
                                       if (is_array($quotation->final_amount)){
                                           // Nếu là mảng, lấy giá trị mặc định hoặc tổng các giá trị
                                           $totalAmount += $quotation->final_amount['default'] ?? array_sum($quotation->final_amount);
                                       }
                                       else{
                                           // Nếu không phải mảng, sử dụng giá trị trực tiếp
                                           $totalAmount += $quotation->final_amount;
                                       }
                                   }
                               }

                               return [$date => $totalAmount];
                           })
                              ->sortKeys()
                              ->take(30)
                           ->toArray()
                   );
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
            ->label('Số lượng báo giá mới được tính doanh số')
            ->description(new HtmlString("Số lượng báo giá mới đã được chấp nhận và tính doanh số {$filterAcceptedQuotationDescription}"))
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
     * Lấy dữ liệu thống kê doanh số theo bộ lọc ngày.
     *
     * @param string|null $startDate            Ngày bắt đầu lọc.
     * @param string|null $endDate              Ngày kết thúc lọc.
     * @param string      $startDateDescription Mô tả ngày bắt đầu.
     * @param string      $endDateDescription   Mô tả ngày kết thúc.
     *
     * @return array Mảng dữ liệu thống kê.
     */
    private function getFilterSales($startDate, $endDate, $startDateDescription, $endDateDescription){
        // Nếu không có ngày bắt đầu hoặc kết thúc, sử dụng mô tả mặc định
        $filterSalesDescription = (!$startDate && !$endDate) ? ' trong tháng hiện tại' : " theo bộ lọc đã chọn.<br />{$startDateDescription}<br />{$endDateDescription}";
        $filterSalesIcon        = (!$startDate && !$endDate) ? 'heroicon-o-currency-dollar' : 'heroicon-o-funnel';
        $filterSales            = Project::whereNotNull('accepted_quotation_id')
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
                                         ->get();

        $totalAmountQuotation = 0;
        foreach ($filterSales as $project){
            $quotation = $project->quotation;
            if ($quotation && $quotation->final_amount){
                // Kiểm tra xem final_amount có phải là mảng hay không
                if (is_array($quotation->final_amount)){
                    // Nếu là mảng, lấy giá trị mặc định hoặc tổng các giá trị
                    $totalAmountQuotationValue = $quotation->final_amount['default'] ?? array_sum($quotation->final_amount);
                }
                else{
                    // Nếu không phải mảng, sử dụng giá trị trực tiếp
                    $totalAmountQuotationValue = $quotation->final_amount;
                }
            }
            else{
                // Nếu không có báo giá hoặc final_amount, đặt giá trị là 0
                $totalAmountQuotationValue = 0;
            }

            // Cộng dồn doanh số từ báo giá đã được chấp nhận
            $totalAmountQuotation += $totalAmountQuotationValue;
        }

        return [
            'filterSales'            => $totalAmountQuotation,
            'filterSalesDescription' => $filterSalesDescription,
            'filterSalesIcon'        => $filterSalesIcon,
        ];
    }

    /**
     * Tạo đối tượng thống kê doanh số mới theo bộ lọc ngày.
     *
     * @param string|null $startDate            Ngày bắt đầu lọc.
     * @param string|null $endDate              Ngày kết thúc lọc.
     * @param string      $startDateDescription Mô tả ngày bắt đầu.
     * @param string      $endDateDescription   Mô tả ngày kết thúc.
     *
     * @return Stat Đối tượng thống kê.
     */
    private function filterSalesStat($startDate, $endDate, $startDateDescription, $endDateDescription)
    : Stat{
        $filterSalesData        = $this->getFilterSales($startDate, $endDate, $startDateDescription, $endDateDescription);
        $filterSales            = $filterSalesData['filterSales'] ?? 0;
        $filterSalesDescription = $filterSalesData['filterSalesDescription'] ?? '';
        $filterSalesIcon        = $filterSalesData['filterSalesIcon'] ?? 'heroicon-o-funnel';

        // Thống kê doanh số mới theo bộ lọc ngày
        return Stat::make('filter-revenue', number_format($filterSales))
                   ->label('Tổng doanh số mới')
                   ->description(new HtmlString("Tổng doanh số (VND) {$filterSalesDescription}"))
                   ->color('warning')
                   ->icon($filterSalesIcon)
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
                           ->mapWithKeys(
                               function ($group, $date){
                                   // dd($group);
                                   $totalAmount = 0;
                                   foreach ($group as $project){
                                       $quotation = $project->quotation;
                                       // dd($quotation->final_amount);
                                       if ($quotation && $quotation->final_amount){
                                           // Kiểm tra xem final_amount có phải là mảng hay không
                                           // dd(array_sum($quotation->final_amount));
                                           if (is_array($quotation->final_amount)){
                                               // Nếu là mảng, lấy giá trị mặc định hoặc tổng các giá trị
                                               $totalAmount += $quotation->final_amount['default'] ?? array_sum($quotation->final_amount);
                                           }
                                           else{
                                               // Nếu không phải mảng, sử dụng giá trị trực tiếp
                                               $totalAmount += $quotation->final_amount;
                                           }
                                       }
                                   }

                                   // dd($totalAmount);
                                   return [$date => $totalAmount];
                               }
                           )
                              ->sortKeys()
                              ->take(30)
                              ->toArray()
                   );
    }

    /**
     * Lấy thống kê số lượng báo giá theo từng trạng thái.
     *
     * @return array Mảng các đối tượng Stat cho từng trạng thái báo giá.
     */
    private function totalQuotationByStatusStat(){
        $quotationStatusList = QuotationStatus::withCount('quotations')->get();

        $stat = [];
        foreach ($quotationStatusList as $quotationStatus){
            // Tạo màu sắc ngẫu nhiên
            $colorList   = ['primary', 'secondary', 'success', 'danger', 'warning', 'info'];
            $color       = $colorList[array_rand($colorList)];
            $description = 'Tổng số báo giá theo trạng thái ' . $quotationStatus->name;
            // Tạo đối tượng Stat cho từng trạng thái báo giá
            $stat[] = Stat::make('quotation-status-' . $quotationStatus->id, $quotationStatus->quotations_count)
                          ->label($quotationStatus->name)
                          ->description($description)
                          ->color($color)
                          ->icon('heroicon-o-document-text')
                          ->chart(
                              Quotation::where('status_id', $quotationStatus->id)
                                       ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                                       ->groupBy('date')
                                       ->orderBy('date', 'asc')
                                       ->limit(30)
                                       ->get()
                                       ->mapWithKeys(fn($item) => [$item->date => $item->count])
                                       ->toArray()
                          );
        }

        return $stat;
    }
}