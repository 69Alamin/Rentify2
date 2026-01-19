<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once '../db_conn.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email     = sanitize($_POST['email'] ?? '');
    $phone     = sanitize($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';
    $user_type = $_POST['user_type'] ?? 'customer';

    if ($full_name === '' || $email === '' || $phone === '' || $password === '' || $confirm === '') {
        $error = 'Please fill in all fields';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match';
    } elseif (!in_array($user_type, ['customer','vendor','driver','admin'], true)) {
        $error = 'Invalid user type';
    } else {
        $check = mysqli_query(
            $conn,
            "SELECT id FROM users WHERE email = '$email' OR phone = '$phone' LIMIT 1"
        );
        if ($check && mysqli_num_rows($check) > 0) {
            $error = 'Email or phone already registered';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $sql  = "INSERT INTO users (full_name, email, phone, password_hash, user_type)
                     VALUES ('$full_name', '$email', '$phone', '$hash', '$user_type')";
            if (mysqli_query($conn, $sql)) {
                $success = 'Registration successful. You can login now.';
            } else {
                $error = 'Registration failed.';
            }
        }
    }
}
include '../includes/header.php';
include '../includes/navbar.php';
?>
<div class="auth-container">
    <div class="auth-card">
        <h2>Create an account</h2>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php elseif ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="post">
            <label>Full name
                <input type="text" name="full_name" required>
            </label>
            <label>Email
                <input type="email" name="email" required>
            </label>
            <label>Phone
                <input type="text" name="phone" required>
            </label>
            <label>Password
                <input type="password" name="password" required>
            </label>
            <label>Confirm password
                <input type="password" name="confirm_password" required>
            </label>
            <label>User type
                <select name="user_type">
                    <option value="customer">Customer</option>
                    <option value="vendor">Vendor</option>
                    <option value="driver">Driver</option>
                </select>
            </label>
            <button type="submit" class="btn-primary btn-full">Sign up</button>
        </form>
        <p>Already have an account? <a href="/Rentify/auth/login.php">Login</a></p>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
