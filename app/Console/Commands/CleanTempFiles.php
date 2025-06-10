<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class CleanTempFiles extends Command
{
    protected $signature = 'temp:clean';
    protected $description = 'Xóa các file tạm trong thư mục storage/app/public/temp';

    public function handle()
    {
        Log::info('Bắt đầu chạy lệnh temp:clean');
        $tempDir = storage_path('app/public/temp');
        $expirationTime = now()->subMinutes(10);

        Log::info("Kiểm tra thư mục: {$tempDir}");
        if (!is_dir($tempDir)) {
            Log::warning("Thư mục {$tempDir} không tồn tại");
            $this->warn("Thư mục {$tempDir} không tồn tại");
            return;
        }

        if (!is_writable($tempDir)) {
            Log::error("Thư mục {$tempDir} không có quyền ghi");
            $this->error("Thư mục {$tempDir} không có quyền ghi");
            return;
        }

        $files = File::files($tempDir);
        Log::info("Số file tìm thấy: " . count($files));

        if (empty($files)) {
            Log::info("Không tìm thấy file nào trong thư mục {$tempDir}");
            $this->info("Không tìm thấy file nào trong thư mục {$tempDir}");
            return;
        }

        foreach ($files as $file) {
            $fileMTime = $file->getMTime();
            $fileAge = now()->timestamp - $fileMTime;
            Log::info("Kiểm tra file: {$file->getFilename()}, thời gian sửa đổi: " . date('Y-m-d H:i:s', $fileMTime) . ", tuổi file: {$fileAge} giây");
            
            if ($fileMTime < $expirationTime->getTimestamp()) {
                try {
                    File::delete($file->getPathname());
                    Log::info("Đã xóa file: {$file->getFilename()}");
                    $this->info("Đã xóa file: {$file->getFilename()}");
                } catch (\Exception $e) {
                    Log::error("Lỗi khi xóa file {$file->getFilename()}: {$e->getMessage()}");
                    $this->error("Lỗi khi xóa file {$file->getFilename()}: {$e->getMessage()}");
                }
            } else {
                Log::info("File {$file->getFilename()} chưa đủ cũ để xóa (tuổi: {$fileAge} giây)");
            }
        }

        Log::info('Hoàn tất việc dọn dẹp file tạm.');
        $this->info('Hoàn tất việc dọn dẹp file tạm.');
    }
}