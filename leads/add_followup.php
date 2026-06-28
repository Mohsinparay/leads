<?php
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();
$company_id = getCurrentCompanyId();
$user_id = getCurrentUserId();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lead_id = $_POST['lead_id'];
    $followup_date = $_POST['followup_date'];
    $notes = trim($_POST['notes']);
    
    try {
        // Verify lead belongs to user/company
        if (isSuperAdmin()) {
            $verify_query = "SELECT id FROM leads WHERE id = ? AND company_id = ?";
            $verify_stmt = $db->prepare($verify_query);
            $verify_stmt->execute([$lead_id, $company_id]);
        } else {
            $verify_query = "SELECT id FROM leads WHERE id = ? AND company_id = ? AND assigned_to = ?";
            $verify_stmt = $db->prepare($verify_query);
            $verify_stmt->execute([$lead_id, $company_id, $user_id]);
        }
        
        if ($verify_stmt->fetch()) {
            $insert_query = "INSERT INTO followups (company_id, lead_id, user_id, followup_date, notes) 
                             VALUES (?, ?, ?, ?, ?)";
            $insert_stmt = $db->prepare($insert_query);
            $insert_stmt->execute([$company_id, $lead_id, $user_id, $followup_date, $notes]);
            
            $success = "Follow-up scheduled successfully!";
        } else {
            $error = "Lead not found or access denied!";
        }
        
    } catch (Exception $e) {
        $error = "Failed to schedule follow-up: " . $e->getMessage();
    }
}

// Get user's leads for dropdown
if (isSuperAdmin()) {
    $leads_query = "SELECT id, name, company FROM leads WHERE company_id = ? AND status NOT IN ('closed_won', 'closed_lost') ORDER BY created_at DESC";
    $leads_stmt = $db->prepare($leads_query);
    $leads_stmt->execute([$company_id]);
} else {
    $leads_query = "SELECT id, name, company FROM leads WHERE company_id = ? AND assigned_to = ? AND status NOT IN ('closed_won', 'closed_lost') ORDER BY created_at DESC";
    $leads_stmt = $db->prepare($leads_query);
    $leads_stmt->execute([$company_id, $user_id]);
}

$leads = $leads_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="quantum-card">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Schedule Follow-up</div>
                <a href="leads.php" class="quantum-btn">
                    <i class="fas fa-arrow-left me-2"></i>Back to Leads
                </a>
            </div>
            
            <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="mb-4">
                    <label class="form-quantum-label">Select Lead *</label>
                    <select name="lead_id" class="form-select form-quantum-control" required>
                        <option value="">Choose a lead...</option>
                        <?php foreach($leads as $lead): ?>
                        <option value="<?php echo $lead['id']; ?>">
                            <?php echo htmlspecialchars($lead['name']); ?> - <?php echo htmlspecialchars($lead['company']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="form-quantum-label">Follow-up Date & Time *</label>
                    <input type="datetime-local" name="followup_date" class="form-control form-quantum-control" required>
                </div>
                
                <div class="mb-4">
                    <label class="form-quantum-label">Notes</label>
                    <textarea name="notes" class="form-control form-quantum-control" rows="4" placeholder="Add notes about the follow-up..."></textarea>
                </div>
                
                <div class="d-grid">
                    <button type="submit" class="quantum-btn py-3">
                        <i class="fas fa-calendar-plus me-2"></i>Schedule Follow-up
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Upcoming Follow-ups -->
        <div class="quantum-card mt-4">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Your Upcoming Follow-ups</div>
            </div>
            
            <?php
            $upcoming_query = "
                SELECT f.*, l.name as lead_name, l.company as lead_company 
                FROM followups f 
                JOIN leads l ON f.lead_id = l.id 
                WHERE f.company_id = ? AND f.user_id = ? AND f.status = 'scheduled' AND f.followup_date >= NOW() 
                ORDER BY f.followup_date ASC 
                LIMIT 5
            ";
            $upcoming_stmt = $db->prepare($upcoming_query);
            $upcoming_stmt->execute([$company_id, $user_id]);
            $upcoming_followups = $upcoming_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($upcoming_followups) > 0):
                foreach($upcoming_followups as $followup):
            ?>
            <div class="neural-entity mb-3">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <strong><?php echo htmlspecialchars($followup['lead_name']); ?></strong>
                    <small class="text-quantum"><?php echo date('M j, g:i A', strtotime($followup['followup_date'])); ?></small>
                </div>
                <div class="small text-muted mb-2"><?php echo htmlspecialchars($followup['lead_company']); ?></div>
                <?php if($followup['notes']): ?>
                <p class="small mb-0"><?php echo nl2br(htmlspecialchars($followup['notes'])); ?></p>
                <?php endif; ?>
            </div>
            <?php 
                endforeach;
            else:
            ?>
            <div class="text-center text-light py-4">
                <i class="fas fa-calendar-check fa-3x mb-3 text-muted"></i>
                <p>No upcoming follow-ups scheduled.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>