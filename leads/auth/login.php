<?php
include '../config/database.php';
include '../config/constants.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header("Location: ../dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    try {
        // Get user with company info
        $query = "SELECT u.*, c.name as company_name, c.subdomain 
                  FROM users u 
                  JOIN companies c ON u.company_id = c.id 
                  WHERE u.email = ? AND u.status = 'active'";
        $stmt = $db->prepare($query);
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            // Login successful
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['company_id'] = $user['company_id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['company_name'] = $user['company_name'];
            $_SESSION['company_domain'] = $user['subdomain'] . '.leapapp.com';
            $_SESSION['name'] = $user['name'];
            
            header("Location: ../dashboard.php");
            exit;
        } else {
            $error = "Invalid email or password";
        }
        
    } catch (Exception $e) {
        $error = "Login failed: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - LEAP Quantum</title>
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
        
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        
        .login-card {
            background: linear-gradient(135deg, rgba(0, 102, 255, 0.1), rgba(138, 43, 226, 0.1));
            backdrop-filter: blur(15px);
            border: 1px solid rgba(0, 102, 255, 0.2);
            border-radius: 20px;
            padding: 3rem;
            width: 100%;
            max-width: 450px;
            position: relative;
            overflow: hidden;
        }
        
        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(0, 102, 255, 0.1), transparent);
            transition: left 0.7s;
        }
        
        .login-card:hover::before {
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
    <div class="login-container">
        <div class="login-card">
            <div class="text-center mb-4">
                <div class="nav-logo">LEAP</div>
                <h2 class="text-quantum mt-3">Quantum Login</h2>
                <p class="text-light">Access your neural workspace</p>
            </div>
            
            <?php if($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="mb-3">
                    <label class="form-quantum-label">Email</label>
                    <input type="email" name="email" class="form-control form-quantum-control" required value="<?php echo $_POST['email'] ?? ''; ?>">
                </div>
                
                <div class="mb-4">
                    <label class="form-quantum-label">Password</label>
                    <input type="password" name="password" class="form-control form-quantum-control" required>
                </div>
                
                <button type="submit" class="quantum-btn w-100 text-center py-3">
                    <i class="fas fa-sign-in-alt me-2"></i>Quantum Access
                </button>
            </form>
            
            <div class="text-center mt-4">
                <a href="register.php" class="text-quantum">Create new quantum workspace</a>
            </div>
        </div>
    </div>
</body>
</html>