<?php
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

$user_id = getCurrentUserId();
$company_id = getCurrentCompanyId();
$role = $_SESSION['role'];
?>

<!-- Company Header -->
<div class="quantum-card mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="text-quantum mb-1"><?php echo $_SESSION['company_name']; ?></h2>
            <p class="text-light mb-0">Quantum Dashboard - <?php echo $_SESSION['company_domain']; ?></p>
        </div>
        <div class="text-end">
            <span class="badge bg-quantum"><?php echo ucfirst(str_replace('_', ' ', $role)); ?></span>
            <div class="text-muted small">Company ID: <?php echo $company_id; ?></div>
        </div>
    </div>
</div>

<!-- Neural Stats Dashboard -->
<div class="row mb-5">
    <?php
    // Get stats based on user role and company
    if ($role === 'super_admin') {
        // Super Admin sees all company stats
        $stmt = $db->prepare("SELECT COUNT(*) FROM leads WHERE company_id = ?");
        $stmt->execute([$company_id]);
        $total_leads = $stmt->fetchColumn();
        
        $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE company_id = ? AND status = 'active'");
        $stmt->execute([$company_id]);
        $total_users = $stmt->fetchColumn();
        
        $stmt = $db->prepare("SELECT ROUND((COUNT(CASE WHEN status = 'closed_won' THEN 1 END) * 100.0 / COUNT(*)), 1) FROM leads WHERE company_id = ?");
        $stmt->execute([$company_id]);
        $conversion_rate = $stmt->fetchColumn();
        
        $stmt = $db->prepare("SELECT COALESCE(SUM(budget), 0) FROM leads WHERE company_id = ? AND status = 'closed_won'");
        $stmt->execute([$company_id]);
        $total_revenue = $stmt->fetchColumn();
    } else {
        // Sales Executive sees only their stats within company
        $stmt = $db->prepare("SELECT COUNT(*) FROM leads WHERE company_id = ? AND assigned_to = ?");
        $stmt->execute([$company_id, $user_id]);
        $total_leads = $stmt->fetchColumn();
        
        $total_users = 1; // Only themselves
        
        $stmt = $db->prepare("SELECT ROUND((COUNT(CASE WHEN status = 'closed_won' THEN 1 END) * 100.0 / COUNT(*)), 1) FROM leads WHERE company_id = ? AND assigned_to = ?");
        $stmt->execute([$company_id, $user_id]);
        $conversion_rate = $stmt->fetchColumn();
        
        $stmt = $db->prepare("SELECT COALESCE(SUM(budget), 0) FROM leads WHERE company_id = ? AND assigned_to = ? AND status = 'closed_won'");
        $stmt->execute([$company_id, $user_id]);
        $total_revenue = $stmt->fetchColumn();
    }
    
    $stmt = $db->prepare("SELECT COUNT(*) FROM followups WHERE company_id = ? AND user_id = ? AND status = 'scheduled' AND followup_date >= NOW()");
    $stmt->execute([$company_id, $user_id]);
    $pending_followups = $stmt->fetchColumn();
    
    // Default values if null
    $conversion_rate = $conversion_rate ?: 0;
    $total_revenue = $total_revenue ?: 0;
    ?>
    
    <div class="col-md-2 mb-3">
        <div class="quantum-card neural-stat">
            <div class="stat-value"><?php echo $total_leads; ?></div>
            <div class="stat-label">Active Leads</div>
            <div class="stat-prediction">+12 today</div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="quantum-card neural-stat">
            <div class="stat-value"><?php echo $conversion_rate; ?>%</div>
            <div class="stat-label">Conversion Rate</div>
            <div class="stat-prediction">+3.7% this week</div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="quantum-card neural-stat">
            <div class="stat-value">₹<?php echo number_format($total_revenue); ?></div>
            <div class="stat-label">Revenue Generated</div>
            <div class="stat-prediction">+24% growth</div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="quantum-card neural-stat">
            <div class="stat-value"><?php echo $total_users; ?></div>
            <div class="stat-label">Team Members</div>
            <div class="stat-prediction">All active</div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="quantum-card neural-stat">
            <div class="stat-value"><?php echo $pending_followups; ?></div>
            <div class="stat-label">Pending Followups</div>
            <div class="stat-prediction">87% success rate</div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="quantum-card neural-stat">
            <div class="stat-value">Ω</div>
            <div class="stat-label">System State</div>
            <div class="stat-prediction">Optimal</div>
        </div>
    </div>
