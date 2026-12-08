<?php
class AdminInventoryController extends AdminController {
    private const LOW_STOCK_THRESHOLD=5;
    public function index(): void {
        $low=isset($_GET['low_stock']);
        $sql="SELECT p.*,pi.file_name AS image FROM products p LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1 WHERE p.status='active'";
        if($low) $sql.=' AND p.stock < '.self::LOW_STOCK_THRESHOLD;
        $sql.=' ORDER BY p.stock ASC,p.name ASC';
        $products=Database::getInstance()->query($sql)->fetchAll();
        $this->view('admin/inventory/index',['pageTitle'=>'Quản lý tồn kho','products'=>$products,'lowStockOnly'=>$low,'threshold'=>self::LOW_STOCK_THRESHOLD]);
    }
    public function update(): void {
        verify_csrf((string)($_POST['csrf_token']??'')); $id=(int)($_POST['id']??0); $qty=filter_var($_POST['add_quantity']??null,FILTER_VALIDATE_INT);
        if($id<=0 || $qty===false || $qty<=0 || $qty>100000) { flash('error','Số lượng nhập phải là số nguyên dương hợp lệ.'); $this->redirect('admin/inventory'); return; }
        $stmt=Database::getInstance()->prepare('UPDATE products SET stock=stock+:qty WHERE id=:id'); $stmt->execute(['qty'=>$qty,'id'=>$id]);
        flash($stmt->rowCount()?'success':'error',$stmt->rowCount()?'Đã nhập thêm '.$qty.' sản phẩm vào kho.':'Không tìm thấy sản phẩm để nhập kho.'); $this->redirect('admin/inventory');
    }
}
