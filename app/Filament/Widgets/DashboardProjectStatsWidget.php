<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\HtmlString;
use Modules\WindowProject\App\Enums\ProjectStatusEnum;
use Modules\WindowProject\App\Models\Project;

/**
 * Widget thống kê tổng quan các công trình/dự án.
 *
 * - Hiển thị tổng số công trình, số công trình mới theo bộ lọc ngày, số công trình theo từng trạng
 * thái.
 * - Hỗ trợ lọc theo ngày bắt đầu và kết thúc.
 * - Hiển thị biểu đồ nhỏ cho từng thống kê.
 * - Sử dụng các enum trạng thái dự án.
 */
class DashboardProjectStatsWidget extends BaseWidget{

    use InteractsWithPageFilters;

    /**
     * Tiêu đề của widget.
     *
     * @var string|null
     */
    protected ?string $heading = 'Thống kê công trình';

    /**
     * Mô tả ngắn cho widget.
     *
     * @var string|null
     */
    protected ?string $description = 'Tổng quan về các công trình hiện có';

    /**
     * Số cột hiển thị trên dashboard.
     *
     * @return int
     */
    protected function getColumns()
    : int{
        return 3;
    }

    /**
     * Thứ tự hiển thị widget trên dashboard.
     *
     * @var int|null
     */
    protected static ?int $sort = 3;

    /**
     * Lấy danh sách các thống kê sẽ hiển thị.
     *
     * @return array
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
            $this->totalProjectStat(),

            $this->filterProjectStat($startDate, $endDate, $startDateDescription, $endDateDescription),

            $this->completedProjectStat(),
            $this->pendingProjectStat(),
            $this->inProgressProjectStat(),
            $this->cancelledProjectStat(),
        ];
    }

    /**
     * Thống kê tổng số công trình.
     *
     * @return Stat
     */
    private function totalProjectStat()
    : Stat{
        return Stat::make('total-project', Project::count())
                   ->label('Tổng số công trình')
                   ->description('Tổng số công trình hiện có trong hệ thống')
                   ->color('success')
                   ->icon('heroicon-o-clipboard-document-list')
                   ->chart(
                       Project::query()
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
     * Lấy dữ liệu thống kê số công trình mới theo bộ lọc ngày.
     *
     * @param string|null $startDate            Ngày bắt đầu lọc
     * @param string|null $endDate              Ngày kết thúc lọc
     * @param string      $startDateDescription Mô tả ngày bắt đầu
     * @param string      $endDateDescription   Mô tả ngày kết thúc
     *
     * @return array
     */
    private function getFilterProject($startDate, $endDate, $startDateDescription, $endDateDescription){
        // Nếu không có ngày bắt đầu hoặc kết thúc, sử dụng mô tả mặc định
        $fillterProjectDescription = (!$startDate && !$endDate) ? ' trong tháng hiện tại' : " theo bộ lọc đã chọn.<br />{$startDateDescription}<br />{$endDateDescription}";

        $filterProjectIcon = (!$startDate && !$endDate) ? 'heroicon-o-user-plus' : 'heroicon-o-funnel';
        // Đếm số khách hàng theo bộ lọc ngày
        $filterProject = Project::query()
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
            'filterProject'             => $filterProject,
            'fillterProjectDescription' => $fillterProjectDescription,
            'filterProjectIcon'         => $filterProjectIcon,
        ];
    }

    /**
     * Thống kê số công trình mới theo bộ lọc ngày.
     *
     * @param string|null $startDate
     * @param string|null $endDate
     * @param string      $startDateDescription
     * @param string      $endDateDescription
     *
     * @return Stat
     */
    private function filterProjectStat($startDate, $endDate, $startDateDescription, $endDateDescription)
    : Stat{
        $filterProjectData         = $this->getFilterProject($startDate, $endDate, $startDateDescription, $endDateDescription);
        $filterProject             = $filterProjectData['filterProject'] ?? 0;
        $fillterProjectDescription = $filterProjectData['fillterProjectDescription'] ?? '';
        $filterProjectIcon         = $filterProjectData['filterProjectIcon'] ?? 'heroicon-o-funnel';

        // Thống kê số khách hàng theo bộ lọc ngày
        return Stat::make('filter-project', $filterProject)
                   ->label('Số lượng công trình mới')
                   ->description(new HtmlString("Số lượng khách hàng mới {$fillterProjectDescription}"))
                   ->color('warning')
                   ->icon($filterProjectIcon)
                   ->chart(
                       Project::query()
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

    /**
     * Thống kê tổng số công trình đã hoàn thành.
     *
     * @return Stat
     */
    private function completedProjectStat()
    : Stat{
        return Stat::make('completed-project', Project::where('status', ProjectStatusEnum::COMPLETED)
                                                      ->count())
                   ->label('Tổng số công trình đã hoàn thành')
                   ->description('Tổng số công trình đã hoàn thành trong hệ thống')
                   ->color('success')
                   ->icon('heroicon-o-document-check')
                   ->chart(
                       Project::query()
                              ->where('status', ProjectStatusEnum::COMPLETED)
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
     * Thống kê tổng số công trình đang chờ xử lý.
     *
     * @return Stat
     */
    private function pendingProjectStat()
    : Stat{
        return Stat::make('pending-project', Project::where('status', ProjectStatusEnum::PENDING)
                                                    ->count())
                   ->label('Tổng số công trình đang chờ xử lý')
                   ->description('Tổng số công trình đang chờ xử lý trong hệ thống')
                   ->color('warning')
                   ->icon('heroicon-o-fire')
                   ->chart(
                       Project::query()
                              ->where('status', ProjectStatusEnum::PENDING)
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
     * Thống kê tổng số công trình đang thực hiện.
     *
     * @return Stat
     */
    private function inProgressProjectStat()
    : Stat{
        return Stat::make('in-process-project', Project::where('status', ProjectStatusEnum::IN_PROGRESS)
                                                       ->count())
                   ->label('Tổng số công trình đang thực hiện')
                   ->description('Tổng số công trình đang thực hiện trong hệ thống')
                   ->color('primary')
                   ->icon('heroicon-o-fire')
                   ->chart(
                       Project::query()
                              ->where('status', ProjectStatusEnum::IN_PROGRESS)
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
     * Thống kê tổng số công trình đã hủy.
     *
     * @return Stat
     */
    private function cancelledProjectStat()
    : Stat{
        return Stat::make('cancelled-project', Project::where('status', ProjectStatusEnum::CANCELLED)
                                                      ->count())
                   ->label('Tổng số công trình đã hủy')
                   ->description('Tổng số công trình đã hủy trong hệ thống')
                   ->color('danger')
                   ->icon('heroicon-o-no-symbol')
                   ->chart(
                       Project::query()
                              ->where('status', ProjectStatusEnum::CANCELLED)
                              ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                              ->groupBy('date')
                              ->orderBy('date', 'asc')
                              ->limit(30)
                              ->get()
                              ->mapWithKeys(fn($item) => [$item->date => $item->count])
                              ->toArray()
                   );
    }

}