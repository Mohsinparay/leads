<?php
include 'includes/header.php';
requireSuperAdmin();

$database = new Database();
$db = $database->getConnection();
$company_id = getCurrentCompanyId();

if (!isset($_GET['id'])) {
    header("Location: admin_scores.php");
    exit;
}

$executive_id = (int)$_GET['id'];

// Verify executive belongs to company
$verify_query = "SELECT u.* FROM users u WHERE u.id = ? AND u.company_id = ? AND u.role = 'sales_executive'";
$verify_stmt = $db->prepare($verify_query);
$verify_stmt->execute([$executive_id, $company_id]);
$executive = $verify_stmt->fetch(PDO::FETCH_ASSOC);

if (!$executive) {
    header("Location: admin_scores.php");
    exit;
}

// Get executive performance data
try {
    // Basic stats
    $stats_query = "
        SELECT 
            COUNT(l.id) as total_leads,
            SUM(CASE WHEN l.status = 'closed_won' THEN 1 ELSE 0 END) as won_leads,
            SUM(CASE WHEN l.status = 'closed_lost' THEN 1 ELSE 0 END) as lost_leads,
            SUM(CASE WHEN l.status = 'not_interested' THEN 1 ELSE 0 END) as not_interested_leads,
            COALESCE(SUM(CASE WHEN l.status = 'closed_won' THEN l.budget ELSE 0 END), 0) as total_revenue,
            COALESCE(AVG(l.ai_score), 0) as avg_ai_score,
            COALESCE(AVG(CASE WHEN l.status = 'closed_won' THEN l.ai_score ELSE NULL END), 0) as avg_won_ai_score
        FROM leads l
        WHERE l.company_id = ? AND l.assigned_to = ?
    ";
    $stats_stmt = $db->prepare($stats_query);
    $stats_stmt->execute([$company_id, $executive_id]);
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Points data
    $current_points = getCurrentPoints($db, $executive_id, $company_id);
    $points_history = getPointsHistory($db, $executive_id, $company_id, 20);
    $monthly_points = getMonthlyPoints($db, $executive_id, $company_id);
    
    // Recent leads
    $recent_leads_query = "
        SELECT l.* 
        FROM leads l 
        WHERE l.company_id = ? AND l.assigned_to = ? 
        ORDER BY l.created_at DESC 
        LIMIT 10
    ";
    $recent_leads_stmt = $db->prepare($recent_leads_query);
    $recent_leads_stmt->execute([$company_id, $executive_id]);
    $recent_leads = $recent_leads_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate additional metrics
    $stats['conversion_rate'] = $stats['total_leads'] > 0 ? 
        round(($stats['won_leads'] / $stats['total_leads']) * 100, 1) : 0;
    $stats['avg_revenue_per_lead'] = $stats['total_leads'] > 0 ? 
        $stats['total_revenue'] / $stats['total_leads'] : 0;
    $stats['performance_score'] = calculatePerformanceScore(
        $stats['won_leads'], 
        $stats['total_leads'], 
        $stats['total_revenue'], 
        $stats['avg_ai_score']
    );
    
    // Get team ranking
    $ranking = getTeamRanking($db, $company_id, $executive_id);
    
} catch (Exception $e) {
    $error = "Error loading executive data: " . $e->getMessage();
}

