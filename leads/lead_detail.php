<?php
// Include constants first to start session
include 'config/constants.php';
include 'config/database.php';
requireAuth();

$database = new Database();
$db = $database->getConnection();
$company_id = getCurrentCompanyId();
$user_id = getCurrentUserId();
$role = $_SESSION['role'];

if (!isset($_GET['id'])) {
    header("Location: leads.php");
    exit;
}

$lead_id = $_GET['id'];

// Get lead details with company isolation
try {
    if ($role === 'super_admin') {
        $query = "SELECT l.*, u.name as assigned_name, u.email as assigned_email 
                  FROM leads l 
                  LEFT JOIN users u ON l.assigned_to = u.id 
                  WHERE l.id = ? AND l.company_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$lead_id, $company_id]);
    } else {
        $query = "SELECT l.*, u.name as assigned_name, u.email as assigned_email 
                  FROM leads l 
                  LEFT JOIN users u ON l.assigned_to = u.id 
                  WHERE l.id = ? AND l.company_id = ? AND l.assigned_to = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$lead_id, $company_id, $user_id]);
    }

    $lead = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$lead) {
        header("Location: leads.php");
        exit;
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error loading lead: " . $e->getMessage();
    header("Location: leads.php");
    exit;
}

// Get followups for this lead
try {
    $followup_query = "SELECT * FROM followups WHERE lead_id = ? AND company_id = ? ORDER BY followup_date ASC";
    $followup_stmt = $db->prepare($followup_query);
    $followup_stmt->execute([$lead_id, $company_id]);
    $followups = $followup_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $followups = [];
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status') {
        $new_status = $_POST['status'];
        try {
            $update_query = "UPDATE leads SET status = ? WHERE id = ? AND company_id = ?";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->execute([$new_status, $lead_id, $company_id]);
            $_SESSION['success'] = "Status updated successfully!";
            header("Location: lead_detail.php?id=" . $lead_id);
            exit;
        } catch (Exception $e) {
            $_SESSION['error'] = "Failed to update status: " . $e->getMessage();
        }
    }

    // Handle followup addition
    if ($_POST['action'] === 'add_followup') {
        $followup_date = $_POST['followup_date'];
        $followup_notes = $_POST['followup_notes'] ?? '';
        
        try {
            $insert_query = "INSERT INTO followups (company_id, lead_id, user_id, followup_date, notes) 
                             VALUES (?, ?, ?, ?, ?)";
            $insert_stmt = $db->prepare($insert_query);
            $insert_stmt->execute([$company_id, $lead_id, $user_id, $followup_date, $followup_notes]);
            
            $_SESSION['success'] = "Follow-up scheduled successfully!";
            header("Location: lead_detail.php?id=" . $lead_id);
            exit;
        } catch (Exception $e) {
            $_SESSION['error'] = "Failed to schedule follow-up: " . $e->getMessage();
        }
    }
}

// Check for success/error messages from redirects
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

