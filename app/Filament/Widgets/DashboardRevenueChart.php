<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Modules\WindowProject\App\Models\Project;

/**
 * Widget hiển thị biểu đồ thống kê doanh thu từng tháng.
 *
 * - Hiển thị tối đa 12 tháng gần nhất.
 * - Dữ liệu lấy từ bảng `projects` và `quotations`.
 * - Chỉ tính doanh thu của các dự án đã hoàn thành (status = 'completed').
 * - Biểu đồ dạng đường (line chart).
 * - Trục Y chỉ hiển thị số nguyên (không có số thập phân).
 */
class DashboardRevenueChart extends ChartWidget{

    /**
     * Tiêu đề của widget.
     *
     * @var string|null
     */
    protected static ?string $heading = 'Biểu đồ thống kê doanh thu từng tháng';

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
    protected static ?int $sort = 5;

    /**
     * Lấy dữ liệu cho biểu đồ.
     * - Lấy doanh thu theo từng tháng cho 12 tháng gần nhất.
     * - Chỉ tính các dự án đã hoàn thành.
     *
     * @return array
     */
    protected function getData()
    : array{
        // Lấy doanh thu từng tháng cho 12 tháng gần nhất
        $monthlyRevenue = Project::query()
            // Lọc những công trình đã chốt báo giá
                                 ->whereNotNull('accepted_quotation_id')
                                 ->join('payments', 'projects.accepted_quotation_id', '=', 'payments.quotation_id')
                                 ->selectRaw("DATE_FORMAT(payments.payment_date, '%Y-%m') as month, SUM(payments.amount) as revenue")
                                 ->groupBy('month')
                                 ->orderBy('month', 'desc')
                                 ->limit(12)
                                 ->pluck('revenue', 'month')
                                 ->toArray();
        // dump($monthlyRevenue);

        // Đảo ngược thứ tự để hiển thị theo thời gian tăng dần
        $monthlyRevenue = array_reverse($monthlyRevenue, TRUE);

        // Chuyển tất cả giá trị doanh thu sang kiểu số nguyên
        $monthlyRevenue = array_map('intval', $monthlyRevenue);

        return [
            'datasets' => [
                [
                    'label'           => 'Doanh thu',
                    'data'            => array_values($monthlyRevenue),
                    'borderColor'     => '#4CAF50',
                    'backgroundColor' => 'rgba(76, 175, 80, 0.2)',
                ],
            ],
            'labels'   => array_keys($monthlyRevenue),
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