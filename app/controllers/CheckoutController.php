<?php
class CheckoutController extends Controller {
    public function __construct() { Auth::requireLogin(); }
    public function index(): void {
        $cart=CartService::build();
        if(!$cart['lines']) { flash('error','Giỏ hàng đang trống, không thể thanh toán.'); $this->redirect('cart/index'); return; }
        $shipping=in_array($_SESSION['shipping_method']??'',['standard','express'],true)?$_SESSION['shipping_method']:'standard';
        $coupon=(string)($_SESSION['coupon_code']??'');
        $pricing=PricingService::calculate($cart['lines'],$coupon,$shipping);
        $this->view('checkout/index',['pageTitle'=>'Thanh toán','cart'=>$cart,'pricing'=>$pricing,'shippingMethod'=>$shipping,'user'=>Auth::user()]);
    }
    public function placeOrder(): void {
        verify_csrf((string)($_POST['csrf_token']??''));
        $name=trim((string)($_POST['receiver_name']??'')); $phone=trim((string)($_POST['phone']??'')); $address=trim((string)($_POST['address']??''));
        $shipping=in_array($_POST['shipping_method']??'',['standard','express'],true)?$_POST['shipping_method']:'standard';
        if($name===''||$phone===''||$address==='') { flash('error','Vui lòng điền đầy đủ thông tin người nhận.'); $this->redirect('checkout/index'); return; }
        if(!preg_match('/^[0-9+().\-\s]{8,20}$/',$phone)) { flash('error','Số điện thoại không hợp lệ.'); $this->redirect('checkout/index'); return; }
        $cart=CartService::build(); if(!$cart['lines']) { flash('error','Giỏ hàng đang trống.'); $this->redirect('cart/index'); return; }
        try { $id=OrderService::placeOrder((int)Auth::id(),$cart['lines'],(string)($_SESSION['coupon_code']??''),$shipping,['receiver_name'=>$name,'phone'=>$phone,'address'=>$address]); }
        catch(Throwable $e) { flash('error','Không thể đặt hàng: '.e($e->getMessage())); $this->redirect('checkout/index'); return; }
        Cart::clear(); unset($_SESSION['coupon_code'],$_SESSION['shipping_method']); $this->redirect('checkout/success/'.$id);
    }
    public function success($id): void {
        $order=Order::findWithItems((int)$id);
        if(!$order || (int)$order['user_id']!==(int)Auth::id()) { $this->abort404(); return; }
        $this->view('checkout/success',['pageTitle'=>'Đặt hàng thành công','order'=>$order]);
    }
}
