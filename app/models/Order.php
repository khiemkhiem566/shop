<?php
class Order extends Model {
    protected static string $table = 'orders';

    public static function findWithItems(int $id): ?array {
        $order = static::find($id);
        if (!$order) return null;
        $items = OrderItem::forOrder($id);
        $products = Product::findManyWithImage(array_column($items, 'product_id'));
        foreach ($items as &$item) {
            $item['image'] = $products[(int)$item['product_id']]['image'] ?? null;
        }
        unset($item);
        $order['items'] = $items;
        return $order;
    }

    public static function paginateByUser(int $userId, int $page = 1, int $perPage = 10): array {
        $page = max(1, $page); $perPage = max(1, $perPage); $offset = ($page - 1) * $perPage;
        $count = static::db()->prepare('SELECT COUNT(*) FROM orders WHERE user_id = :uid');
        $count->execute(['uid' => $userId]); $total = (int)$count->fetchColumn();
        $stmt = static::db()->prepare('SELECT * FROM orders WHERE user_id = :uid ORDER BY created_at DESC, id DESC LIMIT :lim OFFSET :off');
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT); $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT); $stmt->bindValue(':off', $offset, PDO::PARAM_INT); $stmt->execute();
        return ['items'=>$stmt->fetchAll(), 'total'=>$total, 'page'=>$page, 'totalPages'=>max(1,(int)ceil($total/$perPage))];
    }

    public static function searchAdmin(array $filters, int $page = 1, int $perPage = 15): array {
        $where = ['1=1']; $params = [];
        $status = (string)($filters['status'] ?? '');
        if ($status !== '' && array_key_exists($status, OrderStatusMachine::TRANSITIONS)) { $where[]='status = :status'; $params['status']=$status; }
        $code = trim((string)($filters['code'] ?? ''));
        if ($code !== '') { $where[]='(code LIKE :code OR receiver_name LIKE :receiver)'; $params['code']='%'.$code.'%'; $params['receiver']='%'.$code.'%'; }
        foreach (['date_from'=>'>=', 'date_to'=>'<='] as $key=>$op) {
            $value = (string)($filters[$key] ?? '');
            if ($value !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/',$value)) { $where[]='DATE(created_at) '.$op.' :'.$key; $params[$key]=$value; }
        }
        $whereSql = implode(' AND ', $where); $page=max(1,$page); $perPage=max(1,$perPage); $offset=($page-1)*$perPage;
        $count=static::db()->prepare("SELECT COUNT(*) FROM orders WHERE {$whereSql}"); $count->execute($params); $total=(int)$count->fetchColumn();
        $stmt=static::db()->prepare("SELECT * FROM orders WHERE {$whereSql} ORDER BY created_at DESC, id DESC LIMIT :lim OFFSET :off");
        foreach($params as $k=>$v) $stmt->bindValue(':'.$k,$v);
        $stmt->bindValue(':lim',$perPage,PDO::PARAM_INT); $stmt->bindValue(':off',$offset,PDO::PARAM_INT); $stmt->execute();
        return ['items'=>$stmt->fetchAll(),'total'=>$total,'page'=>$page,'totalPages'=>max(1,(int)ceil($total/$perPage))];
    }
}
