<?php

namespace App\Filament\Widgets;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Modules\Quotation\App\Models\Quotation;
use Carbon\Carbon;

class QuotationAdvancedStatsWidget extends BaseWidget
{
    use InteractsWithPageFilters;

    protected static ?string $pollingInterval = '30s';
    protected static bool $isLazy = true;
    protected static ?int $sort = 1;
    protected int | string | array $columnSpan = 'full';

    protected function getStats(): array
    {
        $startDate = $this->filters['startDate'] ?? Carbon::now()->startOfMonth();
        $endDate = $this->filters['endDate'] ?? Carbon::now()->endOfMonth();
        $timeFilter = $this->filters['timeFilter'] ?? 'month';

        if ($timeFilter !== 'custom') {
            $dateRange = $this->getDateRangeByFilter($timeFilter);
            $startDate = $dateRange['start'];
            $endDate = $dateRange['end'];
        } else {
            $startDate = $startDate ? Carbon::parse($startDate) : Carbon::now()->startOfMonth();
            $endDate = $endDate ? Carbon::parse($endDate) : Carbon::now()->endOfMonth();
        }

        $previousDateRange = $this->getPreviousDateRange($startDate, $endDate);

        return [
            $this->getTotalQuotationsStat($startDate, $endDate, $previousDateRange),
            $this->getRevenueStat($startDate, $endDate, $previousDateRange),
            $this->getConversionRateStat($startDate, $endDate, $previousDateRange),
            $this->getAverageQuotationValueStat($startDate, $endDate, $previousDateRange),
            $this->getTopCustomerStat($startDate, $endDate),
            $this->getTopProjectStat($startDate, $endDate),
            $this->getStatusBreakdownStat($startDate, $endDate),
            $this->getQuotationTypeStat($startDate, $endDate),
        ];
    }

    protected function getDateRangeByFilter(string $filter): array
    {
        return match ($filter) {
            'today' => [
                'start' => Carbon::today(),
                'end' => Carbon::today()->endOfDay()
            ],
            'week' => [
                'start' => Carbon::now()->startOfWeek(),
                'end' => Carbon::now()->endOfWeek()
            ],
            'month' => [
                'start' => Carbon::now()->startOfMonth(),
                'end' => Carbon::now()->endOfMonth()
            ],
            'quarter' => [
                'start' => Carbon::now()->startOfQuarter(),
                'end' => Carbon::now()->endOfQuarter()
            ],
            'year' => [
                'start' => Carbon::now()->startOfYear(),
                'end' => Carbon::now()->endOfYear()
            ],
            default => [
                'start' => Carbon::now()->startOfMonth(),
                'end' => Carbon::now()->endOfMonth()
            ]
        };
    }

    protected function getPreviousDateRange(Carbon $startDate, Carbon $endDate): array
    {
        $diff = $startDate->diffInDays($endDate) + 1;
        return [
            'start' => $startDate->copy()->subDays($diff),
            'end' => $startDate->copy()->subDay()->endOfDay()
        ];
    }

