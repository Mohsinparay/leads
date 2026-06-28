<?php
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();
$company_id = getCurrentCompanyId();
$role = $_SESSION['role'];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="text-quantum">AI Predictions & Reports</h1>
    <div class="d-flex gap-2">
        <button class="quantum-btn">
            <i class="fas fa-download me-2"></i>Export
        </button>
        <button class="quantum-btn">
            <i class="fas fa-sync me-2"></i>Refresh
        </button>
    </div>
</div>

<!-- Prediction Metrics -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="quantum-card text-center">
            <div class="stat-value">87%</div>
            <div class="stat-label">Prediction Accuracy</div>
            <div class="stat-prediction">+2.3% this month</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="quantum-card text-center">
            <div class="stat-value">42</div>
            <div class="stat-label">High-Value Leads</div>
            <div class="stat-prediction">85%+ conversion probability</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="quantum-card text-center">
            <div class="stat-value">₹2.4M</div>
            <div class="stat-label">Pipeline Value</div>
            <div class="stat-prediction">+15% growth</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="quantum-card text-center">
            <div class="stat-value">18</div>
            <div class="stat-label">AI Recommendations</div>
            <div class="stat-prediction">Active strategies</div>
        </div>
    </div>
</div>

<!-- AI Insights -->
<div class="quantum-card mb-4">
    <div class="dimension-header mb-4">
        <div class="dimension-title">Quantum AI Insights</div>
    </div>
    
    <div class="row">
        <div class="col-md-6">
            <div class="neural-entity">
                <div class="d-flex align-items-center mb-3">
                    <div class="prediction-avatar me-3">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <div>
                        <h5 class="mb-0">High-Conversion Opportunities</h5>
                        <small class="text-quantum">Priority Action Required</small>
                    </div>
                </div>
                <p class="mb-3">AI detected 12 leads with 90%+ conversion probability. Recommended immediate follow-up for maximum revenue impact.</p>
                <div class="entity-actions">
                    <a href="leads.php?filter=high_priority" class="quantum-btn">
                        <i class="fas fa-eye me-1"></i>View Leads
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="neural-entity">
                <div class="d-flex align-items-center mb-3">
                    <div class="prediction-avatar me-3">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div>
                        <h5 class="mb-0">Market Trend Analysis</h5>
                        <small class="text-quantum">Positive Outlook</small>
                    </div>
                </div>
                <p class="mb-3">Market conditions favorable with 23% increase in qualified leads. Competitor activity remains low in your segment.</p>
                <div class="entity-actions">
                    <a href="#" class="quantum-btn">
                        <i class="fas fa-chart-bar me-1"></i>View Trends
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Performance Charts -->
<div class="row">
    <div class="col-md-6">
        <div class="quantum-card h-100">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Conversion Funnel</div>
            </div>
            
            <div class="text-center py-4">
                <div class="funnel-stages">
                    <div class="funnel-stage bg-quantum">New Leads: 156</div>
                    <div class="funnel-stage bg-info">Contacted: 89</div>
                    <div class="funnel-stage bg-warning">Qualified: 67</div>
                    <div class="funnel-stage bg-success">Closed Won: 42</div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="quantum-card h-100">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Lead Sources</div>
            </div>
            
            <div class="text-center py-4">
                <div class="source-breakdown">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>Website</span>
                        <span class="text-quantum">45%</span>
                    </div>
                    <div class="progress bg-dark mb-3" style="height: 8px;">
                        <div class="progress-bar bg-success" style="width: 45%"></div>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>Referral</span>
                        <span class="text-quantum">25%</span>
                    </div>
                    <div class="progress bg-dark mb-3" style="height: 8px;">
                        <div class="progress-bar bg-info" style="width: 25%"></div>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>Social Media</span>
                        <span class="text-quantum">20%</span>
                    </div>
                    <div class="progress bg-dark mb-3" style="height: 8px;">
                        <div class="progress-bar bg-warning" style="width: 20%"></div>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>Other</span>
                        <span class="text-quantum">10%</span>
                    </div>
                    <div class="progress bg-dark mb-3" style="height: 8px;">
                        <div class="progress-bar bg-secondary" style="width: 10%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.funnel-stages {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
}

.funnel-stage {
    padding: 15px 30px;
    border-radius: 25px;
    color: white;
    font-weight: 600;
    width: 200px;
    text-align: center;
    position: relative;
}

.funnel-stage:not(:last-child)::after {
    content: '▼';
    position: absolute;
    bottom: -20px;
    left: 50%;
    transform: translateX(-50%);
    color: var(--quantum-blue);
}
</style>

<?php include 'includes/footer.php'; ?>