</div>

<!-- AI Prediction Engine -->
<div class="ai-prediction-engine">
    <div class="prediction-header">
        <div class="prediction-avatar">
            <i class="fas fa-brain"></i>
        </div>
        <div>
            <h3 class="mb-0">Quantum AI Prediction Engine</h3>
            <p class="mb-0 text-light">Real-time lead intelligence for <?php echo $_SESSION['company_name']; ?></p>
        </div>
    </div>
    <div class="row">
        <div class="col-md-8">
            <p class="mb-3">Neural analysis detects <strong>high-value opportunities</strong> in your company's pipeline. 
            Market conditions optimal, competitor activity low. Recommended action: Focus on qualified leads with 85%+ AI score.</p>
            
            <div class="d-flex gap-3">
                <a href="leads.php" class="quantum-btn">
                    <i class="fas fa-bolt me-2"></i> Execute AI Strategy
                </a>
                <a href="reports.php" class="quantum-btn">
                    <i class="fas fa-chart-line me-2"></i> View Prediction Analytics
                </a>
            </div>
        </div>
        <div class="col-md-4">
            <div class="quantum-card text-center">
                <h4 class="text-quantum mb-2">94.2%</h4>
                <p class="small mb-0">System Accuracy</p>
                <div class="progress bg-dark mt-2" style="height: 8px;">
                    <div class="progress-bar bg-success" style="width: 94.2%"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Leads -->
<div class="quantum-card">
    <div class="dimension-header">
        <div class="dimension-title">Recent Quantum Leads</div>
        <a href="leads.php" class="quantum-btn">View All</a>
    </div>
    
    <div class="row">
        <?php
        if ($role === 'super_admin') {
            $stmt = $db->prepare("SELECT l.*, u.name as assigned_name FROM leads l LEFT JOIN users u ON l.assigned_to = u.id WHERE l.company_id = ? ORDER BY l.created_at DESC LIMIT 6");
            $stmt->execute([$company_id]);
            $leads = $stmt->fetchAll();
        } else {
            $stmt = $db->prepare("SELECT l.*, u.name as assigned_name FROM leads l LEFT JOIN users u ON l.assigned_to = u.id WHERE l.company_id = ? AND l.assigned_to = ? ORDER BY l.created_at DESC LIMIT 6");
            $stmt->execute([$company_id, $user_id]);
            $leads = $stmt->fetchAll();
        }
        
        if (count($leads) > 0):
            foreach ($leads as $lead):
        ?>
        <div class="col-md-4 mb-3">
            <div class="neural-entity">
                <div class="entity-ai-score"><?php echo $lead['ai_score']; ?>%</div>
                <div class="d-flex align-items-center mb-3">
                    <div class="rounded-circle bg-warning d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                        <i class="fas fa-user"></i>
                    </div>
                    <div>
                        <h5 class="mb-0"><?php echo htmlspecialchars($lead['name']); ?></h5>
                        <small class="text-quantum"><?php echo ucfirst($lead['source']); ?> • <?php echo ucfirst($lead['priority']); ?> Priority</small>
                    </div>
                </div>
                <p class="mb-3"><?php echo htmlspecialchars($lead['company']); ?> • Budget: ₹<?php echo number_format($lead['budget']); ?></p>
                
                <div class="quantum-card" style="padding: 1rem; margin: 1rem 0;">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Conversion Probability</span>
                        <span><?php echo $lead['ai_score']; ?>%</span>
                    </div>
                    <div class="progress bg-dark" style="height: 6px;">
                        <div class="progress-bar bg-success" style="width: <?php echo $lead['ai_score']; ?>%"></div>
                    </div>
                </div>
                
                <div class="entity-actions">
                    <a href="lead_detail.php?id=<?php echo $lead['id']; ?>" class="quantum-btn">
                        <i class="fas fa-eye me-1"></i>View
                    </a>
                    <?php if($role === 'super_admin'): ?>
                    <a href="assign_lead.php?id=<?php echo $lead['id']; ?>" class="quantum-btn">
                        <i class="fas fa-user-plus me-1"></i>Assign
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php 
            endforeach;
        else:
        ?>
        <div class="col-12">
            <div class="text-center text-light py-4">
                <i class="fas fa-inbox fa-3x mb-3 text-muted"></i>
                <p>No leads found. <a href="add_lead.php" class="text-quantum">Create your first lead</a></p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>