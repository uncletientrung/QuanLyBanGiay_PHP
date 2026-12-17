<?php
// Điểm vào của web server tạm khi chạy test: chạy website thật nhưng trỏ sang database test.
if (PHP_SAPI !== 'cli-server') {
    exit;
}

// Định nghĩa trước nên giá trị trong config/constants.php không ghi đè được
define('DB_NAME', 'quanlybangiay_test');
set_error_handler(function ($level, $message) {
    return str_contains($message, 'Constant DB_NAME already defined'); // lỗi khác vẫn xử lý bình thường
});

ob_start(); // giống output_buffering của Apache trên XAMPP

$root = dirname(__DIR__, 2);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/QuanLyBanGiay_Php/admin(/|$)#', $path)) {
    chdir($root . '/admin');
    require $root . '/admin/index.php';
} else {
    chdir($root);
    require $root . '/index.php';
}
