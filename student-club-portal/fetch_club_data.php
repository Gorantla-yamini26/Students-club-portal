<?php
header('Content-Type: application/json');
require_once 'db_connect.php';

try {
    // Get the total count of club members
    $stmt = $pdo->query("SELECT COUNT(*) AS total_members FROM club_members");
    $totalMembers = $stmt->fetch(PDO::FETCH_ASSOC)['total_members'];

    // Get a list of clubs and their member counts
    $stmt = $pdo->query("SELECT c.name, COUNT(cm.id) AS member_count
                         FROM clubs c
                         LEFT JOIN club_members cm ON c.id = cm.club_id
                         GROUP BY c.id");
    $clubMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'totalMembers' => $totalMembers,
        'clubMembers' => $clubMembers
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
?>