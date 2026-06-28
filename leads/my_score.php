<?php
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();
$user_id = getCurrentUserId();
$company_id = getCurrentCompanyId();
$role = getUserRole();

// Redirect if super admin tries to access
if (isSuperAdmin()) {
    header("Location: admin_scores.php");
    exit;
}

// Calculate performance metrics
try {
    // Total leads assigned
    $total_leads_query = "SELECT COUNT(*) as total FROM leads WHERE company_id = ? AND assigned_to = ?";
    $total_leads_stmt = $db->prepare($total_leads_query);
    $total_leads_stmt->execute([$company_id, $user_id]);
    $total_leads = $total_leads_stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Closed won leads
    $closed_won_query = "SELECT COUNT(*) as won, COALESCE(SUM(budget), 0) as revenue 
                         FROM leads WHERE company_id = ? AND assigned_to = ? AND status = 'closed_won'";
    $closed_won_stmt = $db->prepare($closed_won_query);
    $closed_won_stmt->execute([$company_id, $user_id]);
    $closed_won_data = $closed_won_stmt->fetch(PDO::FETCH_ASSOC);
    $closed_won = $closed_won_data['won'];
    $total_revenue = $closed_won_data['revenue'];

    // Closed lost leads
    $closed_lost_query = "SELECT COUNT(*) as lost FROM leads WHERE company_id = ? AND assigned_to = ? AND status = 'closed_lost'";
    $closed_lost_stmt = $db->prepare($closed_lost_query);
    $closed_lost_stmt->execute([$company_id, $user_id]);
    $closed_lost = $closed_lost_stmt->fetch(PDO::FETCH_ASSOC)['lost'];

    // Not interested leads (no points effect)
    $not_interested_query = "SELECT COUNT(*) as not_interested FROM leads WHERE company_id = ? AND assigned_to = ? AND status = 'not_interested'";
    $not_interested_stmt = $db->prepare($not_interested_query);
    $not_interested_stmt->execute([$company_id, $user_id]);
    $not_interested = $not_interested_stmt->fetch(PDO::FETCH_ASSOC)['not_interested'];

    // Conversion rate
    $conversion_rate = $total_leads > 0 ? round(($closed_won / $total_leads) * 100, 1) : 0;

    // Average AI score of assigned leads
    $avg_ai_score_query = "SELECT COALESCE(AVG(ai_score), 0) as avg_score FROM leads WHERE company_id = ? AND assigned_to = ?";
    $avg_ai_score_stmt = $db->prepare($avg_ai_score_query);
    $avg_ai_score_stmt->execute([$company_id, $user_id]);
    $avg_ai_score = round($avg_ai_score_stmt->fetch(PDO::FETCH_ASSOC)['avg_score']);

    // Recent activity (last 7 days)
    $recent_activity_query = "SELECT COUNT(*) as recent_leads FROM leads WHERE company_id = ? AND assigned_to = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    $recent_activity_stmt = $db->prepare($recent_activity_query);
    $recent_activity_stmt->execute([$company_id, $user_id]);
    $recent_leads = $recent_activity_stmt->fetch(PDO::FETCH_ASSOC)['recent_leads'];

    // Points calculations
    $current_points = getCurrentPoints($db, $user_id, $company_id);
    $points_history = getPointsHistory($db, $user_id, $company_id, 5);
    $monthly_points = getMonthlyPoints($db, $user_id, $company_id);
    
    // Calculate points from leads
    $calculated_points = calculatePointsFromLeads($db, $company_id, $user_id);

    // Calculate performance score (0-100)
    $performance_score = calculatePerformanceScore($closed_won, $total_leads, $total_revenue, $avg_ai_score);

    // Get monthly performance
    $monthly_performance = getMonthlyPerformance($db, $company_id, $user_id);

    // Get recent achievements
    $achievements = getRecentAchievements($db, $company_id, $user_id, $current_points);

} catch (Exception $e) {
    $error = "Error loading performance data: " . $e->getMessage();
}

