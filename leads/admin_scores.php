<?php
include 'includes/header.php';
requireSuperAdmin();

$database = new Database();
$db = $database->getConnection();
$company_id = getCurrentCompanyId();

$success = '';
$error = '';

// Handle points adjustment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'adjust_points') {
    $target_user_id = (int)$_POST['user_id'];
    $points_change = (int)$_POST['points_change'];
    $reason = trim($_POST['reason']);
    
    try {
        // Verify user belongs to company
        $verify_query = "SELECT id, name FROM users WHERE id = ? AND company_id = ? AND role = 'sales_executive'";
        $verify_stmt = $db->prepare($verify_query);
        $verify_stmt->execute([$target_user_id, $company_id]);
        $user = $verify_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // Update points
            $current_points = getCurrentPoints($db, $target_user_id, $company_id);
            $new_points = $current_points + $points_change;
            
            $query = "INSERT INTO user_points (user_id, company_id, points, total_points, lead_id, action, description) 
                      VALUES (?, ?, ?, ?, NULL, 'admin_adjustment', ?)";
            $stmt = $db->prepare($query);
            $description = "Admin adjustment: {$reason} ({$points_change} points)";
            $stmt->execute([$target_user_id, $company_id, $points_change, $new_points, $description]);
            
            $success = "Points adjusted successfully for {$user['name']}!";
        } else {
            $error = "User not found or invalid access.";
        }
    } catch (Exception $e) {
        $error = "Error adjusting points: " . $e->getMessage();
    }
}

// Get all sales executives with their performance data
try {
    // First get all sales executives
    $executives_query = "
        SELECT 
            u.id,
            u.name,
            u.email,
            u.status,
            u.created_at
        FROM users u
        WHERE u.company_id = ? AND u.role = 'sales_executive' AND u.status = 'active'
        ORDER BY u.name
    ";
    
    $executives_stmt = $db->prepare($executives_query);
    $executives_stmt->execute([$company_id]);
    $sales_executives = $executives_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Then get performance data for each executive separately to avoid duplicates
    foreach ($sales_executives as &$exec) {
        $exec_id = $exec['id'];
        
        // Get lead statistics
        $stats_query = "
            SELECT 
                COUNT(l.id) as total_leads,
                SUM(CASE WHEN l.status = 'closed_won' THEN 1 ELSE 0 END) as won_leads,
                SUM(CASE WHEN l.status = 'closed_lost' THEN 1 ELSE 0 END) as lost_leads,
                COALESCE(SUM(CASE WHEN l.status = 'closed_won' THEN l.budget ELSE 0 END), 0) as total_revenue,
                COALESCE(AVG(l.ai_score), 0) as avg_ai_score,
                COALESCE(AVG(CASE WHEN l.status = 'closed_won' THEN l.ai_score ELSE NULL END), 0) as avg_won_ai_score
            FROM leads l
            WHERE l.company_id = ? AND l.assigned_to = ?
        ";
        $stats_stmt = $db->prepare($stats_query);
        $stats_stmt->execute([$company_id, $exec_id]);
        $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
        
        // Merge stats with executive data
        $exec = array_merge($exec, $stats);
        
        // Calculate additional metrics
        $exec['current_points'] = getCurrentPoints($db, $exec_id, $company_id);
        $exec['points_history'] = getPointsHistory($db, $exec_id, $company_id, 5);
        $exec['monthly_points'] = getMonthlyPoints($db, $exec_id, $company_id);
        $exec['conversion_rate'] = $exec['total_leads'] > 0 ? 
            round(($exec['won_leads'] / $exec['total_leads']) * 100, 1) : 0;
        $exec['performance_score'] = calculatePerformanceScore(
            $exec['won_leads'], 
            $exec['total_leads'], 
            $exec['total_revenue'], 
            $exec['avg_ai_score']
        );
    }
    
    // Sort by performance score (highest first)
    usort($sales_executives, function($a, $b) {
        return $b['performance_score'] - $a['performance_score'];
    });
    
} catch (Exception $e) {
    $error = "Error loading sales executives data: " . $e->getMessage();
}

