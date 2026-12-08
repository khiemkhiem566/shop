<?php
/** Tập trung toàn bộ quy tắc tính tiền tại một nơi. */
class PricingService {
    public const SHIPPING_FEES = [
        'standard' => 30000,
        'express' => 50000,
    ];
    public const FREE_SHIP_THRESHOLD = 500000;

    /**
     * Tính tiền từ các dòng giỏ hàng đã được CartService xác thực.
     * Không đọc session và không ghi dữ liệu; chỉ truy vấn đọc mã coupon.
     */
    public static function calculate(array $cartLines, ?string $couponCode, string $shippingMethod): array {
        $subtotal = 0.0;
        foreach ($cartLines as $line) {
            $subtotal += max(0, (float)($line['line_total'] ?? 0));
        }

        $errors = [];
        $coupon = null;
        $discount = 0.0;
        $couponCode = strtoupper(trim((string)$couponCode));

        if ($couponCode !== '') {
            $found = Coupon::findByCode($couponCode);
            if ($found === null) {
                $errors[] = 'Mã giảm giá không tồn tại.';
            } elseif ($found['status'] !== 'active') {
                $errors[] = 'Mã giảm giá đã bị tạm ngưng.';
            } else {
                $today = date('Y-m-d');
                if ($today < $found['start_date'] || $today > $found['end_date']) {
                    $errors[] = 'Mã giảm giá đã hết hạn hoặc chưa đến thời gian áp dụng.';
                } elseif ((int)$found['usage_limit'] > 0 && (int)$found['used_count'] >= (int)$found['usage_limit']) {
                    $errors[] = 'Mã giảm giá đã hết lượt sử dụng.';
                } elseif ($subtotal < (float)$found['min_order']) {
                    $errors[] = 'Đơn hàng chưa đạt giá trị tối thiểu ' . format_vnd($found['min_order']) . ' để áp dụng mã này.';
                } else {
                    $coupon = $found;
                }
            }
        }

        if ($coupon !== null) {
            if ($coupon['type'] === 'percent') {
                $discount = $subtotal * ((float)$coupon['value'] / 100);
                if ($coupon['max_discount'] !== null) {
                    $discount = min($discount, (float)$coupon['max_discount']);
                }
            } else {
                $discount = (float)$coupon['value'];
            }
            $discount = min(max(0, $discount), $subtotal);
        }

        $shippingMethod = array_key_exists($shippingMethod, self::SHIPPING_FEES) ? $shippingMethod : 'standard';
        $shippingFee = self::SHIPPING_FEES[$shippingMethod];
        if ($subtotal >= self::FREE_SHIP_THRESHOLD) {
            $shippingFee = 0;
        }

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping_fee' => $shippingFee,
            'total' => max(0, $subtotal - $discount + $shippingFee),
            'coupon' => $coupon,
            'errors' => $errors,
        ];
    }
}
