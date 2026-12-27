<?php
ob_start();

require_once __DIR__ . '/../config/database.php';

ob_end_clean();

$format = $_GET['format'] ?? 'json';

$stmt = $pdo->prepare(
    "SELECT u.id, u.name,
            p.university, p.department,
            p.graduation_year, p.job_title,
            p.company, p.bio
     FROM users u
     LEFT JOIN profiles p ON p.user_id = u.id
     WHERE u.role = 'mentor'
       AND u.is_active = 1
     ORDER BY u.name ASC"
);

$stmt->execute();
$mentors = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($format === 'xml') {

    header('Content-Type: application/xml; charset=utf-8');

    $xml = '<?xml version="1.0" encoding="UTF-8"?>';
    $xml .= '<mentors>';

    foreach ($mentors as $mentor) {
        $xml .= '<mentor>';

        foreach ($mentor as $key => $value) {
            $xml .= '<' . $key . '>';
            $xml .= htmlspecialchars(
                (string) ($value ?? ''),
                ENT_XML1 | ENT_QUOTES,
                'UTF-8'
            );
            $xml .= '</' . $key . '>';
        }

        $xml .= '</mentor>';
    }

    $xml .= '</mentors>';

    echo $xml;

} else {

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(
        $mentors,
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
    );
}
