<?php
class TaiKhoanTest extends TestCase
{
    private function dangKy(string $email): array
    {
        return (new TrinhDuyet())->post('register', [
            'register' => 1,
            'fullName' => 'Nguyễn Văn Test',
            'email' => $email,
            'password' => 'matkhau123',
            'confirmPassword' => 'matkhau123',
            'phone' => '0912345678',
            'address' => '273 An Dương Vương, TP.HCM',
            'gender' => 'Nam',
        ])->json();
    }

    /** Đăng ký tài khoản mới */
    public function testTC01_DangKyTaiKhoanMoi()
    {
        $ketQua = $this->dangKy('nguoidungmoi@gmail.com');

        $this->bang(true, $ketQua['success'], 'Đăng ký');
        $this->bang('Tạo tài khoản thành công', $ketQua['message'], 'Thông báo');
        $khach = $this->sql('SELECT * FROM khachhang WHERE email = ?', ['nguoidungmoi@gmail.com'])->fetch();
        $this->dung($khach !== false, 'Không thấy tài khoản mới trong database');
        $this->bang('Nguyễn Văn Test', $khach['hoten'], 'Họ tên đã lưu');
    }

    /** Đăng ký trùng email */
    public function testTC02_DangKyTrungEmail()
    {
        $khach = $this->taoKhach();

        $ketQua = $this->dangKy($khach['email']);

        $this->bang(false, $ketQua['success'], 'Đăng ký');
        $this->chua('đã được sử dụng', $ketQua['errors']['email'] ?? '', 'Thông báo lỗi');
        $this->bang(1, $this->giaTri('SELECT COUNT(*) FROM khachhang WHERE email = ?', [$khach['email']]), 'Số tài khoản có email này');
    }

    /** Đăng nhập thành công */
    public function testTC03_DangNhapThanhCong()
    {
        $khach = $this->taoKhach();

        $web = $this->dangNhapKhach($khach);

        $this->bang(200, $web->get('')->status, 'Mở trang chủ');
        $web->get('account');
        $this->bang(200, $web->status, 'Mở trang tài khoản');
        $this->chua($khach['email'], $web->body, 'Trang tài khoản');
    }

    /** Đăng nhập sai mật khẩu */
    public function testTC04_DangNhapSaiMatKhau()
    {
        $khach = $this->taoKhach();
        $web = new TrinhDuyet();

        $ketQua = $web->post('login', ['login' => 1, 'userEmail' => $khach['email'], 'password' => 'saimatkhau'])->json();

        $this->bang(false, $ketQua['success'], 'Đăng nhập');
        $this->bang('Mật khẩu không đúng', $ketQua['errors']['password'] ?? '', 'Thông báo lỗi');
        $this->chua('account/login', $web->get('account')->location, 'Vào trang tài khoản phải bị chuyển về đăng nhập');
    }
}
