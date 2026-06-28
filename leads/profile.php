<?php
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();
$user_id = getCurrentUserId();

// Handle profile update
if ($_POST['action'] === 'update_profile') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    
    $query = "UPDATE users SET name = ?, email = ? WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$name, $email, $user_id]);
    
    $_SESSION['name'] = $name;
    
    header("Location: profile.php?success=Profile updated");
    exit;
}

if ($_POST['action'] === 'update_password') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    
    // Verify current password
    $query = "SELECT password FROM users WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($current_password, $user['password'])) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $query = "UPDATE users SET password = ? WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$hashed_password, $user_id]);
        
        header("Location: profile.php?success=Password updated");
        exit;
    } else {
        $error = "Current password is incorrect";
    }
}

// Get user data
$query = "SELECT * FROM users WHERE id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<div class="row">
    <div class="col-md-8">
        <div class="quantum-card mb-4">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Profile Settings</div>
            </div>
            
            <?php if(isset($_GET['success'])): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($_GET['success']); ?></div>
            <?php endif; ?>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <input type="hidden" name="action" value="update_profile">
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-quantum-label">Name</label>
                        <input type="text" name="name" class="form-control form-quantum-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-quantum-label">Email</label>
                        <input type="email" name="email" class="form-control form-quantum-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-quantum-label">Role</label>
                        <input type="text" class="form-control form-quantum-control" value="<?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?>" disabled>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-quantum-label">Company</label>
                        <input type="text" class="form-control form-quantum-control" value="<?php echo htmlspecialchars($_SESSION['company_name']); ?>" disabled>
                    </div>
                </div>
                
                <button type="submit" class="quantum-btn">Update Profile</button>
            </form>
        </div>
        
        <div class="quantum-card">
            <div class="dimension-header mb-4">
                <div class="dimension-title">Change Password</div>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="update_password">
                
                <div class="mb-3">
                    <label class="form-quantum-label">Current Password</label>
                    <input type="password" name="current_password" class="form-control form-quantum-control" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-quantum-label">New Password</label>
                    <input type="password" name="new_password" class="form-control form-quantum-control" required>
                </div>
                
                <div class="mb-4">
                    <label class="form-quantum-label">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control form-quantum-control" required>
                </div>
                
                <button type="submit" class="quantum-btn">Update Password</button>
            </form>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="quantum-card text-center">
            <div class="rounded-circle bg-quantum d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 100px; height: 100px;">
                <i class="fas fa-user-astronaut fa-2x"></i>
            </div>
            <h4 class="text-quantum"><?php echo htmlspecialchars($user['name']); ?></h4>
            <p class="text-light"><?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?></p>
            
            <div class="quantum-card mt-3">
                <div class="small text-muted mb-2">Member Since</div>
                <div class="text-quantum"><?php echo date('F j, Y', strtotime($user['created_at'])); ?></div>
            </div>
            
            <div class="quantum-card mt-3">
                <div class="small text-muted mb-2">Company</div>
                <div class="text-quantum"><?php echo htmlspecialchars($_SESSION['company_name']); ?></div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>