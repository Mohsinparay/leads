<?php
include 'config/constants.php';
include 'config/database.php';

function handleLeadStatusUpdate($db, $lead_id, $new_status, $old_status, $user_id, $company_id) {
    // Only process if status actually changed
    if ($new_status === $old_status) {
        return;
    }
    
    // Get lead details for points calculation
    $lead_query = "SELECT ai_score, budget FROM leads WHERE id = ? AND company_id = ?";
    $lead_stmt = $db->prepare($lead_query);
    $lead_stmt->execute([$lead_id, $company_id]);
    $lead = $lead_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$lead) {
        return;
    }
    
    $ai_score = $lead['ai_score'] ?? 0;
    $budget = $lead['budget'] ?? 0;
    
    // Calculate points for the new status
    $points = calculatePointsForLead($new_status, $ai_score, $budget);
    
    // Update user points
    if ($points !== 0) {
        updateUserPoints($db, $user_id, $company_id, $points, $lead_id, $new_status);
    }
}

// Example usage in your lead update scripts:
// handleLeadStatusUpdate($db, $lead_id, $new_status, $old_status, $user_id, $company_id);
?>