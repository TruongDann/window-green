<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Modules\Quotation\App\Models\Quotation;
use Modules\WindowProject\App\Models\Project;

/**
 * Widget hiển thị biểu đồ thống kê số lượng báo giá và báo giá đã chấp nhận theo từng tháng.
 *
 * - Hiển thị tối đa 12 tháng gần nhất.
 * - Dữ liệu lấy từ bảng `quotations` và bảng `projects`.
 * - Biểu đồ dạng đường (line chart).
 * - Trục Y chỉ hiển thị số nguyên (không có số thập phân).
 */
class DashboardQuotationChart extends ChartWidget{

    /**
     * Tiêu đề của widget.
     *
     * @var string|null
     */
    protected static ?string $heading = 'Biểu đồ thống kê số lượng báo giá từng tháng';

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
     * - Gồm số lượng báo giá và số lượng báo giá đã chấp nhận theo từng tháng.
     *
     * @return array
     */
    protected function getData()
    : array{
        return [
            'datasets' => [
                [
                    'label' => 'Tổng số lượng báo giá',
                    'data'            => $this->getTotalQuotationCounts(),
                    'borderColor'     => '#4CAF50',
                    'backgroundColor' => 'rgba(76, 175, 80, 0.2)',
                ], [
                    'label'           => 'Số lượng báo giá đã chấp nhận',
                    'data'            => $this->getAcceptedQuotationCounts(),
                    'borderColor'     => '#2196F3',
                    'backgroundColor' => 'rgba(33, 150, 243, 0.2)',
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
                    ],
                ],
            ],
        ];
    }

    /**
     * Lấy số lượng báo giá theo từng tháng (tối đa 12 tháng gần nhất).
     *
     * @return array
     */
    protected function getTotalQuotationCounts()
    : array{
        return Quotation::selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count")
                        ->groupBy('month')
                        ->orderBy('month')
                        ->limit(12) // Lấy dữ liệu của 12 tháng gần nhất
                        ->pluck('count', 'month')
                        ->toArray();
    }

    /**
     * Lấy số lượng báo giá đã chấp nhận theo từng tháng (tối đa 12 tháng gần nhất).
     *
     * @return array
     */
    protected function getAcceptedQuotationCounts()
    : array{
        return Project::whereNotNull('accepted_quotation_id')
                      ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count")
                      ->groupBy('month')
                      ->orderBy('month')
                      ->limit(12) // Lấy dữ liệu của 12 tháng gần nhất
                      ->pluck('count', 'month')
                      ->toArray();

    }

    /**
     * Lấy danh sách các tháng có dữ liệu báo giá (tối đa 12 tháng gần nhất).
     *
     * @return array
     */
    protected function getMonthlyLabels()
    : array{
        return Quotation::selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month")
                        ->groupBy('month')
                        ->orderBy('month')
                        ->pluck('month')
                        ->toArray();
    }
}