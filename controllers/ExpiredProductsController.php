<?php
class ExpiredProductsController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function getExpiredProducts() {
        try {
            $stmt = $this->db->query("
                SELECT p.*, c.name as category_name,
                       DATEDIFF(p.expiry, CURDATE()) as days_expired
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.expiry IS NOT NULL 
                AND p.expiry <= CURDATE()
                AND p.status = 'active'
                ORDER BY p.expiry DESC, p.name ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("ExpiredProductsController::getExpiredProducts error: " . $e->getMessage());
            return [];
        }
    }

    public function deleteProduct($productId) {
        try {
            // Soft delete or status update usually preferred, but following existing patterns if any.
            // Assuming we might want to mark as 'disposed' or 'inactive'
            $stmt = $this->db->prepare("UPDATE products SET status = 'inactive', notes = CONCAT(COALESCE(notes, ''), '\nMarked as expired/inactive - ', NOW()) WHERE id = ?");
            return $stmt->execute([$productId]);
        } catch(PDOException $e) {
            error_log("ExpiredProductsController::deleteProduct error: " . $e->getMessage());
            return false;
        }
    }
}
?>
