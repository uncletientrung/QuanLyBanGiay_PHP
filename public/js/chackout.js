const checkbox = document.getElementById("chackout-address-checkbox");
const textareaBox = document.getElementById("chackout-address-textarea");
checkbox.addEventListener("change", function () {
    if (checkbox.checked === true) {
        textareaBox.style.display = "block";
        textareaBox.querySelector('textarea').value = "";
    } else {
        textareaBox.style.display = "none";
        textareaBox.querySelector('textarea').value = "";
    }

});

// Hiển thị Toast
function showToast(message) {
    const toast = document.getElementById("toast");
    toast.innerText = message;
    toast.classList.add("show");
    setTimeout(() => {
        toast.classList.remove("show");
    }, 3000);
}
// Hiển thị thông tin ngân hàng
const submitBtn = document.getElementById("submitBtn");
const form = document.getElementById("checkout-form");
const transferRadio = document.getElementById("Transfer-1");

const transferModal = document.getElementById("transferModal");
let transferTimer = null;
let transferModalBox = null;

submitBtn.addEventListener("click", function () {
    submitBtn.disabled = true; // tránh bấm 2 lần
    if (transferRadio.checked) {
        openTransferModal();
    } else {
        form.submit();
    }
});

// Tạo phiên chuyển khoản rồi hiện QR
function openTransferModal() {
    fetch("bank-transfer/create", { method: "POST", body: new FormData(form) })
        .then((res) => res.json())
        .then((data) => {
            if (data.loi) { // thiếu địa chỉ hoặc không đủ hàng
                alert(data.loi);
                submitBtn.disabled = false;
                return;
            }
            const qrBox = document.getElementById("bank-qr");
            qrBox.innerHTML = "";
            if (data.qrUrl) {
                const qr = qrcode(0, "M"); // 0: tự chọn kích thước theo độ dài link
                qr.addData(data.qrUrl);
                qr.make();
                qrBox.innerHTML = qr.createSvgTag({ scalable: true, margin: 8 });
            }
            qrBox.classList.toggle("d-none", !data.qrUrl);
            document.getElementById("bank-no-tunnel").classList.toggle("d-none", !!data.qrUrl);
            document.getElementById("bank-local-link").href = data.localUrl;
            document.getElementById("bank-amount").innerText = data.sotien.toLocaleString("en-US") + " đ";
            document.getElementById("bank-status").innerText = "Đang chờ thanh toán...";
            transferModalBox = transferModalBox || new bootstrap.Modal(transferModal);
            transferModalBox.show();
            transferTimer = setInterval(checkTransfer, 2000);
        })
        .catch((err) => {
            console.error(err);
            alert("Không tạo được mã thanh toán, vui lòng thử lại");
            submitBtn.disabled = false;
        });
}

// Điện thoại bấm xác nhận xong thì tự lên đơn hàng
function checkTransfer() {
    fetch("bank-transfer/status")
        .then((res) => res.json())
        .then((data) => {
            if (transferTimer === null) return; // khách đã đóng popup
            if (data.xacnhan) {
                clearInterval(transferTimer);
                transferTimer = null;
                form.submit();
            } else if (data.hethan) {
                clearInterval(transferTimer);
                document.getElementById("bank-status").innerText = "Mã đã hết hạn, hãy đặt lại";
            }
        })
        .catch(() => { }); // mất mạng tạm thời thì lần sau hỏi lại
}

// Đóng popup: chưa tạo đơn nên giỏ hàng vẫn giữ nguyên
transferModal.addEventListener("hidden.bs.modal", function () {
    clearInterval(transferTimer);
    transferTimer = null;
    submitBtn.disabled = false;
});
