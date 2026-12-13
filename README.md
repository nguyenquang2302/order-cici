# CiCi Gaming — Chuẩn hóa dữ liệu

Nhánh riêng Laravel / Vue / Inertia. Chỉ còn menu nghiệp vụ Chuẩn hóa dữ liệu.
Giữ đăng nhập, đăng xuất, bảo mật tài khoản và phân quyền admin. Route /dashboard
được giữ tên kỹ thuật để tương thích Fortify/Wayfinder; không còn trang Dashboard cũ.

## Chạy

Dùng database riêng cho Admin, không trỏ vào database Production CiCi Billing.
Cài dependency bằng composer install và npm ci. Nếu .env mới, tạo APP_KEY và
chạy migration trên database riêng. Seeder admin hiện có dùng ADMIN_EMAIL và
ADMIN_PASSWORD trong .env. Sau khi chuyển nhánh:

    php artisan optimize:clear
    php artisan wayfinder:generate
    npm run build
    php artisan serve

Mở /dashboard. Không chạy migrate:fresh hoặc rollback trên database đang dùng.

## Phạm vi

Đã gỡ source đặt món, quản lý đơn, sản phẩm, danh mục, kho, báo cáo, MB và
Telegram. Không xóa bảng/dữ liệu thực. Dependency cũ vẫn nằm trong lockfile.

Trang mới chỉ mô phỏng tám tình huống mẫu với giờ 08:00–22:00 và thời lượng
đến micro giây; không có kết nối, nhập, xuất hoặc ghi đè lịch sử thực tế.

## Kiểm tra bảng member_sessions

Nếu ứng dụng Admin đã dùng MySQL cici_order chứa member_sessions, bấm Kiểm tra dữ liệu.
Có thể bỏ trống ngày để đọc toàn bộ phạm vi. Kết quả chỉ đọc, phân trang 50 phiên
ngoài khung; thống kê tổng phút, giây, tiền và phiên chưa chốt. Không sửa lịch sử thật.
Không chạy migration để thêm bảng member_sessions.
