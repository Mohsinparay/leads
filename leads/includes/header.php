<?php
include 'config/constants.php';
include 'config/database.php';
requireAuth();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LEAP - Quantum Lead Management</title>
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
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: linear-gradient(135deg, var(--void-black) 0%, var(--dark-matter) 50%, var(--space-gray) 100%);
            color: white;
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        /* Quantum Interface */
        .quantum-interface {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -2;
        }
        
        /* Neural Network Visualization */
        .neural-network {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 30%, rgba(0, 102, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 70%, rgba(138, 43, 226, 0.1) 0%, transparent 50%);
            z-index: -1;
            opacity: 0.6;
        }
        
        /* Holographic Navigation */
        .holographic-nav {
            background: rgba(10, 10, 18, 0.9);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(0, 102, 255, 0.3);
            padding: 1.2rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 0 30px rgba(0, 102, 255, 0.2);
        }
        
        .nav-logo {
            font-weight: 900;
            font-size: 2.2rem;
            background: linear-gradient(135deg, var(--quantum-blue), var(--cyber-pink));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            position: relative;
        }
        
        .nav-logo::after {
            content: 'AI';
            position: absolute;
            top: -8px;
            right: -35px;
            font-size: 0.9rem;
            color: var(--ai-orange);
            background: rgba(255, 107, 53, 0.1);
            padding: 2px 6px;
            border-radius: 4px;
        }
        
        /* Quantum Cards */
        .quantum-card {
            background: linear-gradient(135deg, rgba(0, 102, 255, 0.1), rgba(138, 43, 226, 0.1));
            backdrop-filter: blur(15px);
            border: 1px solid rgba(0, 102, 255, 0.2);
            border-radius: 20px;
            padding: 2rem;
            position: relative;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        
        .quantum-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(0, 102, 255, 0.1), transparent);
            transition: left 0.7s;
        }
        
        .quantum-card:hover::before {
            left: 100%;
        }
        
        .quantum-card:hover {
            transform: translateY(-8px) scale(1.02);
            border-color: rgba(0, 102, 255, 0.4);
            box-shadow: 
                0 20px 40px rgba(0, 0, 0, 0.4),
                0 0 30px rgba(0, 102, 255, 0.3);
        }
        
        /* Neural Stats */
        .neural-stat {
            text-align: center;
            padding: 2rem 1rem;
            position: relative;
        }
        
        .stat-value {
            font-size: 3.5rem;
            font-weight: 900;
            background: linear-gradient(135deg, var(--quantum-blue), var(--success-emerald));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            line-height: 1;
            margin-bottom: 0.5rem;
        }
        
        .stat-prediction {
            font-size: 0.9rem;
            color: var(--ai-orange);
            margin-top: 0.5rem;
        }
        
        /* AI Prediction Engine */
        .ai-prediction-engine {
            background: linear-gradient(135deg, rgba(0, 102, 255, 0.2), rgba(255, 42, 109, 0.2));
            border-radius: 20px;
            padding: 2rem;
            margin: 2rem 0;
            position: relative;
            overflow: hidden;
        }
        
        .prediction-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .prediction-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--quantum-blue), var(--cyber-pink));
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1.5rem;
            font-size: 1.8rem;
        }
        
        /* Quantum Pipeline */
        .quantum-pipeline {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(380px, 1fr));
            gap: 2rem;
            margin: 3rem 0;
        }
        
        .pipeline-dimension {
            min-height: 700px;
        }
        
        .dimension-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(0, 102, 255, 0.3);
        }
        
        .dimension-title {
            font-weight: 700;
            font-size: 1.3rem;
            color: var(--quantum-blue);
        }
        
        /* Neural Lead Entities */
        .neural-entity {
            background: rgba(26, 26, 46, 0.7);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border: 1px solid rgba(0, 102, 255, 0.2);
            transition: all 0.4s ease;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }
        
        .neural-entity::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(180deg, var(--quantum-blue), var(--neural-purple));
        }
        
        .entity-ai-score {
            position: absolute;
            top: 1rem;
            right: 1rem;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: conic-gradient(var(--success-emerald) 0% 85%, rgba(255, 255, 255, 0.1) 85% 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.9rem;
        }
        
        .entity-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1.5rem;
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
        
        /* AI Assistant */
        .ai-assistant {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--ai-orange), var(--cyber-pink));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            cursor: pointer;
            z-index: 1000;
            box-shadow: 0 0 40px rgba(255, 107, 53, 0.4);
            animation: ai-pulse 3s ease-in-out infinite;
            transition: all 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        }
        
        .ai-assistant.active {
            width: 450px;
            height: 550px;
            border-radius: 25px;
            animation: none;
        }
        
        @keyframes ai-pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
        
        /* Quantum Creation */
        .quantum-creation {
            position: fixed;
            bottom: 130px;
            right: 30px;
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--success-emerald), var(--quantum-blue));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            cursor: pointer;
            z-index: 1000;
            box-shadow: 0 0 30px rgba(0, 212, 170, 0.4);
            transition: all 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        }
        
        .quantum-creation:hover {
            transform: scale(1.2) rotate(90deg);
        }
        
        /* Neural Connections */
        .neural-connections {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }
        
        .connection {
            position: absolute;
            background: linear-gradient(90deg, var(--quantum-blue), var(--neural-purple));
            height: 2px;
            transform-origin: left center;
            opacity: 0.3;
        }
        
        /* Form Styles */
        .quantum-form {
            background: rgba(26, 26, 46, 0.7);
            border-radius: 16px;
            padding: 2rem;
            border: 1px solid rgba(0, 102, 255, 0.2);
        }
        
        .form-quantum-label {
            color: var(--quantum-blue);
            font-weight: 600;
            margin-bottom: 0.5rem;
            display: block;
        }
        
        /* FIXED FORM CONTROLS */
        .form-quantum-control, .form-control, .form-select, .input-group-text {
            background: rgba(255, 255, 255, 0.05) !important;
            border: 1px solid rgba(0, 102, 255, 0.3) !important;
            color: white !important;
            border-radius: 10px !important;
            padding: 0.75rem 1rem !important;
        }
        
        .form-quantum-control:focus, .form-control:focus, .form-select:focus {
            background: rgba(255, 255, 255, 0.08) !important;
            border-color: var(--quantum-blue) !important;
            box-shadow: 0 0 15px rgba(0, 102, 255, 0.3) !important;
            color: white !important;
        }
        
        .form-select option {
            background: var(--dark-matter) !important;
            color: white !important;
            padding: 10px !important;
        }
        
        .form-select option:hover {
            background: var(--quantum-blue) !important;
        }
        
        /* Input group fix */
        .input-group .form-control {
            border-right: none !important;
        }
        
        .input-group .input-group-text {
            border-right: 1px solid rgba(0, 102, 255, 0.3) !important;
            background: rgba(0, 102, 255, 0.1) !important;
            color: var(--quantum-blue) !important;
        }
        
        /* Placeholder */
        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.5) !important;
        }
        
        /* Checkboxes */
        .form-check-input {
            background-color: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(0, 102, 255, 0.3) !important;
        }
        
        .form-check-input:checked {
            background-color: var(--quantum-blue) !important;
            border-color: var(--quantum-blue) !important;
        }
        
        .form-check-label {
            color: white !important;
        }
        
        /* Progress bars */
        .progress {
            background: rgba(255, 255, 255, 0.1) !important;
            border-radius: 10px !important;
        }
        
        .progress-bar {
            background: linear-gradient(45deg, var(--quantum-blue), var(--success-emerald)) !important;
            border-radius: 10px !important;
        }
        
        /* Tables */
        .table {
            --bs-table-bg: transparent !important;
            --bs-table-color: white !important;
            --bs-table-border-color: rgba(255, 255, 255, 0.1) !important;
        }
        
        .table-dark {
            --bs-table-bg: transparent !important;
            color: white !important;
        }
        
        /* Dropdowns */
        .dropdown-menu {
            background: var(--dark-matter) !important;
            border: 1px solid rgba(0, 102, 255, 0.3) !important;
        }
        
        .dropdown-item {
            color: white !important;
        }
        
        .dropdown-item:hover {
            background: rgba(0, 102, 255, 0.2) !important;
            color: var(--quantum-blue) !important;
        }
        
        /* Alerts */
        .alert {
            border: none !important;
            border-radius: 10px !important;
        }
        
        .alert-success {
            background: rgba(0, 212, 170, 0.1) !important;
            color: var(--success-emerald) !important;
            border-left: 4px solid var(--success-emerald) !important;
        }
        
        .alert-danger {
            background: rgba(255, 42, 109, 0.1) !important;
            color: var(--cyber-pink) !important;
            border-left: 4px solid var(--cyber-pink) !important;
        }
        
        .alert-warning {
            background: rgba(255, 107, 53, 0.1) !important;
            color: var(--ai-orange) !important;
            border-left: 4px solid var(--ai-orange) !important;
        }
        
        .alert-info {
            background: rgba(0, 102, 255, 0.1) !important;
            color: var(--quantum-blue) !important;
            border-left: 4px solid var(--quantum-blue) !important;
        }
        
        /* Modal */
        .modal-content {
            background: var(--dark-matter) !important;
            border: 1px solid var(--quantum-blue) !important;
        }
        
        .modal-header, .modal-footer {
            border-color: rgba(0, 102, 255, 0.3) !important;
        }
        
        .btn-close {
            filter: invert(1) !important;
        }
        
        /* Text Colors */
        .text-quantum { color: var(--quantum-blue) !important; }
        .text-neural { color: var(--neural-purple) !important; }
        .text-ai { color: var(--ai-orange) !important; }
        .text-success { color: var(--success-emerald) !important; }
        .text-cyber { color: var(--cyber-pink) !important; }
        
        /* Background Colors */
        .bg-quantum { background: var(--quantum-blue) !important; }
        .bg-neural { background: var(--neural-purple) !important; }
        .bg-ai { background: var(--ai-orange) !important; }
        .bg-success { background: var(--success-emerald) !important; }
        .bg-cyber { background: var(--cyber-pink) !important; }
        .bg-dark-matter { background: var(--dark-matter) !important; }
        
        /* Badges */
        .badge.bg-quantum {
            background: linear-gradient(135deg, var(--quantum-blue), var(--neural-purple)) !important;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .quantum-pipeline {
                grid-template-columns: 1fr;
            }
            
            .ai-assistant.active {
                width: 90vw;
                height: 70vh;
            }
            
            .stat-value {
                font-size: 2.5rem;
            }
            
            .holographic-nav .d-none.d-md-flex {
                display: none !important;
            }
            
            .input-group {
                max-width: 200px !important;
            }
        }
        
        /* Mobile Menu */
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            color: var(--quantum-blue);
            font-size: 1.5rem;
        }
        
        @media (max-width: 768px) {
            .mobile-menu-btn {
                display: block;
            }
            
            .nav-menu {
                position: fixed;
                top: 80px;
                left: -100%;
                width: 100%;
                height: calc(100vh - 80px);
                background: var(--dark-matter);
                transition: left 0.3s ease;
                z-index: 999;
                padding: 2rem;
            }
            
            .nav-menu.active {
                left: 0;
            }
            
            .nav-menu .d-flex {
                flex-direction: column;
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Quantum Interface -->
    <div class="quantum-interface">
        <canvas id="quantumCanvas"></canvas>
    </div>
    
    <!-- Neural Network -->
    <div class="neural-network"></div>
    
    <!-- Neural Connections -->
    <div class="neural-connections" id="neuralConnections"></div>

    <!-- Holographic Navigation -->
    <nav class="holographic-nav">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <div class="nav-logo me-4">LEAP</div>
                    <button class="mobile-menu-btn d-md-none">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="d-none d-md-flex gap-4 nav-menu">
                        <!-- Performance Scores based on role -->
                        <?php if(isSuperAdmin()): ?>
                        <a href="admin_scores.php" class="text-quantum text-decoration-none">
                            <i class="fas fa-chart-line me-1"></i>Performance Scores
                        </a>
                        <?php else: ?>
                        <a href="my_score.php" class="text-quantum text-decoration-none">
                            <i class="fas fa-chart-line me-1"></i>My Scores
                        </a>
                        <?php endif; ?>
                        
                        <a href="dashboard.php" class="text-quantum text-decoration-none">
                            <i class="fas fa-gauge-high me-1"></i>Quantum Dashboard
                        </a>
                        
                        <a href="team_collaboration.php" class="text-quantum text-decoration-none">
                            <i class="fas fa-users me-1"></i>Team Hub
                        </a>

                        <a href="leads.php" class="text-quantum text-decoration-none">
                            <i class="fas fa-bolt me-1"></i>Neural Pipeline
                        </a>
                        
                        <?php if(isSuperAdmin()): ?>
                        <a href="users.php" class="text-quantum text-decoration-none">
                            <i class="fas fa-user-cog me-1"></i>Team Management
                        </a>
                        <a href="import.php" class="text-quantum text-decoration-none">
                            <i class="fas fa-file-import me-1"></i>CSV Import
                        </a>
                        <?php endif; ?>
                        
                        <a href="reports.php" class="text-quantum text-decoration-none">
                            <i class="fas fa-brain me-1"></i>AI Predictions
                        </a>
                    </div>
                </div>
                
                <div class="d-flex align-items-center gap-3">
                    <!-- Neural Search -->
                    <div class="input-group d-none d-md-flex" style="max-width: 400px;">
                        <span class="input-group-text bg-dark border-quantum text-quantum">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text" class="form-control bg-dark border-quantum text-light" placeholder="Neural Search Across Dimensions...">
                    </div>
                    
                    <!-- User Dropdown -->
                    <div class="dropdown">
                        <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle text-quantum" data-bs-toggle="dropdown">
                            <div class="rounded-circle bg-quantum d-flex align-items-center justify-content-center me-2" style="width: 45px; height: 45px;">
                                <i class="fas fa-user-astronaut"></i>
                            </div>
                            <div class="d-none d-md-block">
                                <div class="small"><?php echo $_SESSION['name'] ?? 'User'; ?></div>
                                <div class="x-small text-muted"><?php echo $_SESSION['company_name'] ?? 'Company'; ?></div>
                            </div>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-dark">
                            <li>
                                <span class="dropdown-item-text">
                                    <i class="fas fa-building me-2"></i>
                                    <strong><?php echo $_SESSION['company_name'] ?? 'Company'; ?></strong>
                                </span>
                            </li>
                            <li>
                                <span class="dropdown-item-text">
                                    <i class="fas fa-shield-alt me-2"></i>
                                    <?php echo ucfirst(str_replace('_', ' ', $_SESSION['role'] ?? '')); ?>
                                </span>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="profile.php">
                                    <i class="fas fa-user-cog me-2"></i>Profile Settings
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="auth/logout.php">
                                    <i class="fas fa-rocket me-2"></i>Quantum Logout
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Mobile Menu (hidden by default) -->
    <div class="nav-menu d-md-none">
        <div class="container">
            <div class="d-flex flex-column gap-3 py-4">
                <?php if(isSuperAdmin()): ?>
                <a href="admin_scores.php" class="text-quantum text-decoration-none py-2">
                    <i class="fas fa-chart-line me-2"></i>Performance Scores
                </a>
                <?php else: ?>
                <a href="my_score.php" class="text-quantum text-decoration-none py-2">
                    <i class="fas fa-chart-line me-2"></i>My Scores
                </a>
                <?php endif; ?>
                
                <a href="dashboard.php" class="text-quantum text-decoration-none py-2">
                    <i class="fas fa-gauge-high me-2"></i>Quantum Dashboard
                </a>
                
                <a href="team_collaboration.php" class="text-quantum text-decoration-none py-2">
                    <i class="fas fa-users me-2"></i>Team Hub
                </a>

                <a href="leads.php" class="text-quantum text-decoration-none py-2">
                    <i class="fas fa-bolt me-2"></i>Neural Pipeline
                </a>
                
                <?php if(isSuperAdmin()): ?>
                <a href="users.php" class="text-quantum text-decoration-none py-2">
                    <i class="fas fa-user-cog me-2"></i>Team Management
                </a>
                <a href="import.php" class="text-quantum text-decoration-none py-2">
                    <i class="fas fa-file-import me-2"></i>CSV Import
                </a>
                <?php endif; ?>
                
                <a href="reports.php" class="text-quantum text-decoration-none py-2">
                    <i class="fas fa-brain me-2"></i>AI Predictions
                </a>
            </div>
        </div>
    </div>

    <div class="container py-4">