<?php
// Chuẩn bị môi trường test: database tạm + web server tạm. Không đụng đến database thật.
class MoiTruong
{
    private const DB_TEST = 'quanlybangiay_test';

    public static PDO $db;
    public static string $url;
    private static $server = null;
    private static string $thuMucTam;

    public static function batDau(): void
    {
        self::$thuMucTam = sys_get_temp_dir() . '/quanlybangiay_test_' . getmypid();
        mkdir(self::$thuMucTam);
        register_shutdown_function([self::class, 'ketThuc']);

        // Lấy host, user, mật khẩu MySQL từ cấu hình của dự án
        ini_set('session.save_path', self::$thuMucTam);
        require_once dirname(__DIR__, 2) . '/config/constants.php';

        self::$db = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        self::batServer();
    }

    // Tạo lại database test từ file SQL của dự án, gọi trước mỗi file test
    public static function taoLaiDatabase(): void
    {
        self::$db->exec('DROP DATABASE IF EXISTS ' . self::DB_TEST);
        self::$db->exec('CREATE DATABASE ' . self::DB_TEST . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
        self::$db->exec('USE ' . self::DB_TEST);

        $stmt = self::$db->query(file_get_contents(dirname(__DIR__, 2) . '/config/quanlybangiay.sql'));
        while ($stmt->nextRowset()) {
            // chạy hết từng câu lệnh trong file, câu nào lỗi sẽ ném exception
        }
    }

    private static function batServer(): void
    {
        // Xin hệ điều hành một cổng trống
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $diaChi = stream_socket_get_name($socket, false);
        fclose($socket);

        $log = self::$thuMucTam . '/server.log';
        self::$server = proc_open(
            [PHP_BINARY, '-d', 'session.save_path=' . self::$thuMucTam, '-S', $diaChi, __DIR__ . '/router.php'],
            [['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'], ['file', $log, 'a'], ['file', $log, 'a']],
            $pipes,
            dirname(__DIR__, 2)
        );
        self::$url = "http://$diaChi/QuanLyBanGiay_Php/";

        for ($i = 0; $i < 50; $i++) {
            $ketNoi = @stream_socket_client("tcp://$diaChi", $maLoi, $loi, 1);
            if ($ketNoi) {
                fclose($ketNoi);
                return;
            }
            usleep(100000);
        }
        throw new RuntimeException('Không bật được web server tạm: ' . @file_get_contents($log));
    }

    public static function ketThuc(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        if (self::$server) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
        if (isset(self::$db)) {
            self::$db->exec('DROP DATABASE IF EXISTS ' . self::DB_TEST);
        }
        array_map('unlink', glob(self::$thuMucTam . '/*'));
        @rmdir(self::$thuMucTam);
    }
}
