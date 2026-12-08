<?php
class Coupon extends Model {
    protected static string $table = 'coupons';

    public static function findByCode(string $code): ?array {
        $stmt = static::db()->prepare('SELECT * FROM coupons WHERE code = :code LIMIT 1');
        $stmt->execute(['code' => strtoupper(trim($code))]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function activeList(): array {
        $today = date('Y-m-d');
        $sql = "SELECT * FROM coupons
                WHERE status = 'active'
                  AND start_date <= :today_start
                  AND end_date >= :today_end
                  AND (usage_limit = 0 OR used_count < usage_limit)
                ORDER BY created_at DESC, id DESC";
        $stmt = static::db()->prepare($sql);
        $stmt->execute(['today_start' => $today, 'today_end' => $today]);
        return $stmt->fetchAll();
    }

    public static function codeExists(string $code, ?int $excludeId = null): bool {
        $sql = 'SELECT COUNT(*) FROM coupons WHERE code = :code';
        $params = ['code' => strtoupper(trim($code))];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }
        $stmt = static::db()->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }
}
