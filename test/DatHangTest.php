<?php
class DatHangTest extends TestCase
{
    private function soDon(array $khach): int
    {
        return (int)$this->giaTri('SELECT COUNT(*) FROM donhang WHERE makh = ?', [$khach['makh']]);
    }

    /** Đặt hàng thành công */
    public function testTC10_DatHangThanhCong()
    {
        $khach = $this->taoKhach();
        $masp = $this->taoSanPham('Giày Đặt Hàng', 10);
        $web = $this->dangNhapKhach($khach);
        $web->postJson('add-cart', ['masp' => $masp, 'size' => 1, 'qty' => 2]);

        $web->post('chackout/add-order', ['phuongthucthanhtoan' => 2, 'diachi_khac' => '105 Bà Huyện Thanh Quan, TP.HCM']);

        $don = $this->sql('SELECT * FROM donhang WHERE makh = ?', [$khach['makh']])->fetch();
        $this->dung($don !== false, 'Không tạo được đơn hàng');
        $this->bang(220000, $don['tongtien'], 'Tổng tiền đơn (2 x 110.000)');
        $this->bang('105 Bà Huyện Thanh Quan, TP.HCM', $don['diachigiaohang'], 'Địa chỉ giao');
        $this->bang(
            2,
            $this->giaTri('SELECT soluong FROM ctdonhang WHERE madh = ? AND masp = ?', [$don['madh'], $masp]),
            'Số lượng trong chi tiết đơn'
        );
        $this->bang(8, $this->tonKho($masp, 1), 'Tồn kho sau khi đặt');
        $this->bang(0, $this->giaTri('SELECT COUNT(*) FROM giohang WHERE makh = ?', [$khach['makh']]), 'Số dòng còn trong giỏ');
    }

    /** Đặt hàng khi để trống địa chỉ */
    public function testTC11_DatHangTrongDiaChi()
    {
        // Hồ sơ cũng không có địa chỉ, nên đơn hàng không có nơi nào để giao
        $khach = $this->taoKhach('');
        $masp = $this->taoSanPham('Giày Trống Địa Chỉ');
        $web = $this->dangNhapKhach($khach);
        $web->postJson('add-cart', ['masp' => $masp, 'size' => 1, 'qty' => 1]);

        $web->post('chackout/add-order', ['phuongthucthanhtoan' => 2, 'diachi_khac' => '']);

        $this->bang(0, $this->soDon($khach), 'Số đơn được tạo khi không có địa chỉ giao hàng');
        $this->chua('Vui lòng nhập địa chỉ giao hàng', $web->get('chackout')->html(), 'Thông báo lỗi');

        // Hồ sơ có địa chỉ, nhưng khách chọn giao đến địa chỉ khác rồi để trống
        $khach = $this->taoKhach();
        $web = $this->dangNhapKhach($khach);
        $web->postJson('add-cart', ['masp' => $masp, 'size' => 1, 'qty' => 1]);
        $donHang = ['phuongthucthanhtoan' => 1, 'giao_dia_chi_khac' => 'on', 'diachi_khac' => ' '];
        $web->post('chackout/add-order', ['phuongthucthanhtoan' => 2] + $donHang);
        $this->bang(0, $this->soDon($khach), 'Số đơn được tạo khi để trống ô địa chỉ khác');

        // Chuyển khoản phải báo lỗi trước khi hiện mã QR
        $this->bang('Vui lòng nhập địa chỉ giao hàng', $web->post('bank-transfer/create', $donHang)->json()['loi'] ?? null, 'Thông báo lỗi khi chuyển khoản');
    }

    /** Đặt số lượng lớn hơn tồn kho */
    public function testTC18_DatQuaTonKho()
    {
        $khach = $this->taoKhach();
        $masp = $this->taoSanPham('Giày Sắp Hết', 10);
        $web = $this->dangNhapKhach($khach);

        // Nút "Thêm vào giỏ"
        $ketQua = $web->postJson('add-cart', ['masp' => $masp, 'size' => 1, 'qty' => 999])->json();
        $this->bang(false, $ketQua['success'], 'Thêm 999 sản phẩm vào giỏ');
        $this->chua('Tồn kho: 10', $ketQua['error'], 'Thông báo lỗi');

        // Giỏ hàng đã có sẵn 999 sản phẩm thì bước đặt hàng cũng phải chặn
        $this->sql('INSERT INTO giohang (makh, masp, masize, soluong) VALUES (?, ?, 1, 999)', [$khach['makh'], $masp]);
        $web->post('chackout/add-order', ['phuongthucthanhtoan' => 2]);
        $this->bang(10, $this->tonKho($masp, 1), 'Tồn kho sau khi đặt 999 sản phẩm');
        $this->bang(0, $this->soDon($khach), 'Số đơn được tạo');
        $this->chua('Số lượng trong kho không đủ', $web->get('chackout')->html(), 'Thông báo lỗi khi đặt hàng');
    }

    /** Nhập giá sản phẩm là số âm */
    public function testTC19_GiaAm()
    {
        // Giá sản phẩm trong hệ thống được nhập qua phiếu nhập hàng
        $masp = $this->taoSanPham('Giày Giá Âm');
        $admin = $this->dangNhapAdmin();

        $phieu = [
            'mancc' => 1,
            'ngaynhap' => '2026-12-17 08:00:00',
            'trangthai' => 1,
            'products' => [['masp' => $masp, 'masize' => 1, 'soluong' => 5, 'dongia' => -100000]],
        ];

        $ketQua = $admin->postJson('admin/nhap_hang/add', $phieu)->json();
        $this->bang(false, $ketQua['success'], 'Lưu phiếu nhập có giá -100.000');
        $this->bang('Giá phải lớn hơn 0', $ketQua['message'] ?? null, 'Thông báo lỗi');

        // Sửa một phiếu đang lưu tạm
        $this->sql("INSERT INTO phieunhap (maadmin, mancc, thoigiantao, trangthai, tongtien) VALUES (1, 1, '2026-12-17 08:00:00', 0, 0)");
        $mapn = (int)MoiTruong::$db->lastInsertId();
        $ketQua = $admin->postJson('admin/nhap_hang/update', ['mapn' => $mapn] + $phieu)->json();
        $this->bang('Giá phải lớn hơn 0', $ketQua['message'] ?? null, 'Thông báo lỗi khi sửa phiếu nhập');

        $this->bang(100000, $this->giaTri('SELECT gianhap FROM sanpham WHERE masp = ?', [$masp]), 'Giá nhập của sản phẩm');
    }
}
