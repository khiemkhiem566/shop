<?php
class CartController extends Controller {
    public function index(): void {
        $cart = CartService::build();
        if ($cart['adjusted']) {
            flash('error', 'Số lượng một số sản phẩm đã được điều chỉnh theo tồn kho hiện tại.');
        }
        if (!empty($cart['removed'])) {
            flash('error', 'Đã bỏ khỏi giỏ hàng sản phẩm ngừng kinh doanh hoặc không còn tồn tại: ' . e(implode(', ', $cart['removed'])));
        }

        $shippingMethod = in_array($_SESSION['shipping_method'] ?? '', ['standard', 'express'], true)
            ? $_SESSION['shipping_method'] : 'standard';
        $couponCode = (string)($_SESSION['coupon_code'] ?? '');
        $pricing = PricingService::calculate($cart['lines'], $couponCode, $shippingMethod);
        if ($couponCode !== '' && !empty($pricing['errors'])) {
            unset($_SESSION['coupon_code']);
            $couponCode = '';
            $pricing = PricingService::calculate($cart['lines'], null, $shippingMethod);
        }

        $this->view('cart/index', [
            'pageTitle' => 'Giỏ hàng',
            'cart' => $cart,
            'pricing' => $pricing,
            'shippingMethod' => $shippingMethod,
            'couponCode' => $couponCode,
        ]);
    }

    public function add(): void {
        verify_csrf((string)($_POST['csrf_token'] ?? ''));
        $productId = (int)($_POST['product_id'] ?? 0);
        $qty = max(1, (int)($_POST['quantity'] ?? 1));
        $product = Product::find($productId);
        if (!$product || $product['status'] !== 'active') {
            $this->respond(false, 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.', $productId);
            return;
        }
        $stock = max(0, (int)$product['stock']);
        $currentQty = (int)(Cart::items()[$productId] ?? 0);
        if ($stock <= 0) {
            $this->respond(false, 'Sản phẩm đã hết hàng.', $productId);
            return;
        }
        if ($currentQty + $qty > $stock) {
            Cart::setQuantity($productId, $stock);
            $this->respond(true, 'Đã thêm vào giỏ. Số lượng được giới hạn theo tồn kho còn lại: ' . $stock . '.', $productId);
            return;
        }
        Cart::add($productId, $qty);
        $this->respond(true, 'Đã thêm sản phẩm vào giỏ hàng.', $productId);
    }

    public function update(): void {
        verify_csrf((string)($_POST['csrf_token'] ?? ''));
        $productId = (int)($_POST['product_id'] ?? 0);
        $qty = (int)($_POST['quantity'] ?? 0);
        $product = Product::find($productId);
        if (!$product || $product['status'] !== 'active' || $qty <= 0 || (int)$product['stock'] <= 0) {
            Cart::remove($productId);
        } else {
            Cart::setQuantity($productId, min($qty, (int)$product['stock']));
        }
        $this->redirect('cart/index');
    }

    public function remove(): void {
        verify_csrf((string)($_POST['csrf_token'] ?? ''));
        Cart::remove((int)($_POST['product_id'] ?? 0));
        $this->redirect('cart/index');
    }

    public function clear(): void {
        verify_csrf((string)($_POST['csrf_token'] ?? ''));
        Cart::clear();
        unset($_SESSION['coupon_code']);
        $this->redirect('cart/index');
    }

    /** AJAX: xác thực mã giảm giá và tính lại tổng tiền ở máy chủ. */
    public function applyCoupon(): void {
        verify_csrf((string)($_POST['csrf_token'] ?? ''));
        $code = trim((string)($_POST['coupon_code'] ?? ''));
        $shippingMethod = in_array($_POST['shipping_method'] ?? '', ['standard', 'express'], true)
            ? $_POST['shipping_method'] : 'standard';
        $cart = CartService::build();
        $pricing = PricingService::calculate($cart['lines'], $code, $shippingMethod);

        $_SESSION['shipping_method'] = $shippingMethod;
        if ($code === '' || !empty($pricing['errors'])) {
            unset($_SESSION['coupon_code']);
        } else {
            $_SESSION['coupon_code'] = strtoupper($code);
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => empty($pricing['errors']),
            'errors' => $pricing['errors'],
            'subtotal_fmt' => format_vnd($pricing['subtotal']),
            'discount_fmt' => format_vnd($pricing['discount']),
            'shipping_fee' => $pricing['shipping_fee'],
            'shipping_fee_fmt' => format_vnd($pricing['shipping_fee']),
            'total_fmt' => format_vnd($pricing['total']),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function respond(bool $success, string $message, int $productId): void {
        $isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => $success, 'message' => $message, 'cart_count' => Cart::totalQuantity()], JSON_UNESCAPED_UNICODE);
            exit;
        }
        flash($success ? 'success' : 'error', $message);
        $this->redirect('product/detail/' . $productId);
    }
}
