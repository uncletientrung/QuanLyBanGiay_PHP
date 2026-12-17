<?php
class LoiKiemTra extends Exception
{
}

// Lớp cha của các file test: hàm so sánh kết quả và hàm tạo dữ liệu mẫu.
abstract class TestCase
{
    private static int $dem = 0;

    // ----- So sánh kết quả -----
    protected function dung(bool $dieuKien, string $moTaLoi): void
    {
        if (!$dieuKien) {
            throw new LoiKiemTra($moTaLoi);
        }
    }

    protected function bang(mixed $mongDoi, mixed $thucTe, string $moTa): void
    {
        $this->dung($mongDoi == $thucTe, sprintf(
            '%s: mong đợi %s, thực tế %s',
            $moTa,
            json_encode($mongDoi, JSON_UNESCAPED_UNICODE),
            json_encode($thucTe, JSON_UNESCAPED_UNICODE)
        ));
    }

    protected function chua(string $chuoiCon, string $chuoi, string $moTa): void
    {
        $this->dung(str_contains($chuoi, $chuoiCon), "$moTa: không thấy \"$chuoiCon\"");
    }

    protected function khongChua(string $chuoiCon, string $chuoi, string $moTa): void
    {
        $this->dung(!str_contains($chuoi, $chuoiCon), "$moTa: vẫn thấy \"$chuoiCon\"");
    }

    // ----- Database -----
    protected function sql(string $sql, array $thamSo = []): PDOStatement
    {
        $stmt = MoiTruong::$db->prepare($sql);
        $stmt->execute($thamSo);
        return $stmt;
    }

    protected function giaTri(string $sql, array $thamSo = []): mixed
    {
        return $this->sql($sql, $thamSo)->fetchColumn();
    }

    protected function tonKho(int $masp, int $masize): int
    {
        return (int)$this->giaTri('SELECT soluong FROM sanphamsize WHERE masp = ? AND masize = ?', [$masp, $masize]);
    }

    // ----- Dữ liệu mẫu -----
    protected function taoKhach(string $diachi = '273 An Dương Vương, TP.HCM'): array
    {
        $so = ++self::$dem;
        $khach = [
            'email' => "khachtest$so@gmail.com",
            'matkhau' => 'matkhau123',
            'sdt' => sprintf('09%08d', $so),
            'hoten' => "Khách Test $so",
            'diachi' => $diachi,
        ];
        $this->sql(
            'INSERT INTO khachhang (email, matkhau, sdt, hoten, diachi, gioitinh, trangthai) VALUES (?, ?, ?, ?, ?, 1, 1)',
            array_values($khach)
        );
        return $khach + ['makh' => (int)MoiTruong::$db->lastInsertId()];
    }

    // Giá bán = giá nhập 100.000 + lợi nhuận 10% = 110.000. Mã size 1 là size 40.
    protected function taoSanPham(string $ten, int $tonKho = 10, int $masize = 1): int
    {
        $this->sql(
            "INSERT INTO sanpham (tensp, loai, gioitinh, gianhap, tyleloinhuan, hang, mau, motasp, soluongdaban, trangthai)
             VALUES (?, 1, 1, 100000, 10, 1, 1, 'Sản phẩm dùng để test', 0, 1)",
            [$ten]
        );
        $masp = (int)MoiTruong::$db->lastInsertId();
        $this->sql('INSERT INTO sanphamsize (masp, masize, soluong) VALUES (?, ?, ?)', [$masp, $masize, $tonKho]);
        return $masp;
    }

    protected function dangNhapKhach(array $khach): TrinhDuyet
    {
        $web = new TrinhDuyet();
        $web->post('login', ['login' => 1, 'userEmail' => $khach['email'], 'password' => $khach['matkhau']]);
        $this->bang(true, $web->json()['success'], 'Khách đăng nhập');
        return $web;
    }

    protected function dangNhapAdmin(): TrinhDuyet
    {
        $web = new TrinhDuyet();
        $web->post('admin/auth/signin', ['email' => 'admin@gmail.com', 'password' => '123']);
        $this->bang('success', $web->json()['status'], 'Admin đăng nhập');
        return $web;
    }
}