// Calculate points from all leads
function calculatePointsFromLeads($db, $company_id, $user_id) {
    $query = "
        SELECT 
            status,
            COUNT(*) as count,
            AVG(ai_score) as avg_ai_score,
            AVG(budget) as avg_budget
        FROM leads 
        WHERE company_id = ? AND assigned_to = ? 
        GROUP BY status
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$company_id, $user_id]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $points = 0;
    $breakdown = [];
    
    foreach ($results as $row) {
        $status_points = calculatePointsForLead($row['status'], $row['avg_ai_score'], $row['avg_budget']);
        $total_status_points = $status_points * $row['count'];
        $points += $total_status_points;
        
        $breakdown[$row['status']] = [
            'count' => $row['count'],
            'points' => $total_status_points,
            'per_lead' => $status_points
        ];
    }
    
    return [
        'total_points' => $points,
        'breakdown' => $breakdown
    ];
}

// Update achievements to include points-based achievements
function getRecentAchievements($db, $company_id, $user_id, $current_points) {
    $achievements = [];
    
    // Points-based achievements
    if ($current_points >= 100) {
        $achievements[] = [
            'icon' => 'fa-star',
            'title' => 'Century Scorer',
            'description' => 'Reached 100+ points',
            'color' => 'text-warning',
            'points' => '+100'
        ];
    } elseif ($current_points >= 50) {
        $achievements[] = [
            'icon' => 'fa-medal',
            'title' => 'Half Century',
            'description' => 'Reached 50+ points',
            'color' => 'text-success',
            'points' => '+50'
        ];
    }
    
    if ($current_points >= 200) {
        $achievements[] = [
            'icon' => 'fa-crown',
            'title' => 'Elite Performer',
            'description' => 'Reached 200+ points',
            'color' => 'text-danger',
            'points' => '+200'
        ];
    }
    
    // Check for recent high-value deals
    $high_value_query = "SELECT COUNT(*) as count FROM leads WHERE company_id = ? AND assigned_to = ? AND status = 'closed_won' AND budget >= 50000 AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
    $high_value_stmt = $db->prepare($high_value_query);
    $high_value_stmt->execute([$company_id, $user_id]);
    $high_value_count = $high_value_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($high_value_count >= 1) {
        $achievements[] = [
            'icon' => 'fa-trophy',
            'title' => 'High-Value Closer',
            'description' => 'Closed deals worth ₹50,000+',
            'color' => 'text-warning',
            'points' => '+15'
        ];
    }
    
    // Check for conversion rate achievement
    $conversion_query = "SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'closed_won' THEN 1 ELSE 0 END) as won
        FROM leads 
        WHERE company_id = ? AND assigned_to = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
    $conversion_stmt = $db->prepare($conversion_query);
    $conversion_stmt->execute([$company_id, $user_id]);
    $conv_data = $conversion_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($conv_data['total'] > 0) {
        $monthly_rate = ($conv_data['won'] / $conv_data['total']) * 100;
        if ($monthly_rate >= 50) {
            $achievements[] = [
                'icon' => 'fa-bolt',
                'title' => 'Conversion Champion',
                'description' => '50%+ conversion rate this month',
                'color' => 'text-success',
                'points' => '+20'
            ];
        }
    }
    
    // Perfect week achievement
    $perfect_week_query = "SELECT COUNT(*) as count FROM leads WHERE company_id = ? AND assigned_to = ? AND status = 'closed_won' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    $perfect_week_stmt = $db->prepare($perfect_week_query);
    $perfect_week_stmt->execute([$company_id, $user_id]);
    $perfect_week_count = $perfect_week_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($perfect_week_count >= 5) {
        $achievements[] = [
            'icon' => 'fa-fire',
            'title' => 'Hot Streak',
            'description' => '5+ wins in one week',
            'color' => 'text-danger',
            'points' => '+25'
        ];
    }
    
    return $achievements;
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="text-quantum">My Performance Score</h1>
    <div class="d-flex gap-2 align-items-center">
        <select class="form-select form-quantum-control" style="width: auto;" onchange="filterTimePeriod(this.value)">
            <option value="current">This Month</option>
            <option value="last">Last Month</option>
            <option value="quarter">This Quarter</option>
        </select>
        <button class="quantum-btn" onclick="printPerformance()">
            <i class="fas fa-print me-2"></i>Print
        </button>
    </div>
</div>

<?php if(isset($error)): ?>
    <div class="alert alert-danger"><?php echo escape($error); ?></div>
<?php endif; ?>

<!-- Points Overview -->
<div class="quantum-card mb-4">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h3 class="text-quantum mb-2">My Points: <span class="points-display"><?php echo escape($current_points); ?></span></h3>
            <p class="text-light mb-0">Earn points by closing deals and achieving targets. Higher AI scores and bigger deals earn bonus points!</p>
        </div>
        <div class="col-md-4 text-center">
            <div class="points-badge">
                <div class="stat-value text-warning"><?php echo escape($current_points); ?></div>
                <div class="stat-label">Total Points</div>
                <div class="stat-prediction">
                    <?php
                    $points_trend = count($monthly_points) > 1 ? 
                        ($monthly_points[0]['monthly_points'] - $monthly_points[1]['monthly_points']) : 0;
                    echo $points_trend > 0 ? "↗ +{$points_trend} this month" : "→ Steady";
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Performance Overview -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="quantum-card text-center neural-stat">
            <div class="stat-value"><?php echo escape($performance_score); ?>%</div>
            <div class="stat-label">Overall Score</div>
            <div class="stat-prediction">
                <?php 
                if ($performance_score >= 80) echo '🏆 Top Performer';
                elseif ($performance_score >= 60) echo '📈 Above Average';
                else echo '🎯 Room for Growth';
                ?>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="quantum-card text-center neural-stat">
            <div class="stat-value"><?php echo escape($total_leads); ?></div>
            <div class="stat-label">Total Leads</div>
            <div class="stat-prediction">+<?php echo escape($recent_leads); ?> this week</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="quantum-card text-center neural-stat">
            <div class="stat-value text-success">+<?php echo escape($closed_won); ?></div>
            <div class="stat-label">Won Leads</div>
            <div class="stat-prediction">
                <?php 
                $won_points = $closed_won * 10;
                echo "+{$won_points} points";
                ?>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="quantum-card text-center neural-stat">
            <div class="stat-value text-danger">-<?php echo escape($closed_lost); ?></div>
            <div class="stat-label">Lost Leads</div>
            <div class="stat-prediction">
                <?php 
                $lost_points = $closed_lost * 2;
                echo "-{$lost_points} points";
                ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <!-- Points Breakdown -->
        <div class="quantum-card mb-4">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Points Breakdown</div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <h6 class="text-quantum mb-3">Points by Lead Status</h6>
                    <?php if(isset($calculated_points['breakdown'])): ?>
                        <?php foreach($calculated_points['breakdown'] as $status => $data): ?>
                            <?php if($data['points'] != 0): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-light"><?php echo ucfirst(str_replace('_', ' ', $status)); ?></span>
                                <span class="<?php echo $data['points'] > 0 ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo $data['points'] > 0 ? '+' : ''; ?><?php echo $data['points']; ?> pts
                                </span>
                            </div>
                            <div class="progress bg-dark mb-3" style="height: 6px;">
                                <div class="progress-bar <?php echo $data['points'] > 0 ? 'bg-success' : 'bg-danger'; ?>" 
                                     style="width: <?php echo min(abs($data['points']) / max(1, $calculated_points['total_points']) * 100, 100); ?>%">
                                </div>
                            </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-6">
                    <h6 class="text-quantum mb-3">Points System</h6>
                    <div class="neural-entity mb-2">
                        <div class="d-flex justify-content-between">
                            <span class="text-success">✅ Closed Won</span>
                            <span class="text-success">+10 points</span>
                        </div>
                        <small class="text-muted">Bonus: +5 for 80%+ AI score, +5 for ₹50k+ budget</small>
                    </div>
                    <div class="neural-entity mb-2">
                        <div class="d-flex justify-content-between">
                            <span class="text-danger">❌ Closed Lost</span>
                            <span class="text-danger">-2 points</span>
                        </div>
                    </div>
                    <div class="neural-entity">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">⚪ Not Interested</span>
                            <span class="text-muted">0 points</span>
                        </div>
                        <small class="text-muted">No points effect for not interested leads</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Points Activity -->
        <div class="quantum-card mb-4">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Recent Points Activity</div>
            </div>
            
            <?php if(count($points_history) > 0): ?>
                <?php foreach($points_history as $activity): ?>
                <div class="neural-entity mb-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <strong><?php echo escape($activity['description']); ?></strong>
                            <div class="small text-muted">
                                <?php echo date('M j, g:i A', strtotime($activity['created_at'])); ?>
                                <?php if($activity['lead_id']): ?>
                                    • Lead #<?php echo $activity['lead_id']; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="fw-bold <?php echo $activity['points'] >= 0 ? 'text-success' : 'text-danger'; ?>">
                                <?php echo $activity['points'] >= 0 ? '+' : ''; ?><?php echo $activity['points']; ?>
                            </span>
                            <div class="small text-muted">Total: <?php echo $activity['total_points']; ?></div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <div class="text-center mt-3">
                    <a href="points_history.php" class="quantum-btn">View Full Points History</a>
                </div>
            <?php else: ?>
                <div class="text-center text-light py-4">
                    <i class="fas fa-chart-line fa-3x mb-3 text-muted"></i>
                    <p>No points activity yet.</p>
                    <small class="text-muted">Points will appear when you update lead statuses</small>
                </div>
            <?php endif; ?>
        </div>

        <!-- Monthly Points Trend -->
        <div class="quantum-card">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Monthly Points Trend</div>
            </div>
            
            <?php if(count($monthly_points) > 0): ?>
                <div class="row text-center">
                    <?php foreach(array_reverse($monthly_points) as $month): ?>
                    <div class="col">
                        <div class="quantum-card py-2">
                            <div class="fw-bold small"><?php echo date('M', strtotime($month['month'] . '-01')); ?></div>
                            <div class="<?php echo $month['monthly_points'] >= 0 ? 'text-success' : 'text-danger'; ?> small">
                                <?php echo $month['monthly_points'] >= 0 ? '+' : ''; ?><?php echo $month['monthly_points']; ?>
                            </div>
                            <div class="text-muted x-small">points</div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center text-light py-4">
                    <i class="fas fa-calendar fa-3x mb-3 text-muted"></i>
                    <p>No monthly points data available.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="col-md-4">
        <!-- Points Leaderboard (Personal Context) -->
        <div class="quantum-card mb-4">
            <div class="dimension-header mb-4">
                <div class="dimension-title">My Points Progress</div>
            </div>
            
            <div class="text-center mb-4">
                <div class="points-circle mx-auto">
                    <div class="stat-value text-warning"><?php echo escape($current_points); ?></div>
                    <div class="stat-label">Current Points</div>
                </div>
            </div>
            
            <div class="neural-entity mb-3">
                <div class="d-flex justify-content-between">
                    <span>Next Milestone</span>
                    <span class="text-warning">
                        <?php
                        $next_milestone = 50;
                        if ($current_points >= 200) $next_milestone = 300;
                        elseif ($current_points >= 100) $next_milestone = 200;
                        elseif ($current_points >= 50) $next_milestone = 100;
                        echo $next_milestone;
                        ?>
                    </span>
                </div>
                <div class="progress bg-dark mt-2" style="height: 8px;">
                    <div class="progress-bar bg-warning" style="width: <?php echo min(($current_points / $next_milestone) * 100, 100); ?>%"></div>
                </div>
                <div class="small text-muted text-center mt-1">
                    <?php echo $next_milestone - $current_points; ?> points to go
                </div>
            </div>
        </div>
        
        <!-- Achievements -->
        <div class="quantum-card mb-4">
            <div class="dimension-header mb-4">
                <div class="dimension-title">My Achievements</div>
            </div>
            
            <?php if(count($achievements) > 0): ?>
                <?php foreach($achievements as $achievement): ?>
                <div class="neural-entity mb-3">
                    <div class="d-flex align-items-center">
                        <div class="<?php echo $achievement['color']; ?> me-3">
                            <i class="fas <?php echo $achievement['icon']; ?> fa-2x"></i>
                        </div>
                        <div class="flex-grow-1">
                            <h6 class="mb-1"><?php echo $achievement['title']; ?></h6>
                            <p class="small mb-0"><?php echo $achievement['description']; ?></p>
                        </div>
                        <?php if(isset($achievement['points'])): ?>
                            <div class="text-warning fw-bold"><?php echo $achievement['points']; ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center text-light py-3">
                    <i class="fas fa-star fa-3x mb-3 text-muted"></i>
                    <p>No achievements yet. Keep working!</p>
                    <small class="text-muted">Close deals to earn points and achievements</small>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Quick Points Guide -->
        <div class="quantum-card">
            <div class="dimension-header mb-4">
                <div class="dimension-title">How to Earn Points</div>
            </div>
            
            <div class="neural-entity mb-3">
                <div class="d-flex align-items-start">
                    <i class="fas fa-check-circle text-success me-3 mt-1"></i>
                    <div>
                        <h6 class="mb-1">Close Deals</h6>
                        <p class="small mb-0">+10 points for every won lead</p>
                    </div>
                </div>
            </div>
            
            <div class="neural-entity mb-3">
                <div class="d-flex align-items-start">
                    <i class="fas fa-bolt text-warning me-3 mt-1"></i>
                    <div>
                        <h6 class="mb-1">High AI Scores</h6>
                        <p class="small mb-0">+5 bonus for 80%+ AI score leads</p>
                    </div>
                </div>
            </div>
            
            <div class="neural-entity mb-3">
                <div class="d-flex align-items-start">
                    <i class="fas fa-money-bill-wave text-info me-3 mt-1"></i>
                    <div>
                        <h6 class="mb-1">Big Deals</h6>
                        <p class="small mb-0">+5 bonus for ₹50,000+ deals</p>
                    </div>
                </div>
            </div>
            
            <div class="neural-entity">
                <div class="d-flex align-items-start">
                    <i class="fas fa-shield-alt text-danger me-3 mt-1"></i>
                    <div>
                        <h6 class="mb-1">Avoid Losses</h6>
                        <p class="small mb-0">-2 points for lost leads</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.points-badge {
    padding: 1rem;
}

.points-circle {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: linear-gradient(135deg, rgba(255, 193, 7, 0.2), rgba(255, 193, 7, 0.1));
    border: 2px solid rgba(255, 193, 7, 0.3);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.points-display {
    background: linear-gradient(135deg, #ffc107, #ff6b35);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    font-weight: 900;
}

@media print {
    .holographic-nav, .ai-assistant, .quantum-creation, .quantum-btn {
        display: none !important;
    }
    
    .quantum-card {
        box-shadow: none !important;
        border: 1px solid #ddd !important;
    }
    
    body {
        background: white !important;
        color: black !important;
    }
}
</style>

<script>
function filterTimePeriod(period) {
    const periods = {
        'current': 'This Month',
        'last': 'Last Month', 
        'quarter': 'This Quarter'
    };
    showNotification(`Showing points for: ${periods[period]}`);
}

function printPerformance() {
    window.print();
}

function showNotification(message) {
    const notification = document.createElement('div');
    notification.className = 'alert alert-info position-fixed top-0 end-0 m-3';
    notification.style.zIndex = '9999';
    notification.innerHTML = `
        <i class="fas fa-info-circle me-2"></i>
        ${message}
        <button type="button" class="btn-close btn-close-white ms-2" onclick="this.parentElement.remove()"></button>
    `;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 3000);
}

// Add points animation
document.addEventListener('DOMContentLoaded', function() {
    const pointsDisplay = document.querySelector('.points-display');
    if (pointsDisplay) {
        pointsDisplay.style.fontSize = '2.5rem';
        pointsDisplay.style.transition = 'all 0.3s ease';
        
        pointsDisplay.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.1)';
        });
        
        pointsDisplay.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>