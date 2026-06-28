<?php
include '../config/database.php';
include '../config/constants.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header("Location: ../dashboard.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    $company_name = trim($_POST['company_name']);
    $subdomain = trim($_POST['subdomain']);
    $admin_name = trim($_POST['admin_name']);
    $admin_email = trim($_POST['admin_email']);
    $password = $_POST['password'];
    
    // Validate subdomain
    $subdomain = preg_replace('/[^a-z0-9]/', '', strtolower($subdomain));
    
    if (empty($subdomain)) {
        $error = "Invalid subdomain format";
    } else {
        try {
            $db->beginTransaction();
            
            // Check if subdomain exists
            $check_query = "SELECT id FROM companies WHERE subdomain = ?";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->execute([$subdomain]);
            
            if ($check_stmt->fetch()) {
                $error = "Subdomain already taken. Please choose another.";
            } else {
                // Create company
                $company_query = "INSERT INTO companies (name, subdomain) VALUES (?, ?)";
                $company_stmt = $db->prepare($company_query);
                $company_stmt->execute([$company_name, $subdomain]);
                $company_id = $db->lastInsertId();
                
                // Create super admin user
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $user_query = "INSERT INTO users (company_id, name, email, password, role) VALUES (?, ?, ?, ?, 'super_admin')";
                $user_stmt = $db->prepare($user_query);
                $user_stmt->execute([$company_id, $admin_name, $admin_email, $hashed_password]);
                $user_id = $db->lastInsertId();
                
                // Create sample leads for demo
                $sample_leads = [
                    ['John Smith', 'john@techcorp.com', 'TechCorp Inc', 50000, 85],
                    ['Sarah Johnson', 'sarah@innovate.com', 'Innovate Labs', 75000, 92],
                    ['Mike Chen', 'mike@digital.com', 'Digital Solutions', 30000, 78],
                    ['Emily Davis', 'emily@cloud.com', 'Cloud Ventures', 100000, 88]
                ];
                
                $lead_query = "INSERT INTO leads (company_id, name, email, company, budget, ai_score, status, source) VALUES (?, ?, ?, ?, ?, ?, 'qualified', 'website')";
                $lead_stmt = $db->prepare($lead_query);
                
                foreach ($sample_leads as $lead) {
                    $lead_stmt->execute([$company_id, $lead[0], $lead[1], $lead[2], $lead[3], $lead[4]]);
                }
                
                $db->commit();
                
                // Auto login
                $_SESSION['user_id'] = $user_id;
                $_SESSION['company_id'] = $company_id;
                $_SESSION['role'] = 'super_admin';
                $_SESSION['company_name'] = $company_name;
                $_SESSION['company_domain'] = $subdomain . '.leapapp.com';
                $_SESSION['name'] = $admin_name;
                
                $success = "Quantum workspace created successfully!";
                header("Refresh: 2; URL=../dashboard.php");
            }
            
        } catch (Exception $e) {
            $db->rollBack();
            $error = "Registration failed: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Company - LEAP Quantum</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --quantum-blue: #0066ff;
            --neural-purple: #8a2be2;
            --ai-orange: #ff6b35;
            --success-emerald: #00d4aa;
            --cyber-pink: #ff2a6d;
            --dark-matter: #0a0a12;
            --space-gray: #1a1a2e;
            --void-black: #050508;
        }
        
        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: linear-gradient(135deg, var(--void-black) 0%, var(--dark-matter) 50%, var(--space-gray) 100%);
            color: white;
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        .registration-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        
        .registration-card {
            background: linear-gradient(135deg, rgba(0, 102, 255, 0.1), rgba(138, 43, 226, 0.1));
            backdrop-filter: blur(15px);
            border: 1px solid rgba(0, 102, 255, 0.2);
            border-radius: 20px;
            padding: 3rem;
            width: 100%;
            max-width: 500px;
            position: relative;
            overflow: hidden;
        }
        
        .registration-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(0, 102, 255, 0.1), transparent);
            transition: left 0.7s;
        }
        
        .registration-card:hover::before {
            left: 100%;
        }
        
        .nav-logo {
            font-weight: 900;
            font-size: 2.2rem;
            background: linear-gradient(135deg, var(--quantum-blue), var(--cyber-pink));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            position: relative;
        }
        
        .form-quantum-control {
            background: rgba(255, 255, 255, 0.05) !important;
            border: 1px solid rgba(0, 102, 255, 0.3) !important;
            color: white !important;
            border-radius: 10px !important;
            padding: 0.75rem 1rem !important;
        }
        
        .form-quantum-control:focus {
            background: rgba(255, 255, 255, 0.08) !important;
            border-color: var(--quantum-blue) !important;
            box-shadow: 0 0 15px rgba(0, 102, 255, 0.3) !important;
            color: white !important;
        }
        
        .quantum-btn {
            background: rgba(0, 102, 255, 0.1);
            border: 1px solid rgba(0, 102, 255, 0.3);
            color: var(--quantum-blue);
            padding: 0.7rem 1.4rem;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        
        .quantum-btn:hover {
            background: rgba(0, 102, 255, 0.2);
            box-shadow: 0 0 20px rgba(0, 102, 255, 0.4);
            transform: translateY(-2px);
            color: white;
        }
        
        .text-quantum { color: var(--quantum-blue); }
    </style>
</head>
<body>
    <div class="registration-container">
        <div class="registration-card">
            <div class="text-center mb-4">
                <div class="nav-logo">LEAP</div>
                <h2 class="text-quantum mt-3">Create Your Quantum Workspace</h2>
                <p class="text-light">Start your AI-powered sales journey</p>
            </div>
            
            <?php if($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="mb-3">
                    <label class="form-quantum-label">Company Name</label>
                    <input type="text" name="company_name" class="form-control form-quantum-control" required value="<?php echo $_POST['company_name'] ?? ''; ?>">
                </div>
                
                <div class="mb-3">
                    <label class="form-quantum-label">Subdomain</label>
                    <div class="input-group">
                        <input type="text" name="subdomain" class="form-control form-quantum-control" required value="<?php echo $_POST['subdomain'] ?? ''; ?>">
                        <span class="input-group-text bg-dark border-quantum text-quantum">.leapapp.com</span>
                    </div>
                    <small class="text-muted">Letters and numbers only, no spaces</small>
                </div>
                
                <div class="mb-3">
                    <label class="form-quantum-label">Admin Name</label>
                    <input type="text" name="admin_name" class="form-control form-quantum-control" required value="<?php echo $_POST['admin_name'] ?? ''; ?>">
                </div>
                
                <div class="mb-3">
                    <label class="form-quantum-label">Admin Email</label>
                    <input type="email" name="admin_email" class="form-control form-quantum-control" required value="<?php echo $_POST['admin_email'] ?? ''; ?>">
                </div>
                
                <div class="mb-4">
                    <label class="form-quantum-label">Password</label>
                    <input type="password" name="password" class="form-control form-quantum-control" required>
                </div>
                
                <button type="submit" class="quantum-btn w-100 text-center py-3">
                    <i class="fas fa-rocket me-2"></i>Launch Quantum Workspace
                </button>
            </form>
            
            <div class="text-center mt-4">
                <a href="login.php" class="text-quantum">Already have an account? Quantum Login</a>
            </div>
        </div>
    </div>
</body>
</html>