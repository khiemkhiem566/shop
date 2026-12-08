<?php
class AdminOrderController extends AdminController {
    public function index(): void {
        $filters=['status'=>$_GET['status']??'','code'=>$_GET['code']??'','date_from'=>$_GET['date_from']??'','date_to'=>$_GET['date_to']??''];
        $result=Order::searchAdmin($filters,max(1,(int)($_GET['page']??1)),15);
        $this->view('admin/order/index',['pageTitle'=>'Quản lý đơn hàng','result'=>$result,'filters'=>$filters,'statuses'=>array_keys(OrderStatusMachine::TRANSITIONS)]);
    }
    public function detail($id): void {
        $order=Order::findWithItems((int)$id); if(!$order){flash('error','Đơn hàng không tồn tại.');$this->redirect('admin/order');return;}
        $this->view('admin/order/detail',['pageTitle'=>'Đơn hàng '.$order['code'],'order'=>$order,'logs'=>OrderStatusLog::forOrder((int)$id),'payments'=>Payment::forOrder((int)$id),'nextStates'=>OrderStatusMachine::nextStates($order['status'])]);
    }
    public function changeStatus(): void {
        verify_csrf((string)($_POST['csrf_token']??'')); $id=(int)($_POST['id']??0); $status=(string)($_POST['status']??''); $note=trim((string)($_POST['note']??'')); $order=Order::find($id);
        if(!$order){flash('error','Đơn hàng không tồn tại.');$this->redirect('admin/order');return;}
        if($status==='CANCELLED' && $order['status']==='CONFIRMED' && Auth::role()!=='admin'){flash('error','Chỉ admin mới được hủy đơn đã xác nhận.');$this->redirect('admin/order/detail/'.$id);return;}
        try { OrderService::changeStatus($id,$status,Auth::id(),$note!==''?$note:null); flash('success','Đã cập nhật trạng thái đơn hàng.'); }
        catch(Throwable $e){flash('error','Không thể cập nhật: '.e($e->getMessage()));}
        $this->redirect('admin/order/detail/'.$id);
    }
    public function updateShipping(): void {
        verify_csrf((string)($_POST['csrf_token']??'')); $id=(int)($_POST['id']??0); $order=Order::find($id);
        if(!$order){flash('error','Đơn hàng không tồn tại.');$this->redirect('admin/order');return;}
        Order::update($id,['shipping_carrier'=>mb_substr(trim((string)($_POST['shipping_carrier']??'')),0,100)?:null,'tracking_code'=>mb_substr(trim((string)($_POST['tracking_code']??'')),0,100)?:null]);
        flash('success','Đã cập nhật thông tin vận chuyển.');$this->redirect('admin/order/detail/'.$id);
    }
    public function markRefunded(): void {
        verify_csrf((string)($_POST['csrf_token']??'')); if(Auth::role()!=='admin'){flash('error','Chỉ admin mới được đánh dấu hoàn tiền.');$this->redirect('admin/order');return;}
        $id=(int)($_POST['id']??0); $order=Order::find($id);
        if(!$order || $order['status']!=='CANCELLED' || $order['payment_status']!=='PAID'){flash('error','Chỉ đánh dấu hoàn tiền cho đơn đã hủy và đã thanh toán.');$this->redirect('admin/order/detail/'.$id);return;}
        Order::update($id,['payment_status'=>'REFUNDED']); flash('success','Đã ghi nhận hoàn tiền.');$this->redirect('admin/order/detail/'.$id);
    }
}
