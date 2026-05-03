<?php
// register.php

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include necessary files
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Provide a lightweight Database wrapper if includes/database.php did not define it.
// This ensures new Database() returns a PDO connection using DB_* constants if available.
if (!class_exists('Database')) {
    class Database {
        private $conn;

        public function connect() {
            if ($this->conn) {
                return $this->conn;
            }

            $host = defined('DB_HOST') ? constant('DB_HOST') : '127.0.0.1';
            $dbname = defined('DB_NAME') ? constant('DB_NAME') : 'smart_flood_db';
            $user = defined('DB_USER') ? constant('DB_USER') : 'root';
            $pass = defined('DB_PASS') ? constant('DB_PASS') : '';
            $charset = defined('DB_CHARSET') ? constant('DB_CHARSET') : 'utf8mb4';

            $dsn = "mysql:host={$host};dbname={$dbname};charset={$charset}";

            try {
                $this->conn = new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
            } catch (PDOException $e) {
                // Re-throw so existing error handling in the file can catch it
                throw $e;
            }

            return $this->conn;
        }
    }
}

// If already logged in, redirect
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

// Define allowed user types
$allowed_user_types = ['admin', 'government'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitizeInput($_POST['name']);
    $email = sanitizeInput($_POST['email']);
    $password = sanitizeInput($_POST['password']);
    $confirm_password = sanitizeInput($_POST['confirm_password']);
    $phone = sanitizeInput($_POST['phone']);
    $address = sanitizeInput($_POST['address']);
    $user_type = sanitizeInput($_POST['user_type']);
    
    // Validate user type
    if (!in_array($user_type, $allowed_user_types)) {
        $user_type = 'admin'; // Default to admin if invalid
    }
    
    // Validate input
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all required fields';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } else {
        try {
            $db = new Database();
            $conn = $db->connect();
            
            // Check if email already exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = :email");
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $error = 'Email already registered';
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert new user
                $stmt = $conn->prepare("INSERT INTO users (name, email, password, user_type, phone, address, created_at, updated_at) 
                                       VALUES (:name, :email, :password, :user_type, :phone, :address, NOW(), NOW())");
                
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':password', $hashed_password);
                $stmt->bindParam(':user_type', $user_type);
                $stmt->bindParam(':phone', $phone);
                $stmt->bindParam(':address', $address);
                
                if ($stmt->execute()) {
                    $success = 'Registration successful! You can now <a href="login.php">login</a>.';
                    
                    // Clear form
                    $name = $email = $phone = $address = '';
                    $user_type = 'admin';
                } else {
                    $error = 'Registration failed. Please try again.';
                }
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Smart Flood Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #3b71ca;
            --secondary-color: #2d4ea8;
            --accent-color: #17a2b8;
            --light-bg: #f8f9fa;
            --dark-bg: #212529;
        }
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .register-container {
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            padding: 2.5rem;
            width: 100%;
            max-width: 500px;
            transition: all 0.3s ease;
        }
        .register-container:hover {
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
        }
        .register-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .register-header h2 {
            color: var(--primary-color);
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        .register-header p {
            color: #6c757d;
            font-size: 1rem;
        }
        .form-label {
            font-weight: 500;
            margin-bottom: 0.5rem;
            color: #495057;
        }
        .form-control, .form-select {
            padding: 0.75rem 1rem;
            border-radius: 8px;
            border: 1px solid #ced4da;
            transition: all 0.3s;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(59, 113, 202, 0.25);
        }
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 0.75rem;
            border-radius: 8px;
            font-weight: 600;
            letter-spacing: 0.5px;
            transition: all 0.3s;
        }
        .btn-primary:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
            transform: translateY(-2px);
        }
        .alert {
            border-radius: 8px;
            padding: 0.75rem 1.25rem;
            margin-bottom: 1.5rem;
        }
        .flood-icon {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
            display: inline-block;
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .login-link {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #dee2e6;
        }
        .login-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-header">
            <div class="flood-icon">
                <i class="bi bi-droplet-fill"></i>
            </div>
            <h2>Create Account</h2>
            <p class="text-muted">Join the Smart Flood Platform</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="name" name="name" required
                       value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>" placeholder="Enter your full name">
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                <input type="email" class="form-control" id="email" name="email" required
                       value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" placeholder="Enter your email">
            </div>

            <div class="mb-3">
                <label for="user_type" class="form-label">Account Type <span class="text-danger">*</span></label>
                <select class="form-select" id="user_type" name="user_type" required>
                    <option value="admin" <?php echo (isset($user_type) && $user_type == 'admin') ? 'selected' : ''; ?>>Administrator</option>
                    <option value="government" <?php echo (isset($user_type) && $user_type == 'government') ? 'selected' : ''; ?>>Government Official</option>
                </select>
            </div>

            <div class="mb-3">
                <label for="phone" class="form-label">Phone Number</label>
                <input type="tel" class="form-control" id="phone" name="phone"
                       value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>" placeholder="Enter your phone number">
            </div>

            <div class="mb-3">
                <label for="address" class="form-label">Address</label>
                <textarea class="form-control" id="address" name="address" rows="2"
                          placeholder="Enter your address"><?php echo isset($address) ? htmlspecialchars($address) : ''; ?></textarea>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                <input type="password" class="form-control" id="password" name="password" required
                       placeholder="Enter your password (min. 6 characters)">
            </div>

            <div class="mb-3">
                <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required
                       placeholder="Confirm your password">
            </div>

            <button type="submit" class="btn btn-primary w-100">Register</button>
        </form>

        <div class="login-link">
            <p>Already have an account? <a href="login.php">Login here</a></p>
        </div>
    </div>
</body>
</html>
