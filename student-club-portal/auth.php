<?php
header('Content-Type: application/json');
require_once 'db_connect.php';

$action = $_POST['action'] ?? '';

if ($action === 'register') {
    $name = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = trim($_POST['role'] ?? '');

    if ($role === 'co-ordinator') {
        $role = 'coordinator';
    }

    if (!$name || !$email || !$password || !$role) {
        echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Email already registered.']);
            $pdo->rollBack();
            exit;
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $hashedPassword, $role]);
        $userId = $pdo->lastInsertId();

        if ($role === 'coordinator') {
            $clubName = $name . "'s Club'";
            $stmt = $pdo->prepare("INSERT INTO clubs (name, coordinator_id) VALUES (?, ?)");
            $stmt->execute([$clubName, $userId]);
        }

        $stmt = $pdo->prepare("INSERT INTO user_activities (user_id, activity) VALUES (?, ?)");
        $stmt->execute([$userId, "Registered as a new user."]);

        $pdo->commit();

        // Set a cookie upon successful registration
        setcookie('user_role', $role, time() + 3600, "/");

        echo json_encode(['status' => 'success', 'message' => 'Registration successful!', 'role' => $role]);

    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }

} elseif ($action === 'login') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$email || !$password) {
        echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT id, password, role, email FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {

            setcookie('user_id', $user['id'], time() + 3600, "/");
            setcookie('user_role', $user['role'], time() + 3600, "/");
            setcookie('user_email', $user['email'], time() + 3600, "/");
            if ($user['role'] === 'coordinator') {
                $stmt = $pdo->prepare("SELECT id FROM clubs WHERE coordinator_id = ?");
                $stmt->execute([$user['id']]);
                $club = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($club) {
                    setcookie('club_id', $club['id'], time() + 3600, "/");
                }
            }

            $stmt = $pdo->prepare("INSERT INTO user_activities (user_id, activity) VALUES (?, ?)");
            $stmt->execute([$user['id'], "Logged in."]);
            echo json_encode(['status' => 'success', 'message' => 'Login successful.', 'role' => $user['role'],'user_id' => $user['id']]);
            
        } else {
           
            echo json_encode(['status' => 'error', 'message' => 'Invalid email or password.']);
        }

    } catch (PDOException $e) {
        
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
    
} elseif ($action === 'logout') {
    setcookie('user_id', '', time() - 3600, "/");
    setcookie('user_role', '', time() - 3600, "/");
    setcookie('user_email', '', time() - 3600, "/"); 
    echo json_encode(['status' => 'success', 'message' => 'Logged out successfully.']);
    exit;

} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid action.']);
}
?>
