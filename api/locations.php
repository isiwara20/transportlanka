<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$q = trim((string)($_GET['q'] ?? ''));
$limit = min(12, max(1, (int)($_GET['limit'] ?? 10)));

$curated = [
    'Colombo', 'Colombo 01', 'Colombo 03', 'Colombo 07', 'Negombo', 'Negombo (BIA)',
    'Bandaranaike Intl Airport (BIA)', 'Mattala Airport (HRI)', 'Ratmalana Airport (RML)',
    'Kandy', 'Galle', 'Galle Fort', 'Matara', 'Hikkaduwa', 'Unawatuna', 'Mirissa',
    'Ella', 'Nuwara Eliya', 'Badulla', 'Sigiriya', 'Dambulla', 'Anuradhapura',
    'Polonnaruwa', 'Trincomalee', 'Batticaloa', 'Jaffna', 'Kurunegala', 'Chilaw',
    'Kalutara', 'Bentota', 'Tangalle', 'Yala', 'Udawalawa', 'Hatton', 'Peradeniya',
    'Mount Lavinia', 'Dehiwala', 'Maharagama', 'Nugegoda', 'Wattala', 'Ja-Ela',
    'Katunayake', 'Gampaha', 'Panadura', 'Beruwala', 'Ambalangoda', 'Weligama',
];

$matches = [];
$seen = [];

$push = static function (string $label, string $type = 'city') use (&$matches, &$seen, $limit): void {
    $key = mb_strtolower(trim($label));
    if ($key === '' || isset($seen[$key]) || count($matches) >= $limit) {
        return;
    }
    $seen[$key] = true;
    $matches[] = ['label' => $label, 'type' => $type];
};

if ($q !== '') {
    $needle = mb_strtolower($q);
    foreach ($curated as $city) {
        if (str_contains(mb_strtolower($city), $needle)) {
            $push($city, 'city');
        }
    }

    try {
        $pdo = db();
        $like = '%' . $q . '%';
        $stmt = $pdo->prepare(
            'SELECT DISTINCT base_location AS loc FROM vehicles
             WHERE admin_approved = 1 AND base_location LIKE ?
             UNION
             SELECT DISTINCT district AS loc FROM vehicles
             WHERE admin_approved = 1 AND district LIKE ?
             UNION
             SELECT DISTINCT origin_city AS loc FROM route_trips
             WHERE status IN ("approved","boarding") AND origin_city LIKE ?
             UNION
             SELECT DISTINCT destination_city AS loc FROM route_trips
             WHERE status IN ("approved","boarding") AND destination_city LIKE ?
             LIMIT 20'
        );
        $stmt->execute([$like, $like, $like, $like]);
        foreach ($stmt->fetchAll() as $row) {
            $push((string)$row['loc'], 'fleet');
        }
    } catch (Throwable $e) {
        // curated list alone is enough if DB query fails
    }
} else {
    foreach (array_slice($curated, 0, $limit) as $city) {
        $push($city, 'city');
    }
}

json_response(['success' => true, 'results' => array_values($matches)]);
