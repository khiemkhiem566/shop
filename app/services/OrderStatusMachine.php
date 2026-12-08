<?php
class OrderStatusMachine {
    public const TRANSITIONS = [
        'PENDING' => ['CONFIRMED','CANCELLED'],
        'CONFIRMED' => ['SHIPPING','CANCELLED'],
        'SHIPPING' => ['DELIVERED'],
        'DELIVERED' => [],
        'CANCELLED' => [],
    ];
    public static function can(string $from, string $to): bool { return in_array($to, self::TRANSITIONS[$from] ?? [], true); }
    public static function nextStates(string $from): array { return self::TRANSITIONS[$from] ?? []; }
}
