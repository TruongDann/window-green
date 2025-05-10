# Base CMS Laravel

<p align="center">
<img width="50px" src="https://avatars.githubusercontent.com/u/192433871?s=200&v=4" alt="Golden Bee Logo">
<br>
<img src="https://img.shields.io/badge/version-1.0.0-blue.svg">
<img src="https://img.shields.io/badge/license-proprietary-red.svg">
<img src="https://img.shields.io/badge/php-%3E%3D8.2-8892BF.svg">
</p>

## Giới thiệu

Base CMS là một hệ thống quản lý nội dung (CMS) mạnh mẽ được xây dựng trên Laravel Framework và FilamentPHP. Hệ thống được phát triển bởi Golden Bee IT Solutions Co., Ltd với đầy đủ các module cần thiết cho việc quản lý nội dung website.

## Yêu cầu hệ thống

- PHP >= 8.2
- Laravel Framework 10.x
- MySQL 5.7+ hoặc MariaDB 10.3+
- BCMath PHP Extension
- Ctype PHP Extension
- JSON PHP Extension
- Mbstring PHP Extension
- OpenSSL PHP Extension
- PDO PHP Extension
- Tokenizer PHP Extension
- XML PHP Extension

## Cài đặt

### 1. Khởi tạo dự án từ repository

```bash
git clone https://github.com/goldenbeeltd-vn/window-green.git
cd window-green
```

### 2. Cấu hình môi trường
```bash
cp .env.example .env
```

### 3. Cài đặt dependencies
```bash
composer install
```

### Bước 4: Vào model User comment lại các use của Role:
```bash
// use HasRoles, HasPanelShield;
```

### Bước 5: chạy lệnh để tạo bảng trong database:
```bash
php artisan migrate
```

### Bước 6: mở các use trong model User:
```bash
use HasRoles, HasPanelShield;
```

### Bước 7: chạy lệnh seeder để tạo dữ liệu mẫu:
```bash
php artisan db:seed
```

### Bước 8: chạy lệnh generate key và storage:

```bash
php artisan key:generate
php artisan storage:link

```

### Bước 9: chạy lệnh npm:

```bash
npm install
npm run dev
```

### Bước 10: chạy project:

```bash
php artisan serve
```

### Bước 11: Truy cập vào /admin và login tài khoản mặc định:

Email: support@goldenbeeltd.vn

Mật khẩu: supportgoldenbeeltd


