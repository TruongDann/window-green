# Base CMS Laravel

<p align="center">
<img width="50px" src="https://avatars.githubusercontent.com/u/192433871?s=200&v=4" alt="Golden Bee Logo">
<br>
<img src="https://img.shields.io/badge/version-1.0.0-blue.svg">
<img src="https://img.shields.io/badge/license-proprietary-red.svg">
<img src="https://img.shields.io/badge/php-%3E%3D8.2-8892BF.svg">
</p>

## Giới thiệu

Base CMS là một hệ thống quản lý nội dung (CMS) mạnh mẽ được xây dựng trên Laravel Framework và FilamentPHP. Hệ thống
được phát triển bởi Golden Bee IT Solutions Co., Ltd với đầy đủ các module cần thiết cho việc quản lý nội dung website.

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

### 1. Khởi tạo dự án từ repository, kèm theo submodule (để lấy các module đã được phát triển sẵn): nếu chạy lệnh này thì bỏ qua bước 3

```bash
git clone --recurse-submodules https://github.com/goldenbeeltd-vn/window-green.git
cd window-green
```

### 2. Cài đặt dependencies

```bash
composer install
```

### 3. Cài đặt module bằng git submodule (Nếu muốn sửa lại module và push thì xem "Lưu ý dùng submodule")

```bash
git submodule init
git submodule update
```

### 4. Cấu hình môi trường

```bash
cp .env.example .env
```

### 5. Cấu hình database

Mở file `.env` và cấu hình các thông tin kết nối database

### 4. Vào model User comment lại các use của Role:

```bash
// use HasRoles, HasPanelShield;
```

### 5. Chạy lệnh để tạo bảng trong database:

```bash
php artisan migrate
```

### 6. Mở các use trong model User:

```bash
use HasRoles, HasPanelShield;
```

### 7. Chạy lệnh seeder để tạo dữ liệu mẫu:

```bash
php artisan db:seed
```

### 8. Chạy lệnh generate key và storage:

```bash
php artisan key:generate
php artisan storage:link

```

### 9. Chạy lệnh npm:

```bash
npm install
npm run dev
```

### 10. Chạy project:

```bash
php artisan serve
```

### 11. Truy cập vào /admin và login tài khoản mặc định:

Email: support@goldenbeeltd.vn

Mật khẩu: supportgoldenbeeltd

## Lưu ý dùng submodule

- Khi clone về, nếu không có submodule thì chạy lệnh để tải các module đã được phát triển sẵn.

```bash
git submodule init
git submodule update
```

- Mặc định, khi clone về thì submodule sẽ được clone về nhánh chính. Nếu muốn lấy code không phải từ nhánh chính thì cập
  nhật `branch = <branch-name>` trong file .gitmodules. Ví dụ:

```
[submodule "Modules/User"]
    path = Modules/User
	url = https://github.com/goldenbeeltd-vn/user-module.git
	branch = chithl
```

- Cần phải chạy lệnh `git submodule update --remote` để cập nhật lại submodule trong dự án.
- Nếu muốn thêm module mới vào submodule thì cần phải chạy lệnh `git submodule add <repository-url> <submodule-name>` để
  thêm module mới vào submodule. Sau đó, chạy lệnh `git submodule update --remote` để cập nhật lại submodule trong dự
  án.