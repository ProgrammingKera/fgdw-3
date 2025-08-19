<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Include database connection and functions
include_once '../includes/config.php';
include_once '../includes/functions.php';

// Check if user is a librarian
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'librarian') {
    header('Location: ../index.php');
    exit();
}

$message = '';
$messageType = '';

// Process user approval/rejection
if (isset($_GET['id']) && isset($_GET['action'])) {
    $userId = (int)$_GET['id'];
    $action = $_GET['action'];
    
    if ($action == 'approve') {
        try {
            // Get user details
            $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND approval_status = 'pending'");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows != 1) {
                throw new Exception('User not found or already processed.');
            }
            
            $user = $result->fetch_assoc();
            
            // Approve user
            $updateStmt = $conn->prepare("UPDATE users SET approval_status = 'approved', approved_at = NOW() WHERE id = ?");
            $updateStmt->bind_param("i", $userId);
            
            if ($updateStmt->execute()) {
                // Send notification to user
                $notificationMsg = "Your account has been approved! You can now login using your email or unique ID: {$user['unique_id']}";
                sendNotification($conn, $userId, $notificationMsg);
                
                $message = "User {$user['name']} has been approved successfully.";
                $messageType = "success";
            } else {
                throw new Exception('Error approving user.');
            }
            
        } catch (Exception $e) {
            $message = 'Error approving user: ' . $e->getMessage();
            $messageType = 'danger';
        }
        
    } elseif ($action == 'reject') {
        try {
            // Get user details
            $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND approval_status = 'pending'");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows != 1) {
                throw new Exception('User not found or already processed.');
            }
            
            $user = $result->fetch_assoc();
            
            // Reject user
            $updateStmt = $conn->prepare("UPDATE users SET approval_status = 'rejected', rejected_at = NOW() WHERE id = ?");
            $updateStmt->bind_param("i", $userId);
            
            if ($updateStmt->execute()) {
                // Send notification to user
                $notificationMsg = "Your account registration has been rejected. Please contact the library for more information.";
                sendNotification($conn, $userId, $notificationMsg);
                
                $message = "User {$user['name']} has been rejected.";
                $messageType = "success";
            } else {
                throw new Exception('Error rejecting user.');
            }
            
        } catch (Exception $e) {
            $message = 'Error rejecting user: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// Redirect back to dashboard with message
if (!empty($message)) {
    $_SESSION['dashboard_message'] = $message;
    $_SESSION['dashboard_message_type'] = $messageType;
}

header('Location: dashboard.php');
exit();
?> 