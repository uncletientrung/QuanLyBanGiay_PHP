<?php
require_once APP_PATH_DIR . 'models/GioHangModel.php';
require_once APP_PATH_DIR . 'models/SanPhamModel.php';
require_once APP_PATH_DIR . 'models/HinhAnhModel.php';
require_once APP_PATH_DIR . 'models/KhachHangModel.php';
require_once APP_PATH_DIR . "models/DonHangModel.php";
require_once APP_PATH_DIR . "models/CTDonHangModel.php";
require_once APP_PATH_DIR . "models/SizeModel.php";

class ChackoutController
{
    private $KhachHangModel;
    private $CartModel;
    private $SanPhamModel;
    private $HinhAnhModel;
    private $DonHangModel;
    private $CTDonHangModel;
    private $SizeModel;
    private $carts;

    public function __construct($conn)
    {
        $this->KhachHangModel = new KhachHangModel($conn);
        $this->CartModel = new GioHangModel($conn);
        $this->SanPhamModel = new SanPhamModel($conn);
        $this->HinhAnhModel = new HinhAnhModel($conn);
        $this->DonHangModel = new DonHangModel($conn);
        $this->CTDonHangModel = new CTDonHangModel($conn);
        $this->SizeModel = new SizeModel($conn);
    }
    // Tổng tiền giỏ hàng hiện tại, dùng cho phiên chuyển khoản
    public function getCartTotal()
    {
        $tongtien = 0;
        foreach ($this->CartModel->getCartsByUserId_Model($_SESSION['user-id']) as $item) {
            $sp = $this->SanPhamModel->getSpById($item['masp']);
            $tongtien += $sp['gianhap'] * (1 + $sp['tyleloinhuan'] / 100) * $item['soluong'];
        }
        return (int)round($tongtien);
    }
    // Địa chỉ giao: địa chỉ khác nếu khách chọn, không thì lấy trong hồ sơ
    private function getDiaChiGiao($user_id)
    {
        $diaChiKhac = trim($_POST['diachi_khac'] ?? '');
        if ($diaChiKhac !== '' || isset($_POST['giao_dia_chi_khac'])) {
            return $diaChiKhac;
        }
        return trim($this->KhachHangModel->getById($user_id)['diachi'] ?? '');
    }
    // Kiểm tra trước khi đặt hàng: trả về câu báo lỗi, null nếu hợp lệ
    public function kiemTraDatHang()
    {
        $user_id = $_SESSION['user-id'];
        if ($this->getDiaChiGiao($user_id) === '') {
            return 'Vui lòng nhập địa chỉ giao hàng';
        }
        foreach ($this->CartModel->getCartsByUserId_Model($user_id) as $item) {
            $tonKho = (int)$this->SizeModel->getSoLuongSize($item['masp'], $item['masize']);
            if ($item['soluong'] > $tonKho) {
                $tensp = $this->SanPhamModel->getSpById($item['masp'])['tensp'];
                $tensize = $this->SizeModel->getNameById($item['masize'])['tensize'];
                return "Số lượng trong kho không đủ: $tensp (size $tensize) chỉ còn $tonKho sản phẩm";
            }
        }
        return null;
    }
    public function addOrder()
    {
        $user_id = $_SESSION['user-id'] ?? null;
        if (!$user_id) {
            return false;
        }

        $this->carts = $this->CartModel->getCartsByUserId_Model($user_id); // lấy lại giỏ hàng
        if (empty($this->carts)) {
            return false;
        }
        try {
            $this->DonHangModel->beginTransaction();
            // Xử lý thêm vào đơn hàng
            $tongtien = 0;
            foreach ($this->carts as $item) {
                $sp = $this->SanPhamModel->getSpById($item['masp']);
                $giaBan = $sp['gianhap'] * (1 + $sp['tyleloinhuan'] / 100);
                $tongtien += $giaBan * $item['soluong'];
            }
            $pttt = $_POST['phuongthucthanhtoan'] ?? 2;
            $order_data = [
                'tongtien' => $tongtien,
                'hinhthucthanhtoan' => $pttt == 1 ? "Chuyển khoản" : "Tiền mặt"
            ];
            $madh = $this->DonHangModel->addOrder_Model($user_id, $order_data, $this->getDiaChiGiao($user_id));
            if (!$madh) {
                $this->DonHangModel->rollBack();
                return false;
            }
            // Xử lý thêm vào chi tiết đơn hàng
            foreach ($this->carts as $item) {
                $sp = $this->SanPhamModel->getSpById($item['masp']);
                $order_detail_data = [
                    'masp' => $item['masp'],
                    'masize' => $item['masize'],
                    'soluong' => $item['soluong'],
                    'dongia' => $sp['gianhap'] * (1 + $sp['tyleloinhuan'] / 100),
                ];
                $addDetail = $this->CTDonHangModel->addOrderDetail_Model($madh, $order_detail_data);
                if (!$addDetail) {
                    $this->DonHangModel->rollBack();
                    return false;
                }
                $update = $this->SizeModel->updateSoLuongSanPhamSize_Model( // sửa số lượng
                    $item['masp'],
                    $item['masize'],
                    $item['soluong']
                );
                if (!$update) {
                    $this->DonHangModel->rollBack();
                    return false;
                }
                $this->CartModel->deleteItem_Model($user_id, $item['masp'], $item['masize']); // xóa giỏ hàng
            }
            $this->DonHangModel->commit();
            return true;
        } catch (Exception $e) {
            $this->DonHangModel->rollBack();
            return false;
        }
    }
    public function cancelOrder()
    {
        $user_id = $_SESSION['user-id'] ?? NULL;
        $madh = $_GET['madh'];
        try {
            $this->DonHangModel->huyDonHang_Model($madh);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
    public function showChackout()
    {
        $user_id = $_SESSION['user-id'] ?? NULL;
        $user = $this->KhachHangModel->getById($user_id);
        $this->carts = $this->CartModel->getCartsByUserId_Model($user_id);
        $total = 0;
        foreach ($this->carts as &$item) {
            $sp = $this->SanPhamModel->getSpById($item['masp']);
            $size = $this->SizeModel->getNameById($item['masize'])['tensize'];
            $giaBan = $sp['gianhap'] * (1 + $sp['tyleloinhuan'] / 100);
            $item['tensp'] = $sp['tensp'];
            $item['giaban'] = $giaBan;
            $item['tensize'] = $size;
            $item['path'] = $this->HinhAnhModel->getImageMainById($item['masp']);
            $total += $item['soluong'] * $giaBan;
        }
        unset($item);
        require VIEW_PATH_DIR . 'chackout.php';
    }
}
