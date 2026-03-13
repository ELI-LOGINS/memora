<?php 
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'organizer') {
  header('Location: login.php');
  exit;
}

$page_title = 'Organizer Dashboard';
include('../includes/header.php'); 

$user_id = $_SESSION['user_id'];
include('../includes/db.php');

// Stats - Safe sequential PDO
$stmt = $pdo->prepare("SELECT COUNT(*) FROM events WHERE organizer_id = ?");
$stmt->execute([$user_id]);
$total_events = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM media m JOIN events e ON m.event_id = e.id WHERE e.organizer_id = ?");
$stmt->execute([$user_id]);
$total_uploads = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(DISTINCT ep.user_id) FROM event_participants ep JOIN events e ON ep.event_id = e.id WHERE e.organizer_id = ?");
$stmt->execute([$user_id]);
$total_participants = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(m.download_count), 0) FROM media m JOIN events e ON m.event_id = e.id WHERE e.organizer_id = ?");
$stmt->execute([$user_id]);
$total_downloads = $stmt->fetchColumn();

// Recent events
$events_stmt = $pdo->prepare("SELECT * FROM events WHERE organizer_id = ? ORDER BY created_at DESC LIMIT 5");
$events_stmt->execute([$user_id]);
$recent_events = $events_stmt->fetchAll();

// Recent activity (stub)
$activity = [
  ['type' => 'upload', 'event' => 'Summer Wedding', 'user' => 'John D.', 'time' => '2h ago'],
  ['type' => 'like', 'event' => 'Summer Wedding', 'user' => 'Jane S.', 'time' => '1 day ago']
];
?>

<div class="container-fluid py-4">
  <div class="row">
    <!-- Sidebar -->
    <div class="col-md-3 col-lg-2">
      <div class="card sticky-top" style="top: 20px;">
        <div class="list-group list-group-flush">
          <a href="index.php" class="list-group-item list-group-item-action active fw-bold py-4 border-0">
            <i class="bi bi-house-door me-2"></i>Overview
          </a>
          <a href="event_create.php" class="list-group-item list-group-item-action py-4">
            <i class="bi bi-plus-circle me-2"></i>Create Event
          </a>
          <a href="#" class="list-group-item list-group-item-action py-4">
            <i class="bi bi-calendar-check me-2"></i>My Events
          </a>
          <a href="#" class="list-group-item list-group-item-action py-4">
            <i class="bi bi-graph-up me-2"></i>Analytics
          </a>
          <a href="../logout.php" class="list-group-item list-group-item-action py-4 border-top text-danger">
            <i class="bi bi-box-arrow-right me-2"></i>Logout (<?php echo htmlspecialchars($_SESSION['name']); ?>)
          </a>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="col-md-9 col-lg-10">
      <!-- Stats Cards -->
      <div class="row g-4 mb-5">
        <div class="col-xl-3 col-md-6">
          <div class="card polaroid lift-hover h-100 text-center bg-primary text-white border-0 shadow">
            <div class="card-body py-5">
              <i class="bi bi-calendar4-event fs-1 opacity-75 mb-3"></i>
              <h3 class="display-6 fw-bold"><?php echo $total_events; ?></h3>
              <p class="lead mb-0 opacity-90">Total Events</p>
            </div>
          </div>
        </div>
        <div class="col-xl-3 col-md-6">
          <div class="card polaroid lift-hover h-100 text-center bg-success text-white border-0 shadow">
            <div class="card-body py-5">
              <i class="bi bi-images fs-1 opacity-75 mb-3"></i>
              <h3 class="display-6 fw-bold"><?php echo $total_uploads; ?></h3>
              <p class="lead mb-0 opacity-90">Total Uploads</p>
            </div>
          </div>
        </div>
        <div class="col-xl-3 col-md-6">
          <div class="card polaroid lift-hover h-100 text-center bg-info text-white border-0 shadow">
            <div class="card-body py-5">
              <i class="bi bi-people fs-1 opacity-75 mb-3"></i>
              <h3 class="display-6 fw-bold"><?php echo $total_participants; ?></h3>
              <p class="lead mb-0 opacity-90">Participants</p>
            </div>
          </div>
        </div>
        <div class="col-xl-3 col-md-6">
          <div class="card polaroid lift-hover h-100 text-center bg-warning text-dark border-0 shadow">
            <div class="card-body py-5">
              <i class="bi bi-download fs-1 opacity-75 mb-3"></i>
              <h3 class="display-6 fw-bold"><?php echo $total_downloads; ?></h3>
              <p class="lead mb-0 opacity-90">Downloads</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Recent Events -->
      <div class="card shadow-lg mb-5">
        <div class="card-header bg-transparent border-0 pb-0">
          <h4 class="card-title mb-0 fw-bold">Recent Events</h4>
        </div>
        <div class="card-body pt-0">
          <div class="table-responsive">
            <table class="table table-hover">
              <thead class="table-light">
                <tr>
                  <th>Event</th>
                  <th>Status</th>
                  <th>Date</th>
                  <th>Uploads</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recent_events as $event): ?>
                  <tr>
                    <td>
                      <strong><?php echo htmlspecialchars($event['name']); ?></strong><br>
                      <small class="text-muted"><?php echo htmlspecialchars($event['description']); ?></small>
                    </td>
                    <td>
                      <span class="badge bg-<?php 
                      echo match($event['status']) {
                        'approved' => 'success',
                        'pending' => 'warning', 
                        'draft' => 'secondary',
                        default => 'danger'
                      }; ?>">
                        <?php echo ucfirst($event['status']); ?>
                      </span>
                    </td>
                    <td><?php echo $event['event_date'] ? date('M j', strtotime($event['event_date'])) : 'TBD'; ?></td>
                    <td>
                      <?php 
                      $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM media WHERE event_id = ?");
                      $count_stmt->execute([$event['id']]);
                      echo $count_stmt->fetchColumn();
                      ?>
                    </td>
                    <td>
                      <a href="event_manage.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-primary">Manage</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if (empty($recent_events)): ?>
                  <tr><td colspan="5" class="text-center py-4 text-muted">No events yet. <a href="event_create.php">Create one</a></td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Recent Activity -->
      <div class="card shadow-lg">
        <div class="card-header bg-transparent border-0 pb-0">
          <h4 class="card-title mb-0 fw-bold">Recent Activity</h4>
        </div>
        <div class="card-body pt-0">
          <div class="list-group list-group-flush">
            <?php foreach ($activity as $item): ?>
              <div class="list-group-item px-0 border-0 py-3">
                <div class="row align-items-center">
                  <div class="col-auto">
                    <div class="bg-light rounded-circle p-2">
                      <i class="bi bi-<?php echo $item['type']=='upload' ? 'cloud-upload' : 'heart-fill'; ?> text-primary"></i>
                    </div>
                  </div>
                  <div class="col">
                    <strong><?php echo ucfirst($item['user']); ?></strong> 
                    <?php echo $item['type']=='upload' ? 'uploaded to' : 'liked media in'; ?> 
                    <strong><?php echo $item['event']; ?></strong>
                    <small class="text-muted d-block"><?php echo $item['time']; ?></small>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include('../includes/footer.php'); ?>

