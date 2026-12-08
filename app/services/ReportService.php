<?php
class ReportService {
    public static function revenueByDay(string $from, string $to): array {
        $sql = "SELECT DATE(created_at) AS day, SUM(total) AS revenue, COUNT(*) AS order_count
                FROM orders WHERE status = 'DELIVERED' AND DATE(created_at) BETWEEN :from AND :to
                GROUP BY DATE(created_at) ORDER BY day ASC";
        $stmt = Database::getInstance()->prepare($sql);
        $stmt->execute(['from'=>$from, 'to'=>$to]);
        return $stmt->fetchAll();
    }

    public static function revenueByMonth(int $year): array {
        $sql = "SELECT MONTH(created_at) AS month, SUM(total) AS revenue, COUNT(*) AS order_count
                FROM orders WHERE status = 'DELIVERED' AND YEAR(created_at) = :year
                GROUP BY MONTH(created_at) ORDER BY month ASC";
        $stmt = Database::getInstance()->prepare($sql);
        $stmt->execute(['year'=>$year]);
        return $stmt->fetchAll();
    }

    public static function ordersByStatus(): array {
        return Database::getInstance()->query('SELECT status, COUNT(*) AS total FROM orders GROUP BY status')->fetchAll();
    }

    public static function topSellingProducts(int $limit = 5): array {
        $limit = max(1, min(20, $limit));
        $sql = 'SELECT p.id, p.name, p.sold_count, pi.file_name AS image FROM products p LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1 WHERE p.sold_count>0 ORDER BY p.sold_count DESC LIMIT :limit';
        $stmt = Database::getInstance()->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function lowStockProducts(int $threshold = 5, int $limit = 10): array {
        $sql = "SELECT p.id, p.name, p.stock, pi.file_name AS image FROM products p
                LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1
                WHERE p.status='active' AND p.stock < :threshold ORDER BY p.stock ASC LIMIT :limit";
        $stmt = Database::getInstance()->prepare($sql);
        $stmt->bindValue(':threshold', max(0,$threshold), PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1,min(50,$limit)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function customerStats(): array {
        $sql = "SELECT u.id,u.full_name,u.email,u.created_at,COUNT(DISTINCT o.id) AS order_count,
                       COALESCE(SUM(CASE WHEN o.status='DELIVERED' THEN o.total ELSE 0 END),0) AS total_spent
                FROM users u LEFT JOIN orders o ON o.user_id=u.id WHERE u.role='customer'
                GROUP BY u.id,u.full_name,u.email,u.created_at ORDER BY total_spent DESC,u.created_at DESC";
        return Database::getInstance()->query($sql)->fetchAll();
    }

    public static function customerOrderHistory(int $userId): array {
        $stmt=Database::getInstance()->prepare('SELECT * FROM orders WHERE user_id=:uid ORDER BY created_at DESC');
        $stmt->execute(['uid'=>$userId]);
        return $stmt->fetchAll();
    }

    public static function imageAudit(): array {
        $db=Database::getInstance();
        $noImageCount=(int)$db->query('SELECT COUNT(*) FROM products p WHERE NOT EXISTS (SELECT 1 FROM product_images pi WHERE pi.product_id=p.id)')->fetchColumn();
        $fewImageSql="SELECT * FROM (SELECT p.id,p.name,(SELECT COUNT(*) FROM product_images pi WHERE pi.product_id=p.id) AS image_count FROM products p WHERE p.status='active') t WHERE t.image_count<2 ORDER BY t.image_count ASC,t.name ASC";
        $fewImageProducts=$db->query($fewImageSql)->fetchAll();
        $allImages=$db->query('SELECT pi.id,pi.product_id,pi.file_name,p.name AS product_name FROM product_images pi JOIN products p ON p.id=pi.product_id')->fetchAll();
        $missing=[];
        foreach($allImages as $img) {
            $safeName=basename((string)$img['file_name']);
            $main=__DIR__.'/../../public/uploads/products/'.$safeName;
            $thumb=__DIR__.'/../../public/uploads/products/thumbs/'.$safeName;
            if (!is_file($main) || !is_file($thumb)) $missing[]=$img;
        }
        return ['no_image_count'=>$noImageCount,'few_image_products'=>$fewImageProducts,'missing_file_products'=>$missing,'total_images'=>count($allImages)];
    }
}
