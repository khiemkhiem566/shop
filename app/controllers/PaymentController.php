<?php
class PaymentController extends Controller {
    public function __construct() { Auth::requireLogin(); }
    public function simulate($orderId): void {
        $order=Order::find((int)$orderId);
        if(!$order || (int)$order['user_id']!==(int)Auth::id()) { $this->abort404(); return; }
        if($order['payment_status']!=='UNPAID' || $order['status']==='CANCELLED') { flash('error','Đơn hàng này không ở trạng thái chờ thanh toán.'); $this->redirect('order/detail/'.$orderId); return; }
        $key='payment_ref_'.$orderId;
        if(empty($_SESSION[$key])) $_SESSION[$key]='SIM-'.$order['code'].'-'.bin2hex(random_bytes(4));
        $this->view('payment/simulate',['pageTitle'=>'Giả lập cổng thanh toán','order'=>$order,'transactionRef'=>$_SESSION[$key]]);
    }
    public function callback(): void {
        verify_csrf((string)($_POST['csrf_token']??'')); $id=(int)($_POST['order_id']??0); $ref=(string)($_POST['transaction_ref']??''); $result=($_POST['result']??'')==='success'?'success':'failed';
        $order=Order::find($id); if(!$order || (int)$order['user_id']!==(int)Auth::id()) { $this->abort404(); return; }
        try { PaymentService::handleCallback($id,$ref,$result,(float)$order['total']); flash($result==='success'?'success':'error',$result==='success'?'Thanh toán thành công.':'Thanh toán thất bại. Bạn có thể thử lại.'); }
        catch(Throwable $e) { flash('error','Không thể ghi nhận thanh toán: '.e($e->getMessage())); }
        $this->redirect('order/detail/'.$id);
    }
}