    protected function getTotalQuotationsStat(Carbon $startDate, Carbon $endDate, array $previousDateRange): Stat
    {
        $currentCount = Quotation::whereNull('parent_id')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        $previousCount = Quotation::whereNull('parent_id')
            ->whereBetween('created_at', [$previousDateRange['start'], $previousDateRange['end']])
            ->count();

        $growth = $previousCount > 0 ? (($currentCount - $previousCount) / $previousCount) * 100 : 0;

        return Stat::make('Tổng báo giá', number_format($currentCount))
            ->description(($growth >= 0 ? '+' : '') . number_format($growth, 1) . '% so với kỳ trước')
            ->descriptionIcon($growth >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
            ->color($growth >= 0 ? 'success' : 'danger')
            ->chart($this->getChartData('quotations', $startDate, $endDate));
    }

    protected function getRevenueStat(Carbon $startDate, Carbon $endDate, array $previousDateRange): Stat
    {
        $currentRevenue = Quotation::whereNull('parent_id')
            ->whereHas('status', fn($q) => $q->where('name', 'Đã duyệt'))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->sum(DB::raw('CAST(final_amount AS DECIMAL(15,2))'));

        $previousRevenue = Quotation::whereNull('parent_id')
            ->whereHas('status', fn($q) => $q->where('name', 'Đã duyệt'))
            ->whereBetween('created_at', [$previousDateRange['start'], $previousDateRange['end']])
            ->sum(DB::raw('CAST(final_amount AS DECIMAL(15,2))'));

        $growth = $previousRevenue > 0 ? (($currentRevenue - $previousRevenue) / $previousRevenue) * 100 : 0;

        return Stat::make('Doanh thu', number_format($currentRevenue / 1000000, 1) . ' triệu VND')
            ->description(($growth >= 0 ? '+' : '') . number_format($growth, 1) . '% so với kỳ trước')
            ->descriptionIcon($growth >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
            ->color($growth >= 0 ? 'success' : 'danger')
            ->chart($this->getChartData('revenue', $startDate, $endDate));
    }

    protected function getConversionRateStat(Carbon $startDate, Carbon $endDate, array $previousDateRange): Stat
    {
        $totalQuotations = Quotation::whereNull('parent_id')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        $approvedQuotations = Quotation::whereNull('parent_id')
            ->whereHas('status', fn($q) => $q->where('name', 'Đã duyệt'))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        $conversionRate = $totalQuotations > 0 ? ($approvedQuotations / $totalQuotations) * 100 : 0;

        // Previous period conversion rate
        $prevTotal = Quotation::whereNull('parent_id')
            ->whereBetween('created_at', [$previousDateRange['start'], $previousDateRange['end']])
            ->count();

        $prevApproved = Quotation::whereNull('parent_id')
            ->whereHas('status', fn($q) => $q->where('name', 'Đã duyệt'))
            ->whereBetween('created_at', [$previousDateRange['start'], $previousDateRange['end']])
            ->count();

        $prevConversionRate = $prevTotal > 0 ? ($prevApproved / $prevTotal) * 100 : 0;
        $conversionGrowth = $conversionRate - $prevConversionRate;

        return Stat::make('Tỷ lệ chuyển đổi', number_format($conversionRate, 1) . '%')
            ->description(($conversionGrowth >= 0 ? '+' : '') . number_format($conversionGrowth, 1) . '% so với kỳ trước')
            ->descriptionIcon($conversionGrowth >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
            ->color($conversionRate >= 70 ? 'success' : ($conversionRate >= 50 ? 'warning' : 'danger'))
            ->chart($this->getChartData('conversion', $startDate, $endDate));
    }

    protected function getAverageQuotationValueStat(Carbon $startDate, Carbon $endDate, array $previousDateRange): Stat
    {
        $avgValue = Quotation::whereNull('parent_id')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->avg(DB::raw('CAST(final_amount AS DECIMAL(15,2))'));

        $prevAvgValue = Quotation::whereNull('parent_id')
            ->whereBetween('created_at', [$previousDateRange['start'], $previousDateRange['end']])
            ->avg(DB::raw('CAST(final_amount AS DECIMAL(15,2))'));

        $growth = $prevAvgValue > 0 ? (($avgValue - $prevAvgValue) / $prevAvgValue) * 100 : 0;

        return Stat::make('Giá trị TB/báo giá', number_format($avgValue / 1000000, 1) . ' triệu VND')
            ->description(($growth >= 0 ? '+' : '') . number_format($growth, 1) . '% so với kỳ trước')
            ->descriptionIcon($growth >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
            ->color($growth >= 0 ? 'success' : 'danger')
            ->chart($this->getChartData('average', $startDate, $endDate));
    }

    protected function getTopCustomerStat(Carbon $startDate, Carbon $endDate): Stat
    {
        $topCustomer = Quotation::whereNull('parent_id')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select('customer_id')
            ->selectRaw('COUNT(*) as quotation_count')
            ->selectRaw('SUM(CAST(final_amount AS DECIMAL(15,2))) as total_amount')
            ->groupBy('customer_id')
            ->orderByDesc('total_amount')
            ->with('customer')
            ->first();

        $customerName = $topCustomer?->customer?->name ?? 'Chưa có';
        $customerCount = $topCustomer?->quotation_count ?? 0;

        return Stat::make('Top khách hàng', $customerName)
            ->description($customerCount . ' báo giá')
            ->descriptionIcon('heroicon-m-user-group')
            ->color('warning')
            ->chart([1, 3, 2, 4, 3, 5, 4]);
    }

    protected function getTopProjectStat(Carbon $startDate, Carbon $endDate): Stat
    {
        $topProject = Quotation::whereNull('parent_id')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereNotNull('project_id')
            ->select('project_id')
            ->selectRaw('COUNT(*) as quotation_count')
            ->selectRaw('SUM(CAST(final_amount AS DECIMAL(15,2))) as total_amount')
            ->groupBy('project_id')
            ->orderByDesc('total_amount')
            ->with('projects')
            ->first();

        $projectName = $topProject?->project?->name ?? 'Chưa có';
        $projectCount = $topProject?->quotation_count ?? 0;

        return Stat::make('Top dự án', $projectName)
            ->description($projectCount . ' báo giá')
            ->descriptionIcon('heroicon-m-building-office')
            ->color('primary')
            ->chart([2, 1, 4, 2, 5, 3, 6]);
    }

    protected function getStatusBreakdownStat(Carbon $startDate, Carbon $endDate): Stat
    {
        $approvedCount = Quotation::whereNull('parent_id')
            ->whereHas('status', fn($q) => $q->where('name', 'Đã duyệt'))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        $pendingCount = Quotation::whereNull('parent_id')
            ->whereHas('status', fn($q) => $q->where('name', 'Chờ duyệt'))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        $rejectedCount = Quotation::whereNull('parent_id')
            ->whereHas('status', fn($q) => $q->where('name', 'Từ chối'))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        return Stat::make('Đã duyệt', number_format($approvedCount))
            ->description("Chờ: {$pendingCount} | Từ chối: {$rejectedCount}")
            ->descriptionIcon('heroicon-m-check-circle')
            ->color('success')
            ->chart([$approvedCount, $pendingCount, $rejectedCount, $approvedCount + 1, $pendingCount + 2, $rejectedCount + 1, $approvedCount + 3]);
    }

    protected function getQuotationTypeStat(Carbon $startDate, Carbon $endDate): Stat
    {
        $compositeCount = Quotation::whereNull('parent_id')
            ->whereHas('children')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        $singleCount = Quotation::whereNull('parent_id')
            ->whereDoesntHave('children')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        return Stat::make('Báo giá tổng hợp', number_format($compositeCount))
            ->description($singleCount . ' báo giá đơn lẻ')
            ->descriptionIcon('heroicon-m-folder')
            ->color('info')
            ->chart([$compositeCount, $singleCount, $compositeCount + 1, $singleCount - 1, $compositeCount + 2, $singleCount + 1, $compositeCount]);
    }

    protected function getChartData(string $type, Carbon $startDate, Carbon $endDate): array
    {
        // Tạo dữ liệu chart cho 7 ngày gần nhất trong khoảng thời gian
        $days = [];
        $dayCount = min(7, $startDate->diffInDays($endDate) + 1);

        for ($i = $dayCount - 1; $i >= 0; $i--) {
            $date = $endDate->copy()->subDays($i);
            $days[] = $date;
        }

        return collect($days)->map(function ($date) use ($type) {
            return match ($type) {
                'quotations' => Quotation::whereNull('parent_id')
                    ->whereDate('created_at', $date)
                    ->count(),
                'revenue' => Quotation::whereNull('parent_id')
                    ->whereHas('status', fn($q) => $q->where('name', 'Đã duyệt'))
                    ->whereDate('created_at', $date)
                    ->sum(DB::raw('CAST(final_amount AS DECIMAL(15,2))')) / 1000000,
                'conversion' => $this->getDailyConversionRate($date),
                'average' => Quotation::whereNull('parent_id')
                    ->whereDate('created_at', $date)
                    ->avg(DB::raw('CAST(final_amount AS DECIMAL(15,2))')) / 1000000,
                default => rand(1, 10)
            };
        })->toArray();
    }

    protected function getDailyConversionRate(Carbon $date): float
    {
        $total = Quotation::whereNull('parent_id')
            ->whereDate('created_at', $date)
            ->count();

        $approved = Quotation::whereNull('parent_id')
            ->whereHas('status', fn($q) => $q->where('name', 'Đã duyệt'))
            ->whereDate('created_at', $date)
            ->count();

        return $total > 0 ? ($approved / $total) * 100 : 0;
    }

    protected function getFilters(): ?array
    {
        return [
            'timeFilter' => Select::make('timeFilter')
                ->label('Bộ lọc thời gian')
                ->options([
                    'today' => 'Hôm nay',
                    'week' => 'Tuần này',
                    'month' => 'Tháng này',
                    'quarter' => 'Quý này',
                    'year' => 'Năm này',
                    'custom' => 'Tùy chỉnh'
                ])
                ->default('month'),

            'startDate' => DatePicker::make('startDate')
                ->label('Từ ngày'),

            'endDate' => DatePicker::make('endDate')
                ->label('Đến ngày'),
        ];
    }
}
