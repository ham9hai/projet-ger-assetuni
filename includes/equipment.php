<?php
// Module B: equipment and availability (source of truth). Becomes Service B later.
function equipment_find(int $id, bool $lock = false): ?array {
    return q('SELECT * FROM equipment WHERE id=?' . ($lock ? ' FOR UPDATE' : ''), [$id])->fetch() ?: null;
}
function equipment_image(string $assetCode): ?string {
    $map = [
        '3DP-' => 'assets/images/3d-printer.jpg',
        'ARD-' => 'assets/images/arduino.jpg',
        'LAP-' => 'assets/images/laptop.jpg',
        'MIC-' => 'assets/images/microscope.jpg',
        'MLT-' => 'assets/images/multimeter.jpg',
        'OSC-' => 'assets/images/oscilloscope.jpg',
        'PRJ-' => 'assets/images/projector.jpg',
        'SWT-' => 'assets/images/network-switch.jpg',
    ];
    foreach ($map as $prefix => $path) {
        if (str_starts_with(strtoupper($assetCode), $prefix)) return $path;
    }
    return null;
}
function equipment_is_borrowed(int $id): bool {
    return (bool)q("SELECT 1 FROM reservations WHERE equipment_id=? AND status IN ('CHECKED_OUT','OVERDUE') LIMIT 1", [$id])->fetchColumn();
}
// SQL expression deriving display availability from operational status and reservations.
function equipment_display_status_sql(string $alias = 'e'): string {
    return "CASE
        WHEN {$alias}.status IN ('MAINTENANCE','RETIRED') THEN {$alias}.status
        WHEN EXISTS(SELECT 1 FROM reservations r WHERE r.equipment_id={$alias}.id AND r.status IN ('CHECKED_OUT','OVERDUE')) THEN 'BORROWED'
        WHEN EXISTS(SELECT 1 FROM reservations r WHERE r.equipment_id={$alias}.id AND r.status='APPROVED' AND r.end_at > UTC_TIMESTAMP()) THEN 'RESERVED'
        ELSE 'AVAILABLE' END";
}
function equipment_display_status(array $item): string {
    if (in_array($item['status'], ['MAINTENANCE','RETIRED'], true)) return $item['status'];
    if (equipment_is_borrowed((int)$item['id'])) return 'BORROWED';
    $reserved = q("SELECT 1 FROM reservations WHERE equipment_id=? AND status='APPROVED' AND end_at > UTC_TIMESTAMP() LIMIT 1", [(int)$item['id']])->fetchColumn();
    return $reserved ? 'RESERVED' : 'AVAILABLE';
}
function equipment_assert_free(array $item, string $start, string $end, int $ignore = 0): void {
    if ($item['status'] !== 'ACTIVE')
        throw new DomainException('This item cannot be reserved: it is ' . strtolower($item['status']) . '.');
    if ($item['item_condition'] === 'DAMAGED')
        throw new DomainException('This item cannot be reserved: it is damaged.');
    if (equipment_is_borrowed((int)$item['id']))
        throw new DomainException('This item cannot be reserved: it is currently borrowed.');
    $n = q("SELECT COUNT(*) FROM reservations WHERE equipment_id=? AND id<>? AND (status='OVERDUE' OR
            (status IN ('APPROVED','CHECKED_OUT') AND start_at < ? AND end_at > ?))", [$item['id'], $ignore, $end, $start])->fetchColumn();
    if ($n) throw new DomainException('This item is already booked for those dates.');
}
