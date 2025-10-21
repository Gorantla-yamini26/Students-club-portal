<?php
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);
session_start();
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);
if (!isset($_SESSION['user_id']) && isset($_COOKIE['user_id']) && isset($_COOKIE['user_role'])) {
    $_SESSION['user_id'] = $_COOKIE['user_id'];
    $_SESSION['user_role'] = $_COOKIE['user_role'];
}
//error_log("Session after sync: " . json_encode($_SESSION));
require_once 'db_connect.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');


// Database configuration
$host = 'localhost';
$dbname = 'rvrjc_clubs';
$username = 'root';
$password = '';

/* Connect to database
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}*/

// Check if user is logged in and is a coordinator
function verifyCoordinatorAccess($pdo) {
    error_log("Session check: user_id=" . ($_SESSION['user_id'] ?? 'null') . ", role=" . ($_SESSION['user_role'] ?? 'null'));
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'coordinator') {
        // Check if using token-based auth (for API calls)
        if (isset($_GET['token'])) {
            $token = $_GET['token'];
            $stmt = $pdo->prepare("SELECT id, role FROM users WHERE api_token = ?");
            $stmt->execute([$token]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user || $user['role'] !== 'coordinator') {
                return false;
            }
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            return true;
        }
        
        return false;
    }
    return true;
}

// Get the action parameter
$action = $_GET['action'] ?? $data['action'] ?? '';

// Verify access for all actions except login
if ($action !== 'login' && !verifyCoordinatorAccess($pdo)) {
    echo json_encode(['status' => 'error', 'message' => 'Access denied. Coordinator privileges required.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    

    $action = $data['action'] ?? '';

// Handle different actions
switch ($action) {
    case 'club_info':
        getClubInfo($pdo);
        break;
    case 'stats':
        getStats($pdo);
        break;
    case 'recent_activities':
        getRecentActivities($pdo);
        break;
    case 'upcoming_events':
        getUpcomingEvents($pdo);
        break;
    case 'events':
        getEvents($pdo);
        break;
    case 'event_details':
        getEventDetails($pdo);
        break;
    case 'add_event':
        addEvent($pdo,$data);
        break;
    case 'update_event':
        updateEvent($pdo);
        break;
    case 'delete_event':
        deleteEvent($pdo);
        break;
    case 'members':
        getClubMembers($pdo);
        break;
    case 'all_registrations':
        getAllRegistrations($pdo);
        break;
    case 'event_registrations':
        getEventRegistrations($pdo, $data['event_id'] ?? 0);
        break;
    default:
        echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
        break;
}
}

// Get club information for the coordinator
function getClubInfo($pdo) {
    $coordinatorId = $_SESSION['user_id'];
    
    $stmt = $pdo->prepare("
        SELECT c.id, c.name, c.description, u.name as coordinator_name 
        FROM clubs c 
        JOIN users u ON c.coordinator_id = u.id 
        WHERE c.coordinator_id = ?
    ");
    $stmt->execute([$coordinatorId]);
    $club = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($club) {
        echo json_encode(['status' => 'success', 'club' => $club]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Club not found']);
    }
}

// Get dashboard statistics
function getStats($pdo) {
    $coordinatorId = $_SESSION['user_id'];
    
    // Get club ID for the coordinator
    $stmt = $pdo->prepare("SELECT id FROM clubs WHERE coordinator_id = ?");
    $stmt->execute([$coordinatorId]);
    $club = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$club) {
        echo json_encode(['status' => 'error', 'message' => 'Club not found']);
        return;
    }
    
    $clubId = $club['id'];
    
    // Get total members
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM club_members 
        WHERE club_id = ? AND status = 'approved'
    ");
    $stmt->execute([$clubId]);
    $totalMembers = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Get total events
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM events 
        WHERE club_id = ?
    ");
    $stmt->execute([$clubId]);
    $totalEvents = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Get pending events
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM events 
        WHERE club_id = ? AND status = 'pending'
    ");
    $stmt->execute([$clubId]);
    $pendingEvents = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Get total registrations
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM event_registrations er
        JOIN events e ON er.event_id = e.id
        WHERE e.club_id = ?
    ");
    $stmt->execute([$clubId]);
    $totalRegistrations = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo json_encode([
        'status' => 'success',
        'totalMembers' => $totalMembers,
        'totalEvents' => $totalEvents,
        'pendingEvents' => $pendingEvents,
        'totalRegistrations' => $totalRegistrations
    ]);
}

// Get recent activities
function getRecentActivities($pdo) {
    $coordinatorId = $_SESSION['user_id'];
    
    // Get club ID for the coordinator
    $stmt = $pdo->prepare("SELECT id FROM clubs WHERE coordinator_id = ?");
    $stmt->execute([$coordinatorId]);
    $club = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$club) {
        echo json_encode(['status' => 'error', 'message' => 'Club not found']);
        return;
    }
    
    $clubId = $club['id'];
    
    $stmt = $pdo->prepare("
        SELECT a.*, u.name as user_name 
        FROM activities a 
        JOIN users u ON a.user_id = u.id 
        WHERE a.club_id = ? 
        ORDER BY a.activity_time DESC 
        LIMIT 10
    ");
    $stmt->execute([$clubId]);
    $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['status' => 'success', 'activities' => $activities]);
}

// Get upcoming events
function getUpcomingEvents($pdo) {
    $coordinatorId = $_SESSION['user_id'];
    
    // Get club ID for the coordinator
    $stmt = $pdo->prepare("SELECT id FROM clubs WHERE coordinator_id = ?");
    $stmt->execute([$coordinatorId]);
    $club = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$club) {
        echo json_encode(['status' => 'error', 'message' => 'Club not found']);
        return;
    }
    
    $clubId = $club['id'];
    
    $stmt = $pdo->prepare("
        SELECT e.*, COUNT(er.id) as registration_count 
        FROM events e 
        LEFT JOIN event_registrations er ON e.id = er.event_id 
        WHERE e.club_id = ? AND e.event_date >= CURDATE() 
        GROUP BY e.id 
        ORDER BY e.event_date ASC 
        LIMIT 5
    ");
    $stmt->execute([$clubId]);
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['status' => 'success', 'events' => $events]);
}

// Get all events for the club
function getEvents($pdo) {
    $coordinatorId = $_SESSION['user_id'];
    
    // Get club ID for the coordinator
    $stmt = $pdo->prepare("SELECT id FROM clubs WHERE coordinator_id = ?");
    $stmt->execute([$coordinatorId]);
    $club = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$club) {
        echo json_encode(['status' => 'error', 'message' => 'Club not found']);
        return;
    }
    
    $clubId = $club['id'];
    
    $stmt = $pdo->prepare("
        SELECT e.*, COUNT(er.id) as registration_count 
        FROM events e 
        LEFT JOIN event_registrations er ON e.id = er.event_id 
        WHERE e.club_id = ? 
        GROUP BY e.id 
        ORDER BY e.created_at DESC
    ");
    $stmt->execute([$clubId]);
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['status' => 'success', 'events' => $events]);
}

