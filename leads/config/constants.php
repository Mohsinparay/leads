<?php
// Prevent multiple inclusions
if (!defined('LEAP_CONSTANTS_DEFINED')) {
    define('LEAP_CONSTANTS_DEFINED', true);

    // Start session at the very beginning
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Initialize session arrays if they don't exist
    if (!isset($_SESSION['user_id'])) $_SESSION['user_id'] = null;
    if (!isset($_SESSION['company_id'])) $_SESSION['company_id'] = null;
    if (!isset($_SESSION['role'])) $_SESSION['role'] = null;
    if (!isset($_SESSION['company_name'])) $_SESSION['company_name'] = null;
    if (!isset($_SESSION['company_domain'])) $_SESSION['company_domain'] = null;
    if (!isset($_SESSION['name'])) $_SESSION['name'] = null;

    function isLoggedIn() {
        return !empty($_SESSION['user_id']) && !empty($_SESSION['company_id']);
    }

    function isSuperAdmin() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin';
    }

    function isSalesExecutive() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'sales_executive';
    }

    function getCurrentCompanyId() {
        return $_SESSION['company_id'] ?? null;
    }

    function getCurrentUserId() {
        return $_SESSION['user_id'] ?? null;
    }

    function requireAuth() {
        if (!isLoggedIn()) {
            header("Location: auth/login.php");
            exit;
        }
    }

    function requireSuperAdmin() {
        requireAuth();
        if (!isSuperAdmin()) {
            header("Location: dashboard.php");
            exit;
        }
    }

    function getCompanyUsers($db, $company_id) {
        try {
            $query = "SELECT id, name, role FROM users WHERE company_id = ? AND status = 'active'";
            $stmt = $db->prepare($query);
            $stmt->execute([$company_id]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error getting company users: " . $e->getMessage());
            return [];
        }
    }

    function generateAIScore() {
        return rand(65, 95); // Simulate AI score between 65-95%
    }

    // Security function to sanitize output
    function escape($data) {
        if (is_array($data)) {
            return array_map('escape', $data);
        }
        return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
    }

    // Check if user can access lead
    function canAccessLead($db, $lead_id, $user_id, $company_id, $role) {
        try {
            if ($role === 'super_admin') {
                $query = "SELECT id FROM leads WHERE id = ? AND company_id = ?";
                $stmt = $db->prepare($query);
                $stmt->execute([$lead_id, $company_id]);
            } else {
                $query = "SELECT id FROM leads WHERE id = ? AND company_id = ? AND assigned_to = ?";
                $stmt = $db->prepare($query);
                $stmt->execute([$lead_id, $company_id, $user_id]);
            }
            return $stmt->fetch() !== false;
        } catch (Exception $e) {
            error_log("Error checking lead access: " . $e->getMessage());
            return false;
        }
    }

    // Get user role safely
    function getUserRole() {
        return $_SESSION['role'] ?? 'unknown';
    }
}
?>