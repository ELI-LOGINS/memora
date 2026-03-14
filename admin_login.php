<?php 
$page_title = 'Admin Portal - Memora';
include('includes/header.php'); 

$error = '';

if ($_POST) {
  try {
    include('includes/db.php');
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
$stmt = $pdo->prepare("SELECT id, name, email, password_hash, status FROM admins WHERE email = ? AND status = 'active'");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();
    
    if ($admin && password_verify($password, $admin['password_hash'])) {
      session_start();
      $_SESSION['admin_id'] = $admin['id'];
      $_SESSION['admin_name'] = $admin['name'];
      $_SESSION['admin_email'] = $admin['email'];
      
      // Update last login
      $update = $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?");
      $update->execute([$admin['id']]);
      
      header("Location: admin.php");
      exit;
    } else {
      $error = 'Invalid admin credentials.';
    }
  } catch (PDOException $e) {
    $error = 'Database error. Ensure schema imported.';
  }
}
?>

<div class="container py-5 min-vh-100 d-flex align-items-center">
  <div class="row justify-content-center w-100">
    <div class="col-md-6 col-lg-4">
      <div class="card shadow-xl border-0" style="background: linear-gradient(145deg, var(--dark), #2a2723); border-radius: 20px;">
        <div class="card-body p-5 text-center text-white">
          <div class="mb-5">
            <div class="bg-primary rounded-circle mx-auto mb-4 d-flex align-items-center justify-content-center" style="width: 100px; height: 100px; font-size: 2.5rem; font-weight: bold; box-shadow: 0 8px 25px rgba(212,132,90,0.4);">
              A
            </div>
            <h1 class="display-4 fw-bold mb-3" style="font-family: 'Playfair Display', serif; text-shadow: 0 2px 4px rgba(0,0,0,0.5);">Admin Portal</h1>
            <p class="lead opacity-90 mb-0">Secure access to management dashboard</p>
          </div>
          
          <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" style="background: rgba(220,53,69,0.15); border: 1px solid rgba(220,53,69,0.3);">
              <?php echo htmlspecialchars($error); ?>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
          <?php endif; ?>
          
          <form method="POST">
            <div class="mb-4">
              <label class="form-label fw-bold fs-5 mb-3 d-block">Admin Email</label>
              <input type="email" name="email" class="form-control form-control-lg bg-dark border-primary text-white" 
                     style="border-color: var(--primary) !important; box-shadow: 0 0 0 0.2rem rgba(212,132,90,0.25);" 
                     placeholder="admin@memora.com" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            <div class="mb-5">
              <label class="form-label fw-bold fs-5 mb-3 d-block">Password</label>
              <input type="password" name="password" class="form-control form-control-lg bg-dark border-primary text-white" 
                     style="border-color: var(--primary) !important; box-shadow: 0 0 0 0.2rem rgba(212,132,90,0.25);" 
                     placeholder="Enter password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-lg w-100 py-3 mb-4 fw-bold shadow-lg" 
                    style="background: linear-gradient(145deg, var(--primary), var(--accent)); border: none; font-size: 1.1rem;">
              <i class="bi bi-shield-check me-2"></i>Enter Admin Dashboard
            </button>
          </form>
          
          <div class="text-center pt-3">
            <p class="text-white-50 mb-2">← <a href="login.php" class="text-primary text-decoration-none fw-medium">User Login</a></p>
            <div class="text-white-50 small fst-italic">
              Test: admin@memora.com / password
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include('includes/footer.php'); ?>
