<?php
include 'includes/header.php';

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
        $query = "SELECT * FROM leads WHERE id = ? AND company_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$lead_id, $company_id]);
    } else {
        $query = "SELECT * FROM leads WHERE id = ? AND company_id = ? AND assigned_to = ?";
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

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $company = trim($_POST['company']);
    $source = $_POST['source'];
    $status = $_POST['status'];
    $priority = $_POST['priority'];
    $budget = $_POST['budget'] ?: 0;
    $notes = trim($_POST['notes']);
    $assigned_to = $role === 'super_admin' ? ($_POST['assigned_to'] ?? $lead['assigned_to']) : $lead['assigned_to'];
    
    try {
        $query = "UPDATE leads SET name = ?, email = ?, phone = ?, company = ?, source = ?, status = ?, priority = ?, budget = ?, notes = ?, assigned_to = ? 
                  WHERE id = ? AND company_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$name, $email, $phone, $company, $source, $status, $priority, $budget, $notes, $assigned_to, $lead_id, $company_id]);
        
        $success = "Lead updated successfully!";
        
        // Refresh lead data
        $refresh_query = "SELECT * FROM leads WHERE id = ? AND company_id = ?";
        $refresh_stmt = $db->prepare($refresh_query);
        $refresh_stmt->execute([$lead_id, $company_id]);
        $lead = $refresh_stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        $error = "Failed to update lead: " . $e->getMessage();
    }
}

$company_users = getCompanyUsers($db, $company_id);
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="quantum-card">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Edit Quantum Lead</div>
                <a href="lead_detail.php?id=<?php echo $lead_id; ?>" class="quantum-btn">
                    <i class="fas fa-arrow-left me-2"></i>Back to Lead
                </a>
            </div>
            
            <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-quantum-label">Name *</label>
                        <input type="text" name="name" class="form-control form-quantum-control" value="<?php echo htmlspecialchars($lead['name']); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-quantum-label">Email</label>
                        <input type="email" name="email" class="form-control form-quantum-control" value="<?php echo htmlspecialchars($lead['email'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-quantum-label">Phone</label>
                        <input type="text" name="phone" class="form-control form-quantum-control" value="<?php echo htmlspecialchars($lead['phone'] ?? ''); ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-quantum-label">Company</label>
                        <input type="text" name="company" class="form-control form-quantum-control" value="<?php echo htmlspecialchars($lead['company'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-quantum-label">Source</label>
                        <select name="source" class="form-select form-quantum-control">
                            <option value="website" <?php echo ($lead['source'] ?? 'website') === 'website' ? 'selected' : ''; ?>>Website</option>
                            <option value="referral" <?php echo ($lead['source'] ?? '') === 'referral' ? 'selected' : ''; ?>>Referral</option>
                            <option value="social" <?php echo ($lead['source'] ?? '') === 'social' ? 'selected' : ''; ?>>Social Media</option>
                            <option value="cold_call" <?php echo ($lead['source'] ?? '') === 'cold_call' ? 'selected' : ''; ?>>Cold Call</option>
                            <option value="other" <?php echo ($lead['source'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-quantum-label">Status</label>
                        <select name="status" class="form-select form-quantum-control">
                            <option value="new" <?php echo ($lead['status'] ?? 'new') === 'new' ? 'selected' : ''; ?>>New</option>
                            <option value="contacted" <?php echo ($lead['status'] ?? '') === 'contacted' ? 'selected' : ''; ?>>Contacted</option>
                            <option value="qualified" <?php echo ($lead['status'] ?? '') === 'qualified' ? 'selected' : ''; ?>>Qualified</option>
                            <option value="proposal" <?php echo ($lead['status'] ?? '') === 'proposal' ? 'selected' : ''; ?>>Proposal</option>
                            <option value="negotiation" <?php echo ($lead['status'] ?? '') === 'negotiation' ? 'selected' : ''; ?>>Negotiation</option>
                            <option value="closed_won" <?php echo ($lead['status'] ?? '') === 'closed_won' ? 'selected' : ''; ?>>Closed Won</option>
                            <option value="closed_lost" <?php echo ($lead['status'] ?? '') === 'closed_lost' ? 'selected' : ''; ?>>Closed Lost</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-quantum-label">Priority</label>
                        <select name="priority" class="form-select form-quantum-control">
                            <option value="low" <?php echo ($lead['priority'] ?? 'medium') === 'low' ? 'selected' : ''; ?>>Low</option>
                            <option value="medium" <?php echo ($lead['priority'] ?? 'medium') === 'medium' ? 'selected' : ''; ?>>Medium</option>
                            <option value="high" <?php echo ($lead['priority'] ?? '') === 'high' ? 'selected' : ''; ?>>High</option>
                            <option value="critical" <?php echo ($lead['priority'] ?? '') === 'critical' ? 'selected' : ''; ?>>Critical</option>
                        </select>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-quantum-label">Budget (₹)</label>
                        <input type="number" name="budget" class="form-control form-quantum-control" value="<?php echo $lead['budget'] ?? 0; ?>" min="0" step="1000">
                    </div>
                    
                    <?php if($role === 'super_admin'): ?>
                    <div class="col-md-6 mb-3">
                        <label class="form-quantum-label">Assign To</label>
                        <select name="assigned_to" class="form-select form-quantum-control">
                            <?php foreach($company_users as $user): ?>
                            <option value="<?php echo $user['id']; ?>" <?php echo ($lead['assigned_to'] ?? '') == $user['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($user['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="mb-4">
                    <label class="form-quantum-label">Notes</label>
                    <textarea name="notes" class="form-control form-quantum-control" rows="4"><?php echo htmlspecialchars($lead['notes'] ?? ''); ?></textarea>
                </div>
                
                <div class="d-grid gap-2">
                    <button type="submit" class="quantum-btn py-3">
                        <i class="fas fa-save me-2"></i>Update Quantum Lead
                    </button>
                    <a href="lead_detail.php?id=<?php echo $lead_id; ?>" class="quantum-btn text-center py-2">
                        <i class="fas fa-times me-2"></i>Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>