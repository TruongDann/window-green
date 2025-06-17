<?php

namespace Modules\Base\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Exception;
use Modules\Base\Exceptions\BaseException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Base\Services\BaseService;
use Filament\Notifications\Notification;

/**
 * BaseController - Lớp cơ sở cho các controller trong hệ thống
 *
 * Tính năng:
 * - Chuẩn hóa phản hồi JSON cho API
 * - Xử lý lỗi và ngoại lệ thống nhất
 * - Tích hợp với BaseService để xử lý logic nghiệp vụ
 * - Hỗ trợ gửi thông báo cho Filament hoặc giao diện web
 * - Cung cấp phương thức validation và phân trang
 */
abstract class BaseController extends Controller{

    /**
     * Dịch vụ liên kết với controller
     *
     * @var BaseService|null
     */
    protected $service;

    /**
     * Bật/tắt sử dụng ngoại lệ tùy chỉnh
     *
     * @var bool
     */
    protected $throwCustomExceptions = TRUE;

    /**
     * Constructor
     *
     * @param BaseService $service
     */
    public function __construct(BaseService $service = NULL){
        $this->service = $service;
    }

    /**
     * Trả về phản hồi JSON thành công
     *
     * @param mixed  $data
     * @param string $message
     * @param int    $status
     *
     * @return JsonResponse
     */
    protected function successResponse(
        $data = NULL,
        string $message = 'Thành công',
        int $status = 200)
    : JsonResponse{
        $response = [
            'success' => TRUE,
            'message' => $message,
        ];

        if ($data !== NULL){
            $response['data'] = $data;
        }

        return response()->json($response, $status);
    }

    /**
     * Trả về phản hồi JSON lỗi
     *
     * @param string $message
     * @param int    $status
     * @param array  $errors
     *
     * @return JsonResponse
     */
    protected function errorResponse(
        string $message = 'Có lỗi xảy ra',
        int $status = 400,
        array $errors = [])
    : JsonResponse{
        $response = [
            'success' => FALSE,
            'message' => $message,
        ];

        if (!empty($errors)){
            $response['errors'] = $errors;
        }

        return response()->json($response, $status);
    }

    /**
     * Trả về phản hồi phân trang
     *
     * @param LengthAwarePaginator $paginator
     * @param string               $message
     *
     * @return JsonResponse
     */
    protected function paginatedResponse(
        LengthAwarePaginator $paginator,
        string $message = 'Lấy danh sách thành công')
    : JsonResponse{
        return $this->successResponse([
            'items' => $paginator->items(),
            'meta'  => [
                'current_page' => $paginator->currentPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'last_page'    => $paginator->lastPage(),
            ],
        ], $message);
    }

    /**
     * Validate dữ liệu từ request
     *
     * @param Request $request
     * @param array   $rules
     * @param array   $messages
     *
     * @return array
     * @throws ValidationException
     */
    protected function validateRequest(Request $request, array $rules, array $messages = [])
    : array{
        try{
            $validator = Validator::make($request->all(), $rules, $messages);

            if ($validator->fails()){
                throw new ValidationException($validator);
            }

            return $validator->validated();
        }catch (ValidationException $e){
            Log::error("Validation failed: {$e->getMessage()}", [
                'input'   => $request->all(),
                'user_id' => auth()->id() ?? 'system',
            ]);
            throw $e;
        }
    }

    /**
     * Xử lý ngoại lệ và trả về phản hồi lỗi
     *
     * @param Exception $e
     *
     * @return JsonResponse
     */
    protected function handleException(Exception $e)
    : JsonResponse{
        $status  = $e instanceof BaseException ? $e->getCode() : 500;
        $message = $e->getMessage() ?: 'Có lỗi xảy ra';
        $errors  = $e instanceof ValidationException ? $e->errors() : [];

        Log::error("Exception in {$this->getControllerName()}: {$message}", [
            'exception' => get_class($e),
            'trace'     => $e->getTraceAsString(),
            'user_id'   => auth()->id() ?? 'system',
        ]);

        return $this->errorResponse($message, $status, $errors);
    }

    /**
     * Gửi thông báo Filament
     *
     * @param string $title
     * @param string $message
     * @param string $type ('success', 'error', 'warning', 'info')
     *
     * @return void
     */
    protected function sendNotification(string $title, string $message, string $type = 'success')
    : void{
        try{
            Notification::make()
                        ->title($title)
                        ->body($message)
                        ->{$type}()
                        ->send();
        }catch (Exception $e){
            Log::error("Failed to send notification: {$e->getMessage()}", [
                'title'   => $title,
                'message' => $message,
                'user_id' => auth()->id() ?? 'system',
            ]);
        }
    }

    /**
     * Lấy tên controller
     *
     * @return string
     */
    protected function getControllerName()
    : string{
        return class_basename(static::class);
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
    protected function throwException(string $message, int $code = 400, ?Exception $previous = NULL)
    : void{
        if ($this->throwCustomExceptions && class_exists(\Modules\Base\Exceptions\BaseException::class)){
            throw new \Modules\Base\Exceptions\BaseException($message, $code, $previous);
        }

        throw new Exception($message, $code, $previous);
    }

    public function getLogs(Request $request){
        try{
            $filters    = $request->only(['level', 'date_from', 'date_to', 'user_id', 'message']);
            $logService = new \Modules\Base\Services\LogService(
                app(\Modules\Base\Services\ExportService::class),
                app(\Modules\Base\Services\NotificationService::class)
            );
            $logs       = $logService->getLogs($filters, 'file', 100);

            return $this->successResponse($logs, 'Lấy log thành công.');
        }catch (Exception $e){
            return $this->handleException($e);
        }
    }
}