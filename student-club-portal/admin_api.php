<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'db_connect.php';
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);
$action = $data['action'] ?? ($_GET['action'] ?? ($_POST['action'] ?? ''));

$userRole = $_COOKIE['user_role'] ?? '';
$userEmail = $_COOKIE['user_email'] ?? '';

// Allow public access to approved_events and register_event
$publicActions = ['approved_events', 'register_event'];

if (!in_array($action, $publicActions) && $userRole !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit;
}

// Optional: fetch user ID from email
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$userEmail]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$userId = $user['id'] ?? 0;

//$action = $_GET['action'] ?? ($_POST['action'] ?? '');

switch ($action) {
    case 'stats':
        getStatistics();
        break;
    case 'recent_activities':
        getRecentActivities();
        break;
    case 'pending_approvals':
        getPendingApprovals();
        break;
    case 'users':
        getUsers();
        break;
    case 'clubs':
        getClubs();
        break;
    case 'events':
        getEvents();
        break;
    case 'reports':
        getReports();
        break;
    case 'approve_event':
        approveEvent();
        break;
    case 'reject_event':
        rejectEvent();
        break;
    case 'get_user_details':
        getUserDetails($data['user_id'] ?? 0);
        break;
    case 'get_club_details':
        getClubDetails($data['club_id'] ?? 0);
        break;
    case 'event_details':
        getEventDetails($data['event_id'] ?? 0);
        break;
    case 'approved_events':
        getApprovedEvents();
        break;
    case 'register_event':
        registerEvent();
        break;
     default:
        echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
        break;
}

