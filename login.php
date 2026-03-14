<?php 
$page_title = 'Login';
include('includes/header.php'); 

$error = '';
$success = '';

if ($_POST) {
  try {
    include('includes/db.php');
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT id, name, email, password_hash, role, status FROM users WHERE email = ? AND status = 'active'");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password_hash'])) {
      session_start();
      $_SESSION['user_id'] = $user['id'];
      $_SESSION['name'] = $user['name'];
      $_SESSION['email'] = $user['email'];
      $_SESSION['role'] = $user['role'];
      
      // Redirect based on role
      $redirect = match($user['role']) {
        'admin' => 'admin.php',
        'organizer' => 'dashboard/index.php',
        'participant' => 'profile.php',
        default => 'index.php'
      };
      header("Location: $redirect");
      exit;
    } else {
      $error = 'Invalid email or password.';
    }
  } catch (PDOException $e) {
    $error = 'Database error. Ensure schema imported.';
  }
}
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
      <div class="card shadow-lg border-0 polaroid">
        <div class="card-body p-5">
          <div class="text-center mb-5">
            <h1 class="display-5 fw-bold mb-3" style="font-family: 'Playfair Display', serif;">Welcome Back</h1>
            <p class="lead text-muted">Sign in to your Memora account</p>
          </div>
          
          <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
          <?php endif; ?>
          
          <form method="POST">
            <div class="mb-4">
              <label class="form-label fw-bold">Email</label>
              <input type="email" name="email" class="form-control form-control-lg" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            <div class="mb-4">
              <label class="form-label fw-bold">Password</label>
              <input type="password" name="password" class="form-control form-control-lg" required>
            </div>
            <button type="submit" class="btn btn-primary btn-lg w-100 mb-3">Sign In</button>
          </form>
          
          <div class="text-center">
            <p class="text-muted mb-0">Don't have an account? <a href="register.php">Sign up here</a></p>
            <p class="text-warning fw-bold mb-2">🔐 <a href="admin_login.php" class="text-decoration-none">Admin Login</a></p>
            <p class="small">Test accounts: organizer@memora.com / john@memora.com (password: password)</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include('includes/footer.php'); ?>

