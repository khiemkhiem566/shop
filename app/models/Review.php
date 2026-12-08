<?php
class Review extends Model {
    protected static string $table = 'reviews';

    public static function hasReviewed(int $userId, int $productId): bool {
        $stmt = static::db()->prepare('SELECT 1 FROM reviews WHERE user_id = :uid AND product_id = :pid LIMIT 1');
        $stmt->execute(['uid' => $userId, 'pid' => $productId]);
        return (bool)$stmt->fetchColumn();
    }

    // Chi khach co san pham trong don da giao moi duoc danh gia.
    public static function canReview(int $userId, int $productId): bool {
        if (self::hasReviewed($userId, $productId)) return false;
        $sql = "SELECT 1 FROM order_items oi JOIN orders o ON o.id = oi.order_id
                WHERE o.user_id = :uid AND oi.product_id = :pid AND o.status = 'DELIVERED' LIMIT 1";
        $stmt = static::db()->prepare($sql);
        $stmt->execute(['uid' => $userId, 'pid' => $productId]);
        return (bool)$stmt->fetchColumn();
    }

    public static function forProduct(int $productId): array {
        $sql = 'SELECT r.*, u.full_name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.product_id = :pid ORDER BY r.created_at DESC';
        $stmt = static::db()->prepare($sql);
        $stmt->execute(['pid' => $productId]);
        return $stmt->fetchAll();
    }

    public static function summaryForProduct(int $productId): array {
        $stmt = static::db()->prepare('SELECT AVG(rating) AS avg_rating, COUNT(*) AS total FROM reviews WHERE product_id = :pid');
        $stmt->execute(['pid' => $productId]);
        $row = $stmt->fetch();
        return ['avg' => (int)$row['total'] > 0 ? round((float)$row['avg_rating'], 1) : null, 'total' => (int)$row['total']];
    }
}
