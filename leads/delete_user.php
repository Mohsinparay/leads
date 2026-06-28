<?php
include 'config/constants.php';
include 'config/database.php';
requireSuperAdmin();

$database = new Database();
$db = $database->getConnection();
$company_id = getCurrentCompanyId();

if (!isset($_GET['id'])) {
    header("Location: users.php");
    exit;
}

$user_id = $_GET['id'];

// Prevent users from deleting themselves
if ($user_id == getCurrentUserId()) {
    $_SESSION['error'] = "You cannot delete your own account!";
    header("Location: users.php");
    exit;
}

try {
    // Verify user belongs to company before deletion
    $verify_query = "SELECT id FROM users WHERE id = ? AND company_id = ?";
    $verify_stmt = $db->prepare($verify_query);
    $verify_stmt->execute([$user_id, $company_id]);
    
    if ($verify_stmt->fetch()) {
        // Check if user has any leads assigned
        $leads_query = "SELECT COUNT(*) FROM leads WHERE assigned_to = ? AND company_id = ?";
        $leads_stmt = $db->prepare($leads_query);
        $leads_stmt->execute([$user_id, $company_id]);
        $lead_count = $leads_stmt->fetchColumn();
        
        if ($lead_count > 0) {
            $_SESSION['error'] = "Cannot delete user with assigned leads. Please reassign leads first.";
        } else {
            // Delete the user
            $delete_query = "DELETE FROM users WHERE id = ? AND company_id = ?";
            $delete_stmt = $db->prepare($delete_query);
            $delete_stmt->execute([$user_id, $company_id]);
            
            $_SESSION['success'] = "User deleted successfully!";
        }
    } else {
        $_SESSION['error'] = "User not found or access denied!";
    }
    
} catch (Exception $e) {
    $_SESSION['error'] = "Failed to delete user: " . $e->getMessage();
}

header("Location: users.php");
exit;
?>