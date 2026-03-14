<?php 
session_start();
if (!isset($_SESSION['admin_id'])) {
  header('Location: admin_login.php');
  exit;
}

$page_title = 'Admin Dashboard - Memora';
include('includes/header.php'); 

include('includes/db.php');

// Handle Admin CRUD
if ($_POST['action'] ?? '') {
  try {
    if ($_POST['action'] == 'add_admin') {
      $name = trim($_POST['name']);
      $email = trim($_POST['email']);
      $password = $_POST['password'];
      $status = $_POST['status'];
      
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $stmt = $pdo->prepare("INSERT INTO admins (name, email, password_hash, status) VALUES (?, ?, ?, ?)");
      $stmt->execute([$name, $email, $hash, $status]);
      
      $_SESSION['success'] = 'Admin created successfully!';
      header('Location: admin.php#admin-mgmt');
      exit;
    }
  } catch (PDOException $e) {
    if ($e->getCode() == 23000) {
      $_SESSION['error'] = 'Email already exists.';
    } else {
      $_SESSION['error'] = 'Operation failed.';
    }
    header('Location: admin.php');
    exit;
  }
}

// Platform stats
$stats = [
  'total_users' => $pdo->query('SELECT COUNT(*) FROM users WHERE status = "active"')->fetchColumn(),
  'total_events' => $pdo->query('SELECT COUNT(*) FROM events')->fetchColumn(),
  'pending_events' => $pdo->query("SELECT COUNT(*) FROM events WHERE status = 'pending'")->fetchColumn(),
  'total_media' => $pdo->query('SELECT COUNT(*) FROM media WHERE status = "approved"')->fetchColumn(),
  'reported_media' => $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'pending'")->fetchColumn()
];

// Recent signups
$recent_users = $pdo->query('SELECT * FROM users WHERE status = "active" ORDER BY created_at DESC LIMIT 5')->fetchAll();

// Pending events
$pending_events = $pdo->query("SELECT e.*, u.name as organizer FROM events e JOIN users u ON e.organizer_id = u.id WHERE e.status = 'pending' ORDER BY e.created_at DESC LIMIT 10")->fetchAll();
?>

