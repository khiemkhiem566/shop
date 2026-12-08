<?php
abstract class Model {
    protected static string $table = '';
    protected static string $primaryKey = 'id';

    protected static function db(): PDO {
        return Database::getInstance();
    }
    public static function all(string $orderBy = ''): array {
        // $orderBy chỉ dùng với giá trị do lập trình viên định nghĩa, không nhận trực tiếp từ người dùng.
        $sql = 'SELECT * FROM ' . static::$table;
        if ($orderBy !== '') $sql .= ' ORDER BY ' . $orderBy;
        return static::db()->query($sql)->fetchAll();
    }
    public static function find($id): ?array {
        $stmt = static::db()->prepare('SELECT * FROM ' . static::$table . ' WHERE ' . static::$primaryKey . ' = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }
    public static function delete($id): bool {
        $stmt = static::db()->prepare('DELETE FROM ' . static::$table . ' WHERE ' . static::$primaryKey . ' = :id');
        return $stmt->execute(['id' => $id]);
    }
    public static function insert(array $data): int {
        if (!$data) throw new InvalidArgumentException('Dữ liệu thêm mới không được rỗng.');
        $columns = array_keys($data);
        foreach ($columns as $column) {
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $column)) {
                throw new InvalidArgumentException('Tên cột không hợp lệ.');
            }
        }
        $placeholders = array_map(fn($c) => ':' . $c, $columns);
        $sql = 'INSERT INTO ' . static::$table . ' (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $stmt = static::db()->prepare($sql);
        $stmt->execute($data);
        return (int)static::db()->lastInsertId();
    }
    public static function update($id, array $data): bool {
        if (!$data) return false;
        $columns = array_keys($data);
        foreach ($columns as $column) {
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $column)) {
                throw new InvalidArgumentException('Tên cột không hợp lệ.');
            }
        }
        $sets = array_map(fn($c) => $c . ' = :' . $c, $columns);
        $data['pk_value'] = $id;
        $sql = 'UPDATE ' . static::$table . ' SET ' . implode(', ', $sets) . ' WHERE ' . static::$primaryKey . ' = :pk_value';
        return static::db()->prepare($sql)->execute($data);
    }
    public static function count(): int {
        return (int)static::db()->query('SELECT COUNT(*) FROM ' . static::$table)->fetchColumn();
    }
}
