<?php
header('Content-Type: application/json');
require_once 'db_connect.php';

$action = $_POST['action'] ?? '';

if ($action === 'join_club') {
    // Get data from the form
    $fullName = trim($_POST['fullName'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $rollNo = trim($_POST['rollNo'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $year = trim($_POST['year'] ?? '');
    $section = trim($_POST['section'] ?? '');
    $reason = trim($_POST['reason'] ?? '');
    $clubId = trim($_POST['clubId'] ?? '');

    // Validate the input
    if (empty($fullName) || empty($email) || empty($phone) || empty($rollNo) || empty($department) || empty($year) || empty($section) || empty($reason) || empty($clubId)) {
        echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
        exit;
    }

    try {
        // Find the user's ID using their email
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            echo json_encode(['status' => 'error', 'message' => 'User not found.']);
            exit;
        }

        $userId = $user['id'];

        // Check if the user is already a member of this club
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM club_members WHERE user_id = ? AND club_id = ?");
        $stmt->execute([$userId, $clubId]);
        if ($stmt->fetchColumn() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'You have already registered for this club.']);
            exit;
        }

        // Insert the new membership request into the database
        $stmt = $pdo->prepare("INSERT INTO club_members (club_id, user_id, status, rollNo, department, year, section, reason) VALUES (?, ?, 'pending', ?, ?, ?, ?, ?)");
        $stmt->execute([$clubId, $userId, $rollNo, $department, $year, $section, $reason]);
        

        echo json_encode(['status' => 'success', 'message' => 'Registration successful!']);

    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid action.']);
}
?>