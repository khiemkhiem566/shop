<?php
/**
 * Gắn 20 ảnh sản phẩm thật (ảnh minh họa catalog) đi kèm source vào 20 sản phẩm mẫu.
 * Chạy tại thư mục gốc dự án: php database/seed_buoi4_images.php
 * Có thể chạy lại an toàn: không tạo bản ghi trùng; chỉ thay ảnh đại diện demo.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/core/Database.php';

$pdo = Database::getInstance();
$imageDir = __DIR__ . '/../public/uploads/products/';
$items = [
    'SP0001' => ['smart-x10.jpg', 'Điện thoại Smart X10'],
    'SP0002' => ['smart-x10-pro.jpg', 'Điện thoại Smart X10 Pro'],
    'SP0003' => ['tablet-tabone-10.jpg', 'Máy tính bảng TabOne 10'],
    'SP0004' => ['mini-s.jpg', 'Điện thoại Mini S'],
    'SP0005' => ['tablet-tabone-lite.jpg', 'Máy tính bảng TabOne Lite'],
    'SP0006' => ['ao-so-mi-nam.jpg', 'Áo sơ mi nam dài tay'],
    'SP0007' => ['quan-tay-nam.jpg', 'Quần tây nam công sở'],
    'SP0008' => ['ao-thun-nam.jpg', 'Áo thun nam cổ tròn'],
    'SP0009' => ['ao-khoac-nam.jpg', 'Áo khoác nam chống nước'],
    'SP0010' => ['vay-lien-than.jpg', 'Váy liền thân nữ'],
    'SP0011' => ['ao-kieu-nu.jpg', 'Áo kiểu nữ tay phồng'],
    'SP0012' => ['chan-vay-xep-ly.jpg', 'Chân váy xếp ly'],
    'SP0013' => ['ao-len-nu.jpg', 'Áo len nữ cổ lọ'],
    'SP0014' => ['giay-sneaker.jpg', 'Giày sneaker thể thao nam'],
    'SP0015' => ['giay-cao-got.jpg', 'Giày cao gót nữ 7cm'],
    'SP0016' => ['dep-sandal.jpg', 'Dép sandal nam quai ngang'],
    'SP0017' => ['giay-the-thao-nu.jpg', 'Giày thể thao nữ dệt lưới'],
    'SP0018' => ['noi-com-dien.jpg', 'Nồi cơm điện 1.8L'],
    'SP0019' => ['may-xay-sinh-to.jpg', 'Máy xay sinh tố đa năng'],
    'SP0020' => ['bo-noi-inox.jpg', 'Bộ nồi inox 5 món'],
];

$findProduct = $pdo->prepare('SELECT id FROM products WHERE sku = :sku LIMIT 1');
$deleteOldGenerated = $pdo->prepare("DELETE FROM product_images WHERE product_id = :pid AND file_name LIKE 'seed_%'");
$clearPrimary = $pdo->prepare('UPDATE product_images SET is_primary = 0 WHERE product_id = :pid');
$findImage = $pdo->prepare('SELECT id FROM product_images WHERE product_id = :pid ORDER BY sort_order ASC, id ASC LIMIT 1');
$updateImage = $pdo->prepare('UPDATE product_images SET file_name=:file, original_name=:original, alt_text=:alt, is_primary=1, sort_order=0 WHERE id=:id');
$insertImage = $pdo->prepare('INSERT INTO product_images (product_id,file_name,original_name,alt_text,is_primary,sort_order) VALUES (:pid,:file,:original,:alt,1,0)');

$done = 0;
$missing = [];
$pdo->beginTransaction();
try {
    foreach ($items as $sku => [$file, $alt]) {
        if (!is_file($imageDir . $file)) {
            $missing[] = $file;
            continue;
        }
        $findProduct->execute(['sku' => $sku]);
        $productId = $findProduct->fetchColumn();
        if (!$productId) continue;

        // Dọn ảnh giả do phiên bản seed cũ tạo ra, giữ lại ảnh gallery người dùng tải lên.
        $deleteOldGenerated->execute(['pid' => $productId]);
        $clearPrimary->execute(['pid' => $productId]);
        $findImage->execute(['pid' => $productId]);
        $imageId = $findImage->fetchColumn();
        $data = ['file' => $file, 'original' => $file, 'alt' => $alt];
        if ($imageId) {
            $updateImage->execute($data + ['id' => $imageId]);
        } else {
            $insertImage->execute($data + ['pid' => $productId]);
        }
        $done++;
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $e;
}

echo "Da gan anh dai dien cho {$done}/20 san pham mau.\n";
if ($missing) echo "Anh bi thieu: " . implode(', ', $missing) . "\n";
echo "Tai lai website bang Ctrl+F5 de xem anh.\n";
