<?php 
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
  header('Location: login.php');
  exit;
}

$page_title = 'Admin Dashboard - Memora';
include('includes/header.php'); 

include('includes/db.php');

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

      <!-- Settings Placeholder -->
      <div class="card shadow-lg">
        <div class="card-header border-0">
          <h5 class="card-title mb-0 fw-bold">Platform Settings</h5>
        </div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-6">
              <form>
                <div class="mb-3">
                  <label class="form-label">Max Upload Size</label>
                  <input type="number" class="form-control" value="50">
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="email_verify">
                  <label class="form-check-label" for="email_verify">Require email verification</label>
                </div>
              </form>
            </div>
          </div>
          <button class="btn btn-primary mt-3">Save Settings</button>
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

