<?php
// Chạy toàn bộ:   php test/run.php
// Chạy một phần:  php test/run.php TC05 TC18   hoặc   php test/run.php TaiKhoanTest
if (PHP_SAPI !== 'cli') {
    exit;
}
if (function_exists('sapi_windows_cp_set')) {
    sapi_windows_cp_set(65001); // hiện đúng tiếng Việt trên Windows
}
ob_start(null, 1); // giữ session_start() trong config không báo lỗi "headers already sent"

require __DIR__ . '/support/MoiTruong.php';
require __DIR__ . '/support/TrinhDuyet.php';
require __DIR__ . '/support/TestCase.php';

$boLoc = array_map('strtolower', array_slice($argv, 1));

try {
    MoiTruong::batDau();
} catch (Throwable $e) {
    echo "Không chuẩn bị được môi trường test. Bạn đã bật MySQL trong XAMPP chưa?\n" . $e->getMessage() . "\n";
    exit(2);
}

$dat = 0;
$loi = [];
foreach (glob(__DIR__ . '/*Test.php') as $file) {
    require $file;
    $lop = basename($file, '.php');

    $danhSach = [];
    foreach (get_class_methods($lop) as $ham) {
        if (!preg_match('/^test(TC\d+)_/', $ham, $khop)) {
            continue;
        }
        if (!$boLoc || in_array(strtolower($khop[1]), $boLoc) || in_array(strtolower($lop), $boLoc)) {
            $danhSach[$ham] = $khop[1];
        }
    }
    if (!$danhSach) {
        continue;
    }

    echo "\n$lop\n";
    MoiTruong::taoLaiDatabase();
    foreach ($danhSach as $ham => $ma) {
        $moTa = trim((new ReflectionMethod($lop, $ham))->getDocComment(), "/* \r\n");
        try {
            (new $lop())->$ham();
            $dat++;
            echo "  [ĐẠT]       $ma  $moTa\n";
        } catch (Throwable $e) {
            $loi[] = $ma;
            $noiLoi = $e instanceof LoiKiemTra ? '' : ' (' . get_class($e) . ', ' . basename($e->getFile()) . ':' . $e->getLine() . ')';
            echo "  [KHÔNG ĐẠT] $ma  $moTa\n              -> {$e->getMessage()}$noiLoi\n";
        }
    }
}

$tong = $dat + count($loi);
if ($tong === 0) {
    echo "Không có test nào khớp.\n";
    exit(2);
}
echo "\nKết quả: $dat/$tong đạt" . ($loi ? ', không đạt: ' . implode(', ', $loi) : '') . "\n";
exit($loi ? 1 : 0);
