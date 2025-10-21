<?php
header('Content-Type: application/json');
require_once 'db_connect.php';

// Enable PDO exceptions for better error reporting
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Log all POST data for diagnosis
error_log("POST data received: " . print_r($_POST, true));

$rawInput = file_get_contents('php://input');
error_log("Raw input received: " . $rawInput);

/*if (empty($rawInput)) {
    error_log("Empty input received — skipping JSON decode.");
    echo json_encode([
        'status' => 'error',
        'message' => 'No input received'
    ]);
    exit;
}*/
$data = json_decode($rawInput, true);

// Check for JSON decode errors
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode([
        'status' => 'error',
        'message' => 'JSON decode error: ' . json_last_error_msg()
    ]);
    exit;
}

// Extract parameters
$action = isset($data['action']) ? $data['action'] : null;
$userId = isset($data['userId']) ? $data['userId'] : null;
$clubId = isset($data['clubId']) ? $data['clubId'] : null;




// Retrieve POST parameters
/*$data = json_decode(file_get_contents('php://input'), true);
$action = $_POST['action'] ?? null;
$userId = $_POST['userId'] ?? null;
$clubId = $_POST['clubId'] ?? null;
*/
// Log received parameters
error_log("Parameters - action: $action, userId: $userId, clubId: $clubId");

// Validate presence of all parameters
if (empty($action) || empty($userId) || empty($clubId)) {
    error_log("Missing parameters - one or more are empty.");
    echo json_encode(['status' => 'error', 'message' => 'Invalid or missing parameters: action, userId and clubId are required.']);
    exit;
}

// Optional: If you want to validate numeric userId and clubId, uncomment below later
/*
$userId = filter_var($userId, FILTER_VALIDATE_INT);
$clubId = filter_var($clubId, FILTER_VALIDATE_INT);

if ($userId === false || $clubId === false) {
    error_log("Invalid userId or clubId after validation.");
    echo json_encode(['status' => 'error', 'message' => 'Invalid userId or clubId.']);
    exit;
}
*/

// Determine new status based on action
if ($action === 'approve') {
    $newStatus = 'approved';
} elseif ($action === 'reject') {
    $newStatus = 'rejected';
} else {
    error_log("Invalid action specified: $action");
    echo json_encode(['status' => 'error', 'message' => 'Invalid action specified.']);
    exit;
}

try {
    // Check if member exists with given userId and clubId
    $stmtCheck = $pdo->prepare("SELECT status FROM club_members WHERE user_id = ? AND club_id = ?");
    $stmtCheck->execute([$userId, $clubId]);
    $currentStatus = $stmtCheck->fetchColumn();

    if ($currentStatus === false) {
        error_log("No matching member found in DB for userId=$userId and clubId=$clubId");
        echo json_encode(['status' => 'error', 'message' => 'No matching member found with given userId and clubId.']);
        exit;
    }

    // If status already set, avoid unnecessary update
    if ($currentStatus === $newStatus) {
        echo json_encode(['status' => 'success', 'message' => "Member already $newStatus."]);
        exit;
    }

    // Perform the update
    $stmtUpdate = $pdo->prepare("UPDATE club_members SET status = ? WHERE user_id = ? AND club_id = ?");
    $stmtUpdate->execute([$newStatus, $userId, $clubId]);

    if ($stmtUpdate->rowCount() > 0) {
        echo json_encode(['status' => 'success', 'message' => "Member $newStatus successfully."]);
    } else {
        // Possibly status unchanged or no row matched
        error_log("Update query affected no rows for userId=$userId and clubId=$clubId");
        echo json_encode(['status' => 'error', 'message' => 'No member found to update or status unchanged.']);
    }
} catch (PDOException $e) {
    // Log full error message and stack trace for debugging
    error_log('Database error: ' . $e->getMessage());
    error_log('Stack trace: ' . $e->getTraceAsString());

    echo json_encode(['status' => 'error', 'message' => 'Database error occurred: ' . $e->getMessage()]);
}
?>