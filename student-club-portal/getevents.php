<?php
header('Content-Type: application/json');
require_once 'db_connect.php'; // Make sure this connection file exists

try {
    // Only fetch events that are approved
    $stmt = $pdo->prepare("SELECT * FROM events WHERE status='approved' ORDER BY event_date ASC");
    $stmt->execute();
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['status' => 'success', 'events' => $events]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
