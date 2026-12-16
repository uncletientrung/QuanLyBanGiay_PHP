<?php
// Chuyển khoản mô phỏng: máy tính hiện QR, điện thoại quét rồi bấm "Xác nhận thanh toán".
// Mỗi lần thanh toán là 1 phiên (token), lưu thành file tạm vì điện thoại không có session của khách.
class BankTransferController
{
    const HIEU_LUC = 900; // giây

    // Máy tính: tạo phiên mới và trả về link cho QR
    public function create($sotien)
    {
        $this->xoaPhienHetHan();
        $token = bin2hex(random_bytes(16));
        $this->luu($token, ['sotien' => $sotien, 'hethan' => time() + self::HIEU_LUC, 'xacnhan' => false]);
        $_SESSION['bank-transfer'] = $token;

        $tunnel = $this->getTunnelUrl();
        $path = 'bank-transfer?token=' . $token;
        $this->json([
            'qrUrl' => $tunnel ? $tunnel . $path : null, // null: chưa bật start-tunnel.bat
            'localUrl' => ROOT_URL . $path,
            'sotien' => $sotien,
        ]);
    }

    // Máy tính: hỏi xem điện thoại đã bấm xác nhận chưa
    public function status()
    {
        $phien = $this->doc($_SESSION['bank-transfer'] ?? '');
        $this->json(['xacnhan' => $phien && $phien['xacnhan'], 'hethan' => !$phien]);
    }

    // Điện thoại: trang thông tin ngân hàng và nút xác nhận
    public function showPage()
    {
        $token = $_GET['token'] ?? '';
        $phien = $this->doc($token);
        if ($phien && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $phien['xacnhan'] = true;
            $this->luu($token, $phien);
        }
        require VIEW_PATH_DIR . 'bank-transfer.php';
        exit;
    }

    // Lúc tạo đơn: phiên phải được xác nhận và đúng số tiền. Mỗi phiên chỉ dùng 1 lần
    public function dungPhien($sotien)
    {
        $token = $_SESSION['bank-transfer'] ?? '';
        $phien = $this->doc($token);
        if (!$phien || !$phien['xacnhan'] || $phien['sotien'] !== $sotien) {
            return false;
        }
        unset($_SESSION['bank-transfer']);
        return unlink($this->duongDan($token));
    }

    // Địa chỉ https của tunnel đang chạy, null nếu chưa bật
    private function getTunnelUrl()
    {
        $context = stream_context_create(['http' => ['timeout' => 0.5]]);
        $json = @file_get_contents('http://127.0.0.1:20241/quicktunnel', false, $context);
        $host = json_decode((string)$json, true)['hostname'] ?? '';
        return preg_match('/^[a-z0-9-]+\.trycloudflare\.com$/', $host) ? 'https://' . $host . APP_PATH : null;
    }

    private function duongDan($token)
    {
        return sys_get_temp_dir() . '/galaxyshoes_ck_' . $token . '.json';
    }

    private function luu($token, $phien)
    {
        file_put_contents($this->duongDan($token), json_encode($phien), LOCK_EX);
    }

    private function doc($token)
    {
        if (!is_string($token) || !preg_match('/^[a-f0-9]{32}$/', $token) || !is_file($this->duongDan($token))) {
            return null;
        }
        $phien = json_decode(file_get_contents($this->duongDan($token)), true);
        return $phien && $phien['hethan'] > time() ? $phien : null;
    }

    private function xoaPhienHetHan()
    {
        foreach (glob(sys_get_temp_dir() . '/galaxyshoes_ck_*.json') ?: [] as $file) {
            if (filemtime($file) < time() - self::HIEU_LUC * 2) {
                @unlink($file);
            }
        }
    }

    private function json($data)
    {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
