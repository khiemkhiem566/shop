<?php
class OrderController extends Controller {
    public function __construct() { Auth::requireLogin(); }
    public function history(): void {
        $page=max(1,(int)($_GET['page']??1)); $result=Order::paginateByUser((int)Auth::id(),$page,10);
        $this->view('order/history',['pageTitle'=>'Đơn hàng của tôi','result'=>$result]);
    }
    public function detail($id): void {
        $order=Order::findWithItems((int)$id);
        if(!$order || (int)$order['user_id']!==(int)Auth::id()) { $this->abort404(); return; }
        $this->view('order/detail',['pageTitle'=>'Chi tiết đơn hàng '.$order['code'],'order'=>$order,'logs'=>OrderStatusLog::forOrder((int)$id),'payments'=>Payment::forOrder((int)$id)]);
    }
    public function cancel($id): void {
        verify_csrf((string)($_POST['csrf_token']??'')); $order=Order::find((int)$id);
        if(!$order || (int)$order['user_id']!==(int)Auth::id()) { $this->abort404(); return; }
        if ($order['status'] !== 'PENDING') {
            flash('error','Chỉ có thể hủy đơn khi đơn đang ở trạng thái chờ xác nhận.');
            $this->redirect('order/detail/'.$id);
            return;
        }
        try { OrderService::changeStatus((int)$id,'CANCELLED',Auth::id(),'Khách tự hủy đơn'); flash('success','Đã hủy đơn hàng. Số lượng sản phẩm đã được hoàn lại kho.'); }
        catch(Throwable $e) { flash('error','Không thể hủy đơn: '.e($e->getMessage())); }
        $this->redirect('order/detail/'.$id);
    }
}