// Get event details
function getEventDetails($pdo) {
    global $data;
    $eventId = $data['event_id'] ?? 0;
    
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([$eventId]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($event) {
        echo json_encode(['status' => 'success', 'event' => $event]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Event not found']);
    }
}

// Add a new event
function addEvent($pdo,$data) {
    
    $coordinatorId = $_SESSION['user_id'];
    
    // Get club ID for the coordinator
    $stmt = $pdo->prepare("SELECT id FROM clubs WHERE coordinator_id = ?");
    $stmt->execute([$coordinatorId]);
    $club = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$club) {
        echo json_encode(['status' => 'error', 'message' => 'Club not found']);
        return;
    }
    
    $clubId = $club['id'];
    $name = $data['name'] ?? '';
    $description = $data['description'] ?? '';
    $event_date = $data['event_date'] ?? '';
    $event_time = $data['event_time'] ?? '';
    $venue = $data['venue'] ?? '';
    //error_log("Received: title=$title, description=$description, date=$date, time=$time, venue=$venue");
    
    if (empty($name) || empty($description) || empty($event_date) || empty($event_time) || empty($venue)) {
        echo json_encode(['status' => 'error', 'message' => 'All fields are required']);
        return;
    }
    
    // Insert the new event
    $stmt = $pdo->prepare("
        INSERT INTO events (club_id, name, description, event_date, event_time, venue, status, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    
    try {
        $stmt->execute([$clubId, $name, $description, $event_date, $event_time, $venue]);
        $eventId = $pdo->lastInsertId();
        
        // Log activity
        logActivity($pdo, $clubId, $coordinatorId, "Added new event: $name");
        
        echo json_encode(['status' => 'success', 'message' => 'Event added successfully']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to add event: ' . $e->getMessage()]);
    }
}

// Update an event
function updateEvent($pdo) {
    global $data;
    $coordinatorId = $_SESSION['user_id'];
    $eventId = $data['event_id'] ?? 0;
    $name = $data['name'] ?? '';
    $description = $data['description'] ?? '';
    $event_date = $data['event_date'] ?? '';
    $event_time = $data['event_time'] ?? '';
    $venue = $data['venue'] ?? '';
    
    if (empty($eventId) || empty($name) || empty($description) || empty($event_date) || empty($event_time) || empty($venue)) {
        echo json_encode(['status' => 'error', 'message' => 'All fields are required']);
        return;
    }
    
    // Verify the event belongs to the coordinator's club
    $stmt = $pdo->prepare("
        SELECT e.*, c.id as club_id 
        FROM events e 
        JOIN clubs c ON e.club_id = c.id 
        WHERE e.id = ? AND c.coordinator_id = ?
    ");
    $stmt->execute([$eventId, $coordinatorId]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$event) {
        echo json_encode(['status' => 'error', 'message' => 'Event not found or access denied']);
        return;
    }
    
    // Update the event
    $stmt = $pdo->prepare("
        UPDATE events 
        SET name = ?, description = ?, event_date = ?, event_time = ?, venue = ?, updated_at = NOW() 
        WHERE id = ?
    ");
    
    try {
        $stmt->execute([$name, $description, $event_date, $event_time, $venue, $eventId]);
        
        // Log activity
        logActivity($pdo, $event['club_id'], $coordinatorId, "Updated event: $name");
        
        echo json_encode(['status' => 'success', 'message' => 'Event updated successfully']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update event: ' . $e->getMessage()]);
    }
}

// Delete an event
function deleteEvent($pdo) {
    $coordinatorId = $_SESSION['user_id'];
    $eventId = $data['event_id'] ?? 0;
    
    if (empty($eventId)) {
        echo json_encode(['status' => 'error', 'message' => 'Event ID is required']);
        return;
    }
    
    // Verify the event belongs to the coordinator's club
    $stmt = $pdo->prepare("
        SELECT e.*, c.id as club_id 
        FROM events e 
        JOIN clubs c ON e.club_id = c.id 
        WHERE e.id = ? AND c.coordinator_id = ?
    ");
    $stmt->execute([$eventId, $coordinatorId]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$event) {
        echo json_encode(['status' => 'error', 'message' => 'Event not found or access denied']);
        return;
    }
    
    // Delete the event
    $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
    
    try {
        $stmt->execute([$eventId]);
        
        // Log activity
        logActivity($pdo, $event['club_id'], $coordinatorId, "Deleted event: " . $event['name']);
        
        echo json_encode(['status' => 'success', 'message' => 'Event deleted successfully']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to delete event: ' . $e->getMessage()]);
    }
}

// Get club members
function getClubMembers($pdo) {
    $coordinatorId = $_SESSION['user_id'];
    
    // Get club ID for the coordinator
    $stmt = $pdo->prepare("SELECT id FROM clubs WHERE coordinator_id = ?");
    $stmt->execute([$coordinatorId]);
    $club = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$club) {
        echo json_encode(['status' => 'error', 'message' => 'Club not found']);
        return;
    }
    
    $clubId = $club['id'];
    
    $stmt = $pdo->prepare("
        SELECT u.id, u.name, u.email, cm.role, cm.joined_date 
        FROM club_members cm 
        JOIN users u ON cm.user_id = u.id 
        WHERE cm.club_id = ? AND cm.status = 'approved' 
        ORDER BY cm.role, u.name
    ");
    $stmt->execute([$clubId]);
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['status' => 'success', 'members' => $members]);
}

function getEventRegistrations($pdo, $eventId) {
    $stmt = $pdo->prepare("
        SELECT er.*, u.name as student_name, u.email as student_email
        FROM event_registrations er
        JOIN users u ON er.user_id = u.id
        WHERE er.event_id = ?
        ORDER BY er.registration_date DESC
    ");
    $stmt->execute([$eventId]);
    $registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['status' => 'success', 'registrations' => $registrations]);
}

// Get all event registrations for the club
function getAllRegistrations($pdo) {
    $coordinatorId = $_SESSION['user_id'];
    
    // Get club ID for the coordinator
    $stmt = $pdo->prepare("SELECT id FROM clubs WHERE coordinator_id = ?");
    $stmt->execute([$coordinatorId]);
    $club = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$club) {
        echo json_encode(['status' => 'error', 'message' => 'Club not found']);
        return;
    }
    
    $clubId = $club['id'];
    
    $stmt = $pdo->prepare("
        SELECT er.*, e.name as event_title, u.name as student_name, u.email as student_email 
        FROM event_registrations er 
        JOIN events e ON er.event_id = e.id 
        JOIN users u ON er.user_id = u.id 
        WHERE e.club_id = ? 
        ORDER BY er.registration_date DESC
    ");
    $stmt->execute([$clubId]);
    $registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['status' => 'success', 'registrations' => $registrations]);
}

// Helper function to log activities
function logActivity($pdo, $clubId, $userId, $activity) {
    $stmt = $pdo->prepare("
        INSERT INTO activities (club_id, user_id, activity, activity_time) 
        VALUES (?, ?, ?, NOW())
    ");
    $stmt->execute([$clubId, $userId, $activity]);
}
?>