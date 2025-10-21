<?php
header('Content-Type: application/json');
require_once 'db_connect.php'; // Ensure this file is present and clean

$userEmail = $_COOKIE['user_email'] ?? '';

if (empty($userEmail)) {
    echo json_encode(['status' => 'error', 'message' => 'User not logged in or email cookie missing.']);
    exit;
}

try {
    // 1. Get the coordinator's ID
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND role = 'coordinator'");
    $stmt->execute([$userEmail]);
    $coordinator = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$coordinator) {
        echo json_encode(['status' => 'error', 'message' => 'User not authorized as coordinator.']);
        exit;
    }

    $coordinatorId = $coordinator['id'];

    // 2. Get the specific club details for this coordinator
    $stmt = $pdo->prepare("SELECT id, name FROM clubs WHERE coordinator_id = ?");
    $stmt->execute([$coordinatorId]);
    $club = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$club) {
        echo json_encode([
            'status' => 'success', 
            'clubName' => 'No Club Assigned',
            'members' => [],
            'message' => 'No club found for this coordinator.'
        ]);
        exit;
    }

    $clubId = $club['id'];

    // 3. Get the members for this specific club (Selecting from the correct cm table)
    $stmt = $pdo->prepare("SELECT 
                                u.id AS user_id,
                                u.name, 
                                u.email, 
                                cm.rollNo, 
                                cm.department, 
                                cm.year, 
                                cm.section, 
                                cm.status
                         FROM users u
                         JOIN club_members cm ON u.id = cm.user_id
                         WHERE cm.club_id = ?");
    $stmt->execute([$clubId]);
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. Send successful data response
    echo json_encode([
        'status' => 'success',
        'clubId' => $club['id'],
        'clubName' => $club['name'],
        'members' => $members
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    exit;
} catch (\Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Internal Server Error: ' . $e->getMessage()]);
    exit;
}

?>