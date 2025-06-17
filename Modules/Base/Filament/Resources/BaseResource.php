<?php

namespace Modules\Base\Filament\Resources;

use Exception;
use Filament\Resources\Resource;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Select;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\RestoreAction;
use Filament\Tables\Actions\ForceDeleteAction;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Modules\Base\Enums\StatusEnum;
use Modules\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * BaseResource - Lớp cơ sở cho tất cả các tài nguyên Filament trong hệ thống
 *
 * Tính năng:
 * - Cung cấp schema form và cột bảng mặc định
 * - Hỗ trợ xóa mềm và khôi phục
 * - Cung cấp các hành động và bộ lọc chung
 * - Tích hợp với BaseModel và StatusEnum
 * - Hỗ trợ cấu hình động để thêm/bớt cột bảng
 * - Dễ dàng mở rộng cho các tài nguyên con
 */
abstract class BaseResource extends Resource{

    /**
     * Model liên kết với tài nguyên
     *
     * @var string
     */
    protected static ?string $model = BaseModel::class;

    /**
     * Nhãn điều hướng
     *
     * @var string|null
     */
    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    /**
     * Slug cho URL
     *
     * @var string|null
     */
    protected static ?string $slug = NULL;

    /**
     * Bật/tắt sử dụng ngoại lệ tùy chỉnh
     *
     * @var bool
     */
    protected static $throwCustomExceptions = TRUE;

    /**
     * Danh sách các cột có thể ẩn/hiện
     *
     * @var array
     */
    protected static $columnVisibility = [
        'is_active'            => TRUE,
        'status'               => TRUE,
        'created_at_formatted' => TRUE,
        'updated_at_formatted' => TRUE,
        'created_by'           => FALSE,
        'updated_by'           => FALSE,
    ];

    /**
     * Cấu hình form cho tạo/sửa bản ghi
     *
     * @param Form $form
     *
     * @return Form
     */
    public static function form(Form $form)
    : Form{
        return $form->schema([
            Section::make('Thông tin chung')
                   ->schema(static::getFormSchema())
                   ->collapsible(),
        ]);
    }

