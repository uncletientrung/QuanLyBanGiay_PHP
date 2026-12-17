<?php
require_once APP_PATH_DIR . 'controllers/GioHangController.php';
require_once APP_PATH_DIR . 'controllers/ChackoutController.php';
require_once APP_PATH_DIR . 'controllers/HeaderController.php';
require_once APP_PATH_DIR . 'controllers/AccountController.php';
require_once APP_PATH_DIR . 'controllers/SanPhamController.php';
require_once APP_PATH_DIR . 'controllers/TrackOrderController.php';
require_once APP_PATH_DIR . 'controllers/AuthController.php';
require_once APP_PATH_DIR . 'controllers/ContactController.php';
require_once APP_PATH_DIR . 'controllers/BankTransferController.php';
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = str_replace(APP_PATH, '', $uri);
$uri = trim($uri, '/');
$accountController = new AccountController($conn);
$chackoutController = new ChackoutController($conn);
$trackOrderController = new TrackOrderController($conn);
$authController = new AuthController($conn);
function requireLogin()
{
    if (empty($_SESSION['user-id'])) {
        header('location:' . ROOT_URL . 'account/login');
        exit;
    }
}
function backToAccount()
{
    if (!empty($_SESSION['user-id'])) {
        header('Location: ' . ROOT_URL . 'account');
        exit;
    }
    
}
function checkCart($conn)
{
    requireLogin();
    require_once APP_PATH_DIR . 'controllers/GioHangController.php';
    $cartController = new GioHangController($conn);
    return $cartController->countCartItem() > 0;
}
function render($view, $conn)
{
    $headerData = prepareHeader($conn);
    extract($headerData); // Tách array thành các biến
    require VIEW_PATH_DIR . 'partials/header.php';
    require VIEW_PATH_DIR . $view . '.php';
    require VIEW_PATH_DIR . 'partials/footer.php';
}
function prepareHeader($conn) // Chuẩn bị các dữ liệu cho Header
{
    $headerController = new HeaderController($conn);
    return $headerController->getHeaderData();
}
if ($uri == '' || $uri == '/' || $uri == 'home') {
    $headerData = prepareHeader($conn);
    extract($headerData);
    require VIEW_PATH_DIR . 'partials/header.php';
    $controller = new SanPhamController($conn);
    $controller->showHome();
    require VIEW_PATH_DIR . 'partials/footer.php';
    exit;
}
// Đăng nhập
if ($uri == 'login') {
    backToAccount();
    $headerData = prepareHeader($conn);
    extract($headerData);
    $authController->checkLoginUser();
    exit;
}
// Kiểm tra đơn hàng
if ($uri == 'check-order') {
    backToAccount();
    $headerData = prepareHeader($conn);
    extract($headerData);
    $authController->checkDonHang();
    exit;
}
// Kiểm tra đơn hàng
if ($uri == 'register') {
    backToAccount();

    $headerData = prepareHeader($conn);
    extract($headerData);
    $authController->DangKyUser();
    exit;
}

//sản phẩm Start
if ($uri == 'products') {
    $headerData = prepareHeader($conn);
    extract($headerData);
    require VIEW_PATH_DIR . 'partials/header.php';
    $controller = new SanPhamController($conn);
    $controller->showProducts();
    require VIEW_PATH_DIR . 'partials/footer.php';
    exit;
}
if ($uri == 'api/products') {
    header('Content-Type: application/json');
    $controller = new SanPhamController($conn);
    $controller->ajaxProducts();
    exit;
}

// sản phẩm END

// Giỏ hàng START
if ($uri == 'cart') {
    requireLogin();
    $headerData = prepareHeader($conn);
    extract($headerData);
    require VIEW_PATH_DIR . 'partials/header.php';
    $controller = new GioHangController($conn);
    $controller->showCarts();
    require VIEW_PATH_DIR . 'partials/footer.php';
    exit;
}

if ($uri == 'add-cart') {
    $controller = new GioHangController($conn);
    $controller->addToCart();
    exit;
}
if ($uri == 'clear-cart') {
    unset($_SESSION['cart']);
    echo "Session cart cleared";
    exit;
}
if ($uri == 'cart/update') {

    $headerData = prepareHeader($conn);
    extract($headerData);
    $controller = new GioHangController($conn);
    $controller->updateQuantity();
    exit;
}
if ($uri == 'cart/delete') {

    $headerData = prepareHeader($conn);
    extract($headerData);
    $controller = new GioHangController($conn);
    $controller->deleteCartItem();
    exit;
}
// Giỏ hàng END

