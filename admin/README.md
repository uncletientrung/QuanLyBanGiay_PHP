> [!NOTE]
> ## Hướng dẫn chạy
> 1. Clone project vào thư mục web server (ví dụ: `htdocs` của XAMPP).
> 2. Import file `config/quanlybangiay.sql` vào MySQL.
> 3. Cấu hình thông tin kết nối cơ sở dữ liệu trong file `config/connectdb.php`.
> 4. Truy cập website thông qua trình duyệt: <a> http://localhost/QuanLyBanGiay_Php/admin </a>

> [!WARNING]
> ## CÁC CHỨC NĂNG
> #### 1. Giao diện admin
> - Trang đăng nhập bằng url không dùng chung với khách hàng
> - Hiển thị thông tin đăng nhập
> - Danh mục chức năng quản trị.
> #### 2. Quản lý người dùng
> - Hiển thị danh sách thông tin khách hàng
> - Thêm tài khoản -> Khởi tạo mật khẩu
> - Reset mật khẩu
> - Khóa / mở khóa tài khoản
> #### 3. Quản lý loại sản phẩm
> - Thêm loại sản phẩm
> #### 4. Quản lý sản phẩm
> - Thêm sản phẩm: thông tin sản phẩm gồm loại, mã, tên, hình, đơn vị tính, số lượng ban đầu, tỉ lệ lợi nhuận mong muốn, hiện trạng(ẩn = không bán / hiển thị = đang bán), mô tả.
> - Sửa sản phẩm: hiển thị đúng thông tin trước khi sửa (gồm sửa & bỏ hình). Đặc biệt chú ý: sửa hiện trạng sản phẩm.
> - Xoá sản phẩm (khi chọn xoá sản phẩm: nếu sản phẩm chưa được nhập hàng thì tiến hành xoá hẳn trong csdl, ngược lại đánh dấu ẩn sản phẩm trên website.)
> #### 5. Quản lý nhập hàng, lập phiếu nhập hàng: (1 phiếu nhập có thể nhập cho nhiều sản phẩm)
> - Tạo phiếu nhập và lưu trữ căn cứ theo ngày nhập, lần nhập, giá nhập và số lượng nhập. (kết hợp chức năng tìm kiếm sản phẩm để thuận tiện cho người dùng tạo phiếu nhập)
> - Sửa phiếu nhập kho (đi kèm với chức năng tìm kiếm phiếu nhập kho) và hoàn thành phiếu nhập kho. (lưu ý: chỉ có thể sửa phiếu nhập trước khi hoàn thành phiếu.)
> - Quản lý giá bán
> + Hiển thị & nhập / sửa thông tin tỉ lệ % lợi nhuận theo sản phẩm.
> + Hiển thị & tra cứu giá vốn, % lợi nhuận, giá bán của sản phẩm theo lô hàng đã nhập.
> #### 6. Quản lý đơn đặt hàng của khách hàng
> - Đánh dấu đơn đặt hàng: chưa xử lý (khách hàng mới đặt), đã xác nhận, đã giao thành công hoặc đã huỷ.
> - Lọc các đơn đặt hàng trong 1 khoảng thời gian (dựa trên thời gian đơn), thiết kế đường link cho người quản trị xem chi tiết một đơn đặt hàng trong các đơn đặt hàng trên.
> - Lọc các đơn đặt hàng theo tình trạng và cho người quản trị sắp xếp các đơn đặt hàng theo địa chỉ giao hàng (theo phường), thiết kế đường link cho người quản trị xem chi tiết một đơn đặt hàng trong các đơn > đặt hàng trên
> #### 7. Quản lý tồn kho
> - Tra cứu số lượng tồn của một sản phẩm, của sản phẩm theo loại tại một thời điểm do người dùng định
> - Cảnh báo sản phẩm sắp hết hàng (Cho phép người dùng chỉ định số lượng nào được gọi là sắp hết)
> - Tra cứu số lượng nhập – xuất – tồn của một sản phẩm, của sản phẩm trong một khoảng thời gian.
> #### 8. Thống kê báo cáo
> - Cho phép người quản trị nhập khoảng thời gian thống kê 5 khách hàng có mức mua hàng cao nhất trong thời gian trên, liệt kê từng đơn hàng (có link cho xem chi tiết) và  tính tổng mua. Dữ liệu được sắp xếp > tăng/giảm dần theo tổng tiền mua.

