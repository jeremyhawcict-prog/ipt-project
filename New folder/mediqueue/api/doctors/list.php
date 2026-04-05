<?php
/**
 * MediQueue — List Doctors API
 * GET ?specialization=&search=&page=1&limit=10
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

// Read params
$specialization = isset($_GET['specialization']) ? sanitize($_GET['specialization']) : '';
$search         = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$page           = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$limit          = isset($_GET['limit']) ? max(1, min(50, (int) $_GET['limit'])) : 10;

// Build WHERE clauses
$where  = ['u.role = :role'];
$params = [':role' => 'doctor'];

$showAll = isset($_GET['all']) && $_GET['all'] == '1';
if (!($showAll && isset($_SESSION['user_role']) && in_array($_SESSION['user_role'], ['admin', 'staff']))) {
    $where[] = 'u.is_active = 1';
}

if ($specialization !== '') {
    $where[]                    = 'dp.specialization = :spec';
    $params[':spec']            = $specialization;
}

if ($search !== '') {
    $where[]                    = '(u.full_name LIKE :search OR dp.specialization LIKE :search2)';
    $params[':search']          = '%' . $search . '%';
    $params[':search2']         = '%' . $search . '%';
}

$whereSql = implode(' AND ', $where);

// Count total
$countSql = "SELECT COUNT(*) AS total
             FROM users u
             LEFT JOIN doctor_profiles dp ON dp.user_id = u.id
             WHERE {$whereSql}";

$stmt  = $pdo->prepare($countSql);
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();

// Paginate
$pagination = paginate($total, $limit, $page);

// Fetch doctors
$sql = "SELECT
            u.id,
            u.full_name,
            u.email,
            u.phone,
            u.is_active,
            u.profile_photo,
            dp.specialization,
            dp.bio,
            dp.years_experience,
            dp.clinic_address,
            dp.consultation_fee,
            dp.available_days,
            dp.consultation_duration,
            COALESCE(r.avg_rating, 0) AS avg_rating,
            COALESCE(r.total_reviews, 0) AS total_reviews
        FROM users u
        LEFT JOIN doctor_profiles dp ON dp.user_id = u.id
        LEFT JOIN (
            SELECT doctor_id,
                   ROUND(AVG(rating), 1) AS avg_rating,
                   COUNT(*) AS total_reviews
            FROM feedback
            GROUP BY doctor_id
        ) r ON r.doctor_id = u.id
        WHERE {$whereSql}
        ORDER BY r.avg_rating DESC, u.full_name ASC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $pagination['per_page'], PDO::PARAM_INT);
$stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->execute();

$doctors = $stmt->fetchAll();

// Decode available_days JSON for each doctor
foreach ($doctors as &$doc) {
    $doc['available_days']    = json_decode($doc['available_days'], true) ?: [];
    $doc['consultation_fee']  = number_format((float) $doc['consultation_fee'], 2);
    $doc['avg_rating']        = (float) $doc['avg_rating'];
    $doc['total_reviews']     = (int) $doc['total_reviews'];
}
unset($doc);

jsonResponse(true, 'Doctors retrieved.', [
    'doctors'    => $doctors,
    'pagination' => $pagination,
]);
?>
