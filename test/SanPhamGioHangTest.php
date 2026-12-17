<?php
class SanPhamGioHangTest extends TestCase
{
    /** Tìm kiếm sản phẩm */
    public function testTC05_TimKiemSanPham()
    {
        $this->taoSanPham('Giày Chạy Bộ Test');
        $web = new TrinhDuyet();

        $this->chua('Giày Chạy Bộ Test', $web->get('products', ['q' => 'Giày'])->html(), 'Trang kết quả tìm kiếm');

        // Website tìm cả trong tên lẫn mô tả, nên kiểm tra mọi kết quả ở cả hai cột
        $trang = 1;
        do {
            $ketQua = $web->get('api/products', ['q' => 'Giày', 'page' => $trang])->json();
            foreach ($ketQua['products'] as $sp) {
                $this->dung(
                    mb_stripos($sp['tensp'] . ' ' . $sp['motasp'], 'Giày') !== false,
                    "Sản phẩm \"{$sp['tensp']}\" không chứa từ khóa"
                );
            }
        } while ($trang++ < $ketQua['totalPages']);
    }

    /** Tìm kiếm không có kết quả */
    public function testTC06_TimKiemKhongKetQua()
    {
        $web = new TrinhDuyet();

        $this->chua('Không tìm thấy sản phẩm', $web->get('products', ['q' => 'ABC123XZ'])->html(), 'Trang kết quả tìm kiếm');
        $this->bang(0, $web->get('api/products', ['q' => 'ABC123XZ'])->json()['total'], 'Số sản phẩm tìm được');
    }

    /** Xem chi tiết sản phẩm */
    public function testTC07_XemChiTietSanPham()
    {
        // SP-1: Nike MC Trainer, giá nhập 500.000, lợi nhuận 10%
        $sp = $this->sql('SELECT * FROM sanpham WHERE masp = 1')->fetch();
        $anh = $this->giaTri('SELECT path FROM hinhanh WHERE masp = 1 AND ismain = 1');
        $cacSize = $this->sql('SELECT s.tensize FROM sanphamsize ss JOIN size s ON s.masize = ss.masize WHERE ss.masp = 1')
            ->fetchAll(PDO::FETCH_COLUMN);

        $web = (new TrinhDuyet())->get('product-detail', ['masp' => 1]);

        $this->bang(200, $web->status, 'Mở trang chi tiết');
        $this->chua($sp['tensp'], $web->html(), 'Tên sản phẩm');
        $this->chua('550.000 ₫', $web->html(), 'Giá bán');
        $this->chua($sp['motasp'], $web->html(), 'Mô tả');
        $this->chua($anh, $web->html(), 'Hình ảnh');
        $this->dung(count($cacSize) > 0, 'Dữ liệu mẫu không có size');
        foreach ($cacSize as $size) {
            $this->chua("data-size=\"$size\"", $web->html(), "Nút chọn size $size");
        }
    }

    /** Thêm sản phẩm vào giỏ */
    public function testTC08_ThemVaoGio()
    {
        $khach = $this->taoKhach();
        $masp = $this->taoSanPham('Nike Air Force 1');
        $web = $this->dangNhapKhach($khach);

        $ketQua = $web->postJson('add-cart', ['masp' => $masp, 'size' => 1, 'qty' => 1])->json();

        $this->bang(true, $ketQua['success'], 'Thêm vào giỏ');
        $this->bang(1, $ketQua['cartCount'], 'Số trên biểu tượng giỏ hàng');
        $this->bang(
            1,
            $this->giaTri('SELECT soluong FROM giohang WHERE makh = ? AND masp = ? AND masize = 1', [$khach['makh'], $masp]),
            'Số lượng trong giỏ'
        );
        $this->chua('Nike Air Force 1', $web->get('cart')->html(), 'Trang giỏ hàng');
    }

    /** Cập nhật số lượng trong giỏ */
    public function testTC09_CapNhatSoLuong()
    {
        $khach = $this->taoKhach();
        $spA = $this->taoSanPham('Giày Giỏ Hàng A');
        $spB = $this->taoSanPham('Giày Giỏ Hàng B');
        $web = $this->dangNhapKhach($khach);
        $web->postJson('add-cart', ['masp' => $spA, 'size' => 1, 'qty' => 1]);
        $web->postJson('add-cart', ['masp' => $spB, 'size' => 1, 'qty' => 1]);

        $ketQua = $web->post('cart/update', ['masp' => $spA, 'masize' => 1, 'action' => 'set', 'quantity' => 5])->json();

        $this->bang(true, $ketQua['success'], 'Cập nhật');
        $this->bang(5, $ketQua['soluong_moi'], 'Số lượng mới');
        $this->bang('550,000₫', $ketQua['thanhtien'], 'Thành tiền (5 x 110.000)');
        $this->bang('660,000₫', $ketQua['tonggiohang'], 'Tổng giỏ hàng (5 x 110.000 + 1 x 110.000)');
    }
}
