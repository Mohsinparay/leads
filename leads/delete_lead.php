<?php
include 'config/constants.php';
include 'config/database.php';
requireSuperAdmin();

$database = new Database();
$db = $database->getConnection();
$company_id = getCurrentCompanyId();

if (!isset($_GET['id'])) {
    header("Location: leads.php");
    exit;
}

$lead_id = $_GET['id'];

try {
    // Verify lead belongs to company before deletion
    $verify_query = "SELECT id FROM leads WHERE id = ? AND company_id = ?";
    $verify_stmt = $db->prepare($verify_query);
    $verify_stmt->execute([$lead_id, $company_id]);
    
    if ($verify_stmt->fetch()) {
        // Delete the lead
        $delete_query = "DELETE FROM leads WHERE id = ? AND company_id = ?";
        $delete_stmt = $db->prepare($delete_query);
        $delete_stmt->execute([$lead_id, $company_id]);
        
        $_SESSION['success'] = "Lead deleted successfully!";
    } else {
        $_SESSION['error'] = "Lead not found or access denied!";
    }
    
} catch (Exception $e) {
    $_SESSION['error'] = "Failed to delete lead: " . $e->getMessage();
}

header("Location: leads.php");
exit;
?>