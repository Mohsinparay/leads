<?php
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

$user_id = getCurrentUserId();
$company_id = getCurrentCompanyId();
$role = $_SESSION['role'];

// Handle lead actions
if ($_POST['action'] === 'add_lead') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $company = $_POST['company'];
    $source = $_POST['source'];
    $budget = $_POST['budget'];
    $notes = $_POST['notes'];
    $assigned_to = $role === 'super_admin' ? ($_POST['assigned_to'] ?? $user_id) : $user_id;
    $ai_score = generateAIScore();
    
    $query = "INSERT INTO leads (company_id, assigned_to, name, email, phone, company, source, budget, notes, ai_score) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $db->prepare($query);
    $stmt->execute([$company_id, $assigned_to, $name, $email, $phone, $company, $source, $budget, $notes, $ai_score]);
    
    header("Location: leads.php?success=Lead added");
    exit;
}

// Get leads based on role
if ($role === 'super_admin') {
    $query = "SELECT l.*, u.name as assigned_name 
              FROM leads l 
              LEFT JOIN users u ON l.assigned_to = u.id 
              WHERE l.company_id = ? 
              ORDER BY l.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute([$company_id]);
} else {
    $query = "SELECT l.*, u.name as assigned_name 
              FROM leads l 
              LEFT JOIN users u ON l.assigned_to = u.id 
              WHERE l.company_id = ? AND l.assigned_to = ?
              ORDER BY l.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute([$company_id, $user_id]);
}

$leads = $stmt->fetchAll(PDO::FETCH_ASSOC);
$company_users = getCompanyUsers($db, $company_id);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="text-quantum">Neural Pipeline</h1>
    <button class="quantum-btn" data-bs-toggle="modal" data-bs-target="#addLeadModal">
        <i class="fas fa-plus me-2"></i>Add Quantum Lead
    </button>
</div>

<!-- Lead Filters -->
<div class="quantum-card mb-4">
    <div class="row g-3">
        <div class="col-md-3">
            <label class="form-quantum-label">Status</label>
            <select class="form-select form-quantum-control">
                <option>All Statuses</option>
                <option>New</option>
                <option>Contacted</option>
                <option>Qualified</option>
                <option>Proposal</option>
                <option>Closed Won</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-quantum-label">Priority</label>
            <select class="form-select form-quantum-control">
                <option>All Priorities</option>
                <option>Low</option>
                <option>Medium</option>
                <option>High</option>
                <option>Critical</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-quantum-label">Source</label>
            <select class="form-select form-quantum-control">
                <option>All Sources</option>
                <option>Website</option>
                <option>Referral</option>
                <option>Social</option>
                <option>Cold Call</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-quantum-label">AI Score</label>
            <select class="form-select form-quantum-control">
                <option>All Scores</option>
                <option>80%+</option>
                <option>60%+</option>
                <option>40%+</option>
            </select>
        </div>
    </div>
</div>

<!-- Leads Table -->
<div class="quantum-card">
    <div class="table-responsive">
        <table class="table table-dark table-hover">
            <thead>
                <tr>
                    <th>Lead</th>
                    <th>Company</th>
                    <th>Status</th>
                    <th>Priority</th>
                    <th>AI Score</th>
                    <th>Budget</th>
                    <?php if($role === 'super_admin'): ?>
                    <th>Assigned To</th>
                    <?php endif; ?>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($leads as $lead): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="rounded-circle bg-quantum d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                <i class="fas fa-user"></i>
                            </div>
                            <div>
                                <strong><?php echo htmlspecialchars($lead['name']); ?></strong>
                                <div class="small text-muted"><?php echo htmlspecialchars($lead['email']); ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?php echo htmlspecialchars($lead['company']); ?></td>
                    <td>
                        <span class="badge 
                            <?php 
                            $status_class = [
                                'new' => 'bg-secondary',
                                'contacted' => 'bg-info',
                                'qualified' => 'bg-primary',
                                'proposal' => 'bg-warning',
                                'closed_won' => 'bg-success',
                                'closed_lost' => 'bg-danger'
                            ];
                            echo $status_class[$lead['status']] ?? 'bg-secondary';
                            ?>
                        ">
                            <?php echo ucfirst(str_replace('_', ' ', $lead['status'])); ?>
                        </span>
                    </td>
                    <td>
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
                            <?php echo ucfirst($lead['priority']); ?>
                        </span>
                    </td>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="progress flex-grow-1 me-2" style="height: 6px;">
                                <div class="progress-bar bg-success" style="width: <?php echo $lead['ai_score']; ?>%"></div>
                            </div>
                            <span><?php echo $lead['ai_score']; ?>%</span>
                        </div>
                    </td>
                    <td>₹<?php echo number_format($lead['budget'] ?? 0); ?></td>
                    <?php if($role === 'super_admin'): ?>
                    <td><?php echo htmlspecialchars($lead['assigned_name'] ?? 'Unassigned'); ?></td>
                    <?php endif; ?>
                    <td>
                        <div class="entity-actions">
                            <a href="lead_detail.php?id=<?php echo $lead['id']; ?>" class="quantum-btn btn-sm">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="edit_lead.php?id=<?php echo $lead['id']; ?>" class="quantum-btn btn-sm">
                                <i class="fas fa-edit"></i>
                            </a>
                            <?php if($role === 'super_admin'): ?>
                            <a href="delete_lead.php?id=<?php echo $lead['id']; ?>" class="quantum-btn btn-sm" onclick="return confirm('Delete this lead?')">
                                <i class="fas fa-trash"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Lead Modal -->
<div class="modal fade" id="addLeadModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content bg-dark border border-quantum">
            <div class="modal-header border-bottom border-quantum">
                <h5 class="modal-title text-quantum">Add Quantum Lead</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST">
                    <input type="hidden" name="action" value="add_lead">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-quantum-label">Name</label>
                            <input type="text" name="name" class="form-control form-quantum-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-quantum-label">Email</label>
                            <input type="email" name="email" class="form-control form-quantum-control">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-quantum-label">Phone</label>
                            <input type="text" name="phone" class="form-control form-quantum-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-quantum-label">Company</label>
                            <input type="text" name="company" class="form-control form-quantum-control">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-quantum-label">Source</label>
                            <select name="source" class="form-select form-quantum-control">
                                <option value="website">Website</option>
                                <option value="referral">Referral</option>
                                <option value="social">Social Media</option>
                                <option value="cold_call">Cold Call</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-quantum-label">Budget (₹)</label>
                            <input type="number" name="budget" class="form-control form-quantum-control">
                        </div>
                    </div>
                    
                    <?php if($role === 'super_admin'): ?>
                    <div class="mb-3">
                        <label class="form-quantum-label">Assign To</label>
                        <select name="assigned_to" class="form-select form-quantum-control">
                            <?php foreach($company_users as $user): ?>
                            <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label class="form-quantum-label">Notes</label>
                        <textarea name="notes" class="form-control form-quantum-control" rows="3"></textarea>
                    </div>
                    
                    <button type="submit" class="quantum-btn w-100">Add Lead</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>