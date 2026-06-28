<?php
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();
$user_id = getCurrentUserId();
$company_id = getCurrentCompanyId();

// Redirect if super admin
if (isSuperAdmin()) {
    header("Location: admin_scores.php");
    exit;
}

// Get points history
$points_history = getPointsHistory($db, $user_id, $company_id, 50);
$current_points = getCurrentPoints($db, $user_id, $company_id);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="text-quantum">My Points History</h1>
    <div class="d-flex gap-2 align-items-center">
        <span class="text-warning fw-bold fs-4"><?php echo $current_points; ?> points</span>
        <a href="my_score.php" class="quantum-btn">
            <i class="fas fa-arrow-left me-2"></i>Back to Score
        </a>
    </div>
</div>

<div class="quantum-card">
    <div class="dimension-header mb-4">
        <div class="dimension-title">Complete Points History</div>
    </div>
    
    <?php if(count($points_history) > 0): ?>
        <div class="table-responsive">
            <table class="table table-dark table-hover">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Activity</th>
                        <th>Lead</th>
                        <th>Points</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($points_history as $activity): ?>
                    <tr>
                        <td><?php echo date('M j, Y g:i A', strtotime($activity['created_at'])); ?></td>
                        <td><?php echo escape($activity['description']); ?></td>
                        <td>
                            <?php if($activity['lead_id']): ?>
                                <a href="lead_detail.php?id=<?php echo $activity['lead_id']; ?>" class="text-quantum">
                                    Lead #<?php echo $activity['lead_id']; ?>
                                </a>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="fw-bold <?php echo $activity['points'] >= 0 ? 'text-success' : 'text-danger'; ?>">
                                <?php echo $activity['points'] >= 0 ? '+' : ''; ?><?php echo $activity['points']; ?>
                            </span>
                        </td>
                        <td class="fw-bold"><?php echo $activity['total_points']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="text-center text-light py-5">
            <i class="fas fa-history fa-4x mb-3 text-muted"></i>
            <h4 class="text-quantum">No Points History</h4>
            <p class="text-light">Your points history will appear here as you update lead statuses.</p>
            <a href="leads.php" class="quantum-btn">View Your Leads</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>