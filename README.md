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

## Kiểm thử UPDATE không thay đổi lịch sử

Nút Kiểm thử UPDATE & rollback dùng bảng InnoDB member_sessions sẵn có,
chỉ trong APP_ENV=local hoặc testing. Không thêm bảng. Kiểm tra tối đa
10.000 phiên/lần và thử UPDATE giữ nguyên các giá trị trên một phiên đã chốt,
đối chiếu thời lượng, số phút, số tiền, sau đó rollback. Thuật toán dịch
khung giờ vẫn chạy trên dữ liệu giả lập riêng ở phần bên dưới. Không có chế
độ ghi đè lịch sử hoạt động hoặc COMMIT kết quả dịch giờ.

## Thực chạy QA (COMMIT)
Nút tạo bốn phiên QA mới trong chính bảng member_sessions (không thêm bảng),
kiểm tra UPDATE các mốc mẫu cố định và COMMIT nếu thời lượng và số tiền không đổi.
Mỗi lần chạy có mã ClientInstanceId riêng, EndReason=qa_fixture, ngày mẫu 01/01/2000,
không ghi nhận doanh thu. Các phiên hiện có không bị cập nhật. Chỉ dùng bản sao
kiểm thử cici_order, không dùng cho báo cáo hoặc hồ sơ thực tế. Các phiên QA được
loại khỏi thống kê kiểm tra của trang này. Có thể tìm từng đợt trong HeidiSQL bằng
câu SELECT hiển thị sau khi chạy.

## Eloquent Model
Các controller đọc phiên qua App\\Models\\MemberSession. Model ánh xạ bảng sẵn có,
khóa chính Id kiểu GUID, không tự tăng và không dùng created_at/updated_at.
Timestamp giữ chuỗi DATETIME(6). Fixture QA sử dụng save() và dirty tracking.
Kiểm thử rollback giữ UPDATE đồng nhất giá trị bằng Query Builder vì save() trên
model không thay đổi sẽ không phát SQL UPDATE. Model chỉ lưu các thay đổi QA
trong môi trường kiểm thử cici_order. Không thêm migration.