    /**
     * Cấu hình bảng danh sách
     *
     * @param Table $table
     *
     * @return Table
     */
    public static function table(Table $table)
    : Table{
        return $table
            ->columns(static::getMergedTableColumns())
            ->filters(static::getTableFilters())
            ->actions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                    RestoreAction::make(),
                    ForceDeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ]);
    }

    /**
     * Lấy schema form mặc định
     *
     * @return array
     */
    protected static function getFormSchema()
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
     * Lấy các cột bảng mặc định
     *
     * @return array
     */
    protected static function getTableColumns()
    : array{
        $columns = [];

        if (static::isColumnVisible('is_active')){
            $columns[] = ToggleColumn::make('is_active')
                                     ->label('Trạng thái')
                                     ->sortable()
                                     ->toggleable();
        }

        if (static::isColumnVisible('status')){
            $columns[] = TextColumn::make('status')
                                   ->label('Trạng thái hệ thống')
                                   ->formatStateUsing(fn($state) => StatusEnum::from($state)
                                                                              ->getLabel())
                                   ->color(fn($state) => StatusEnum::from($state)->getColor())
                                   ->sortable()
                                   ->toggleable();
        }

        return $columns;
    }

    /**
     * Lấy các cột bảng chung (created_at, updated_at, audit trail)
     *
     * @return array
     */
    protected static function getCommonTableColumns()
    : array{
        $columns = [];

        if (static::isColumnVisible('created_at_formatted')){
            $columns[] = TextColumn::make('created_at_formatted')
                                   ->label('Ngày tạo')
                                   ->sortable(['created_at'])
                                   ->toggleable();
        }

        if (static::isColumnVisible('updated_at_formatted')){
            $columns[] = TextColumn::make('updated_at_formatted')
                                   ->label('Ngày cập nhật')
                                   ->sortable(['updated_at'])
                                   ->toggleable();
        }

        if (static::isColumnVisible('created_by')){
            $columns[] = TextColumn::make('created_by')
                                   ->label('Người tạo')
                                   ->formatStateUsing(fn(
                                       $record) => $record->creator?->name ?? 'Hệ thống')
                                   ->toggleable(isToggledHiddenByDefault: TRUE);
        }

        if (static::isColumnVisible('updated_by')){
            $columns[] = TextColumn::make('updated_by')
                                   ->label('Người cập nhật')
                                   ->formatStateUsing(fn(
                                       $record) => $record->updater?->name ?? 'Hệ thống')
                                   ->toggleable(isToggledHiddenByDefault: TRUE);
        }

        return $columns;
    }

    /**
     * Lấy tất cả cột bảng sau khi gộp
     *
     * @return array
     */
    protected static function getMergedTableColumns()
    : array{
        return array_merge(static::getTableColumns(), static::getCommonTableColumns());
    }

    /**
     * Lấy các bộ lọc bảng mặc định
     *
     * @return array
     */
    protected static function getTableFilters()
    : array{
        $filters = [];

        if (static::isColumnVisible('is_active')){
            $filters[] = TernaryFilter::make('is_active')
                                      ->label('Trạng thái')
                                      ->trueLabel('Hoạt động')
                                      ->falseLabel('Không hoạt động');
        }

        if (static::isColumnVisible('status')){
            $filters[] = SelectFilter::make('status')
                                     ->label('Trạng thái hệ thống')
                                     ->options(collect(StatusEnum::cases())->mapWithKeys(function (
                                         $case){
                                         return [$case->value => $case->getLabel()];
                                     })->toArray());
        }

        if (static::isColumnVisible('created_by')){
            $filters[] = SelectFilter::make('created_by')
                                     ->label('Người tạo')
                                     ->relationship('creator', 'name')
                                     ->preload();
        }

        return $filters;
    }

    /**
     * Kiểm tra cột có được hiển thị hay không
     *
     * @param string $column
     *
     * @return bool
     */
    protected static function isColumnVisible(string $column)
    : bool{
        return static::$columnVisibility[$column] ?? FALSE;
    }

    /**
     * Bật cột hiển thị
     *
     * @param string|array $columns
     *
     * @return void
     */
    protected static function enableColumns($columns)
    : void{
        $columns = is_array($columns) ? $columns : [$columns];
        foreach ($columns as $column){
            static::$columnVisibility[$column] = TRUE;
        }
    }

    /**
     * Tắt cột hiển thị
     *
     * @param string|array $columns
     *
     * @return void
     */
    protected static function disableColumns($columns)
    : void{
        $columns = is_array($columns) ? $columns : [$columns];
        foreach ($columns as $column){
            static::$columnVisibility[$column] = FALSE;
        }
    }

    /**
     * Cấu hình query cho bảng
     *
     * @param Builder $query
     *
     * @return Builder
     */
    public static function getEloquentQuery()
    : Builder{
        return parent::getEloquentQuery()
                     ->with(['creator', 'updater'])
                     ->withoutGlobalScopes([
                         SoftDeletingScope::class,
                     ]);
    }

    /**
     * Lấy các quan hệ để preload
     *
     * @return array
     */
    public static function getRelations()
    : array{
        return [];
    }

    /**
     * Lấy các trang tùy chỉnh
     *
     * @return array
     */
    public static function getPages()
    : array{
        return [
            'index'  => static::getPage('List'),
            'create' => static::getPage('Create'),
            'edit'   => static::getPage('Edit'),
            'view'   => static::getPage('View'),
        ];
    }

    /**
     * Lấy class của trang
     *
     * @param string $type
     *
     * @return string
     */
    protected static function getPage(string $type)
    : string{
        $namespace = static::getPageNamespace();

        return "{$namespace}\\Base{$type}Record";
    }

    /**
     * Lấy namespace của các trang
     *
     * @return string
     */
    protected static function getPageNamespace()
    : string{
        return 'Modules\\Base\\Filament\\Pages';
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
            throw new \Modules\Base\Exceptions\BaseException($message, $code, $previous);
        }

        throw new Exception($message, $code, $previous);
    }
}