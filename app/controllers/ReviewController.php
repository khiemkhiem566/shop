<?php
class ReviewController extends Controller {
    public function __construct() { Auth::requireLogin(); }

    public function store(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Phương thức không được hỗ trợ.'); }
        verify_csrf($_POST['csrf_token'] ?? '');
        $productId = (int)($_POST['product_id'] ?? 0);
        $rating = (int)($_POST['rating'] ?? 0);
        $comment = trim((string)($_POST['comment'] ?? ''));
        if (mb_strlen($comment) > 2000) {
            flash('error', 'Nhận xét không được vượt quá 2.000 ký tự.');
            $this->redirect('product/detail/' . $productId);
        }
        $product = Product::find($productId);
        if (!$product || $product['status'] !== 'active') $this->abort404();
        if ($rating < 1 || $rating > 5) {
            flash('error', 'Vui lòng chọn số sao từ 1 đến 5.');
            $this->redirect('product/detail/' . $productId);
        }
        if (!Review::canReview(Auth::id(), $productId)) {
            flash('error', 'Bạn chỉ có thể đánh giá sản phẩm đã mua và đã nhận hàng; mỗi sản phẩm chỉ đánh giá một lần.');
            $this->redirect('product/detail/' . $productId);
        }
        try {
            Review::insert(['user_id'=>Auth::id(), 'product_id'=>$productId, 'rating'=>$rating, 'comment'=>$comment !== '' ? $comment : null]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                flash('error', 'Bạn đã đánh giá sản phẩm này trước đó.');
                $this->redirect('product/detail/' . $productId);
            }
            throw $e;
        }
        flash('success', 'Cảm ơn bạn đã đánh giá sản phẩm!');
        $this->redirect('product/detail/' . $productId);
    }
}