// Points and ranking functions
function getCurrentPoints($db, $executive_id, $company_id) {
    try {
        $query = "
            SELECT COALESCE(SUM(points), 0) as total_points 
            FROM performance_points 
            WHERE user_id = ? AND company_id = ?
        ";
        $stmt = $db->prepare($query);
        $stmt->execute([$executive_id, $company_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total_points'] ?? 0;
    } catch (Exception $e) {
        return 0;
    }
}

function getPointsHistory($db, $executive_id, $company_id, $limit = 20) {
    try {
        $query = "
            SELECT * FROM performance_points 
            WHERE user_id = ? AND company_id = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        ";
        $stmt = $db->prepare($query);
        $stmt->execute([$executive_id, $company_id, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getMonthlyPoints($db, $executive_id, $company_id) {
    try {
        $query = "
            SELECT 
                DATE_FORMAT(created_at, '%Y-%m') as month,
                SUM(points) as monthly_points
            FROM performance_points 
            WHERE user_id = ? AND company_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(created_at, '%Y-%m')
            ORDER BY month DESC
        ";
        $stmt = $db->prepare($query);
        $stmt->execute([$executive_id, $company_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getTeamRanking($db, $company_id, $executive_id) {
    try {
        $query = "
            SELECT 
                u.id,
                u.name,
                COALESCE(SUM(pp.points), 0) as total_points,
                COUNT(DISTINCT l.id) as total_leads,
                SUM(CASE WHEN l.status = 'closed_won' THEN 1 ELSE 0 END) as won_leads
            FROM users u
            LEFT JOIN performance_points pp ON u.id = pp.user_id AND pp.company_id = ?
            LEFT JOIN leads l ON u.id = l.assigned_to AND l.company_id = ?
            WHERE u.company_id = ? AND u.role = 'sales_executive' AND u.status = 'active'
            GROUP BY u.id, u.name
            ORDER BY total_points DESC
        ";
        $stmt = $db->prepare($query);
        $stmt->execute([$company_id, $company_id, $company_id]);
        $team = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Find current executive's rank
        $rank = 1;
        foreach ($team as $member) {
            if ($member['id'] == $executive_id) {
                return [
                    'rank' => $rank,
                    'total_members' => count($team),
                    'top_performer' => $team[0]['name'] ?? 'N/A',
                    'top_points' => $team[0]['total_points'] ?? 0
                ];
            }
            $rank++;
        }
        
        return ['rank' => 'N/A', 'total_members' => count($team), 'top_performer' => 'N/A', 'top_points' => 0];
    } catch (Exception $e) {
        return ['rank' => 'N/A', 'total_members' => 0, 'top_performer' => 'N/A', 'top_points' => 0];
    }
}

function calculatePerformanceScore($won_leads, $total_leads, $revenue, $avg_ai_score) {
    $score = 0;
    
    // Conversion rate component (40%)
    if ($total_leads > 0) {
        $conversion_rate = ($won_leads / $total_leads) * 100;
        $score += min($conversion_rate * 0.4, 40);
    }
    
    // Revenue component (30%)
    if ($revenue > 0) {
        $revenue_score = min(($revenue / 100000) * 3, 30);
        $score += $revenue_score;
    }
    
    // AI score component (20%)
    $score += $avg_ai_score * 0.2;
    
    // Activity bonus (10%)
    if ($total_leads >= 20) {
        $score += 10;
    } elseif ($total_leads >= 10) {
        $score += 5;
    }
    
    return min(round($score), 100);
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="text-quantum">Executive Report</h1>
        <p class="text-light mb-0">Detailed performance analysis for <?php echo escape($executive['name']); ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="admin_scores.php" class="quantum-btn">
            <i class="fas fa-arrow-left me-2"></i>Back to Team
        </a>
        <button class="quantum-btn" onclick="window.print()">
            <i class="fas fa-print me-2"></i>Print Report
        </button>
    </div>
</div>

<!-- Executive Header -->
<div class="quantum-card mb-4">
    <div class="row align-items-center">
        <div class="col-md-8">
            <div class="d-flex align-items-center">
                <div class="rounded-circle bg-success d-flex align-items-center justify-content-center me-4" style="width: 80px; height: 80px;">
                    <i class="fas fa-user fa-2x"></i>
                </div>
                <div>
                    <h2 class="text-quantum mb-1"><?php echo escape($executive['name']); ?></h2>
                    <p class="text-light mb-1"><?php echo escape($executive['email']); ?></p>
                    <p class="text-muted mb-0">
                        Member since <?php echo date('F j, Y', strtotime($executive['created_at'])); ?> • 
                        <span class="text-success">Active</span>
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4 text-center">
            <div class="points-display-large">
                <div class="stat-value text-warning"><?php echo $current_points; ?></div>
                <div class="stat-label">Total Points</div>
                <div class="stat-prediction">
                    Rank: #<?php echo $ranking['rank']; ?> of <?php echo $ranking['total_members']; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <!-- Performance Overview -->
        <div class="quantum-card mb-4">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Performance Overview</div>
            </div>
            
            <div class="row text-center">
                <div class="col-md-3 mb-4">
                    <div class="quantum-card py-3">
                        <div class="text-quantum fw-bold fs-2"><?php echo $stats['performance_score']; ?>%</div>
                        <div class="small">Performance Score</div>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="quantum-card py-3">
                        <div class="text-success fw-bold fs-2"><?php echo $stats['conversion_rate']; ?>%</div>
                        <div class="small">Conversion Rate</div>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="quantum-card py-3">
                        <div class="text-warning fw-bold fs-2"><?php echo round($stats['avg_ai_score']); ?>%</div>
                        <div class="small">Avg AI Score</div>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="quantum-card py-3">
                        <div class="text-info fw-bold fs-2">₹<?php echo number_format($stats['avg_revenue_per_lead']); ?></div>
                        <div class="small">Avg Revenue/Lead</div>
                    </div>
                </div>
            </div>
            
            <!-- Detailed Stats -->
            <div class="row mt-4">
                <div class="col-md-6">
                    <div class="neural-entity">
                        <h6 class="text-quantum mb-3">Lead Statistics</h6>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Total Leads:</span>
                            <strong><?php echo $stats['total_leads']; ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Won Leads:</span>
                            <strong class="text-success"><?php echo $stats['won_leads']; ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Lost Leads:</span>
                            <strong class="text-danger"><?php echo $stats['lost_leads']; ?></strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Not Interested:</span>
                            <strong class="text-warning"><?php echo $stats['not_interested_leads']; ?></strong>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="neural-entity">
                        <h6 class="text-quantum mb-3">Revenue Analysis</h6>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Total Revenue:</span>
                            <strong class="text-success">₹<?php echo number_format($stats['total_revenue']); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Avg Won AI Score:</span>
                            <strong><?php echo round($stats['avg_won_ai_score']); ?>%</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Team Rank:</span>
                            <strong class="text-warning">#<?php echo $ranking['rank']; ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Leads -->
        <div class="quantum-card mb-4">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Recent Lead Activity</div>
            </div>
            
            <?php if(count($recent_leads) > 0): ?>
                <?php foreach($recent_leads as $lead): ?>
                <div class="neural-entity mb-3">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="d-flex align-items-center">
                            <div class="rounded-circle bg-quantum d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                <i class="fas fa-user"></i>
                            </div>
                            <div>
                                <strong><?php echo escape($lead['name']); ?></strong>
                                <div class="small text-muted"><?php echo escape($lead['company']); ?></div>
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="entity-ai-score small"><?php echo $lead['ai_score']; ?>%</div>
                            <div class="small text-muted"><?php echo date('M j', strtotime($lead['created_at'])); ?></div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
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
                        <span class="text-success">₹<?php echo number_format($lead['budget'] ?? 0); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center text-light py-4">
                    <i class="fas fa-inbox fa-3x mb-3 text-muted"></i>
                    <p>No leads assigned yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="col-md-4">
        <!-- Points History -->
        <div class="quantum-card mb-4">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Points History</div>
            </div>
            
            <?php if(count($points_history) > 0): ?>
                <?php foreach($points_history as $activity): ?>
                <div class="neural-entity mb-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="small text-muted"><?php echo escape($activity['description'] ?? 'Points awarded'); ?></div>
                            <div class="x-small text-muted">
                                <?php echo date('M j, g:i A', strtotime($activity['created_at'])); ?>
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="fw-bold <?php echo $activity['points'] >= 0 ? 'text-success' : 'text-danger'; ?>">
                                <?php echo $activity['points'] >= 0 ? '+' : ''; ?><?php echo $activity['points']; ?>
                            </span>
                            <div class="x-small text-muted">Total: <?php echo $activity['total_points']; ?></div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center text-light py-3">
                    <i class="fas fa-history fa-3x mb-3 text-muted"></i>
                    <p>No points history yet.</p>
                    <small class="text-muted">Points are awarded for completed deals and activities</small>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Monthly Points Trend -->
        <div class="quantum-card mb-4">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Monthly Points Trend</div>
            </div>
            
            <?php if(count($monthly_points) > 0): ?>
                <?php foreach($monthly_points as $month): ?>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="small">
                        <?php echo date('M Y', strtotime($month['month'] . '-01')); ?>
                    </div>
                    <div class="text-end">
                        <div class="fw-bold text-warning">+<?php echo $month['monthly_points']; ?></div>
                        <div class="x-small text-muted">points</div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center text-light py-3">
                    <i class="fas fa-chart-line fa-2x mb-3 text-muted"></i>
                    <p>No monthly data yet.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Performance Insights -->
        <div class="quantum-card">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Performance Insights</div>
            </div>
            
            <div class="neural-entity mb-3">
                <div class="d-flex align-items-start">
                    <i class="fas fa-chart-line text-success me-3 mt-1"></i>
                    <div>
                        <h6 class="mb-1">Conversion Strength</h6>
                        <p class="small mb-0">
                            <?php
                            if ($stats['conversion_rate'] >= 50) {
                                echo "Excellent conversion rate! Maintain this performance.";
                            } elseif ($stats['conversion_rate'] >= 30) {
                                echo "Good conversion rate. Focus on qualifying leads better.";
                            } else {
                                echo "Work on improving lead qualification and follow-up.";
                            }
                            ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="neural-entity mb-3">
                <div class="d-flex align-items-start">
                    <i class="fas fa-bullseye text-warning me-3 mt-1"></i>
                    <div>
                        <h6 class="mb-1">AI Efficiency</h6>
                        <p class="small mb-0">
                            <?php
                            if ($stats['avg_ai_score'] >= 80) {
                                echo "Great job focusing on high-potential leads!";
                            } elseif ($stats['avg_ai_score'] >= 60) {
                                echo "Good AI score utilization. Could improve lead selection.";
                            } else {
                                echo "Focus more on leads with higher AI scores.";
                            }
                            ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="neural-entity">
                <div class="d-flex align-items-start">
                    <i class="fas fa-trophy text-info me-3 mt-1"></i>
                    <div>
                        <h6 class="mb-1">Team Ranking</h6>
                        <p class="small mb-0">
                            Currently ranked #<?php echo $ranking['rank']; ?> of <?php echo $ranking['total_members']; ?>.
                            <?php
                            if ($ranking['rank'] == 1) {
                                echo "🏆 Team leader!";
                            } elseif ($ranking['rank'] <= 3) {
                                echo "Top performer!";
                            } else {
                                echo "Keep pushing for higher ranking!";
                            }
                            ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Points System Information -->
<div class="quantum-card mt-4">
    <div class="dimension-header mb-4">
        <div class="dimension-title">Points System</div>
    </div>
    
    <div class="row text-center">
        <div class="col-md-3 mb-3">
            <div class="quantum-card py-3">
                <div class="text-success fw-bold fs-4">+50</div>
                <div class="small">Closed Deal</div>
                <div class="x-small text-muted">Per won lead</div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="quantum-card py-3">
                <div class="text-warning fw-bold fs-4">+10</div>
                <div class="small">High Value</div>
                <div class="x-small text-muted">Deals over ₹50k</div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="quantum-card py-3">
                <div class="text-info fw-bold fs-4">+5</div>
                <div class="small">Quick Close</div>
                <div class="x-small text-muted">Within 7 days</div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="quantum-card py-3">
                <div class="text-quantum fw-bold fs-4">+25</div>
                <div class="small">Monthly Bonus</div>
                <div class="x-small text-muted">Top performer</div>
            </div>
        </div>
    </div>
</div>

<style>
.points-display-large .stat-value {
    font-size: 3.5rem;
    font-weight: 900;
    background: linear-gradient(135deg, #ff6b35, #ffd700);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    line-height: 1;
    margin-bottom: 0.5rem;
}

.entity-ai-score.small {
    width: 40px;
    height: 40px;
    font-size: 0.8rem;
}

.x-small {
    font-size: 0.7rem;
}

@media print {
    .holographic-nav, .ai-assistant, .quantum-creation, .quantum-btn {
        display: none !important;
    }
    
    .quantum-card {
        box-shadow: none !important;
        border: 1px solid #ddd !important;
        break-inside: avoid;
    }
    
    body {
        background: white !important;
        color: black !important;
        font-size: 12pt;
    }
    
    .text-quantum { color: #0066ff !important; }
    .text-success { color: #28a745 !important; }
    .text-warning { color: #ffc107 !important; }
    .text-danger { color: #dc3545 !important; }
}
</style>

<script>
// Add interactive elements
document.addEventListener('DOMContentLoaded', function() {
    // Make points history items clickable for details
    const pointsItems = document.querySelectorAll('.neural-entity');
    pointsItems.forEach(item => {
        item.addEventListener('click', function() {
            this.style.transform = 'translateY(-2px)';
            setTimeout(() => {
                this.style.transform = '';
            }, 200);
        });
    });
    
    // Add export functionality
    const exportBtn = document.createElement('button');
    exportBtn.className = 'quantum-btn ms-2';
    exportBtn.innerHTML = '<i class="fas fa-download me-2"></i>Export PDF';
    exportBtn.onclick = exportToPDF;
    document.querySelector('.d-flex.gap-2').appendChild(exportBtn);
});

function exportToPDF() {
    // This would typically generate a PDF report
    alert('PDF export functionality would be implemented here. For now, use the print function.');
}
</script>

<?php include 'includes/footer.php'; ?>