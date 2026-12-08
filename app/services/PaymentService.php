<?php
class PaymentService {
    /** UNIQUE(transaction_ref) giup callback lap lai chi duoc ghi nhan mot lan. */
    public static function handleCallback(int $orderId, string $transactionRef, string $status, float $amount): void {
        $status=$status==='success'?'success':'failed';
        $ref=trim($transactionRef);
        if($ref==='' || strlen($ref)>100) throw new RuntimeException('Mã giao dịch không hợp lệ.');
        $db=Database::getInstance();
        $orderStmt=$db->prepare('SELECT * FROM orders WHERE id=:id'); $orderStmt->execute(['id'=>$orderId]); $order=$orderStmt->fetch();
        if(!$order) throw new RuntimeException('Đơn hàng không tồn tại.');
        if($order['payment_method']!=='cod' && abs((float)$order['total']-$amount)>0.01) throw new RuntimeException('Số tiền thanh toán không khớp đơn hàng.');
        try {
            $db->prepare('INSERT INTO payments (order_id,method,amount,transaction_ref,status,paid_at) VALUES (:oid,:method,:amount,:ref,:status,NOW())')->execute(['oid'=>$orderId,'method'=>'online','amount'=>$amount,'ref'=>$ref,'status'=>$status]);
        } catch(PDOException $e) {
            if($e->getCode()==='23000') return;
            throw $e;
        }
        if($status==='success') $db->prepare("UPDATE orders SET payment_status='PAID' WHERE id=:id AND payment_status='UNPAID'")->execute(['id'=>$orderId]);
    }
}
