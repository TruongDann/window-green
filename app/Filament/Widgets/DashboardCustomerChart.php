<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Modules\WindowCustomer\App\Models\Customer;

/**
 * Widget hiển thị biểu đồ thống kê số lượng khách hàng mới theo từng tháng.
 *
 * - Hiển thị tối đa 12 tháng gần nhất.
 * - Dữ liệu được lấy từ bảng `customers`.
 * - Biểu đồ dạng đường (line chart).
 * - Trục Y chỉ hiển thị số nguyên (không có số thập phân).
 */
class DashboardCustomerChart extends ChartWidget{

    /**
     * Tiêu đề của widget.
     *
     * @var string|null
     */
    protected static ?string $heading = 'Biểu đồ thống kê khách hàng từng tháng';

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
    protected static ?int $sort = 6;

    /**
     * Lấy dữ liệu cho biểu đồ.
     *
     * @return array
     */
    protected function getData()
    : array{

        return [
            'datasets' => [
                [
                    'label'           => 'Khách hàng mới',
                    'data'            => $this->getTotalCustomerCounts(),
                    'borderColor'     => '#4CAF50',
                    'backgroundColor' => 'rgba(76, 175, 80, 0.2)',
                ],
            ],
            'labels'   => $this->getMonthlyLabels(),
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

    /**
     * Lấy số lượng khách hàng mới theo từng tháng (tối đa 12 tháng gần nhất).
     *
     * @return array
     */
    protected function getTotalCustomerCounts()
    : array{
        return Customer::selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count")
                       ->groupBy('month')
                       ->orderBy('month')
                       ->limit(12) // Lấy dữ liệu của 12 tháng gần nhất
                       ->pluck('count', 'month')
                       ->toArray();
    }

    /**
     * Lấy danh sách các tháng (tối đa 12 tháng gần nhất) để làm nhãn cho biểu đồ.
     *
     * @return array
     */
    protected function getMonthlyLabels()
    : array{
        return Customer::selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month")
                       ->groupBy('month')
                       ->orderBy('month')
                       ->limit(12) // Lấy dữ liệu của 12 tháng gần nhất
                       ->pluck('month')
                       ->toArray();
    }
}