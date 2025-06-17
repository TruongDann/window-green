<?php

namespace Modules\Base\Filament\Forms;

use Filament\Forms\Components\Section;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Select;
use Modules\Base\Enums\StatusEnum;
use Illuminate\Support\Facades\Log;
use Exception;
use Modules\Base\Exceptions\BaseException;

/**
 * BaseForm - Lớp tiện ích cung cấp schema form chung cho Filament
 *
 * Tính năng:
 * - Cung cấp schema form mặc định với các trường chung (is_active, status)
 * - Cho phép tài nguyên con mở rộng hoặc tùy chỉnh schema
 * - Tích hợp với StatusEnum để hiển thị trạng thái
 * - Hỗ trợ cấu hình động cho các trường tùy chỉnh
 * - Tích hợp với Filament để đảm bảo form nhất quán
 */
class BaseForm{

    /**
     * Bật/tắt sử dụng ngoại lệ tùy chỉnh
     *
     * @var bool
     */
    protected static $throwCustomExceptions = TRUE;

    /**
     * Lấy schema form mặc định
     *
     * @param array $additionalSchema
     * @param bool  $collapsible
     *
     * @return array
     */
    public static function getSchema(array $additionalSchema = [], bool $collapsible = TRUE)
    : array{
        try{
            $schema = [
                Section::make('Thông tin chung')
                       ->schema(array_merge(static::getDefaultFields(), $additionalSchema))
                       ->collapsible($collapsible),
            ];

            return $schema;
        }catch (Exception $e){
            Log::error("Failed to generate form schema: {$e->getMessage()}", [
                'user_id' => auth()->id() ?? 'system',
            ]);
            static::throwException('Không thể tạo schema form.', 500, $e);
        }
    }

    /**
     * Lấy các trường mặc định cho form
     *
     * @return array
     */
    protected static function getDefaultFields()
    : array{
        return [
            Toggle::make('is_active')
                  ->label('Trạng thái')
                  ->default(TRUE)
                  ->inline(FALSE),
            Select::make('status')
                  ->label('Trạng thái hệ thống')
                  ->options(collect(StatusEnum::cases())->mapWithKeys(function ($case){
                      return [$case->value => $case->getLabel()];
                  })->toArray())
                  ->default(StatusEnum::ACTIVE->value)
                  ->required(),
        ];
    }

    /**
     * Tùy chỉnh schema với các trường cụ thể
     *
     * @param array $fields
     * @param bool  $collapsible
     *
     * @return array
     * @throws \Exception
     */
    public static function customizeSchema(array $fields, bool $collapsible = TRUE)
    : array{
        try{
            return [
                Section::make('Thông tin chung')
                       ->schema($fields)
                       ->collapsible($collapsible),
            ];
        }catch (Exception $e){
            Log::error("Failed to customize form schema: {$e->getMessage()}", [
                'user_id' => auth()->id() ?? 'system',
            ]);
            static::throwException('Không thể tùy chỉnh schema form.', 500, $e);
        }
    }

    /**
     * Ném ngoại lệ tùy chỉnh hoặc mặc định
     *
     * @param string         $message
     * @param int            $code
     * @param Exception|null $previous
     *
     * @return void
     * @throws Exception
     */
    protected static function throwException(
        string $message,
        int $code = 400,
        ?Exception $previous = NULL)
    : void{
        if (static::$throwCustomExceptions && class_exists(\Modules\Base\Exceptions\BaseException::class)){
            throw new \Modules\Base\Exceptions\BaseException($message, $code, [], [], $previous);
        }

        throw new Exception($message, $code, $previous);
    }
}