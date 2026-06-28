<?php
// Include constants first to initialize session
include_once 'config/constants.php';
include_once 'config/database.php';

// Check if user is logged in and is super admin
if (!isLoggedIn()) {
    header("Location: auth/login.php");
    exit;
}

if (!isSuperAdmin()) {
    header("Location: dashboard.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();
$company_id = getCurrentCompanyId();
$user_id = getCurrentUserId();
$role = getUserRole();

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: leads.php");
    exit;
}

$lead_id = (int)$_GET['id'];

// Get lead details
try {
    $query = "SELECT l.*, u.name as current_assignee 
              FROM leads l 
              LEFT JOIN users u ON l.assigned_to = u.id 
              WHERE l.id = ? AND l.company_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$lead_id, $company_id]);
    $lead = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$lead) {
        $_SESSION['error'] = "Lead not found or you don't have permission to access it.";
        header("Location: leads.php");
        exit;
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error loading lead: " . $e->getMessage();
    header("Location: leads.php");
    exit;
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assigned_to'])) {
    $assigned_to = (int)$_POST['assigned_to'];
    $assignment_notes = trim($_POST['assignment_notes'] ?? '');
    
    try {
        // Verify the target user belongs to the same company
        $verify_user_query = "SELECT id FROM users WHERE id = ? AND company_id = ?";
        $verify_user_stmt = $db->prepare($verify_user_query);
        $verify_user_stmt->execute([$assigned_to, $company_id]);
        
        if (!$verify_user_stmt->fetch()) {
            $error = "Selected user does not belong to your company.";
        } else {
            $query = "UPDATE leads SET assigned_to = ? WHERE id = ? AND company_id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$assigned_to, $lead_id, $company_id]);
            
            $success = "Lead reassigned successfully!";
            
            // Refresh lead data
            $refresh_query = "SELECT l.*, u.name as current_assignee FROM leads l LEFT JOIN users u ON l.assigned_to = u.id WHERE l.id = ? AND l.company_id = ?";
            $refresh_stmt = $db->prepare($refresh_query);
            $refresh_stmt->execute([$lead_id, $company_id]);
            $lead = $refresh_stmt->fetch(PDO::FETCH_ASSOC);
        }
        
    } catch (Exception $e) {
        $error = "Failed to reassign lead: " . $e->getMessage();
    }
}

// Get company users for dropdown
$company_users = getCompanyUsers($db, $company_id);

// Now include header after all processing
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="quantum-card">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Assign Quantum Lead</div>
                <a href="lead_detail.php?id=<?php echo $lead_id; ?>" class="quantum-btn">
                    <i class="fas fa-arrow-left me-2"></i>Back to Lead
                </a>
            </div>
            
            <!-- Lead Summary -->
            <div class="neural-entity mb-4">
                <div class="d-flex align-items-center mb-3">
                    <div class="rounded-circle bg-warning d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                        <i class="fas fa-user"></i>
                    </div>
                    <div>
                        <h5 class="mb-0"><?php echo escape($lead['name']); ?></h5>
                        <small class="text-quantum">
                            <?php echo escape($lead['company'] ?? 'No Company'); ?> • 
                            Budget: ₹<?php echo number_format($lead['budget'] ?? 0); ?>
                        </small>
                    </div>
                </div>
                <div class="entity-ai-score"><?php echo escape($lead['ai_score'] ?? 0); ?>%</div>
            </div>
            
            <?php if($success): ?>
                <div class="alert alert-success"><?php echo escape($success); ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-danger"><?php echo escape($error); ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="mb-4">
                    <label class="form-quantum-label">Current Assignee</label>
                    <input type="text" class="form-control form-quantum-control" value="<?php echo escape($lead['current_assignee'] ?? 'Unassigned'); ?>" disabled>
                </div>
                
                <div class="mb-4">
                    <label class="form-quantum-label">Assign To *</label>
                    <select name="assigned_to" class="form-select form-quantum-control" required>
                        <option value="">Select Team Member</option>
                        <?php if(count($company_users) > 0): ?>
                            <?php foreach($company_users as $user): ?>
                                <?php if($user['role'] === 'sales_executive'): ?>
                                    <option value="<?php echo escape($user['id']); ?>" <?php echo ($lead['assigned_to'] ?? '') == $user['id'] ? 'selected' : ''; ?>>
                                        <?php echo escape($user['name']); ?>
                                        (<?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?>)
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="" disabled>No sales executives found</option>
                        <?php endif; ?>
                    </select>
                    <?php if(count($company_users) === 0): ?>
                        <div class="form-text text-warning">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            No sales executives found. <a href="users.php">Add team members</a> first.
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="mb-4">
                    <label class="form-quantum-label">Assignment Notes (Optional)</label>
                    <textarea name="assignment_notes" class="form-control form-quantum-control" rows="3" placeholder="Add any notes about this assignment..."><?php echo escape($_POST['assignment_notes'] ?? ''); ?></textarea>
                </div>
                
                <div class="d-grid gap-2">
                    <button type="submit" class="quantum-btn py-3" <?php echo count($company_users) === 0 ? 'disabled' : ''; ?>>
                        <i class="fas fa-user-plus me-2"></i>
                        <?php echo count($company_users) === 0 ? 'No Team Members Available' : 'Assign Lead'; ?>
                    </button>
                    <a href="lead_detail.php?id=<?php echo $lead_id; ?>" class="quantum-btn text-center py-2">
                        <i class="fas fa-times me-2"></i>Cancel
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Team Workload -->
        <div class="quantum-card mt-4">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Team Workload</div>
            </div>
            
            <?php
            try {
                // Get workload statistics
                $workload_query = "
                    SELECT u.id, u.name, COUNT(l.id) as lead_count 
                    FROM users u 
                    LEFT JOIN leads l ON u.id = l.assigned_to AND l.company_id = ? AND l.status NOT IN ('closed_won', 'closed_lost')
                    WHERE u.company_id = ? AND u.status = 'active' AND u.role = 'sales_executive'
                    GROUP BY u.id, u.name 
                    ORDER BY lead_count ASC
                ";
                $workload_stmt = $db->prepare($workload_query);
                $workload_stmt->execute([$company_id, $company_id]);
                $workloads = $workload_stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (count($workloads) > 0) {
                    foreach($workloads as $workload):
                    ?>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="d-flex align-items-center">
                            <div class="rounded-circle bg-success d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                <i class="fas fa-user"></i>
                            </div>
                            <div>
                                <div class="fw-bold"><?php echo escape($workload['name']); ?></div>
                                <div class="small text-muted">Sales Executive</div>
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold text-quantum"><?php echo escape($workload['lead_count']); ?></div>
                            <div class="small text-muted">Active Leads</div>
                        </div>
                    </div>
                    <?php 
                    endforeach;
                } else {
                    echo '<div class="text-center text-light py-3">
                            <i class="fas fa-users fa-2x mb-2 text-muted"></i>
                            <p>No sales executives found.</p>
                            <a href="users.php" class="quantum-btn btn-sm">Add Team Members</a>
                          </div>';
                }
            } catch (Exception $e) {
                echo '<div class="text-center text-light py-3">
                        <i class="fas fa-exclamation-triangle fa-2x mb-2 text-warning"></i>
                        <p>Error loading workload data.</p>
                      </div>';
            }
            ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>