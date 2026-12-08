<?php
class ProductController extends Controller {
    public function detail($id): void {
        $product=Product::find((int)$id);
        if(!$product || $product['status']!=='active') $this->abort404();
        $category=Category::find((int)$product['category_id']);
        $images=ProductImage::forProduct((int)$product['id']);
        $sql="SELECT p.*,pi.file_name AS image FROM products p LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1 WHERE p.category_id=:cid AND p.id!=:pid AND p.status='active' ORDER BY p.created_at DESC LIMIT 4";
        $stmt=Database::getInstance()->prepare($sql); $stmt->execute(['cid'=>$product['category_id'],'pid'=>$product['id']]);
        $reviewSummary = Review::summaryForProduct((int)$product['id']);
        $reviews = Review::forProduct((int)$product['id']);
        $canReview = Auth::check() && Review::canReview(Auth::id(), (int)$product['id']);
        $alreadyReviewed = Auth::check() && Review::hasReviewed(Auth::id(), (int)$product['id']);
        $this->view('product/detail',[
            'pageTitle'=>$product['name'], 'product'=>$product, 'category'=>$category,
            'images'=>$images, 'related'=>$stmt->fetchAll(), 'reviewSummary'=>$reviewSummary,
            'reviews'=>$reviews, 'canReview'=>$canReview, 'alreadyReviewed'=>$alreadyReviewed
        ]);
    }


    public function search(): void {
        Database::$queryCount = 0;
        $filters = [
            'q' => trim(is_scalar($_GET['q'] ?? '') ? (string)($_GET['q'] ?? '') : ''),
            'category' => $_GET['category'] ?? '',
            'brand' => $_GET['brand'] ?? [],
            'price_from' => $_GET['price_from'] ?? '',
            'price_to' => $_GET['price_to'] ?? '',
            'sort' => is_scalar($_GET['sort'] ?? 'newest') ? (string)($_GET['sort'] ?? 'newest') : 'newest',
        ];
        if (!is_array($filters['brand'])) $filters['brand'] = [];
        $page = max(1, (int)($_GET['page'] ?? 1));
        $result = Product::search($filters, $page, 12);
        $this->view('product/search', [
            'pageTitle' => 'Tìm kiếm sản phẩm',
            'filters' => $filters,
            'categories' => Category::activeList(),
            'brands' => Product::distinctBrands(),
            'result' => $result,
            'sortLabels' => [
                'newest' => 'Mới nhất',
                'price_asc' => 'Giá tăng dần',
                'price_desc' => 'Giá giảm dần',
                'bestseller' => 'Bán chạy',
            ],
        ]);
    }

}
