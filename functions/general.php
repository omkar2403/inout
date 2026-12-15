<?php
function getsl(mysqli $conn, string $idCol, string $table): int {
    $allowed = [
        'inout' => 'sl',
        'loc'   => 'id',
        'log'   => 'id',
        'news'  => 'id',
        'roles' => 'id',
        'users' => 'id',
    ];
    if (!isset($allowed[$table]) || $allowed[$table] !== $idCol) {
        throw new InvalidArgumentException("Invalid table/column for getsl: $table.$idCol");
    }
    $result = $conn->query("SELECT MAX(`$idCol`) FROM `$table`");
    $row = $result->fetch_row();
    $maxId = $row && $row[0] !== null ? (int)$row[0] : 0;
    return $maxId + 1;
}

function e(string|int|float|null $value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
