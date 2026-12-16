<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Thanh toán chuyển khoản - GalaxyShoes</title>
  <!-- CSS viết tại chỗ vì tunnel chỉ mở đúng trang này -->
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 16px; background: #eef2f8; font-family: system-ui, sans-serif; color: #0b2a5b; }
    .card { width: 100%; max-width: 400px; background: #fff; border-radius: 16px; padding: 24px; box-shadow: 0 4px 20px rgba(11, 42, 91, .12); text-align: center; }
    h1 { font-size: 20px; margin: 0 0 4px; }
    .amount { font-size: 30px; font-weight: 700; color: #dc3545; margin: 12px 0 20px; }
    .row { display: flex; justify-content: space-between; gap: 12px; padding: 12px 0; border-bottom: 1px solid #e6eaf1; text-align: left; }
    .row strong { text-align: right; }
    button { width: 100%; margin-top: 24px; padding: 15px; border: 0; border-radius: 10px; background: #0b2a5b; color: #fff; font-size: 17px; font-weight: 600; cursor: pointer; }
    .note { margin: 16px 0 0; font-size: 13px; color: #5b6b85; }
    .icon { width: 64px; height: 64px; line-height: 64px; margin: 0 auto 16px; border-radius: 50%; background: #28a745; color: #fff; font-size: 34px; }
  </style>
</head>

<body>
  <div class="card">
    <?php if (!$phien): ?>
      <h1>Mã thanh toán không còn hiệu lực</h1>
      <p>Vui lòng quay lại trang đặt hàng trên máy tính để lấy mã mới.</p>
    <?php elseif ($phien['xacnhan']): ?>
      <div class="icon">&#10003;</div>
      <h1>Thanh toán thành công</h1>
      <div class="amount"><?= number_format($phien['sotien']) ?> đ</div>
      <p>Hệ thống đang lên đơn hàng trên máy tính của bạn.</p>
    <?php else: ?>
      <h1>Thông tin chuyển khoản</h1>
      <div class="amount"><?= number_format($phien['sotien']) ?> đ</div>
      <div class="row"><span>Ngân hàng</span><strong><?= BANK_NAME ?></strong></div>
      <div class="row"><span>STK</span><strong><?= BANK_ACCOUNT ?></strong></div>
      <div class="row"><span>Chủ TK</span><strong><?= BANK_OWNER ?></strong></div>
      <div class="row"><span>Nội dung</span><strong><?= BANK_CONTENT ?></strong></div>
      <form method="POST" onsubmit="this.querySelector('button').disabled = true">
        <button type="submit">Xác nhận thanh toán</button>
      </form>
      <p class="note">Thanh toán mô phỏng cho đồ án, không trừ tiền thật.</p>
    <?php endif; ?>
  </div>
</body>

</html>