// Points and performance functions
function getCurrentPoints($db, $executive_id, $company_id) {
    try {
        $query = "
            SELECT COALESCE(SUM(points), 0) as total_points 
            FROM user_points 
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

function getPointsHistory($db, $executive_id, $company_id, $limit = 5) {
    try {
        $query = "
            SELECT * FROM user_points 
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
            FROM user_points 
            WHERE user_id = ? AND company_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(created_at, '%Y-%m')
            ORDER BY month DESC
            LIMIT 1
        ";
        $stmt = $db->prepare($query);
        $stmt->execute([$executive_id, $company_id]);
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $result;
    } catch (Exception $e) {
        return [];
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
    <h1 class="text-quantum">Team Performance Dashboard</h1>
    <div class="d-flex gap-2">
        <button class="quantum-btn" onclick="exportTeamData()">
            <i class="fas fa-download me-2"></i>Export Report
        </button>
        <button class="quantum-btn" data-bs-toggle="modal" data-bs-target="#adjustPointsModal">
            <i class="fas fa-edit me-2"></i>Adjust Points
        </button>
    </div>
</div>

<?php if($success): ?>
    <div class="alert alert-success"><?php echo escape($success); ?></div>
<?php endif; ?>

<?php if($error): ?>
    <div class="alert alert-danger"><?php echo escape($error); ?></div>
<?php endif; ?>

<!-- Team Overview Stats -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="quantum-card text-center">
            <div class="stat-value"><?php echo count($sales_executives); ?></div>
            <div class="stat-label">Active Team Members</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="quantum-card text-center">
            <div class="stat-value text-success">
                <?php 
                $total_won = array_sum(array_column($sales_executives, 'won_leads'));
                echo $total_won;
                ?>
            </div>
            <div class="stat-label">Total Won Leads</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="quantum-card text-center">
            <div class="stat-value text-warning">
                ₹<?php 
                $total_revenue = array_sum(array_column($sales_executives, 'total_revenue'));
                echo number_format($total_revenue);
                ?>
            </div>
            <div class="stat-label">Team Revenue</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="quantum-card text-center">
            <div class="stat-value text-info">
                <?php 
                $total_points = array_sum(array_column($sales_executives, 'current_points'));
                echo $total_points;
                ?>
            </div>
            <div class="stat-label">Total Points</div>
        </div>
    </div>
</div>

<!-- Sales Executives Performance Table -->
<div class="quantum-card mb-4">
    <div class="dimension-header mb-4">
        <div class="dimension-title">Team Performance Overview</div>
        <div class="small text-muted">Showing <?php echo count($sales_executives); ?> sales executives</div>
    </div>
    
    <div class="table-responsive">
        <table class="table table-dark table-hover" id="teamPerformanceTable">
            <thead>
                <tr>
                    <th>Rank</th>
                    <th>Sales Executive</th>
                    <th>Performance</th>
                    <th>Leads</th>
                    <th>Conversion</th>
                    <th>Revenue</th>
                    <th>Points</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($sales_executives) > 0): ?>
                    <?php foreach($sales_executives as $index => $exec): ?>
                    <tr>
                        <td>
                            <div class="text-center">
                                <div class="rank-badge <?php 
                                    if ($index === 0) echo 'rank-1';
                                    elseif ($index === 1) echo 'rank-2';
                                    elseif ($index === 2) echo 'rank-3';
                                    else echo 'rank-other';
                                ?>">
                                    <?php echo $index + 1; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="rounded-circle bg-success d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div>
                                    <strong><?php echo escape($exec['name']); ?></strong>
                                    <div class="small text-muted"><?php echo escape($exec['email']); ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                    <div class="progress-bar 
                                        <?php 
                                        if ($exec['performance_score'] >= 80) echo 'bg-success';
                                        elseif ($exec['performance_score'] >= 60) echo 'bg-warning';
                                        else echo 'bg-danger';
                                        ?>" 
                                        style="width: <?php echo $exec['performance_score']; ?>%">
                                    </div>
                                </div>
                                <span class="small"><?php echo $exec['performance_score']; ?>%</span>
                            </div>
                        </td>
                        <td>
                            <div class="text-center">
                                <div class="fw-bold"><?php echo $exec['total_leads']; ?></div>
                                <div class="small">
                                    <span class="text-success"><?php echo $exec['won_leads']; ?>W</span> / 
                                    <span class="text-danger"><?php echo $exec['lost_leads']; ?>L</span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="text-center">
                                <div class="fw-bold <?php echo $exec['conversion_rate'] >= 50 ? 'text-success' : ($exec['conversion_rate'] >= 30 ? 'text-warning' : 'text-danger'); ?>">
                                    <?php echo $exec['conversion_rate']; ?>%
                                </div>
                                <div class="small text-muted">Rate</div>
                            </div>
                        </td>
                        <td>
                            <div class="text-center">
                                <div class="fw-bold text-success">₹<?php echo number_format($exec['total_revenue']); ?></div>
                                <div class="small text-muted">
                                    <?php 
                                    $avg_revenue = $exec['total_leads'] > 0 ? $exec['total_revenue'] / $exec['total_leads'] : 0;
                                    echo '₹' . number_format($avg_revenue); 
                                    ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="text-center">
                                <div class="fw-bold text-warning"><?php echo $exec['current_points']; ?></div>
                                <div class="small text-muted">
                                    <?php 
                                    $monthly_points = $exec['monthly_points'][0]['monthly_points'] ?? 0;
                                    echo $monthly_points >= 0 ? '+' : ''; 
                                    echo $monthly_points; 
                                    ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="entity-actions">
                                <a href="executive_report.php?id=<?php echo $exec['id']; ?>" class="quantum-btn btn-sm" title="View Detailed Report">
                                    <i class="fas fa-chart-bar"></i>
                                </a>
                                <button class="quantum-btn btn-sm" onclick="adjustPointsForUser(<?php echo $exec['id']; ?>, '<?php echo escape($exec['name']); ?>')" title="Adjust Points">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="leads.php?assigned_to=<?php echo $exec['id']; ?>" class="quantum-btn btn-sm" title="View Assigned Leads">
                                    <i class="fas fa-list"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center text-light py-4">
                            <i class="fas fa-users fa-3x mb-3 text-muted"></i>
                            <p>No sales executives found in your company.</p>
                            <a href="users.php" class="quantum-btn">Add Team Members</a>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Performance Distribution -->
<div class="row">
    <div class="col-md-6">
        <div class="quantum-card">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Performance Distribution</div>
            </div>
            
            <?php
            // Calculate performance tiers
            $tiers = [
                'excellent' => ['count' => 0, 'min' => 80, 'color' => 'success', 'icon' => 'fa-trophy'],
                'good' => ['count' => 0, 'min' => 60, 'max' => 79, 'color' => 'warning', 'icon' => 'fa-thumbs-up'],
                'needs_improvement' => ['count' => 0, 'max' => 59, 'color' => 'danger', 'icon' => 'fa-exclamation-triangle']
            ];
            
            foreach ($sales_executives as $exec) {
                $score = $exec['performance_score'];
                if ($score >= 80) {
                    $tiers['excellent']['count']++;
                } elseif ($score >= 60) {
                    $tiers['good']['count']++;
                } else {
                    $tiers['needs_improvement']['count']++;
                }
            }
            ?>
            
            <?php foreach($tiers as $tier_name => $tier): ?>
            <div class="neural-entity mb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <i class="fas <?php echo $tier['icon']; ?> text-<?php echo $tier['color']; ?> me-3 fa-lg"></i>
                        <div>
                            <strong class="text-<?php echo $tier['color']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $tier_name)); ?>
                            </strong>
                            <div class="small text-muted">
                                <?php 
                                if ($tier_name === 'excellent') echo '80%+ Performance';
                                elseif ($tier_name === 'good') echo '60-79% Performance'; 
                                else echo 'Below 60% Performance';
                                ?>
                            </div>
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="fw-bold fs-4"><?php echo $tier['count']; ?></div>
                        <div class="small text-muted">members</div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="quantum-card">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Top Performers</div>
            </div>
            
            <?php if(count($sales_executives) > 0): ?>
                <?php foreach(array_slice($sales_executives, 0, 3) as $index => $exec): ?>
                <div class="neural-entity mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center">
                            <div class="rank-badge me-3 
                                <?php 
                                if ($index === 0) echo 'rank-1';
                                elseif ($index === 1) echo 'rank-2';
                                elseif ($index === 2) echo 'rank-3';
                                ?>">
                                <?php echo $index + 1; ?>
                            </div>
                            <div>
                                <strong><?php echo escape($exec['name']); ?></strong>
                                <div class="small text-muted">
                                    <?php echo $exec['won_leads']; ?> won • <?php echo $exec['conversion_rate']; ?>% rate
                                </div>
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold text-warning fs-5"><?php echo $exec['current_points']; ?></div>
                            <div class="small text-muted">points</div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center text-light py-4">
                    <i class="fas fa-trophy fa-3x mb-3 text-muted"></i>
                    <p>No team members to display.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Adjust Points Modal -->
<div class="modal fade" id="adjustPointsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content bg-dark border border-quantum">
            <div class="modal-header border-bottom border-quantum">
                <h5 class="modal-title text-quantum">Adjust Team Member Points</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST" id="adjustPointsForm">
                    <input type="hidden" name="action" value="adjust_points">
                    
                    <div class="mb-3">
                        <label class="form-quantum-label">Select Team Member</label>
                        <select name="user_id" class="form-select form-quantum-control" required onchange="updatePointsPreview()">
                            <option value="">Choose a team member...</option>
                            <?php foreach($sales_executives as $exec): ?>
                            <option value="<?php echo $exec['id']; ?>" data-points="<?php echo $exec['current_points']; ?>">
                                <?php echo escape($exec['name']); ?> (Current: <?php echo $exec['current_points']; ?> points)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-quantum-label">Points Adjustment</label>
                        <div class="input-group">
                            <select name="points_change_type" class="form-select form-quantum-control" style="max-width: 120px;" onchange="updatePointsPreview()">
                                <option value="+">Add</option>
                                <option value="-">Subtract</option>
                            </select>
                            <input type="number" name="points_change" class="form-control form-quantum-control" value="10" min="1" max="1000" onchange="updatePointsPreview()" required>
                        </div>
                        <div class="form-text text-light" id="pointsPreview">
                            Select a team member to see points preview
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-quantum-label">Reason for Adjustment</label>
                        <textarea name="reason" class="form-control form-quantum-control" rows="3" placeholder="Enter reason for points adjustment..." required></textarea>
                        <div class="form-text text-light">This reason will be recorded in the points history.</div>
                    </div>
                    
                    <button type="submit" class="quantum-btn w-100">Apply Points Adjustment</button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.rank-badge {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 0.9rem;
}

.rank-1 {
    background: linear-gradient(135deg, #FFD700, #FFA500);
    color: #000;
}

.rank-2 {
    background: linear-gradient(135deg, #C0C0C0, #A0A0A0);
    color: #000;
}

.rank-3 {
    background: linear-gradient(135deg, #CD7F32, #8B4513);
    color: #fff;
}

.rank-other {
    background: rgba(0, 102, 255, 0.2);
    color: var(--quantum-blue);
    border: 1px solid var(--quantum-blue);
}

#teamPerformanceTable tbody tr:hover {
    background: rgba(0, 102, 255, 0.1);
    transform: translateY(-1px);
    transition: all 0.2s ease;
}

.entity-actions {
    display: flex;
    gap: 0.3rem;
}

.entity-actions .quantum-btn {
    padding: 0.4rem 0.6rem;
    font-size: 0.8rem;
}
</style>

<script>
function exportTeamData() {
    // Simple table export
    const table = document.getElementById('teamPerformanceTable');
    let csv = [];
    
    // Headers
    const headers = [];
    for (let i = 0; i < table.rows[0].cells.length; i++) {
        headers.push(table.rows[0].cells[i].innerText);
    }
    csv.push(headers.join(','));
    
    // Data
    for (let i = 1; i < table.rows.length; i++) {
        const row = [];
        for (let j = 0; j < table.rows[i].cells.length; j++) {
            let cellText = table.rows[i].cells[j].innerText;
            // Remove icons and extra spaces
            cellText = cellText.replace(/[^a-zA-Z0-9\s%,₹\-]/g, '').trim();
            row.push(cellText.replace(/,/g, ''));
        }
        csv.push(row.join(','));
    }
    
    // Download
    const csvContent = "data:text/csv;charset=utf-8," + csv.join('\n');
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", "team_performance_" + new Date().toISOString().split('T')[0] + ".csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    showNotification('Team data exported successfully!');
}

function adjustPointsForUser(userId, userName) {
    // Pre-fill the form and show modal
    document.querySelector('select[name="user_id"]').value = userId;
    document.querySelector('select[name="points_change_type"]').value = '+';
    document.querySelector('input[name="points_change"]').value = 10;
    document.querySelector('textarea[name="reason"]').value = `Performance bonus for ${userName}`;
    
    updatePointsPreview();
    
    const modal = new bootstrap.Modal(document.getElementById('adjustPointsModal'));
    modal.show();
}

function updatePointsPreview() {
    const type = document.querySelector('select[name="points_change_type"]').value;
    const points = parseInt(document.querySelector('input[name="points_change"]').value);
    const userSelect = document.querySelector('select[name="user_id"]');
    const selectedOption = userSelect.options[userSelect.selectedIndex];
    
    if (selectedOption && selectedOption.value) {
        const currentPoints = parseInt(selectedOption.getAttribute('data-points'));
        const newPoints = type === '+' ? currentPoints + points : currentPoints - points;
        
        document.getElementById('pointsPreview').innerHTML = 
            `Current: <strong>${currentPoints} points</strong> → New: <strong class="${newPoints >= currentPoints ? 'text-success' : 'text-danger'}">${newPoints} points</strong>`;
    } else {
        document.getElementById('pointsPreview').innerHTML = 
            'Select a team member to see points preview';
    }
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

// Initialize page
document.addEventListener('DOMContentLoaded', function() {
    console.log('Team Performance Dashboard Loaded');
    console.log('Total executives:', <?php echo count($sales_executives); ?>);
});
</script>

<?php include 'includes/footer.php'; ?>