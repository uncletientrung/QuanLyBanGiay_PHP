# Hướng dẫn chạy test

Thư mục này chứa 20 test case trong mục 7.4.3 của báo cáo, viết bằng PHP thuần. Không cần cài Composer hay PHPUnit.

## Chuẩn bị

1. Cài XAMPP với PHP 8.0 trở lên.
2. Mở XAMPP Control Panel và bật **MySQL**. Không cần bật Apache.

Test dùng host, user và mật khẩu MySQL trong `config/constants.php`.

## Cách chạy

Mở terminal tại thư mục gốc của dự án (`QuanLyBanGiay_PHP`).

Chạy cả 20 test:

```
C:\xampp\php\php.exe test/run.php
```

Chạy một vài test:

```
C:\xampp\php\php.exe test/run.php TC05 TC18
```

Chạy một file test:

```
C:\xampp\php\php.exe test/run.php TaiKhoanTest
```

Nếu XAMPP cài ở ổ khác thì sửa lại đường dẫn `C:\xampp`.

## Đọc kết quả

```
TaiKhoanTest
  [ĐẠT]       TC01  Đăng ký tài khoản mới
  [KHÔNG ĐẠT] TC..  Tên test
              -> Lý do: mong đợi ..., thực tế ...

Kết quả: 19/20 đạt, không đạt: ...
```

## Các file test

| File | Test case |
|---|---|
| `TaiKhoanTest.php` | TC01 đến TC04: đăng ký, đăng nhập |
| `SanPhamGioHangTest.php` | TC05 đến TC09: tìm kiếm, chi tiết sản phẩm, giỏ hàng |
| `DatHangTest.php` | TC10, TC11, TC18, TC19: đặt hàng, tồn kho, giá |
| `AdminTest.php` | TC12 đến TC17, TC20: trang quản trị, phân quyền |

File `run.php` dùng để chạy test. Thư mục `support` chứa code hỗ trợ: tạo database tạm, gửi request, so sánh kết quả.

## Test hoạt động thế nào

- Khi chạy, chương trình tạo database tạm `quanlybangiay_test` từ `config/quanlybangiay.sql` và bật một web server tạm.
- Mỗi test gửi request đến website như trình duyệt, rồi kiểm tra nội dung trả về và dữ liệu trong database.
- Chạy xong, database tạm và web server tạm được xóa. Database thật `quanlybangiay` không bị thay đổi.
- Test không chạy JavaScript, nên chỉ kiểm tra phần xử lý ở server.

## Kết quả ngày 18/12/2026: 20/20 đạt

TC17 chỉ kiểm tra khách bị khóa không đăng nhập lại được. Nếu khách đang đăng nhập lúc bị khóa thì phiên đó vẫn dùng được đến khi đăng xuất.

Một số test đạt về chức năng nhưng website hiển thị khác báo cáo:

| TC | Báo cáo | Website |
|---|---|---|
| TC04 | "Tài khoản hoặc mật khẩu không chính xác" | "Mật khẩu không đúng" |
| TC05 | Tìm theo tên sản phẩm | Tìm theo cả tên và mô tả |
| TC16 | Trạng thái "Chờ duyệt" | "Chờ xác nhận" |
| TC17 | Khách bị đăng xuất và không thể đăng nhập lại | Không thể đăng nhập lại, phiên đang mở vẫn dùng được |
| TC20 | Về trang chủ hoặc "Access Denied" | Chuyển về trang đăng nhập admin |

## Thêm test mới

Thêm một hàm vào file test có sẵn. Tên hàm phải bắt đầu bằng `testTC` và số thứ tự, dòng chú thích phía trên là tên hiện ra khi chạy:

```php
/** Thêm vào giỏ khi sản phẩm đã hết hàng */
public function testTC21_HetHang()
{
    $masp = $this->taoSanPham('Giày Hết Hàng', 0);
    $web = $this->dangNhapKhach($this->taoKhach());

    $ketQua = $web->postJson('add-cart', ['masp' => $masp, 'size' => 1, 'qty' => 1])->json();

    $this->bang(false, $ketQua['success'], 'Thêm vào giỏ');
}
```

Nếu tạo file mới thì tên file phải kết thúc bằng `Test.php` và trùng tên class bên trong.