// Now include header after all processing and redirects
include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-8">
        <?php if($success): ?>
            <div class="alert alert-success"><?php echo escape($success); ?></div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo escape($error); ?></div>
        <?php endif; ?>

        <!-- Lead Information Card -->
        <div class="quantum-card mb-4">
            <div class="d-flex justify-content-between align-items-start mb-4">
                <div>
                    <h2 class="text-quantum mb-2"><?php echo escape($lead['name']); ?></h2>
                    <div class="d-flex gap-3 flex-wrap">
                        <span class="badge 
                            <?php 
                            $status_class = [
                                'new' => 'bg-secondary',
                                'contacted' => 'bg-info',
                                'qualified' => 'bg-primary',
                                'proposal' => 'bg-warning',
                                'negotiation' => 'bg-warning',
                                'closed_won' => 'bg-success',
                                'closed_lost' => 'bg-danger'
                            ];
                            echo $status_class[$lead['status']] ?? 'bg-secondary';
                            ?>
                        ">
                            <?php echo ucfirst(str_replace('_', ' ', $lead['status'])); ?>
                        </span>
                        <span class="badge 
                            <?php 
                            $priority_class = [
                                'low' => 'bg-secondary',
                                'medium' => 'bg-info',
                                'high' => 'bg-warning',
                                'critical' => 'bg-danger'
                            ];
                            echo $priority_class[$lead['priority']] ?? 'bg-secondary';
                            ?>
                        ">
                            <?php echo ucfirst($lead['priority']); ?> Priority
                        </span>
                        <span class="badge bg-quantum">
                            <?php echo ucfirst($lead['source']); ?> Source
                        </span>
                    </div>
                </div>
                <div class="entity-ai-score large"><?php echo $lead['ai_score']; ?>%</div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="neural-entity mb-4">
                        <h5 class="text-quantum mb-3">Contact Information</h5>
                        <div class="mb-2">
                            <strong>Email:</strong>
                            <div><?php echo $lead['email'] ? escape($lead['email']) : '<span class="text-muted">Not provided</span>'; ?></div>
                        </div>
                        <div class="mb-2">
                            <strong>Phone:</strong>
                            <div><?php echo $lead['phone'] ? escape($lead['phone']) : '<span class="text-muted">Not provided</span>'; ?></div>
                        </div>
                        <div class="mb-2">
                            <strong>Company:</strong>
                            <div><?php echo $lead['company'] ? escape($lead['company']) : '<span class="text-muted">Not provided</span>'; ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="neural-entity mb-4">
                        <h5 class="text-quantum mb-3">Lead Details</h5>
                        <div class="mb-2">
                            <strong>Budget:</strong>
                            <div class="text-success">₹<?php echo number_format($lead['budget'] ?? 0); ?></div>
                        </div>
                        <div class="mb-2">
                            <strong>Assigned To:</strong>
                            <div><?php echo escape($lead['assigned_name'] ?? 'Unassigned'); ?></div>
                        </div>
                        <div class="mb-2">
                            <strong>Created:</strong>
                            <div><?php echo date('F j, Y g:i A', strtotime($lead['created_at'])); ?></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if($lead['notes']): ?>
            <div class="neural-entity">
                <h5 class="text-quantum mb-3">Notes</h5>
                <p class="mb-0"><?php echo nl2br(escape($lead['notes'])); ?></p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Status Update -->
        <div class="quantum-card mb-4">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Update Status</div>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="update_status">
                <div class="row align-items-end">
                    <div class="col-md-8">
                        <select name="status" class="form-select form-quantum-control">
                            <option value="new" <?php echo $lead['status'] === 'new' ? 'selected' : ''; ?>>New</option>
                            <option value="contacted" <?php echo $lead['status'] === 'contacted' ? 'selected' : ''; ?>>Contacted</option>
                            <option value="qualified" <?php echo $lead['status'] === 'qualified' ? 'selected' : ''; ?>>Qualified</option>
                            <option value="proposal" <?php echo $lead['status'] === 'proposal' ? 'selected' : ''; ?>>Proposal Sent</option>
                            <option value="negotiation" <?php echo $lead['status'] === 'negotiation' ? 'selected' : ''; ?>>Negotiation</option>
                            <option value="closed_won" <?php echo $lead['status'] === 'closed_won' ? 'selected' : ''; ?>>Closed Won</option>
                            <option value="closed_lost" <?php echo $lead['status'] === 'closed_lost' ? 'selected' : ''; ?>>Closed Lost</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="quantum-btn w-100">Update Status</button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Followups -->
        <div class="quantum-card">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Follow-up History</div>
            </div>
            
            <?php if(count($followups) > 0): ?>
                <?php foreach($followups as $followup): ?>
                <div class="neural-entity mb-3">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <strong>Scheduled: <?php echo date('F j, Y g:i A', strtotime($followup['followup_date'])); ?></strong>
                        <span class="badge 
                            <?php 
                            $followup_status_class = [
                                'scheduled' => 'bg-warning',
                                'completed' => 'bg-success',
                                'cancelled' => 'bg-danger'
                            ];
                            echo $followup_status_class[$followup['status']] ?? 'bg-secondary';
                            ?>
                        ">
                            <?php echo ucfirst($followup['status']); ?>
                        </span>
                    </div>
                    <?php if($followup['notes']): ?>
                    <p class="mb-0"><?php echo nl2br(escape($followup['notes'])); ?></p>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center text-light py-4">
                    <i class="fas fa-calendar-plus fa-3x mb-3 text-muted"></i>
                    <p>No follow-ups scheduled yet.</p>
                </div>
            <?php endif; ?>
            
            <!-- Add Followup Form -->
            <div class="neural-entity mt-4">
                <h6 class="text-quantum mb-3">Schedule New Follow-up</h6>
                <form method="POST">
                    <input type="hidden" name="action" value="add_followup">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-quantum-label">Date & Time</label>
                            <input type="datetime-local" name="followup_date" class="form-control form-quantum-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-quantum-label">Notes</label>
                            <input type="text" name="followup_notes" class="form-control form-quantum-control" placeholder="Brief notes about the follow-up...">
                        </div>
                    </div>
                    <button type="submit" class="quantum-btn">Schedule Follow-up</button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <!-- AI Insights -->
        <div class="quantum-card mb-4">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Quantum AI Insights</div>
            </div>
            
            <div class="text-center mb-4">
                <div class="entity-ai-score large mx-auto"><?php echo $lead['ai_score']; ?>%</div>
                <h5 class="text-quantum mt-3">Conversion Probability</h5>
            </div>
            
            <div class="neural-entity mb-3">
                <h6 class="text-success mb-2">
                    <i class="fas fa-check-circle me-2"></i>Strengths
                </h6>
                <ul class="small mb-0">
                    <li>High budget potential</li>
                    <li>Active in target industry</li>
                    <li>Multiple contact points</li>
                </ul>
            </div>
            
            <div class="neural-entity">
                <h6 class="text-warning mb-2">
                    <i class="fas fa-exclamation-triangle me-2"></i>Recommendations
                </h6>
                <ul class="small mb-0">
                    <li>Schedule follow-up within 48 hours</li>
                    <li>Prepare customized proposal</li>
                    <li>Highlight ROI in discussions</li>
                </ul>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="quantum-card">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Quick Actions</div>
            </div>
            
            <div class="d-grid gap-2">
                <?php if($lead['email']): ?>
                <a href="mailto:<?php echo escape($lead['email']); ?>" class="quantum-btn text-center">
                    <i class="fas fa-envelope me-2"></i>Send Email
                </a>
                <?php endif; ?>
                
                <?php if($lead['phone']): ?>
                <a href="tel:<?php echo escape($lead['phone']); ?>" class="quantum-btn text-center">
                    <i class="fas fa-phone me-2"></i>Make Call
                </a>
                <?php endif; ?>
                
                <a href="edit_lead.php?id=<?php echo $lead_id; ?>" class="quantum-btn text-center">
                    <i class="fas fa-edit me-2"></i>Edit Lead
                </a>
                
                <?php if($role === 'super_admin'): ?>
                <a href="assign_lead.php?id=<?php echo $lead_id; ?>" class="quantum-btn text-center">
                    <i class="fas fa-user-plus me-2"></i>Reassign Lead
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.entity-ai-score.large {
    width: 80px;
    height: 80px;
    font-size: 1.2rem;
    font-weight: 700;
}
</style>

<?php include 'includes/footer.php'; ?>