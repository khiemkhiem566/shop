<?php
class Product extends Model {
    protected static string $table = 'products';

    /** Chỉ các biểu thức do lập trình viên định nghĩa mới được đưa vào ORDER BY. */
    public const SORT_OPTIONS = [
        'newest'     => 'p.created_at DESC, p.id DESC',
        'price_asc'  => 'p.price ASC, p.id DESC',
        'price_desc' => 'p.price DESC, p.id DESC',
        'bestseller' => 'p.sold_count DESC, p.created_at DESC',
    ];

    /**
     * Tìm kiếm + lọc + sắp xếp + phân trang sản phẩm đang bán.
     * Ảnh đại diện được lấy cùng truy vấn bằng LEFT JOIN để tránh N+1.
     * Các giá trị đầu vào đều được bind qua PDO; sort dùng whitelist.
     */
    public static function search(array $filters, int $page = 1, int $perPage = 12): array {
        $where = ["p.status = 'active'"];
        $params = [];

        $keyword = trim((string)($filters['q'] ?? ''));
        if ($keyword !== '') {
            $where[] = '(p.name LIKE :kw1 OR p.sku LIKE :kw2 OR p.description LIKE :kw3)';
            $like = '%' . $keyword . '%';
            $params['kw1'] = $like;
            $params['kw2'] = $like;
            $params['kw3'] = $like;
        }

        $categoryId = filter_var($filters['category'] ?? '', FILTER_VALIDATE_INT);
        if ($categoryId !== false && $categoryId > 0) {
            $where[] = 'p.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }

        $brands = array_values(array_unique(array_filter(
            (array)($filters['brand'] ?? []),
            static fn($brand) => is_scalar($brand) && trim((string)$brand) !== ''
        )));
        if ($brands) {
            $holders = [];
            foreach ($brands as $i => $brand) {
                $key = 'brand' . $i;
                $holders[] = ':' . $key;
                $params[$key] = (string)$brand;
            }
            $where[] = 'p.brand IN (' . implode(', ', $holders) . ')';
        }

        foreach (['price_from' => '>=', 'price_to' => '<='] as $key => $operator) {
            $value = $filters[$key] ?? '';
            if ($value !== '' && is_numeric($value) && (float)$value >= 0) {
                $where[] = 'p.price ' . $operator . ' :' . $key;
                $params[$key] = (float)$value;
            }
        }

        $whereSql = implode(' AND ', $where);
        $sortKey = (string)($filters['sort'] ?? 'newest');
        $orderBy = self::SORT_OPTIONS[$sortKey] ?? self::SORT_OPTIONS['newest'];
        $page = max(1, $page);
        $perPage = max(1, min(48, $perPage));

        $countStmt = static::db()->prepare("SELECT COUNT(*) FROM products p WHERE {$whereSql}");
        $countStmt->execute($params);
        Database::$queryCount++;
        $total = (int)$countStmt->fetchColumn();
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT p.*, pi.file_name AS image
                FROM products p
                LEFT JOIN product_images pi
                    ON pi.product_id = p.id AND pi.is_primary = 1
                WHERE {$whereSql}
                ORDER BY {$orderBy}
                LIMIT :limit OFFSET :offset";
        $stmt = static::db()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        Database::$queryCount++;
        $items = $stmt->fetchAll();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
        ];
    }

    /** Danh sách thương hiệu đang có sản phẩm hoạt động để dựng bộ lọc. */
    public static function distinctBrands(): array {
        $sql = "SELECT DISTINCT brand FROM products
                WHERE status = 'active' AND brand IS NOT NULL AND TRIM(brand) <> ''
                ORDER BY brand ASC";
        $stmt = static::db()->query($sql);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }


    /**
     * Lấy nhiều sản phẩm cùng ảnh đại diện trong MỘT truy vấn.
     * Kết quả trả về dạng [product_id => thông tin sản phẩm].
     */
    public static function findManyWithImage(array $ids): array {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $ids),
            static fn($id) => $id > 0
        )));
        if (!$ids) return [];

        $placeholders = [];
        $params = [];
        foreach ($ids as $i => $id) {
            $key = 'id' . $i;
            $placeholders[] = ':' . $key;
            $params[$key] = $id;
        }

        $sql = "SELECT p.*, pi.file_name AS image
                FROM products p
                LEFT JOIN product_images pi
                    ON pi.product_id = p.id AND pi.is_primary = 1
                WHERE p.id IN (" . implode(', ', $placeholders) . ")";
        $stmt = static::db()->prepare($sql);
        $stmt->execute($params);
        Database::$queryCount++;
        $result = [];
        foreach ($stmt->fetchAll() as $row) {
            $result[(int)$row['id']] = $row;
        }
        return $result;
    }

    /** Kiem tra san pham da tung duoc ban; dung de chan xoa lich su don. */
    public static function hasOrderHistory(int $productId): bool {
        $stmt = static::db()->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = :id');
        $stmt->execute(['id' => $productId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public static function skuExists(string $sku, ?int $excludeId = null): bool {
        $sql = 'SELECT COUNT(*) FROM products WHERE sku = :sku';
        $params = ['sku' => $sku];
        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }
        $stmt = static::db()->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }
}
