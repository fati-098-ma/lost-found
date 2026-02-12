<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/function.php';

// Redirect if already logged in
if (is_logged_in()) {
redirect(BASE_URL . 'dashboard');
}

// Login form handling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
     if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF token validation failed");
    }
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $_SESSION['error'] = 'Please enter both 
        username and password';
    } else {
        $stmt = $pdo->prepare("SELECT id, password FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $username;
redirect(BASE_URL . 'dashboard');
        } else {
            $_SESSION['error'] = 'Invalid username or password';
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h2 class="text-center">Student Login</h2>
                </div>
                <div class="card-body">
                    <form method="POST">
                     <?= csrf_field() ?>   
                        <div class="mb-3">
                            <label for="username" class="form-label">Student ID</label>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Login</button>
                    </form>
                </div>
                <div class="card-footer text-center">
                    <a href="<?= BASE_URL ?>register">Create new account</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php';
 ?>