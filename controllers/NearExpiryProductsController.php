<?php
class NearExpiryProductsController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function getNearExpiryProducts() {
        try {
            $stmt = $this->db->query("
                SELECT p.*, c.name as category_name,
                       DATEDIFF(p.expiry, CURDATE()) as days_to_expiry,
                       CASE 
                           WHEN DATEDIFF(p.expiry, CURDATE()) <= 0 THEN 'expired'
                           WHEN DATEDIFF(p.expiry, CURDATE()) <= 1 THEN 'critical'
                           WHEN DATEDIFF(p.expiry, CURDATE()) <= 3 THEN 'warning'
                           ELSE 'normal'
                       END as expiry_status
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.expiry IS NOT NULL 
                AND p.expiry <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                AND p.expiry > CURDATE()
                AND p.status = 'active'
                ORDER BY p.expiry ASC, p.name ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("NearExpiryProductsController::getNearExpiryProducts error: " . $e->getMessage());
            return [];
        }
    }

    public function markDiscount($productId, $discountPrice) {
        try {
            $stmt = $this->db->prepare("UPDATE products SET discount_price = ?, notes = CONCAT(COALESCE(notes, ''), '\nMarked for discount due to near expiry - ', NOW()) WHERE id = ?");
            return $stmt->execute([$discountPrice, $productId]);
        } catch(PDOException $e) {
            error_log("NearExpiryProductsController::markDiscount error: " . $e->getMessage());
            return false;
        }
    }

    public function extendExpiry($productId, $newExpiry) {
        try {
            $stmt = $this->db->prepare("UPDATE products SET expiry = ? WHERE id = ?");
            return $stmt->execute([$newExpiry, $productId]);
        } catch(PDOException $e) {
            error_log("NearExpiryProductsController::extendExpiry error: " . $e->getMessage());
            return false;
        }
    }
}
?>
