<?php

namespace Modules\Base\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Base\Services\LogService;
use Modules\Base\Services\PermissionService;
use Modules\Base\Exceptions\BaseException;
use Symfony\Component\HttpFoundation\Response;

/**
 * BaseMiddleware - Lớp middleware cơ sở cho các module
 *
 * Tính năng:
 * - Ghi log request và response với LogService
 * - Kiểm tra quyền với PermissionService
 * - Chuẩn hóa xử lý lỗi
 */
class BaseMiddleware{

    /**
     * Dịch vụ log
     *
     * @var LogService
     */
    protected $logService;

    /**
     * Dịch vụ quyền
     *
     * @var PermissionService
     */
    protected $permissionService;

    /**
     * Constructor
     *
     * @param LogService        $logService
     * @param PermissionService $permissionService
     */
    public function __construct(LogService $logService, PermissionService $permissionService){
        $this->logService        = $logService;
        $this->permissionService = $permissionService;
    }

    /**
     * Xử lý yêu cầu HTTP
     *
     * @param Request     $request
     * @param Closure     $next
     * @param string|null $permission Quyền cần kiểm tra
     *
     * @return Response
     * @throws BaseException
     */
    public function handle(Request $request, Closure $next, ?string $permission = NULL)
    : Response{
        try{
            // Ghi log request
            $this->logRequest($request);

            // Kiểm tra quyền
            if ($permission && !$this->permissionService->hasPermission($permission)){
                throw new BaseException('Không có quyền truy cập.', 403);
            }

            // Xử lý yêu cầu
            $response = $next($request);

            // Ghi log response
            $this->logResponse($request, $response);

            return $response;
        }catch (Exception $e){
            $this->logError($request, $e);
            throw new BaseException($e->getMessage(), $e->getCode() ?: 500, [], [], $e);
        }
    }

    /**
     * Ghi log request
     *
     * @param Request $request
     *
     * @return void
     */
    protected function logRequest(Request $request)
    : void{
        $this->logService->logInfo('Incoming request', [
            'method'  => $request->method(),
            'url'     => $request->fullUrl(),
            'ip'      => $request->ip(),
            'user_id' => auth()->id() ?? 'guest',
            'payload' => $this->sanitizePayload($request->all()),
        ]);
    }

    /**
     * Ghi log response
     *
     * @param Request  $request
     * @param Response $response
     *
     * @return void
     */
    protected function logResponse(Request $request, Response $response)
    : void{
        $this->logService->logInfo('Outgoing response', [
            'method'  => $request->method(),
            'url'     => $request->fullUrl(),
            'status'  => $response->getStatusCode(),
            'user_id' => auth()->id() ?? 'guest',
        ]);
    }

    /**
     * Ghi log lỗi
     *
     * @param Request   $request
     * @param Exception $exception
     *
     * @return void
     */
    protected function logError(Request $request, Exception $exception)
    : void{
        $this->logService->logCritical("Middleware error: {$exception->getMessage()}", [
            'method'  => $request->method(),
            'url'     => $request->fullUrl(),
            'user_id' => auth()->id() ?? 'guest',
            'trace'   => $exception->getTraceAsString(),
        ]);
    }

    /**
     * Loại bỏ thông tin nhạy cảm khỏi payload
     *
     * @param array $payload
     *
     * @return array
     */
    protected function sanitizePayload(array $payload)
    : array{
        $sensitiveFields = ['password', 'token', 'api_key'];
        $sanitized       = $payload;

        foreach ($sensitiveFields as $field){
            if (isset($sanitized[$field])){
                $sanitized[$field] = '****';
            }
        }

        return $sanitized;
    }
}