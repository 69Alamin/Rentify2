<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once '../db_conn.php';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    // Check if coming from booking flow
    if (isset($_SESSION['pending_booking'])) {
        header('Location: /Rentify/bookings/confirm.php');
    } else {
        // Redirect based on user type
        if ($_SESSION['user_type'] === 'vendor') {
            header('Location: /Rentify/vendor/dashboard.php');
        } elseif ($_SESSION['user_type'] === 'admin') {
            header('Location: /Rentify/admin/dashboard.php');
        } else {
            // Customer/User goes to home
            header('Location: /Rentify/home.php');
        }
    }
    exit();
}

// Get return parameter
$return_to = $_GET['return'] ?? '';
$show_booking_message = ($return_to === 'booking');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email    = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $error = 'Please fill in all fields';
        } else {
            // Use prepared statement
            $sql = "SELECT * FROM users WHERE email = ? LIMIT 1";
            $result = db_query($sql, 's', [$email]);

            if ($result && mysqli_num_rows($result) === 1) {
                $user = mysqli_fetch_assoc($result);
                if (password_verify($password, $user['password_hash'])) {
                    // Regenerate session ID to prevent session fixation
                    session_regenerate_id(true);
                    
                    $_SESSION['user_id']   = $user['id'];
                    $_SESSION['name']      = $user['full_name'];
                    $_SESSION['email']     = $user['email'];
                    $_SESSION['user_type'] = $user['user_type'];
                    
                    // Check if there's a pending booking
                    if (isset($_SESSION['pending_booking'])) {
                        header('Location: /Rentify/bookings/confirm.php');
                    } else {
                        // Redirect based on user type
                        if ($user['user_type'] === 'vendor') {
                            header('Location: /Rentify/vendor/dashboard.php');
                        } elseif ($user['user_type'] === 'admin') {
                            header('Location: /Rentify/admin/dashboard.php');
                        } else {
                            // Customer/User goes to home
                            header('Location: /Rentify/home.php');
                        }
                    }
                    exit();
                }
            }
            $error = 'Invalid email or password';
        }
    }
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<style>
    .auth-wrapper {
        min-height: 80vh;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        padding: 2rem;
    }
    
    .auth-card {
        background: white;
        padding: 2.5rem;
        border-radius: 12px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        width: 100%;
        max-width: 450px;
    }
    
    .auth-header {
        text-align: center;
        margin-bottom: 2rem;
    }
    
    .auth-header h1 {
        color: #2c3e50;
        margin-bottom: 0.5rem;
        font-size: 2rem;
    }
    
    .auth-header p {
        color: #666;
    }
    
    .booking-notice {
        background: #fff3cd;
        border-left: 4px solid #ffc107;
        padding: 1rem;
        margin-bottom: 1.5rem;
        border-radius: 4px;
    }
    
    .booking-notice p {
        margin: 0;
        color: #856404;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .form-group {
        margin-bottom: 1.5rem;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        color: #2c3e50;
        font-weight: 500;
    }
    
    .form-group input {
        width: 100%;
        padding: 0.8rem;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 1rem;
        transition: border 0.3s;
    }
    
    .form-group input:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }
    
    .btn-login {
        width: 100%;
        background: #ff6b35;
        color: white;
        padding: 1rem;
        border: none;
        border-radius: 6px;
        font-size: 1.1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .btn-login:hover {
        background: #ff8555;
        transform: translateY(-2px);
    }
    
    .auth-divider {
        text-align: center;
        margin: 1.5rem 0;
        color: #999;
        position: relative;
    }
    
    .auth-divider::before,
    .auth-divider::after {
        content: '';
        position: absolute;
        top: 50%;
        width: 40%;
        height: 1px;
        background: #ddd;
    }
    
    .auth-divider::before {
        left: 0;
    }
    
    .auth-divider::after {
        right: 0;
    }
    
    .auth-footer {
        text-align: center;
        margin-top: 1.5rem;
        color: #666;
    }
    
    .auth-footer a {
        color: #667eea;
        text-decoration: none;
        font-weight: 600;
    }
    
    .auth-footer a:hover {
        text-decoration: underline;
    }
    
    .alert {
        padding: 1rem;
        border-radius: 6px;
        margin-bottom: 1rem;
    }
    
    .alert-error {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }
</style>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <h1><i class="fas fa-bed"></i> Rentify</h1>
            <p>Login to complete your booking</p>
        </div>
        
        <?php if ($show_booking_message): ?>
            <div class="booking-notice">
                <p>
                    <i class="fas fa-info-circle"></i>
                    <strong>Almost there!</strong> Login or create an account to confirm your booking.
                </p>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            
            <div class="form-group">
                <label for="email">
                    <i class="fas fa-envelope"></i> Email Address
                </label>
                <input type="email" 
                       id="email" 
                       name="email" 
                       placeholder="Enter your email" 
                       required 
                       autocomplete="email">
            </div>
            
            <div class="form-group">
                <label for="password">
                    <i class="fas fa-lock"></i> Password
                </label>
                <input type="password" 
                       id="password" 
                       name="password" 
                       placeholder="Enter your password" 
                       required>
            </div>
            
            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> Login & Continue
            </button>
        </form>
        
        <div class="auth-divider">OR</div>
        
        <div class="auth-footer">
            <p>
                Don't have an account? 
                <a href="/Rentify/auth/register.php<?php echo $show_booking_message ? '?return=booking' : ''; ?>">
                    Create one now
                </a>
            </p>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>