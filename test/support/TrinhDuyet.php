<?php
// Giả lập một trình duyệt: mỗi đối tượng có cookie (phiên đăng nhập) riêng.
class TrinhDuyet
{
    private CurlHandle $curl;
    public int $status = 0;
    public string $location = ''; // nơi bị chuyển hướng đến, rỗng nếu không chuyển hướng
    public string $body = '';

    public function __construct()
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEFILE => '', // bật lưu cookie trong bộ nhớ
            CURLOPT_PROXY => '',
            CURLOPT_TIMEOUT => 30,
        ]);
    }

    public function get(string $duongDan, array $thamSo = []): self
    {
        curl_setopt($this->curl, CURLOPT_HTTPGET, true);
        return $this->gui($duongDan . ($thamSo ? '?' . http_build_query($thamSo) : ''));
    }

    public function post(string $duongDan, array $duLieu = []): self
    {
        return $this->guiPost($duongDan, http_build_query($duLieu));
    }

    public function postJson(string $duongDan, array $duLieu): self
    {
        return $this->guiPost($duongDan, json_encode($duLieu), ['Content-Type: application/json']);
    }

    // Gửi form có kèm file (CURLFile)
    public function postFile(string $duongDan, array $duLieu): self
    {
        return $this->guiPost($duongDan, $duLieu);
    }

    public function json(): array
    {
        $duLieu = json_decode($this->body, true);
        if (!is_array($duLieu)) {
            throw new RuntimeException('Server không trả về JSON: ' . mb_substr(trim($this->body), 0, 300));
        }
        return $duLieu;
    }

    // Nội dung người dùng nhìn thấy, bỏ phần mã JavaScript và CSS
    public function html(): string
    {
        return preg_replace('#<(script|style)\b.*?</\1>#is', '', $this->body);
    }

    private function guiPost(string $duongDan, string|array $noiDung, array $header = []): self
    {
        curl_setopt($this->curl, CURLOPT_POST, true);
        curl_setopt($this->curl, CURLOPT_POSTFIELDS, $noiDung);
        return $this->gui($duongDan, $header);
    }

    private function gui(string $duongDan, array $header = []): self
    {
        curl_setopt($this->curl, CURLOPT_URL, MoiTruong::$url . $duongDan);
        curl_setopt($this->curl, CURLOPT_HTTPHEADER, $header);
        $body = curl_exec($this->curl);
        if ($body === false) {
            throw new RuntimeException('Không gọi được website: ' . curl_error($this->curl));
        }
        $this->body = $body;
        $this->status = curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE);
        $this->location = (string)curl_getinfo($this->curl, CURLINFO_REDIRECT_URL);
        return $this;
    }
}
