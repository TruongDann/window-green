<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Label
    |--------------------------------------------------------------------------
    */

    'label' => [
        'avatars'   => 'Ảnh đại diện',
        'username'  => 'Tài khoản',
        'full_name' => 'Họ và tên',
        'phone'     => 'Số điện thoại',
        'email'     => 'Email',
    ],
    'enums' => [
        'user_status' => [
            'label' => [
                'active'   => 'Đang hoạt động',
                'inactive' => 'Ngừng hoạt động',
            ],
        ],
        'user_role'   => [
            'label' => [
                'super_admin' => 'Quản trị viên cấp cao',
                'admin'       => 'Quản trị viên',
                'staff'       => 'Nhân viên',
                'panel_user'  => 'Người dùng bảng điều khiển',
            ],
        ],
    ],
];
