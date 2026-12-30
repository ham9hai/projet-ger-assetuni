<?php
// News slider and usage charts.
function news_slider(): void {
    $slides = [];
    foreach (q('SELECT title,body FROM news ORDER BY id DESC LIMIT 5') as $n) $slides[] = ['News', $n['title'], $n['body'], null];
    foreach (q("SELECT id,name,category FROM equipment WHERE status<>'RETIRED' ORDER BY created_at DESC,id DESC LIMIT 5") as $m) $slides[] = ['New material', $m['name'], $m['category'], (int)$m['id']];
    if (!$slides) return;
    echo '<section class="slider" aria-label="News and new material"><ul>';
    foreach ($slides as [$kind, $title, $text, $id])
        echo '<li><small>' . $kind . '</small><h2>' . e($title) . '</h2><p>' . e($text) . '</p>' . ($id ? '<a href="equipment.php?id=' . $id . '">View item</a>' : '') . '</li>';
    echo '</ul><button type="button" data-slide="-1" aria-label="Previous">&#8249;</button> <button type="button" data-slide="1" aria-label="Next">&#8250;</button> <button type="button" data-pause>Pause</button></section>';
}
// SVG width attributes are used because the CSP blocks inline styles.
function chart(string $title, array $rows): void {
    echo '<figure class="card chart"><figcaption>' . e($title) . '</figcaption>';
    if (!$rows) echo '<p>No loans recorded yet.</p>';
    $max = $rows ? max(array_column($rows, 'n')) : 1;
    foreach ($rows as $r)
        echo '<div><span>' . e($r['label']) . ' <b>' . (int)$r['n'] . '</b></span><svg width="100%" height="12" aria-hidden="true"><rect height="12" rx="6" width="' . round($r['n'] * 100 / $max) . '%"/></svg></div>';
    echo '</figure>';
}
function usage_charts(): void {
    $from = 'FROM loans l JOIN reservations r ON r.id=l.reservation_id JOIN equipment e ON e.id=r.equipment_id';
    echo '<div class="grid">';
    chart('Most rented material', q("SELECT CONCAT(e.name,' (',e.asset_code,')') AS label, COUNT(*) AS n $from GROUP BY e.id ORDER BY n DESC LIMIT 5")->fetchAll());
    chart('Most active labs', q("SELECT b.name AS label, COUNT(*) AS n $from JOIN laboratories b ON b.id=e.lab_id GROUP BY b.id ORDER BY n DESC LIMIT 5")->fetchAll());
    echo '</div>';
}
