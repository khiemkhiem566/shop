<?php
class User extends Model {
 protected static string $table='users';
 public static function findByEmail(string $email): ?array { $st=static::db()->prepare('SELECT * FROM users WHERE email=:email LIMIT 1');$st->execute(['email'=>$email]);$r=$st->fetch();return $r?:null; }
}
