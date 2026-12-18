<?php
class AdminTest extends TestCase
{
    /** Đăng nhập Admin */
    public function testTC12_DangNhapAdmin()
    {
        $admin = $this->dangNhapAdmin();

        $admin->get('admin/dashboard');

        $this->bang(200, $admin->status, 'Mở trang Dashboard');
        $this->chua('Trương Minh Vũ', $admin->body, 'Tên admin trên trang Dashboard');
    }

    /** Thêm sản phẩm mới */
    public function testTC13_ThemSanPhamMoi()
    {
        $ten = 'Giày Mới Từ Admin';
        $tenAnh = 'test_' . bin2hex(random_bytes(6)) . '.png';
        $anhTam = tempnam(sys_get_temp_dir(), 'anh');
        $anhDaTai = dirname(__DIR__) . '/public/img/products/' . $tenAnh;
        // Ảnh PNG 1x1
        file_put_contents($anhTam, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        try {
            $admin = $this->dangNhapAdmin();
            $ketQua = $admin->post('admin/products/addNewProd', ['data' => [
                'tensp' => $ten, 'loai' => 1, 'gioitinh' => 1, 'hang' => 1, 'mausac' => 1,
                'motasp' => 'Mô tả sản phẩm mới', 'trangthai' => 1,
            ]])->json();
            $this->bang('success', $ketQua['status'], 'Thêm sản phẩm');
            $masp = (int)$this->giaTri('SELECT masp FROM sanpham WHERE tensp = ?', [$ten]);
            $this->dung($masp > 0, 'Không thấy sản phẩm mới trong database');

            $admin->postFile('admin/products/upload', ['masp' => $masp, 'images[0]' => new CURLFile($anhTam, 'image/png', $tenAnh)]);
            $admin->post('admin/products/setBanner', ['masp' => $masp, 'path' => "public/img/products/$tenAnh"]);
            $admin->post('admin/products/addNewSize', ['data' => [['masp' => $masp, 'masize' => 1, 'soLuong' => 0]]]);
            // Giá được ghi nhận khi nhập hàng
            $admin->postJson('admin/nhap_hang/add', [
                'mancc' => 1,
                'ngaynhap' => '2026-12-17 08:00:00',
                'trangthai' => 1,
                'products' => [['masp' => $masp, 'masize' => 1, 'soluong' => 10, 'dongia' => 777000]],
            ]);

            $trangChu = (new TrinhDuyet())->get('')->html();
            $this->chua($ten, $trangChu, 'Tên sản phẩm ngoài trang chủ');
            $this->chua($tenAnh, $trangChu, 'Hình sản phẩm ngoài trang chủ');
            $this->chua('777.000', str_replace(',', '.', $trangChu), 'Giá sản phẩm ngoài trang chủ');
        } finally {
            unlink($anhTam);
            if (is_file($anhDaTai)) {
                unlink($anhDaTai);
            }
        }
    }

    /** Ẩn sản phẩm */
    public function testTC14_AnSanPham()
    {
        $ten = 'Giày Sắp Bị Ẩn';
        $masp = $this->taoSanPham($ten);
        $khach = new TrinhDuyet();
        $this->chua($ten, $khach->get('')->html(), 'Trang chủ trước khi ẩn');

        $ketQua = $this->dangNhapAdmin()->post('admin/products/updateInfo', ['data' => [
            'masp' => $masp, 'tensp' => $ten, 'loai' => 1, 'gioitinh' => 1, 'motasp' => 'Mô tả', 'trangthai' => 0,
        ]])->json();

        $this->bang('success', $ketQua['status'], 'Ẩn sản phẩm');
        $this->bang('0', $this->giaTri('SELECT trangthai FROM sanpham WHERE masp = ?', [$masp]), 'Trạng thái trong database');
        $this->khongChua($ten, $khach->get('')->html(), 'Trang chủ sau khi ẩn');
        $this->bang(0, $khach->get('api/products', ['q' => $ten])->json()['total'], 'Số kết quả khi khách tìm sản phẩm đã ẩn');
    }

    /** Nhập hàng theo lô */
    public function testTC15_NhapHang()
    {
        $masp = $this->taoSanPham('Giày Nhập Kho', 10);

        $ketQua = $this->dangNhapAdmin()->postJson('admin/nhap_hang/add', [
            'mancc' => 1,
            'ngaynhap' => '2026-12-17 08:00:00',
            'trangthai' => 1,
            'products' => [['masp' => $masp, 'masize' => 1, 'soluong' => 100, 'dongia' => 200000]],
        ])->json();

        $this->bang(true, $ketQua['success'], 'Tạo phiếu nhập');
        $this->bang(110, $this->tonKho($masp, 1), 'Tồn kho (10 có sẵn + 100 nhập)');
        $this->bang(20000000, $this->giaTri('SELECT tongtien FROM phieunhap ORDER BY mapn DESC LIMIT 1'), 'Tổng tiền phiếu nhập');
    }

    /** Chuyển đơn hàng sang "Đang giao" */
    public function testTC16_XuLyDonHang()
    {
        $khach = $this->taoKhach();
        $this->sql(
            "INSERT INTO donhang (makh, tongtien, diachigiaohang, hinhthucthanhtoan, trangthai) VALUES (?, 110000, 'TP.HCM', 'Tiền mặt', 0)",
            [$khach['makh']]
        );
        $madh = (int)MoiTruong::$db->lastInsertId();
        $masp = $this->taoSanPham('Giày Đang Giao');
        $this->sql('INSERT INTO ctdonhang (madh, masp, masize, soluong, dongia) VALUES (?, ?, 1, 1, 110000)', [$madh, $masp]);
        $web = $this->dangNhapKhach($khach);
        $this->chua('Chờ xác nhận', $web->get('track-order-detail', ['madh' => $madh])->html(), 'Đơn trước khi xử lý');

        $ketQua = $this->dangNhapAdmin()->post('admin/don_hang/updateStatus', ['id' => $madh, 'status' => 1])->json();

        $this->bang(true, $ketQua['success'], 'Cập nhật trạng thái');
        $this->chua('Đang giao hàng', $web->get('track-order-detail', ['madh' => $madh])->html(), 'Đơn khách nhìn thấy');
    }

    /** Khóa tài khoản khách */
    public function testTC17_KhoaTaiKhoan()
    {
        $khach = $this->taoKhach();
        $this->dangNhapKhach($khach); // trước khi khóa vẫn đăng nhập được

        $ketQua = $this->dangNhapAdmin()->post('admin/user/update', [
            'id' => $khach['makh'], 'hoten' => $khach['hoten'], 'sdt' => $khach['sdt'], 'diachi' => $khach['diachi'],
            'gioitinh' => 1, 'trangthai' => 0, 'email' => $khach['email'], 'matkhau' => $khach['matkhau'],
        ])->json();
        $this->bang(true, $ketQua['success'], 'Khóa tài khoản');

        $web = new TrinhDuyet();
        $dangNhapLai = $web->post('login', [
            'login' => 1, 'userEmail' => $khach['email'], 'password' => $khach['matkhau'],
        ])->json();
        $this->bang(false, $dangNhapLai['success'], 'Khách bị khóa đăng nhập lại');
        $this->chua('Tài khoản của bạn đã bị khóa', $dangNhapLai['errors']['general'] ?? '', 'Thông báo lỗi');
        $web->get('account');
        $this->chua('account/login', $web->location, 'Khách bị khóa mở trang tài khoản phải về trang đăng nhập');

        // Sai mật khẩu thì không cho biết tài khoản đang bị khóa
        $saiMatKhau = $web->post('login', [
            'login' => 1, 'userEmail' => $khach['email'], 'password' => 'saimatkhau',
        ])->json();
        $this->bang(['password' => 'Mật khẩu không đúng'], $saiMatKhau['errors'], 'Thông báo khi sai mật khẩu');
    }

    /** Khách truy cập trái phép trang Admin */
    public function testTC20_TruyCapAdminTraiPhep()
    {
        $web = $this->dangNhapKhach($this->taoKhach());

        foreach (['admin/dashboard', 'admin/user/getData', 'admin/don_hang/getData'] as $duongDan) {
            $web->get($duongDan);
            $this->bang(302, $web->status, "Mã trả về của $duongDan");
            $this->chua('admin/auth/signin', $web->location, "$duongDan phải chuyển về trang đăng nhập admin");
        }
    }
}
