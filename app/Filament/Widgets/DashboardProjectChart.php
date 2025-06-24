<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Modules\WindowProject\App\Enums\ProjectStatusEnum;
use Modules\WindowProject\App\Models\Project;

/**
 * Widget hiển thị biểu đồ thống kê số lượng dự án theo từng tháng.
 *
 * - Hiển thị tối đa 12 tháng gần nhất.
 * - Thống kê tổng số dự án và số lượng theo từng trạng thái (dùng enum).
 * - Dữ liệu lấy từ bảng `projects`.
 * - Biểu đồ dạng đường (line chart).
 * - Sử dụng getLabel(), getBorderColor(), getBackgroundColor() từ enum cho nhãn và màu sắc.
 * - Trục Y chỉ hiển thị số nguyên (không có số thập phân).
 */
class DashboardProjectChart extends ChartWidget{

    /**
     * Tiêu đề của widget.
     *
     * @var string|null
     */
    protected static ?string $heading = 'Biểu đồ thống kê dự án từng tháng';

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
    protected static ?int $sort = 7;

    /**
     * Lấy dữ liệu cho biểu đồ.
     * - Truy vấn tổng số dự án và số lượng theo từng trạng thái (dùng enum).
     * - Sử dụng getLabel(), getBorderColor(), getBackgroundColor() từ enum cho nhãn và màu sắc.
     *
     * @return array
     */
    protected function getData()
    : array{

        $statusCases = [];
        $bindings    = [];
        // Tạo các biểu thức SUM(CASE...) động cho từng trạng thái enum
        foreach (ProjectStatusEnum::cases() as $case){
            $statusCases[] = "SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as {$case->name}";
            $bindings[]    = $case->value;
        }

        $selectRaw = "DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as total, " . implode(', ', $statusCases);

        // Lấy dữ liệu dự án theo tháng
        $projects = Project::selectRaw($selectRaw, $bindings)
                           ->groupBy('month')
                           ->orderBy('month')
                           ->limit(12)
                           ->get();

        $labels   = [];
        $datasets = [
            [
                'label'           => 'Tổng số lượng dự án',
                'data'            => [],
                'borderColor'     => '#9C27B0',
                'backgroundColor' => 'rgba(156, 39, 176, 0.2)',
            ]
        ];

        // Tạo dataset cho từng trạng thái dự án dựa trên enum
        $statusDatasets = [];
        foreach (ProjectStatusEnum::cases() as $case){
            $statusDatasets[$case->name] = [
                'label'           => 'Dự án ' . ($case->getLabel() ?? ''),
                'data'            => [],
                'borderColor'     => $case->getBorderColor() ?? '#000',
                'backgroundColor' => $case->getBackgroundColor() ?? 'rgba(0, 0, 0, 0.2)',
            ];
        }

        // Gán dữ liệu cho từng dataset
        foreach ($projects as $project){
            $labels[]              = $project->month;
            $datasets[0]['data'][] = (int) $project->total;
            foreach (ProjectStatusEnum::cases() as $case){
                $statusDatasets[$case->name]['data'][] = (int) $project->{$case->name};
            }
        }

        // Gộp tất cả dataset lại
        $datasets = array_merge($datasets, array_values($statusDatasets));

        return [
            'datasets' => $datasets,
            'labels'   => $labels,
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
                        'precision' => 0,
                    ],
                ],
            ],
        ];
    }
}