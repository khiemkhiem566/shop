<?php
/**
 * Đọc dữ liệu giỏ hàng từ session, đối chiếu lại CSDL và tính tiền.
 * Giá/tên/ảnh/tồn kho luôn lấy từ CSDL, không lấy từ trình duyệt.
 */
class CartService {
    public static function build(): array {
        $items = Cart::items();
        if (!$items) {
            return ['lines' => [], 'subtotal' => 0.0, 'adjusted' => false, 'removed' => []];
        }

        // Một truy vấn lấy toàn bộ sản phẩm, tránh N+1.
        $products = Product::findManyWithImage(array_keys($items));
        $lines = [];
        $subtotal = 0.0;
        $adjusted = false;
        $removed = [];

        foreach ($items as $productId => $qty) {
            $product = $products[$productId] ?? null;
            if (!$product || $product['status'] !== 'active') {
                Cart::remove((int)$productId);
                $removed[] = $product['name'] ?? ('Sản phẩm #' . $productId);
                continue;
            }

            $stock = max(0, (int)$product['stock']);
            if ($stock <= 0) {
                Cart::remove((int)$productId);
                $removed[] = $product['name'];
                continue;
            }
            if ($qty > $stock) {
                $qty = $stock;
                Cart::setQuantity((int)$productId, $qty);
                $adjusted = true;
            }

            $price = (float)$product['price'];
            $lineTotal = $price * $qty;
            $subtotal += $lineTotal;
            $lines[] = [
                'product_id' => (int)$productId,
                'name' => $product['name'],
                'price' => $price,
                'quantity' => $qty,
                'stock' => $stock,
                'line_total' => $lineTotal,
                'image' => $product['image'] ?? null,
            ];
        }

        return [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'adjusted' => $adjusted,
            'removed' => $removed,
        ];
    }
}
