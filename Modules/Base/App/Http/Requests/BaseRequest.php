<?php

namespace Modules\Base\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Base\Services\ValidationService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\ValidationException;
use Modules\Base\Exceptions\BaseException;

/**
 * BaseRequest - Lớp form request cơ sở cho các module
 *
 * Tính năng:
 * - Tích hợp ValidationService để validate dữ liệu
 * - Chuẩn hóa xử lý lỗi validation
 * - Hỗ trợ preset rules cho các entity phổ biến
 * - Kiểm tra quyền với PermissionService
 */
class BaseRequest extends FormRequest{

    /**
     * Dịch vụ xác thực
     *
     * @var ValidationService
     */
    protected $validationService;

    /**
     * Preset validation (student, academic_year, score)
     *
     * @var string|null
     */
    protected $preset = NULL;

    /**
     * Constructor
     */
    public function __construct(){
        $this->validationService = app(ValidationService::class);
        parent::__construct();
    }

    /**
     * Xác định người dùng có quyền không
     *
     * @return bool
     */
    public function authorize()
    : bool{
        return TRUE; // Ghi đè trong lớp con để kiểm tra quyền với PermissionService
    }

    /**
     * Lấy quy tắc validation
     *
     * @return array
     */
    public function rules()
    : array{
        if ($this->preset){
            return $this->validationService->getPresetRules($this->preset);
        }

        return []; // Ghi đè trong lớp con nếu không dùng preset
    }

    /**
     * Lấy message lỗi tùy chỉnh
     *
     * @return array
     */
    public function messages()
    : array{
        if ($this->preset){
            return $this->validationService->getPresetMessages($this->preset);
        }

        return [];
    }

    /**
     * Lấy tên thuộc tính tùy chỉnh
     *
     * @return array
     */
    public function attributes()
    : array{
        if ($this->preset){
            return $this->validationService->getPresetAttributes($this->preset);
        }

        return [];
    }

    /**
     * Xử lý lỗi validation
     *
     * @param Validator $validator
     *
     * @return void
     * @throws ValidationException
     */
    protected function failedValidation(Validator $validator){
        throw new ValidationException($validator);
    }

    /**
     * Validate dữ liệu với preset
     *
     * @param string $preset
     *
     * @return array
     * @throws ValidationException|BaseException
     */
    public function validateWithPreset(string $preset)
    : array{
        return $this->validationService->validateWithPreset($this->all(), $preset);
    }
}