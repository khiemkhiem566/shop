<?php
class Category extends Model {
    protected static string $table = 'categories';
    public static function findBySlug(string $slug): ?array {
        $s=static::db()->prepare('SELECT * FROM categories WHERE slug=:slug LIMIT 1'); $s->execute(['slug'=>$slug]); return $s->fetch() ?: null;
    }
    public static function countProducts(int $id): int { $s=static::db()->prepare('SELECT COUNT(*) FROM products WHERE category_id=:id'); $s->execute(['id'=>$id]); return (int)$s->fetchColumn(); }
    public static function activeList(): array { return static::db()->query("SELECT * FROM categories WHERE status='active' ORDER BY name ASC")->fetchAll(); }
    public static function slugify(string $name): string {
        $s=mb_strtolower(trim($name),'UTF-8'); $map=[];
        $groups=['a'=>'àáạảãâầấậẩẫăằắặẳẵ','e'=>'èéẹẻẽêềếệểễ','i'=>'ìíịỉĩ','o'=>'òóọỏõôồốộổỗơờớợởỡ','u'=>'ùúụủũưừứựửữ','y'=>'ỳýỵỷỹ'];
        foreach($groups as $to=>$chars){foreach(preg_split('//u',$chars,-1,PREG_SPLIT_NO_EMPTY) as $ch)$map[$ch]=$to;}
        $map['đ']='d'; $s=strtr($s,$map); $s=preg_replace('/[^a-z0-9]+/','-',$s); return trim($s,'-');
    }
}
