<?php
/**
 * Giỏ hàng chỉ lưu product_id => quantity trong session.
 * Không lưu tên, giá, ảnh hay tồn kho ở đây.
 */
class Cart {
    private const SESSION_KEY = 'cart';

    private static function ensure(): void {
        if (!isset($_SESSION[self::SESSION_KEY]) || !is_array($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = [];
        }
    }

    /** @return array<int,int> */
    public static function items(): array {
        self::ensure();
        $items = [];
        foreach ($_SESSION[self::SESSION_KEY] as $id => $qty) {
            $id = filter_var($id, FILTER_VALIDATE_INT);
            $qty = filter_var($qty, FILTER_VALIDATE_INT);
            if ($id !== false && $id > 0 && $qty !== false && $qty > 0) {
                $items[(int)$id] = (int)$qty;
            }
        }
        $_SESSION[self::SESSION_KEY] = $items;
        return $items;
    }

    public static function add(int $productId, int $qty): void {
        self::ensure();
        if ($productId <= 0) return;
        $items = self::items();
        $items[$productId] = ($items[$productId] ?? 0) + max(1, $qty);
        $_SESSION[self::SESSION_KEY] = $items;
    }

    public static function setQuantity(int $productId, int $qty): void {
        self::ensure();
        if ($productId <= 0) return;
        if ($qty <= 0) {
            self::remove($productId);
            return;
        }
        $items = self::items();
        $items[$productId] = $qty;
        $_SESSION[self::SESSION_KEY] = $items;
    }

    public static function remove(int $productId): void {
        self::ensure();
        $items = self::items();
        unset($items[$productId]);
        $_SESSION[self::SESSION_KEY] = $items;
    }

    public static function clear(): void {
        $_SESSION[self::SESSION_KEY] = [];
    }

    public static function totalQuantity(): int {
        return array_sum(self::items());
    }
}