## Giao diện
<h4 align="center">Đăng nhập Admin</h4>
<img width="1919" height="1032" alt="image" src="https://github.com/user-attachments/assets/040658fa-1316-4f41-8445-1be9892a1649" />
<br>

<h4 align="center">Dashboard</h4>
<img width="1919" height="1032" alt="image" src="https://github.com/user-attachments/assets/c397830f-ba04-4d2f-909b-186bef2c5056" />
<br>

<h4 align="center">Quản lý người dùng</h4>
<img width="1893" height="1035" alt="image" src="https://github.com/user-attachments/assets/b4a47d7c-f4c6-474b-8ab2-98b224e3e0e5" />
<br>

<h4 align="center">Quản lý loại sản phẩm</h4>
<img width="1919" height="1034" alt="image" src="https://github.com/user-attachments/assets/78e32e3d-a757-4ddd-9e35-b77c499312f6" />
<img width="1919" height="1030" alt="image" src="https://github.com/user-attachments/assets/467d3a33-3ce4-4c9a-8b19-2469cd30c2de" />
<img width="1919" height="1030" alt="image" src="https://github.com/user-attachments/assets/8d5ba6b4-f857-4c07-a178-18aa808e1998" />
<img width="1919" height="1014" alt="image" src="https://github.com/user-attachments/assets/afcc4b2d-149f-468a-9c6e-593b98a06615" />
<img width="1919" height="1022" alt="image" src="https://github.com/user-attachments/assets/4382daa9-abb5-40af-8ebb-3515b59bd6d5" />
<br>

<h4 align="center">Quản lý sản phẩm</h4>
<img width="1891" height="1035" alt="image" src="https://github.com/user-attachments/assets/30c75667-7083-4c95-b3ae-1c07661e6e3b" />
<img width="1897" height="1029" alt="image" src="https://github.com/user-attachments/assets/90c502a7-9d53-4ad5-8f5c-e865c2e71519" />
<br>

<h4 align="center">Quản lý phiếu nhập hàng</h4>
<img width="1889" height="1025" alt="image" src="https://github.com/user-attachments/assets/1feee102-449c-498f-a05c-88d9b9293b6c" />
<br>

<h4 align="center">Quản lý giá bán</h4>
<img width="1919" height="1018" alt="image" src="https://github.com/user-attachments/assets/10526270-cf6d-4584-b4d5-f99f894386a6" />
<img width="1886" height="1014" alt="image" src="https://github.com/user-attachments/assets/65037608-ab2b-4321-a080-f56f6d023526" />
<br>

<h4 align="center">Quản lý đơn đặt hàng</h4>
<img width="1879" height="1015" alt="image" src="https://github.com/user-attachments/assets/d91e1dda-5796-4570-a0ce-7e5281e16c5b" />
<img width="1893" height="1028" alt="image" src="https://github.com/user-attachments/assets/5f9d5c28-afc7-40df-84c7-76591afcb7bb" />
<img width="1898" height="1019" alt="image" src="https://github.com/user-attachments/assets/a25bee72-0c64-4175-8745-996488c8afd6" />
<br>

<h4 align="center">Tra cứu tồn kho</h4>
<img width="1919" height="1026" alt="image" src="https://github.com/user-attachments/assets/a7a3590b-b09a-4962-a8c9-b785668d8763" />
<img width="1918" height="1016" alt="image" src="https://github.com/user-attachments/assets/f1843bd6-83f7-4a75-9f9d-f9fa896b7825" />
<img width="1919" height="1018" alt="image" src="https://github.com/user-attachments/assets/950f7948-3426-45fb-8bf6-b7387bc7128d" />
<br>

<h4 align="center">Thống kê</h4>
<img width="1884" height="1022" alt="image" src="https://github.com/user-attachments/assets/1e60a79b-3b28-4af3-9e9a-da726157bdaf" />
<br>

-----------