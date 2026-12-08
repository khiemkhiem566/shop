<?php
class OrderService {
    /** Tao don hang va tru ton kho trong mot transaction duy nhat. */
    public static function placeOrder(int $userId, array $cartLines, ?string $couponCode, string $shippingMethod, array $shippingInfo): int {
        if (!$cartLines) throw new RuntimeException('Giỏ hàng trống, không thể đặt hàng.');
        $db=Database::getInstance(); $db->beginTransaction();
        try {
            // Khoa dong ma giam gia trong cung transaction de hai don hang dong thoi
            // khong the cung vuot qua usage_limit.
            if (trim((string)$couponCode) !== '') {
                $couponLock = $db->prepare('SELECT id FROM coupons WHERE code = :code FOR UPDATE');
                $couponLock->execute(['code' => strtoupper(trim((string)$couponCode))]);
                $couponLock->fetch();
            }
            $fresh=[];
            foreach($cartLines as $line) {
                $pid=(int)$line['product_id']; $qty=(int)$line['quantity'];
                if($pid<=0 || $qty<=0) throw new RuntimeException('Số lượng sản phẩm không hợp lệ.');
                $stmt=$db->prepare('SELECT * FROM products WHERE id=:id FOR UPDATE'); $stmt->execute(['id'=>$pid]); $p=$stmt->fetch();
                if(!$p) throw new RuntimeException('Một sản phẩm trong giỏ hàng không còn tồn tại.');
                if($p['status']!=='active') throw new RuntimeException('Sản phẩm “'.$p['name'].'” đã ngừng kinh doanh.');
                if((int)$p['stock']<$qty) throw new RuntimeException('Sản phẩm “'.$p['name'].'” chỉ còn '.$p['stock'].' sản phẩm trong kho.');
                $fresh[$pid]=['product_id'=>$pid,'quantity'=>$qty,'line_total'=>(float)$p['price']*$qty,'product'=>$p];
            }
            $pricing=PricingService::calculate(array_values($fresh),$couponCode,$shippingMethod);
            if(!empty($pricing['errors'])) throw new RuntimeException(implode(' ',$pricing['errors']));
            $code=self::generateOrderCode($db);
            $stmt=$db->prepare("INSERT INTO orders (code,user_id,receiver_name,phone,address,shipping_method,shipping_fee,subtotal,discount,total,coupon_id,payment_method,status,created_at) VALUES (:code,:uid,:receiver,:phone,:address,:ship,:fee,:subtotal,:discount,:total,:coupon,'cod','PENDING',NOW())");
            $stmt->execute(['code'=>$code,'uid'=>$userId,'receiver'=>trim($shippingInfo['receiver_name']),'phone'=>trim($shippingInfo['phone']),'address'=>trim($shippingInfo['address']),'ship'=>$shippingMethod,'fee'=>$pricing['shipping_fee'],'subtotal'=>$pricing['subtotal'],'discount'=>$pricing['discount'],'total'=>$pricing['total'],'coupon'=>$pricing['coupon']['id']??null]);
            $orderId=(int)$db->lastInsertId();
            $itemStmt=$db->prepare('INSERT INTO order_items (order_id,product_id,product_name,price,quantity,line_total) VALUES (:oid,:pid,:name,:price,:qty,:line)');
            $stockStmt=$db->prepare('UPDATE products SET stock=stock-:qty1,sold_count=sold_count+:qty2 WHERE id=:id AND stock>=:qty3');
            foreach($fresh as $pid=>$line) {
                $p=$line['product'];
                $itemStmt->execute(['oid'=>$orderId,'pid'=>$pid,'name'=>$p['name'],'price'=>$p['price'],'qty'=>$line['quantity'],'line'=>$line['line_total']]);
                $stockStmt->execute(['qty1'=>$line['quantity'],'qty2'=>$line['quantity'],'id'=>$pid,'qty3'=>$line['quantity']]);
                if($stockStmt->rowCount()!==1) throw new RuntimeException('Tồn kho vừa thay đổi. Vui lòng kiểm tra lại giỏ hàng.');
            }
            if($pricing['coupon']!==null) $db->prepare('UPDATE coupons SET used_count=used_count+1 WHERE id=:id')->execute(['id'=>$pricing['coupon']['id']]);
            $db->commit(); return $orderId;
        } catch(Throwable $e) { if($db->inTransaction()) $db->rollBack(); throw $e; }
    }

    /** Chuyen trang thai hop le; huy don se hoan kho trong cung transaction. */
    public static function changeStatus(int $orderId, string $newStatus, ?int $changedBy, ?string $note=null): void {
        $db=Database::getInstance(); $db->beginTransaction();
        try {
            $stmt=$db->prepare('SELECT * FROM orders WHERE id=:id FOR UPDATE'); $stmt->execute(['id'=>$orderId]); $order=$stmt->fetch();
            if(!$order) throw new RuntimeException('Đơn hàng không tồn tại.');
            $old=$order['status']; if(!OrderStatusMachine::can($old,$newStatus)) throw new RuntimeException("Không thể chuyển đơn hàng từ {$old} sang {$newStatus}.");
            if($newStatus==='CANCELLED') {
                $items=OrderItem::forOrder($orderId);
                $restore=$db->prepare('UPDATE products SET stock=stock+:qty WHERE id=:pid');
                foreach($items as $item) $restore->execute(['qty'=>(int)$item['quantity'],'pid'=>(int)$item['product_id']]);
            }
            $fields=['status'=>$newStatus];
            if($newStatus==='DELIVERED' && $order['payment_method']==='cod' && $order['payment_status']==='UNPAID') {
                $fields['payment_status']='PAID';
                $db->prepare("INSERT INTO payments (order_id,method,amount,transaction_ref,status,paid_at) VALUES (:oid,'cod',:amount,:ref,'success',CURRENT_TIMESTAMP)")->execute(['oid'=>$orderId,'amount'=>$order['total'],'ref'=>'COD-'.$order['code']]);
            }
            $sets=[]; foreach($fields as $key=>$value) $sets[]="$key=:$key"; $fields['id']=$orderId;
            $db->prepare('UPDATE orders SET '.implode(',',$sets).' WHERE id=:id')->execute($fields);
            $db->prepare('INSERT INTO order_status_logs (order_id,old_status,new_status,changed_by,note,created_at) VALUES (:oid,:old,:new,:by,:note,NOW())')->execute(['oid'=>$orderId,'old'=>$old,'new'=>$newStatus,'by'=>$changedBy,'note'=>$note]);
            $db->commit();
        } catch(Throwable $e) { if($db->inTransaction()) $db->rollBack(); throw $e; }
    }

    private static function generateOrderCode(PDO $db): string {
        $prefix='DH'.date('Ymd'); $stmt=$db->prepare('SELECT COUNT(*) FROM orders WHERE code LIKE :prefix'); $stmt->execute(['prefix'=>$prefix.'%']);
        return $prefix.'-'.str_pad((string)((int)$stmt->fetchColumn()+1),4,'0',STR_PAD_LEFT);
    }
}