function getStatistics() {
    global $pdo;
    
    try {
        // Total users
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
        $totalUsers = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Total clubs
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM clubs");
        $totalClubs = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Pending events
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM events WHERE status = 'pending'");
        $pendingEvents = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Total registrations
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM event_registrations");
        $totalRegistrations = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        echo json_encode([
            'status' => 'success',
            'totalUsers' => $totalUsers,
            'totalClubs' => $totalClubs,
            'pendingEvents' => $pendingEvents,
            'totalRegistrations' => $totalRegistrations
        ]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function getRecentActivities() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("
            SELECT u.name as user_name, u.email as user_email, a.activity, a.activity_time 
            FROM user_activities a 
            JOIN users u ON a.user_id = u.id 
            ORDER BY a.activity_time DESC 
            LIMIT 10
        ");
        $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['status' => 'success', 'activities' => $activities]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function getPendingApprovals() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("
            SELECT e.*, c.name as club_name 
            FROM events e 
            JOIN clubs c ON e.club_id = c.id 
            WHERE e.status = 'pending' 
            ORDER BY e.created_at DESC
        ");
        $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['status' => 'success', 'events' => $events]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function getUsers() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['status' => 'success', 'users' => $users]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function getClubs() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("
            SELECT c.*, 
                   u.name as coordinator_name,
                   (SELECT COUNT(*) FROM club_members WHERE club_id = c.id) as member_count
            FROM clubs c
            LEFT JOIN users u ON c.coordinator_id = u.id
            ORDER BY c.name
        ");
        $clubs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['status' => 'success', 'clubs' => $clubs]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function getEvents() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("
            SELECT e.*, c.name as club_name,
                   (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id) as registration_count
            FROM events e 
            JOIN clubs c ON e.club_id = c.id 
            ORDER BY e.created_at DESC
        ");
        $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['status' => 'success', 'events' => $events]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
function getEventDetails($eventId) {
    global $pdo;

    try {
        $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
        $stmt->execute([$eventId]);
        $event = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($event) {
            echo json_encode(['status' => 'success', 'event' => $event]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Event not found']);
        }
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
function getApprovedEvents() {
    global $pdo;
    $stmt = $pdo->query("
        SELECT e.id, e.name, e.description, e.event_date, e.event_time, e.venue, c.name as club_name
        FROM events e
        JOIN clubs c ON e.club_id = c.id
        WHERE e.status = 'approved'
        ORDER BY e.event_date ASC
    ");
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['status' => 'success', 'events' => $events]);
}

function registerEvent() {
    global $pdo, $data;
    $stmt = $pdo->prepare("
        INSERT INTO event_registrations 
        (event_id, name, email, phone, roll_no, department, year, team_members, special_requirements, registration_date) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([
        $data['event_id'],
        $data['name'],
        $data['email'],
        $data['phone'],
        $data['roll_no'],
        $data['department'],
        $data['year'],
        $data['team_members'],
        $data['special_requirements']
    ]);
    echo json_encode(['status' => 'success', 'message' => 'Registration successful']);
}

function getReports() {
    global $pdo;
    
    try {
        // User counts by role
        $stmt = $pdo->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
        $roleCount = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $roleCount[$row['role']] = $row['count'];
        }
        
        // Club memberships
        $stmt = $pdo->query("
            SELECT c.name, COUNT(cm.user_id) as member_count
            FROM clubs c
            LEFT JOIN club_members cm ON c.id = cm.club_id
            GROUP BY c.id
            ORDER BY member_count DESC
        ");
        $clubMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Event registrations
        $stmt = $pdo->query("
            SELECT e.name AS name, COUNT(er.user_id) as registration_count
            FROM events e
            LEFT JOIN event_registrations er ON e.id = er.event_id
            GROUP BY e.id
            ORDER BY registration_count DESC
        ");
        $eventRegistrations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'status' => 'success',
            'roleCount' => $roleCount,
            'clubMembers' => $clubMembers,
            'eventRegistrations' => $eventRegistrations
        ]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function approveEvent() {
    global $pdo;
    
    $eventId = $_POST['event_id'] ?? 0;
    
    try {
        $stmt = $pdo->prepare("UPDATE events SET status = 'approved' WHERE id = ?");
        $stmt->execute([$eventId]);

        
        // Log activity
        $stmt = $pdo->prepare("INSERT INTO user_activities (user_id, activity) VALUES (?, ?)");
        $stmt->execute([$userId, "Approved event ID: $eventId"]);
        
        echo json_encode(['status' => 'success', 'message' => 'Event approved successfully']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function rejectEvent() {
    global $pdo;
    
    $eventId = $_POST['event_id'] ?? 0;
    
    try {
        $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
        $stmt->execute([$eventId]);
        
        // Log activity
        $stmt = $pdo->prepare("INSERT INTO user_activities (user_id, activity) VALUES (?, ?)");
        $stmt->execute([$userId, "Rejected event ID: $eventId"]);
        
        echo json_encode(['status' => 'success', 'message' => 'Event rejected successfully']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function getUserDetails($userId) {
    global $pdo;

    try {
        $stmt = $pdo->prepare("SELECT id, name, email, role, created_at FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user['role'] === 'student') {
            $stmt = $pdo->prepare("
                SELECT c.name 
                FROM club_members cm 
                JOIN clubs c ON cm.club_id = c.id 
                WHERE cm.user_id = ?
            ");
            $stmt->execute([$userId]);
            $clubs = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $user['clubs_joined'] = $clubs;
        }

        if ($user['role'] === 'coordinator') {
            $stmt = $pdo->prepare("SELECT name FROM clubs WHERE coordinator_id = ?");
            $stmt->execute([$userId]);
            $club = $stmt->fetchColumn();
            $user['coordinator_club'] = $club;
        }

        echo json_encode(['status' => 'success', 'user' => $user]);

    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function getClubDetails($clubId) {
    global $pdo;

    try {
        $stmt = $pdo->prepare("
            SELECT c.*, u.name as coordinator_name
            FROM clubs c
            LEFT JOIN users u ON c.coordinator_id = u.id
            WHERE c.id = ?
        ");
        $stmt->execute([$clubId]);
        $club = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare("
            SELECT u.name 
            FROM club_members cm 
            JOIN users u ON cm.user_id = u.id 
            WHERE cm.club_id = ?
        ");
        $stmt->execute([$clubId]);
        $members = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $club['members'] = $members;

        echo json_encode(['status' => 'success', 'club' => $club]);

    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

?>