// Cổng thanh toán START
if ($uri == 'chackout') {
    if (!checkCart($conn)) {
        header('location:' . ROOT_URL . 'cart');
        exit;
    }
    $headerData = prepareHeader($conn);
    extract($headerData);
    require VIEW_PATH_DIR . 'partials/header.php';
    $chackoutController->showChackout();
    require VIEW_PATH_DIR . 'partials/footer.php';
    exit;
}
if ($uri == 'chackout/add-order') {
    if (!checkCart($conn)) {
        header('location:' . ROOT_URL . 'cart');
        exit;
    }
    $headerData = prepareHeader($conn);
    extract($headerData);
    $loi = $chackoutController->kiemTraDatHang();
    if ($loi) {
        $_SESSION['loi-dat-hang'] = $loi;
        header('location:' . ROOT_URL . 'chackout');
        exit;
    }
    // Chuyển khoản thì phải được xác nhận trên trang QR trước
    $chuyenKhoan = ($_POST['phuongthucthanhtoan'] ?? 2) == 1;
    if ($chuyenKhoan && !(new BankTransferController())->dungPhien($chackoutController->getCartTotal())) {
        header('location:' . ROOT_URL . 'chackout');
        exit;
    }
    $addOrderStatus = $chackoutController->addOrder();

    if ($addOrderStatus) {
        $_SESSION['add-order'] = true;
        header('location:' . ROOT_URL . 'track-order');
    } else {
        $_SESSION['loi-dat-hang'] = 'Chưa đặt được hàng, vui lòng thử lại';
        header('location:' . ROOT_URL . 'chackout');
    }
    exit;
}
// Chuyển khoản qua QR
if ($uri == 'bank-transfer') { // trang mở trên điện thoại, không cần đăng nhập
    (new BankTransferController())->showPage();
}
if ($uri == 'bank-transfer/create') {
    if (!checkCart($conn)) {
        header('location:' . ROOT_URL . 'cart');
        exit;
    }
    // Báo lỗi trước khi khách chuyển tiền
    $loi = $chackoutController->kiemTraDatHang();
    if ($loi) {
        header('Content-Type: application/json');
        echo json_encode(['loi' => $loi]);
        exit;
    }
    (new BankTransferController())->create($chackoutController->getCartTotal());
}
if ($uri == 'bank-transfer/status') {
    requireLogin();
    (new BankTransferController())->status();
}
// Cổng thanh toán END

// Kiểm tra trạng thái đơn hàng START
if ($uri == 'track-order') {
    requireLogin();
    $headerData = prepareHeader($conn);
    extract($headerData);
    require VIEW_PATH_DIR . 'partials/header.php';
    $trackOrderController = new TrackOrderController($conn);
    $trackOrderController->showTrackOrder();
    require VIEW_PATH_DIR . 'partials/footer.php';
    exit;
}
if ($uri == 'track-order/cancel-order') {
    requireLogin();
    $headerData = prepareHeader($conn);
    extract($headerData);
    $cancleOrderStatus = $chackoutController->cancelOrder();
    if ($cancleOrderStatus) {
        $_SESSION['cancle-order'] = true;
    } else {
        $_SESSION['cancle-order'] = false;
    }
    header('location:' . ROOT_URL . 'track-order');
    exit;
}
if ($uri == 'track-order-detail') {
    requireLogin();
    $headerData = prepareHeader($conn);
    extract($headerData);
    require VIEW_PATH_DIR . 'partials/header.php';
    $trackOrderController = new TrackOrderController($conn);
    $trackOrderController->showTrackOrderDetail();
    require VIEW_PATH_DIR . 'partials/footer.php';
    exit;
}
// Kiểm tra trạng thái đơn hàng END

if ($uri == 'contact') {
    render('contact', $conn);
    exit;
}
if ($uri == 'contact/send-email') {
    requireLogin();
    $contact = new ContactController($conn);
    $contact ->sendEmail();
    exit;
}

if ($uri == 'product-detail') {
    $headerData = prepareHeader($conn);
    extract($headerData);
    require VIEW_PATH_DIR . 'partials/header.php';
    $controller = new SanPhamController($conn);
    $controller->showDetail();
    require VIEW_PATH_DIR . 'partials/footer.php';
    exit;
}
if ($uri == 'product-detail/add-product') {
    requireLogin();
    $gioHangController = new GioHangController($conn);
    $gioHangController->addCartItemClickBuy();
    exit;
}
// Account START
if ($uri == 'account') {
    requireLogin();
    $headerData = prepareHeader($conn);
    extract($headerData);
    require VIEW_PATH_DIR . 'partials/header.php';
    $accountController = new AccountController($conn);
    $accountController->showAccountPage();
    require VIEW_PATH_DIR . 'partials/footer.php';
    exit;
}
if ($uri == 'account/login') {
    backToAccount();
    render('auth', $conn);
    exit;
}
if ($uri == 'account/logout') {
    requireLogin();
    $accountController->logout();
    exit;
}
if ($uri == 'account/update') {
    requireLogin();
    $accountController->updateProfile();
    exit();
}
if ($uri == 'account/update/password') {
    requireLogin();
    $accountController->updatePassword();
    exit();
}
// Account END

// Chỗ debug
if ($uri == 'debug') {
    require VIEW_PATH_DIR . 'debug.php';
    exit;
}

if ($uri == 'test') {
    require VIEW_PATH_DIR . 'test.php';
    exit;
}

// ===========================================

if ($uri == 'login') {
    require VIEW_PATH_DIR . 'login.php';
    exit;
}

if ($uri == 'return-policy') {
    render('return-policy', $conn);
    exit;
}

if ($uri == 'about-us') {
    render('about-us', $conn);
    exit;
}

if ($uri == 'contact-us') {
    render('contact', $conn);
    exit;
}

if ($uri == 'privacy-policy') {
    render('privacy-policy', $conn);
    exit;
}

if ($uri == 'cs-vanchuyen') {
    render('csvanchuyen', $conn);
    exit;
}
if ($uri == 'cs-kiemhang') {
    render('cskiemhang', $conn);
    exit;
}
if ($uri == 'cs-thanhtoan') {
    render('csthanhtoan', $conn);
    exit;
}
if ($uri == 'cs-baohanh') {
    render('csbaohanh', $conn);
    exit;
}
if ($uri == 'dk-dichvu') {
    render('dkdichvu', $conn);
    exit;
}

render('404', $conn);
