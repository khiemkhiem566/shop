<?php
function e($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
function base_url(string $path = ''): string { return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/'); }
function asset(string $path): string { return base_url('assets/' . ltrim($path, '/')); }
function format_vnd($number): string { return number_format((float)$number, 0, ',', '.') . ' đ'; }
function product_image_url(?string $fileName, string $size = 'thumb'): string {
    if (empty($fileName)) return asset('img/no-image.png');
    $folder = $size === 'full' ? 'uploads/products/' : 'uploads/products/thumbs/';
    $diskPath = __DIR__ . '/../../public/' . $folder . basename($fileName);
    if (!is_file($diskPath)) return asset('img/no-image.png');
    return base_url($folder . rawurlencode(basename($fileName)));
}
function product_card_html(array $product): string {
    $url=e(base_url('product/detail/'.(int)$product['id']));
    $img=e(product_image_url($product['image'] ?? null,'thumb'));
    $name=e($product['name'] ?? 'Sản phẩm'); $price=format_vnd($product['price'] ?? 0);
    $brand=e($product['brand'] ?? '');
    return <<<HTML
<div class="col"><a href="{$url}" class="text-decoration-none text-dark"><div class="card h-100 product-card shadow-sm"><img src="{$img}" class="card-img-top" loading="lazy" alt="{$name}"><div class="card-body d-flex flex-column"><small class="text-muted mb-2">{$brand}</small><h3 class="h6 card-title">{$name}</h3><p class="text-danger fw-bold mt-auto mb-0">{$price}</p></div></div></a></div>
HTML;
}
function csrf_token(): string { if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token']=bin2hex(random_bytes(32)); return $_SESSION['csrf_token']; }
function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="'.e(csrf_token()).'">'; }
function verify_csrf(string $token): void { if(empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'],$token)){http_response_code(419);exit('Phiên làm việc đã hết hạn hoặc yêu cầu không hợp lệ. Vui lòng tải lại trang và thử lại.');} }
function flash(string $key, ?string $message=null, string $type='success'): ?array { if($message!==null){$_SESSION['flash'][$key]=['message'=>$message,'type'=>$type];return null;} if(!empty($_SESSION['flash'][$key])){$data=$_SESSION['flash'][$key];unset($_SESSION['flash'][$key]);return $data;}return null; }


/** Tạo URL tìm kiếm và giữ nguyên các tham số GET hiện tại. */
function query_url(array $override = [], string $basePath = 'product/search'): string {
    $params = array_merge($_GET, $override);
    unset($params['url']); // Tham số router nội bộ không cần xuất hiện trên URL tìm kiếm.
    $params = array_filter($params, static fn($value) => $value !== '' && $value !== null && $value !== []);
    $query = http_build_query($params);
    return base_url($basePath) . ($query !== '' ? '?' . $query : '');
}

/** Thanh phân trang Bootstrap, tự giữ mọi điều kiện lọc/sắp xếp trên URL. */
function pagination_html(int $page, int $totalPages, string $basePath = 'product/search'): string {
    if ($totalPages <= 1) return '';
    $page = max(1, min($page, $totalPages));
    $html = '<nav aria-label="Phân trang"><ul class="pagination justify-content-center flex-wrap">';
    $prevDisabled = $page <= 1 ? ' disabled' : '';
    $prevUrl = e(query_url(['page' => max(1, $page - 1)], $basePath));
    $html .= '<li class="page-item' . $prevDisabled . '"><a class="page-link" href="' . $prevUrl . '">&laquo; Trước</a></li>';

    // Hiển thị gọn khi có nhiều trang, vẫn có trang đầu/cuối và dấu ...
    $pages = [1];
    for ($i = max(2, $page - 2); $i <= min($totalPages - 1, $page + 2); $i++) $pages[] = $i;
    if ($totalPages > 1) $pages[] = $totalPages;
    $pages = array_values(array_unique($pages));
    $last = 0;
    foreach ($pages as $number) {
        if ($last && $number > $last + 1) $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        $active = $number === $page ? ' active' : '';
        $url = e(query_url(['page' => $number], $basePath));
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . $url . '">' . $number . '</a></li>';
        $last = $number;
    }
    $nextDisabled = $page >= $totalPages ? ' disabled' : '';
    $nextUrl = e(query_url(['page' => min($totalPages, $page + 1)], $basePath));
    $html .= '<li class="page-item' . $nextDisabled . '"><a class="page-link" href="' . $nextUrl . '">Sau &raquo;</a></li>';
    return $html . '</ul></nav>';
}


/** Hien thi nhan trang thai don hang theo mau Bootstrap. */
function order_status_badge(string $status): string {
    $labels = [
        'PENDING' => ['Chờ xác nhận', 'warning'],
        'CONFIRMED' => ['Đã xác nhận', 'info'],
        'SHIPPING' => ['Đang giao', 'primary'],
        'DELIVERED' => ['Đã giao', 'success'],
        'CANCELLED' => ['Đã hủy', 'secondary'],
    ];
    [$label, $color] = $labels[$status] ?? [$status, 'secondary'];
    return '<span class="badge text-bg-' . $color . '">' . e($label) . '</span>';
}
