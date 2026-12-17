<?php
class SizeModel
{
    private $conn;
    public function __construct($conn)
    {
        $this->conn = $conn;
    }
    public function getAll()
    {
        $sql = "SELECT * FROM size";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSizeBySanPham($maSP)
    {
        $sql = "
                SELECT s.masize, s.tensize, ss.soluong
                FROM sanphamsize ss
                JOIN size s ON ss.masize = s.masize
                WHERE ss.masp = ?
            ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$maSP]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function getSizeBySanPham2($maSP)
    {
        $sql = "
            SELECT s.masize, s.tensize, ss.soluong
            FROM sanphamsize ss
            JOIN size s ON ss.masize = s.masize
            WHERE ss.masp = ? AND s.trangthai = 1
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$maSP]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSoLuongSize($maSP, $maSize)
    {
        $sql = "
                SELECT soluong
                FROM sanphamsize
                WHERE masp = ? AND masize = ?
            ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$maSP, $maSize]);
        return $stmt->fetchColumn();
    }

    // Trừ kho, trả về false nếu kho không đủ (kể cả khi 2 khách đặt cùng lúc)
    public function updateSoLuongSanPhamSize_Model($maSP, $maSize, $soLuongTru)
    {
        $sql = "UPDATE sanphamsize 
            SET soluong = soluong - ? 
            WHERE masp = ? AND masize = ? AND soluong >= ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$soLuongTru, $maSP, $maSize, $soLuongTru]);
        return $stmt->rowCount() > 0;
    }

    public function hoanSoLuongSanPhamSize_Model($maSP, $maSize, $soLuongHoan)
    {
        $sql = "UPDATE sanphamsize SET soluong = soluong + ? WHERE masp = ? AND masize = ?";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([$soLuongHoan, $maSP, $maSize]);
    }

    public function getNameById($maSize)
    {
        $sql = "SELECT * FROM size where masize = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$maSize]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function add($tensize) {
        $sql = "INSERT INTO size(tensize, trangthai) VALUES (?, 1)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([$tensize]);
    }
    
    public function delete($id) {
        $sql = "DELETE FROM size WHERE masize = ?";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([$id]);
    }

    public function isInProds($id)
    { 
        $sql = "SELECT masp from sanphamsize WHERE masize = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public function changeStatus($id, $status)
    { 
        $sql = "UPDATE size SET trangthai = ? WHERE masize = ?";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([$status, $id]);
    }
}
