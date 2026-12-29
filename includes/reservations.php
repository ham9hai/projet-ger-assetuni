<?php
// Module A: reservations and loans. Asks Module B about availability.
require_once __DIR__ . '/equipment.php';
const MAX_DAYS = 7;

function to_utc(string $v): DateTime {
    global $config;
    $d = DateTime::createFromFormat('!Y-m-d\TH:i', $v, new DateTimeZone($config['timezone']));
    if (!$d || $d->format('Y-m-d\TH:i') !== $v) throw new DomainException('Enter a valid date and time.');
    return $d->setTimezone(new DateTimeZone('UTC'));
}
function transaction(callable $fn): void {
    global $db;
    $db->beginTransaction();
    try { $fn(); $db->commit(); }
    catch (Throwable $x) { $db->rollBack(); throw $x; }
}
function reservation_create(int $uid, int $eid, string $from, string $to, string $purpose): void {
    $s = to_utc($from); $f = to_utc($to);
    if ($s->getTimestamp() < time() - 300) throw new DomainException('The start cannot be in the past.');
    if ($f <= $s) throw new DomainException('The end must be after the start.');
    if ($f->getTimestamp() - $s->getTimestamp() > MAX_DAYS * 86400) throw new DomainException('Maximum loan is ' . MAX_DAYS . ' days.');
    need($purpose, 500, 'Purpose');
    [$s, $f] = [$s->format('Y-m-d H:i:s'), $f->format('Y-m-d H:i:s')];
    transaction(function () use ($uid, $eid, $s, $f, $purpose) {
        $item = equipment_find($eid, true) ?? throw new DomainException('Item not found.');
        equipment_assert_free($item, $s, $f);
        $dup = q("SELECT COUNT(*) FROM reservations WHERE user_id=? AND equipment_id=? AND status='PENDING' AND start_at<? AND end_at>?", [$uid, $eid, $f, $s])->fetchColumn();
        if ($dup) throw new DomainException('You already have a pending request for those dates.');
        q('INSERT INTO reservations(user_id,equipment_id,start_at,end_at,purpose,created_at) VALUES(?,?,?,?,?,UTC_TIMESTAMP())', [$uid, $eid, $s, $f, $purpose]);
    });
}
function reservation_action(string $action, int $id, array $actor): void {
    $eid = q('SELECT equipment_id FROM reservations WHERE id=?', [$id])->fetchColumn();
    if (!$eid) deny(404);
    transaction(function () use ($action, $id, $actor, $eid) {
        // Always lock equipment first, then reservation, to serialise competing requests.
        $item = equipment_find((int)$eid, true);
        $r = q('SELECT * FROM reservations WHERE id=? FOR UPDATE', [$id])->fetch();
        $staff = in_array($actor['role'], ['manager','admin'], true);
        $own = (int)$r['user_id'] === (int)$actor['id'];
        if ($action === 'cancel') {
            // Students: own PENDING only. Staff may also cancel APPROVED.
            if (!$staff && !$own) deny();
            if (!in_array($r['status'], $staff ? ['PENDING','APPROVED'] : ['PENDING'], true)) throw new DomainException('This request can no longer be cancelled.');
            $new = 'CANCELLED';
        } else {
            if (!$staff) deny();
            $from = ['approve'=>['PENDING'], 'reject'=>['PENDING'], 'checkout'=>['APPROVED'], 'return'=>['CHECKED_OUT','OVERDUE']][$action] ?? deny();
            if (!in_array($r['status'], $from, true)) throw new DomainException('This action is not allowed in the current state.');
            $now = gmdate('Y-m-d H:i:s');
            if ($action === 'approve') {
                if ($r['end_at'] <= $now) throw new DomainException('This request has expired. Reject it instead.');
                equipment_assert_free($item, $r['start_at'], $r['end_at'], $id);
                $new = 'APPROVED';
            } elseif ($action === 'reject') {
                $new = 'REJECTED';
            } elseif ($action === 'checkout') {
                if ($item['status'] !== 'ACTIVE' || $item['item_condition'] === 'DAMAGED')
                    throw new DomainException('The item is not ready for checkout.');
                if ($r['end_at'] <= $now || $r['start_at'] > gmdate('Y-m-d H:i:s', time() + 900))
                    throw new DomainException('Checkout is allowed from 15 minutes before the start until the end.');
                q('INSERT INTO loans(reservation_id,checked_out_by,checked_out_at) VALUES(?,?,UTC_TIMESTAMP())', [$id, $actor['id']]);
                $new = 'CHECKED_OUT';
            } else {
                $cond = post('condition'); $notes = post('notes');
                if (!in_array($cond, ['GOOD','DAMAGED'], true) || strlen($notes) > 500) throw new DomainException('Check the return condition and notes.');
                q('UPDATE loans SET returned_to=?,returned_at=UTC_TIMESTAMP(),return_condition=?,notes=? WHERE reservation_id=?', [$actor['id'], $cond, $notes !== '' ? $notes : null, $id]);
                if ($cond === 'DAMAGED') q("UPDATE equipment SET status='MAINTENANCE', item_condition='DAMAGED' WHERE id=?", [$eid]);
                $new = 'RETURNED';
            }
        }
        if (in_array($action, ['approve','reject'], true))
            q('UPDATE reservations SET status=?,reviewed_by=?,reviewed_at=UTC_TIMESTAMP() WHERE id=?', [$new, $actor['id'], $id]);
        else q('UPDATE reservations SET status=? WHERE id=?', [$new, $id]);
        log_event('RESERVATION_' . strtoupper($action), 'OK', 'reservation', $id);
    });
}
