<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Str;
use Modules\WindowProject\App\Enums\ProjectStatusEnum;
use Modules\WindowProject\App\Models\Project;

/**
 * Widget hiển thị biểu đồ thống kê doanh số từng tháng.
 *
 * - Hiển thị tối đa 12 tháng gần nhất.
 * - Dữ liệu lấy từ bảng `projects` và `quotations`.
 * - Chỉ tính doanh số của các dự án đã hoàn thành (status = 'completed').
 * - Biểu đồ dạng đường (line chart).
 * - Trục Y chỉ hiển thị số nguyên (không có số thập phân).
 */
class DashboardSalesChart extends ChartWidget{

    /**
     * Tiêu đề của widget.
     *
     * @var string|null
     */
    protected static ?string $heading = 'Biểu đồ thống kê doanh số từng tháng';

    /**
     * Độ rộng của widget trên dashboard.
     *
     * @var int|string|array
     */
    protected int|string|array $columnSpan = 'full';

    /**
     * Chiều cao tối đa của biểu đồ.
     *
     * @var string|null
     */
    protected static ?string $maxHeight = '300px';

    /**
     * Thứ tự hiển thị widget trên dashboard.
     *
     * @var int|null
     */
    protected static ?int $sort = 4;

    /**
     * Lấy dữ liệu cho biểu đồ.
     * - Lấy doanh số theo từng tháng cho 12 tháng gần nhất.
     * - Chỉ tính các dự án đã hoàn thành.
     *
     * @return array
     */
    protected function getData()
    : array{
        // Lấy doanh số từng tháng cho 12 tháng gần nhất

        $monthlySales = Project::query()
            // Lọc những công trình đã chốt báo giá
                               ->whereNotNull('accepted_quotation_id')
                               ->join('quotations', 'projects.accepted_quotation_id', '=', 'quotations.id')
                               ->selectRaw("DATE_FORMAT(quotations.created_at, '%Y-%m') as month, (quotations.final_amount) as sales")
                               ->orderBy('month', 'desc')
                               ->get()
                               ->groupBy('month')
                               ->map(function ($items, $month){
                                   $sum = 0;

                                   foreach ($items as $item){
                                       $sales = $item->sales;

                                       // Nếu là JSON (chứa {), decode rồi cộng từng phần tử
                                       if (Str::startsWith($sales, '{')){
                                           $json = json_decode($sales, TRUE);
                                           $sum  += array_sum($json ?? []);
                                       }
                                       else{
                                           $sum += (float) $sales;
                                       }
                                   }

                                   return [
                                       'month' => $month,
                                       'sales' => $sum,
                                   ];
                               })
                               ->values()
                               ->pluck('sales', 'month')
                               ->take(12)
                               ->toArray();

        // Đảo ngược thứ tự để hiển thị theo thời gian tăng dần
        $monthlySales = array_reverse($monthlySales, TRUE);

        // Chuyển tất cả giá trị doanh số sang kiểu số nguyên
        $monthlySales = array_map('intval', $monthlySales);

        return [
            'datasets' => [
                [
                    'label' => 'Doanh số',
                    'data'  => array_values($monthlySales),
                    'borderColor'     => '#4CAF50',
                    'backgroundColor' => 'rgba(76, 175, 80, 0.2)',
                ],
            ],
            'labels'   => array_keys($monthlySales),
        ];
    }

    /**
     * Xác định loại biểu đồ (line chart).
     *
     * @return string
     */
    protected function getType()
    : string{
        return 'line';
    }

    /**
     * Cấu hình tuỳ chọn cho biểu đồ.
     * - Trục Y chỉ hiển thị số nguyên, không có số thập phân.
     *
     * @return array
     */
    protected function getOptions()
    : array{
        return [
            'scales' => [
                'y' => [
                    'ticks' => [
                        'precision' => 0, // Không hiển thị số thập phân
                        // 'stepSize' => 1,
                    ],
                ],
            ],
        ];
    }
}