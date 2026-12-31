<?php
// News slider and usage charts.
function news_slider(): void {
    $slides = [];
    $labImages = [
        'assets/images/lab-electronics.jpg',
        'assets/images/lab-networking.jpg',
        'assets/images/lab-robotics.jpg',
        'assets/images/lab-students.jpg',
    ];
    $idx = 0;
    foreach (q('SELECT title,body FROM news ORDER BY id DESC LIMIT 5') as $n) {
        $slides[] = ['News', $n['title'], $n['body'], null, $labImages[$idx % count($labImages)]];
        $idx++;
    }
    foreach (q("SELECT id,asset_code,name,category FROM equipment WHERE status<>'RETIRED' ORDER BY created_at DESC,id DESC LIMIT 5") as $m) {
        $img = function_exists('equipment_image') ? equipment_image($m['asset_code']) : null;
        $slides[] = ['New material', $m['name'], $m['category'], (int)$m['id'], $img];
    }
    if (!$slides) return;
    echo '<section class="slider" aria-label="News and new material"><ul>';
    foreach ($slides as [$kind, $title, $text, $id, $img]) {
        echo '<li><div class="slide-body"><small>' . e($kind) . '</small><h2>' . e($title) . '</h2><p>' . e($text) . '</p>'
           . ($id ? '<a href="equipment.php?id=' . $id . '">View item</a>' : '') . '</div>'
           . ($img ? '<img class="slide-img" src="' . e($img) . '" alt="' . e($title) . '">' : '') . '</li>';
    }
    echo '</ul><div class="slider-controls"><button type="button" class="quiet" data-slide="-1" aria-label="Previous">&#8249; Prev</button><button type="button" class="quiet" data-slide="1" aria-label="Next">Next &#8250;</button><button type="button" class="quiet" data-pause>Pause</button></div></section>';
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