<div class="container-fluid py-4">
  <div class="row">
    <nav class="col-md-3 col-lg-2 d-none d-md-block bg-light sidebar collapse-target">
      <div class="position-sticky pt-3 sidebar-sticky">
        <ul class="nav flex-column">
          <li class="nav-item">
            <a class="nav-link active fw-bold" href="#overview">
              <i class="bi bi-house-door me-2"></i>Overview
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#pending-events">
              <i class="bi bi-hourglass-split me-2"></i>Pending Events (<?php echo $stats['pending_events']; ?>)
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#users">
              <i class="bi bi-people me-2"></i>Users
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#reports">
              <i class="bi bi-flag me-2"></i>Media Reports (<?php echo $stats['reported_media']; ?>)
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#settings">
              <i class="bi bi-gear me-2"></i>Settings
            </a>
          </li>
        </ul>
      </div>
    </nav>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
      <!-- Overview Section -->
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2 fw-bold" style="font-family: 'Playfair Display', serif;">Admin Dashboard</h1>
      </div>

      <!-- Stats Grid -->
      <div class="row g-4 mb-5">
        <div class="col-xl-3 col-md-6">
          <div class="card border-0 shadow h-100">
            <div class="card-body text-center p-5">
              <i class="bi bi-people-fill display-4 text-primary mb-3 opacity-75"></i>
              <div class="h1 fw-bold text-primary mb-1"><?php echo number_format($stats['total_users']); ?></div>
              <div class="text-muted h6 mb-0">Active Users</div>
            </div>
          </div>
        </div>
        <div class="col-xl-3 col-md-6">
          <div class="card border-0 shadow h-100">
            <div class="card-body text-center p-5">
              <i class="bi bi-calendar4-event-fill display-4 text-success mb-3 opacity-75"></i>
              <div class="h1 fw-bold text-success mb-1"><?php echo number_format($stats['total_events']); ?></div>
              <div class="text-muted h6 mb-0">Total Events</div>
            </div>
          </div>
        </div>
        <div class="col-xl-3 col-md-6">
          <div class="card border-0 shadow h-100">
            <div class="card-body text-center p-5">
              <i class="bi bi-images-fill display-4 text-info mb-3 opacity-75"></i>
              <div class="h1 fw-bold text-info mb-1"><?php echo number_format($stats['total_media']); ?></div>
              <div class="text-muted h6 mb-0">Approved Media</div>
            </div>
          </div>
        </div>
        <div class="col-xl-3 col-md-6">
          <div class="card border-0 shadow h-100">
            <div class="card-body text-center p-5">
              <i class="bi bi-clock-history display-4 text-warning mb-3 opacity-75"></i>
              <div class="h1 fw-bold text-warning mb-1"><?php echo $stats['pending_events']; ?></div>
              <div class="text-muted h6 mb-0">Pending Events</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Recent Activity -->
      <div class="row mb-5">
        <div class="col-12">
          <div class="card shadow-lg">
            <div class="card-header border-0">
              <h5 class="card-title mb-0 fw-bold">Recent Signups</h5>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-hover">
                  <thead>
                    <tr>
                      <th>User</th>
                      <th>Email</th>
                      <th>Role</th>
                      <th>Joined</th>
                      <th>Status</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($recent_users as $user): ?>
                      <tr>
                        <td><?php echo htmlspecialchars($user['name']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td>
                          <span class="badge bg-<?php echo $user['role']=='admin' ? 'danger' : ($user['role']=='organizer' ? 'success' : 'primary'); ?>">
                            <?php echo ucfirst($user['role']); ?>
                          </span>
                        </td>
                        <td><?php echo date('M j, g:i A', strtotime($user['created_at'])); ?></td>
                        <td>
                          <span class="badge bg-<?php echo $user['status']=='active' ? 'success' : 'warning'; ?>">
                            <?php echo ucfirst($user['status']); ?>
                          </span>
                        </td>
                        <td>
                          <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown">...</button>
                            <ul class="dropdown-menu">
                              <li><a class="dropdown-item" href="#">Suspend</a></li>
                              <li><a class="dropdown-item" href="#">Change Role</a></li>
                              <li><hr class="dropdown-divider"></li>
                              <li><a class="dropdown-item text-danger" href="#">Delete</a></li>
                            </ul>
                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Pending Events -->
      <div class="card shadow-lg mb-5">
        <div class="card-header border-0 d-flex justify-content-between">
          <h5 class="mb-0 fw-bold">Pending Event Approvals (<?php echo $stats['pending_events']; ?>)</h5>
          <a href="#" class="btn btn-sm btn-outline-primary">View All</a>
        </div>
        <?php if (empty($pending_events)): ?>
          <div class="card-body text-center py-5">
            <i class="bi bi-check-circle-fill fs-1 text-success mb-3"></i>
            <h6 class="text-success">No pending events</h6>
            <p class="text-muted">All submitted events have been reviewed</p>
          </div>
        <?php else: ?>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-hover">
                <thead class="table-light">
                  <tr>
                    <th>Event</th>
                    <th>Organizer</th>
                    <th>Category</th>
                    <th>Submitted</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($pending_events as $event): ?>
                    <tr>
                      <td>
                        <strong><?php echo htmlspecialchars($event['name']); ?></strong><br>
                        <small class="text-muted"><?php echo substr($event['description'], 0, 80); ?>...</small>
                      </td>
                      <td><?php echo htmlspecialchars($event['organizer']); ?></td>
                      <td><?php echo htmlspecialchars($event['category']); ?></td>
                      <td><?php echo date('M j', strtotime($event['created_at'])); ?></td>
                      <td>
                        <div class="btn-group" role="group">
                          <button class="btn btn-sm btn-success" onclick="approveEvent(<?php echo $event['id']; ?>)">Approve</button>
                          <button class="btn btn-sm btn-outline-danger" onclick="rejectEvent(<?php echo $event['id']; ?>)">Reject</button>
                          <button class="btn btn-sm btn-outline-primary" onclick="previewEvent('<?php echo $event['slug']; ?>')">Preview</button>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <!-- NEW: Admin Management CRUD -->
      <div class="card shadow-lg mb-5">
        <div class="card-header border-0 d-flex justify-content-between align-items-center">
          <h5 class="card-title mb-0 fw-bold">Admin Management</h5>
          <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addAdminModal">+ Add Admin</button>
        </div>
        <div class="card-body">
          <?php 
          $admins = $pdo->query("SELECT * FROM admins ORDER BY created_at DESC")->fetchAll();
          if (empty($admins)): ?>
            <div class="text-center py-5">
              <i class="bi bi-person-plus fs-1 text-muted mb-3"></i>
              <h6 class="text-muted">No admins found</h6>
              <p class="text-muted">Add your first admin account above</p>
            </div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-hover">
                <thead class="table-dark">
                  <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Last Login</th>
                    <th>Created</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($admins as $admin): ?>
                    <tr>
                      <td><?php echo $admin['id']; ?></td>
                      <td><strong><?php echo htmlspecialchars($admin['name']); ?></strong></td>
                      <td><?php echo htmlspecialchars($admin['email']); ?></td>
                      <td>
                        <span class="badge bg-<?php echo $admin['status']=='active' ? 'success' : 'warning'; ?>">
                          <?php echo ucfirst($admin['status']); ?>
                        </span>
                      </td>
                      <td><?php echo $admin['last_login'] ? date('M j, g:i A', strtotime($admin['last_login'])) : 'Never'; ?></td>
                      <td><?php echo date('M j', strtotime($admin['created_at'])); ?></td>
                      <td>
                        <div class="btn-group btn-group-sm" role="group">
                          <button class="btn btn-outline-primary" onclick="editAdmin(<?php echo $admin['id']; ?>)">
                            <i class="bi bi-pencil"></i>
                          </button>
                          <?php if ($admin['id'] > 1): ?>
                            <button class="btn btn-outline-danger" onclick="deleteAdmin(<?php echo $admin['id']; ?>)">
                              <i class="bi bi-trash"></i>
                            </button>
                          <?php endif; ?>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Add Admin Modal -->
      <div class="modal fade" id="addAdminModal" tabindex="-1">
        <div class="modal-dialog">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">Add New Admin</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
              <div class="modal-body">
                <input type="hidden" name="action" value="add_admin">
                <div class="mb-3">
                  <label class="form-label">Name</label>
                  <input type="text" name="name" class="form-control" required>
                </div>
                <div class="mb-3">
                  <label class="form-label">Email</label>
                  <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                  <label class="form-label">Password</label>
                  <input type="password" name="password" class="form-control" minlength="6" required>
                </div>
                <div class="mb-3">
                  <label class="form-label">Status</label>
                  <select name="status" class="form-control">
                    <option value="active">Active</option>
                    <option value="suspended">Suspended</option>
                  </select>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Admin</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>

<script>
// Demo admin actions
function approveEvent(id) {
  if (confirm('Approve this event?')) {
    alert('Approved!');
    location.reload();
  }
}

function rejectEvent(id) {
  const reason = prompt('Rejection reason:');
  if (reason) {
    alert('Rejected with reason: ' + reason);
  }
}

function previewEvent(slug) {
  window.open('../gallery.php?slug=' + slug, '_blank');
}
</script>

<?php include('includes/footer.php'); ?>

