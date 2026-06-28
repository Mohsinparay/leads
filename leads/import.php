<?php
include 'includes/header.php';
requireSuperAdmin();

$database = new Database();
$db = $database->getConnection();
$company_id = getCurrentCompanyId();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="text-quantum">CSV Import</h1>
    <a href="leads.php" class="quantum-btn">
        <i class="fas fa-arrow-left me-2"></i>Back to Leads
    </a>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="quantum-card">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Import Leads from CSV</div>
            </div>
            
            <div class="neural-entity mb-4">
                <div class="d-flex align-items-center mb-3">
                    <div class="prediction-avatar me-3">
                        <i class="fas fa-file-csv"></i>
                    </div>
                    <div>
                        <h5 class="mb-0">CSV Import Guidelines</h5>
                        <small class="text-quantum">Follow these steps for successful import</small>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-quantum mb-2">Required Columns:</h6>
                        <ul class="small">
                            <li>Name (required)</li>
                            <li>Email</li>
                            <li>Phone</li>
                            <li>Company</li>
                            <li>Budget</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-quantum mb-2">Optional Columns:</h6>
                        <ul class="small">
                            <li>Source</li>
                            <li>Notes</li>
                            <li>Status</li>
                            <li>Priority</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- Upload Area -->
            <div class="text-center py-5 border border-dashed border-quantum rounded-3 mb-4">
                <i class="fas fa-cloud-upload-alt fa-3x text-quantum mb-3"></i>
                <h4 class="text-quantum mb-3">Drop your CSV file here</h4>
                <p class="text-light mb-3">or click to browse your files</p>
                <input type="file" class="d-none" id="csvFile" accept=".csv">
                <button class="quantum-btn" onclick="document.getElementById('csvFile').click()">
                    <i class="fas fa-folder-open me-2"></i>Select CSV File
                </button>
            </div>
            
            <!-- Mapping Options -->
            <div class="mb-4">
                <h5 class="text-quantum mb-3">Column Mapping</h5>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-quantum-label">Assign To</label>
                        <select class="form-select form-quantum-control">
                            <option>Auto-assign based on workload</option>
                            <option>Assign to me</option>
                            <?php
                            $company_users = getCompanyUsers($db, $company_id);
                            foreach($company_users as $user):
                            ?>
                            <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-quantum-label">Default Source</label>
                        <select class="form-select form-quantum-control">
                            <option value="website">Website</option>
                            <option value="referral">Referral</option>
                            <option value="social">Social Media</option>
                            <option value="cold_call">Cold Call</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <button class="quantum-btn w-100">
                <i class="fas fa-upload me-2"></i>Start Quantum Import
            </button>
        </div>
    </div>
    
    <div class="col-md-4">
        <!-- Import History -->
        <div class="quantum-card mb-4">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Recent Imports</div>
            </div>
            
            <div class="neural-entity mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong>Leads Import</strong>
                    <span class="badge bg-success">Completed</span>
                </div>
                <div class="small text-muted">24 leads imported • 2 hours ago</div>
            </div>
            
            <div class="neural-entity mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong>Contacts Update</strong>
                    <span class="badge bg-success">Completed</span>
                </div>
                <div class="small text-muted">15 contacts updated • 1 day ago</div>
            </div>
            
            <div class="neural-entity">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong>Bulk Import</strong>
                    <span class="badge bg-warning">Processing</span>
                </div>
                <div class="small text-muted">56 leads in queue • Just now</div>
            </div>
        </div>
        
        <!-- Quick Stats -->
        <div class="quantum-card">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Import Statistics</div>
            </div>
            
            <div class="text-center">
                <div class="stat-value">156</div>
                <div class="stat-label">Total Leads Imported</div>
                
                <div class="row mt-4">
                    <div class="col-6">
                        <div class="quantum-card text-center py-2">
                            <div class="text-success fw-bold">94%</div>
                            <div class="small">Success Rate</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="quantum-card text-center py-2">
                            <div class="text-quantum fw-bold">12</div>
                            <div class="small">Total Imports</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>