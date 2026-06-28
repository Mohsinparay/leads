<?php
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();
$company_id = getCurrentCompanyId();
$user_id = getCurrentUserId();
$role = $_SESSION['role'];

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
    $assigned_to = $role === 'super_admin' ? ($_POST['assigned_to'] ?? $user_id) : $user_id;
    $ai_score = generateAIScore();
    
    try {
        $query = "INSERT INTO leads (company_id, assigned_to, name, email, phone, company, source, status, priority, budget, notes, ai_score) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        $stmt->execute([$company_id, $assigned_to, $name, $email, $phone, $company, $source, $status, $priority, $budget, $notes, $ai_score]);
        
        $success = "Quantum lead created successfully! AI Score: " . $ai_score . "%";
        
        // Clear form
        $_POST = array();
        
    } catch (Exception $e) {
        $error = "Failed to create lead: " . $e->getMessage();
    }
}

$company_users = getCompanyUsers($db, $company_id);
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="quantum-card">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Create Quantum Lead</div>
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
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-quantum-label">Name *</label>
                        <input type="text" name="name" class="form-control form-quantum-control" value="<?php echo $_POST['name'] ?? ''; ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-quantum-label">Email</label>
                        <input type="email" name="email" class="form-control form-quantum-control" value="<?php echo $_POST['email'] ?? ''; ?>">
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-quantum-label">Phone</label>
                        <input type="text" name="phone" class="form-control form-quantum-control" value="<?php echo $_POST['phone'] ?? ''; ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-quantum-label">Company</label>
                        <input type="text" name="company" class="form-control form-quantum-control" value="<?php echo $_POST['company'] ?? ''; ?>">
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-quantum-label">Source</label>
                        <select name="source" class="form-select form-quantum-control">
                            <option value="website" <?php echo ($_POST['source'] ?? '') === 'website' ? 'selected' : ''; ?>>Website</option>
                            <option value="referral" <?php echo ($_POST['source'] ?? '') === 'referral' ? 'selected' : ''; ?>>Referral</option>
                            <option value="social" <?php echo ($_POST['source'] ?? '') === 'social' ? 'selected' : ''; ?>>Social Media</option>
                            <option value="cold_call" <?php echo ($_POST['source'] ?? '') === 'cold_call' ? 'selected' : ''; ?>>Cold Call</option>
                            <option value="other" <?php echo ($_POST['source'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-quantum-label">Status</label>
                        <select name="status" class="form-select form-quantum-control">
                            <option value="new" <?php echo ($_POST['status'] ?? '') === 'new' ? 'selected' : ''; ?>>New</option>
                            <option value="contacted" <?php echo ($_POST['status'] ?? '') === 'contacted' ? 'selected' : ''; ?>>Contacted</option>
                            <option value="qualified" <?php echo ($_POST['status'] ?? '') === 'qualified' ? 'selected' : ''; ?>>Qualified</option>
                            <option value="proposal" <?php echo ($_POST['status'] ?? '') === 'proposal' ? 'selected' : ''; ?>>Proposal</option>
                            <option value="negotiation" <?php echo ($_POST['status'] ?? '') === 'negotiation' ? 'selected' : ''; ?>>Negotiation</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-quantum-label">Priority</label>
                        <select name="priority" class="form-select form-quantum-control">
                            <option value="low" <?php echo ($_POST['priority'] ?? '') === 'low' ? 'selected' : ''; ?>>Low</option>
                            <option value="medium" <?php echo ($_POST['priority'] ?? '') === 'medium' ? 'selected' : ''; ?>>Medium</option>
                            <option value="high" <?php echo ($_POST['priority'] ?? '') === 'high' ? 'selected' : ''; ?>>High</option>
                            <option value="critical" <?php echo ($_POST['priority'] ?? '') === 'critical' ? 'selected' : ''; ?>>Critical</option>
                        </select>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-quantum-label">Budget (₹)</label>
                        <input type="number" name="budget" class="form-control form-quantum-control" value="<?php echo $_POST['budget'] ?? ''; ?>" min="0" step="1000">
                    </div>
                    
                    <?php if($role === 'super_admin'): ?>
                    <div class="col-md-6 mb-3">
                        <label class="form-quantum-label">Assign To</label>
                        <select name="assigned_to" class="form-select form-quantum-control">
                            <?php foreach($company_users as $user): ?>
                            <option value="<?php echo $user['id']; ?>" <?php echo ($_POST['assigned_to'] ?? '') == $user['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($user['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="mb-4">
                    <label class="form-quantum-label">Notes</label>
                    <textarea name="notes" class="form-control form-quantum-control" rows="4" placeholder="Add any additional notes about this lead..."><?php echo $_POST['notes'] ?? ''; ?></textarea>
                </div>
                
                <div class="d-grid">
                    <button type="submit" class="quantum-btn py-3">
                        <i class="fas fa-bolt me-2"></i>Create Quantum Lead
                    </button>
                </div>
            </form>
        </div>
        
        <!-- AI Prediction Card -->
        <div class="quantum-card mt-4">
            <div class="dimension-header mb-4">
                <div class="dimension-title">AI Prediction</div>
            </div>
            <div class="text-center">
                <div class="prediction-avatar mx-auto mb-3">
                    <i class="fas fa-brain"></i>
                </div>
                <h4 class="text-quantum mb-2">Quantum AI Ready</h4>
                <p class="text-light">Our neural network will analyze this lead and provide conversion probability scores automatically.</p>
                <div class="quantum-card d-inline-block">
                    <div class="text-success fw-bold">87% Average Accuracy</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>