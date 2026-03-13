<?php 
$page_title = 'Get Started - Memora';
include('includes/header.php'); 

$message = '';
$error = '';

if ($_POST) {
  try {
    include('includes/db.php');
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    
    if (strlen($password) < 6) {
      throw new Exception('Password must be at least 6 characters.');
    }
    
    $hash = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $email, $hash, $role]);
    
    $message = 'Account created! Please <a href="login.php">sign in</a>.';
  } catch (PDOException $e) {
    if ($e->getCode() == 23000) {
      $error = 'Email already registered.';
    } else {
      $error = 'Registration failed. Try again.';
    }
  } catch (Exception $e) {
    $error = $e->getMessage();
  }
}
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
      <div class="card shadow-lg border-0 rounded-4 polaroid">
        <div class="card-body p-5">
          <div class="text-center mb-5">
            <h1 class="display-4 fw-bold mb-3" style="font-family: 'Playfair Display', serif;">Join Memora</h1>
            <p class="lead text-muted">Create your account to start sharing memories</p>
          </div>
          
          <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
          <?php endif; ?>
          
          <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
          <?php else: ?>
            <form method="POST">
              <div class="row">
                <div class="col-md-6 mb-4">
                  <label class="form-label fw-bold">Full Name</label>
                  <input type="text" name="name" class="form-control form-control-lg" required>
                </div>
                <div class="col-md-6 mb-4">
                  <label class="form-label fw-bold">Email</label>
                  <input type="email" name="email" class="form-control form-control-lg" required>
                </div>
              </div>
              <div class="mb-4">
                <label class="form-label fw-bold">Password</label>
                <input type="password" name="password" class="form-control form-control-lg" required minlength="6">
              </div>
              <div class="mb-5">
                <label class="form-label fw-bold">I'm here to...</label>
                <div class="row g-3 mt-2">
                  <div class="col-md-6">
                    <div class="form-check">
                      <input class="form-check-input" type="radio" name="role" id="participant" value="participant" required checked>
                      <label class="form-check-label fw-medium" for="participant">
                        Attend events & share photos
                      </label>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-check">
                      <input class="form-check-input" type="radio" name="role" id="organizer" value="organizer">
                      <label class="form-check-label fw-medium" for="organizer">
                        Organize events
                      </label>
                    </div>
                  </div>
                </div>
              </div>
              <button type="submit" class="btn btn-primary btn-lg w-100 py-3">Create Account</button>
            </form>
          <?php endif; ?>
          
          <div class="text-center mt-4">
            <p class="text-muted">Already have an account? <a href="login.php">Sign in</a></p>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include('includes/footer.php'); ?>

