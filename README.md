# Website bán cây cảnh & dụng cụ làm vườn (Plant & Garden Shop)

Đồ án môn Thiết kế ứng dụng Web – PHP thuần (PDO), MySQL, HTML/CSS, JavaScript (jQuery), chạy trên XAMPP.

## 1. Cài đặt (XAMPP)

1. Cài XAMPP, mở **XAMPP Control Panel**, bấm **Start** cho **Apache** và **MySQL**.
2. Giải nén dự án và đặt thư mục vào `C:\xampp\htdocs\` với tên **`plant-shop`**  
   (đường dẫn cuối cùng: `C:\xampp\htdocs\plant-shop\index.php`).
3. Mở trình duyệt vào `http://localhost/phpmyadmin` → tab **Import** → chọn file `sql/plant_shop.sql` → **Go**.  
   File tự tạo database `plant_shop` cùng dữ liệu mẫu.
4. Nếu MySQL của bạn có đặt mật khẩu cho `root`, sửa lại trong `config/db.php` (mặc định XAMPP: user `root`, mật khẩu rỗng).
5. Truy cập: **http://localhost/plant-shop/**

> Đặt tên thư mục khác `plant-shop` vẫn chạy được (đường dẫn gốc `BASE_URL` được tự tính), nhưng ảnh chụp báo cáo nên dùng cùng một tên cho cả nhóm.

## 2. Tài khoản mẫu

| Vai trò | Tên đăng nhập | Mật khẩu |
| :--- | :--- | :--- |
| Quản trị viên | `admin` | `admin123` |
| Khách hàng | `khach01` … `khach04` | `123456` |

Admin đăng nhập xong sẽ vào thẳng `http://localhost/plant-shop/admin/`.

## 3. Thêm sản phẩm của riêng nhóm

- Dùng trang **Quản trị → Sản phẩm → Thêm sản phẩm** (có upload ảnh JPG/PNG/WEBP ≤ 2 MB).
- 20 sản phẩm mẫu trong SQL chưa có ảnh nên sẽ hiện ảnh mặc định (`assets/images/placeholder.svg`).
  - Cách 1: vào Admin → Sản phẩm → **Sửa** từng sản phẩm mẫu và tải ảnh lên.
  - Cách 2: chép ảnh vào `assets/uploads/products/` đúng tên như cột `image` trong SQL (ví dụ `kim-tien.jpg`).
- Sản phẩm mẫu đã nằm trong đơn hàng mẫu nên **không xóa được** (đúng quy tắc nghiệp vụ). Muốn dọn sạch dữ liệu mẫu: xóa các dòng `INSERT` của `products`, `orders`, `order_details` trong `sql/plant_shop.sql` rồi import lại.

## 4. Cấu trúc thư mục

```
plant-shop/
├── index.php                 Trang chủ
├── config/db.php             Kết nối PDO, session, BASE_URL
├── includes/
│   ├── bootstrap.php         Nạp DB + helpers + auth + cart (mọi trang chỉ cần include file này)
│   ├── helpers.php           e(), format_price(), flash, CSRF, phân trang, trạng thái đơn...
│   ├── auth.php              current_user(), require_login(), require_admin()
│   ├── cart.php              Giỏ hàng trong session
│   ├── product_card.php      Thẻ sản phẩm dùng chung
│   ├── header.php / footer.php           Khung giao diện khách hàng
│   ├── admin_header.php / admin_footer.php   Khung giao diện quản trị
│   └── admin_functions.php   Upload ảnh, kiểm tra form sản phẩm
├── auth/                     register.php, login.php, logout.php
├── shop/index.php            Danh mục, tìm kiếm, sắp xếp
├── product/detail.php        Chi tiết sản phẩm
├── cart/                     index, add, update, remove
├── checkout/                 index, place_order (transaction), success
├── orders/                   index, detail (lịch sử đơn của khách)
├── admin/                    Dashboard, categories/, products/, orders/, users/
├── assets/                   css/, js/, images/, uploads/products/
└── sql/plant_shop.sql        Tạo database + dữ liệu mẫu
```

## 5. Quy tắc nghiệp vụ đã cài đặt

- Đặt hàng **bắt buộc đăng nhập**, thanh toán COD. Giá và tổng tiền luôn tính lại từ CSDL ở phía server.
- Đặt hàng chạy trong **transaction**: khóa dòng sản phẩm, kiểm tra tồn kho, tạo đơn, trừ kho; lỗi thì rollback.
- Trạng thái đơn: `Chờ xác nhận → Đang giao → Hoàn thành`; có thể `Đã hủy` từ Chờ xác nhận hoặc Đang giao.
- **Hủy đơn hoàn lại tồn kho** (trong transaction, chỉ một lần).
- Không xóa danh mục còn sản phẩm; không xóa sản phẩm đã có trong đơn hàng.
- Khách chỉ xem được đơn hàng của chính mình (chống truy cập đơn người khác bằng cách sửa `id` trên URL).

## 6. Bảo mật đã áp dụng

Prepared statements (PDO) cho mọi truy vấn có dữ liệu người dùng · `password_hash`/`password_verify` · `e()` escape mọi dữ liệu in ra HTML · CSRF token cho mọi form POST · `session_regenerate_id` khi đăng nhập · whitelist cho `ORDER BY` · kiểm tra ảnh upload bằng nội dung thật (`getimagesize`), đổi tên ngẫu nhiên · chặn open redirect.

## 7. Lỗi thường gặp

| Hiện tượng | Cách xử lý |
| :--- | :--- |
| "Không thể kết nối cơ sở dữ liệu" | Chưa bật MySQL trong XAMPP, chưa import `plant_shop.sql`, hoặc sai mật khẩu trong `config/db.php` |
| Trang mất CSS, link bị sai | Thư mục dự án không nằm trong `htdocs`, hoặc mở bằng đường dẫn `file://` thay vì `http://localhost/...` |
| Không upload được ảnh | Kiểm tra thư mục `assets/uploads/products/` có tồn tại; ảnh phải ≤ 2 MB và là JPG/PNG/WEBP |
| Lỗi `Call to undefined function mb_strlen` | Bật `extension=mbstring` trong `php.ini` (XAMPP thường đã bật sẵn) |
