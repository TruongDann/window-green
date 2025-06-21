<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Modules\Quotation\App\Models\Quotation;
use Modules\WindowCustomer\App\Models\Customer;
use Modules\WindowProject\App\Enums\ProjectStatusEnum;
use Modules\WindowProject\App\Models\Project;

class DashboardStatsWidget extends BaseWidget{

    protected function getStats()
    : array{
        // Lấy tổng số khách hàng, công trình, báo giá và doanh thu từ các báo giá đã được chấp nhận
        return [
            Stat::make('count-customer', Customer::count())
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
                            ->toArray()),
            Stat::make('count-project', Project::count())
                ->label('Tổng số công trình')
                ->description('Tổng số công trình hiện có trong hệ thống')
                ->color('success')
                ->icon('heroicon-o-briefcase')
                ->chart(
                    Project::query()
                           ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                           ->groupBy('date')
                           ->orderBy('date', 'asc')
                           ->limit(30)
                           ->get()
                           ->mapWithKeys(fn($item) => [$item->date => $item->count])
                           ->toArray()
                ),
            Stat::make('count-quotation', Quotation::count())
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
                ),

            Stat::make('total-revenue', number_format(Project::whereNotNull('accepted_quotation_id')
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
                           ->toArray())
            // ->selectRaw('DATE(created_at) as date, SUM(final_amount) as total_revenue')
            //    ->selectRaw('DATE(quotation.created_at) as date, SUM(quotation.final_amount) as total_revenue')
            //    ->leftJoin('quotations as quotation', 'projects.accepted_quotation_id', '=', 'quotation.id')

            // ->mapWithKeys(fn($item) => [$item->date => $item->total_revenue])

            // ),

        ];
    }
}
