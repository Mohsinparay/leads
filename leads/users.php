<?php
include 'includes/header.php';
requireSuperAdmin();

$database = new Database();
$db = $database->getConnection();
$company_id = getCurrentCompanyId();

$success = '';
$error = '';

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'add_user') {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $role = $_POST['role'];
        
        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format";
        } else {
            try {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $query = "INSERT INTO users (company_id, name, email, password, role) VALUES (?, ?, ?, ?, ?)";
                $stmt = $db->prepare($query);
                $stmt->execute([$company_id, $name, $email, $hashed_password, $role]);
                
                $success = "User added successfully!";
                
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) { // Duplicate email
                    $error = "Email already exists in the system";
                } else {
                    $error = "Failed to add user: " . $e->getMessage();
                }
            }
        }
    }
    
    if ($action === 'update_status') {
        $user_id = $_POST['user_id'];
        $status = $_POST['status'];
        
        try {
            $query = "UPDATE users SET status = ? WHERE id = ? AND company_id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$status, $user_id, $company_id]);
            
            $success = "User status updated successfully!";
            
        } catch (Exception $e) {
            $error = "Failed to update user status: " . $e->getMessage();
        }
    }
}

// Get company users
$query = "SELECT * FROM users WHERE company_id = ? ORDER BY 
          CASE WHEN role = 'super_admin' THEN 1 ELSE 2 END, 
          created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute([$company_id]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="text-quantum">Team Management</h1>
    <button class="quantum-btn" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="fas fa-user-plus me-2"></i>Add Team Member
    </button>
</div>

<?php if($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<!-- Team Stats -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="quantum-card text-center">
            <div class="stat-value"><?php echo count($users); ?></div>
            <div class="stat-label">Total Members</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="quantum-card text-center">
            <div class="stat-value"><?php echo count(array_filter($users, fn($u) => $u['role'] === 'super_admin')); ?></div>
            <div class="stat-label">Super Admins</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="quantum-card text-center">
            <div class="stat-value"><?php echo count(array_filter($users, fn($u) => $u['role'] === 'sales_executive')); ?></div>
            <div class="stat-label">Sales Executives</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="quantum-card text-center">
            <div class="stat-value"><?php echo count(array_filter($users, fn($u) => $u['status'] === 'active')); ?></div>
            <div class="stat-label">Active Users</div>
        </div>
    </div>
</div>

<!-- Users Table -->
<div class="quantum-card">
    <div class="table-responsive">
        <table class="table table-dark table-hover">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($users) > 0): ?>
                    <?php foreach($users as $user): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="rounded-circle bg-quantum d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div>
                                    <strong><?php echo htmlspecialchars($user['name']); ?></strong>
                                    <?php if($user['id'] == getCurrentUserId()): ?>
                                    <span class="badge bg-info ms-2">You</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td>
                            <span class="badge <?php echo $user['role'] === 'super_admin' ? 'bg-quantum' : 'bg-success'; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?>
                            </span>
                        </td>
                        <td>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <select name="status" class="form-select form-quantum-control btn-sm" onchange="this.form.submit()" <?php echo $user['id'] == getCurrentUserId() ? 'disabled' : ''; ?>>
                                    <option value="active" <?php echo $user['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo $user['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </form>
                        </td>
                        <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                        <td>
                            <div class="entity-actions">
                                <button class="quantum-btn btn-sm" data-bs-toggle="modal" data-bs-target="#editUserModal<?php echo $user['id']; ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if($user['id'] != getCurrentUserId()): ?>
                                <a href="delete_user.php?id=<?php echo $user['id']; ?>" class="quantum-btn btn-sm" onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-light py-4">
                            <i class="fas fa-users fa-3x mb-3 text-muted"></i>
                            <p>No team members found. Add your first team member to get started.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content bg-dark border border-quantum">
            <div class="modal-header border-bottom border-quantum">
                <h5 class="modal-title text-quantum">Add Team Member</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST">
                    <input type="hidden" name="action" value="add_user">
                    
                    <div class="mb-3">
                        <label class="form-quantum-label">Name *</label>
                        <input type="text" name="name" class="form-control form-quantum-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-quantum-label">Email *</label>
                        <input type="email" name="email" class="form-control form-quantum-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-quantum-label">Password *</label>
                        <input type="password" name="password" class="form-control form-quantum-control" required minlength="6">
                        <div class="form-text text-light">Minimum 6 characters</div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-quantum-label">Role *</label>
                        <select name="role" class="form-select form-quantum-control" required>
                            <option value="sales_executive">Sales Executive</option>
                            <option value="super_admin">Super Admin</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="quantum-btn w-100">Add User</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>