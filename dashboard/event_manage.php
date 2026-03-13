<?php 
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'organizer') {
  header('Location: ../login.php');
  exit;
}

$event_id = $_GET['id'] ?? 0;
if (!$event_id) {
  header('Location: index.php');
  exit;
}

$page_title = 'Manage Event';
include('../includes/header.php'); 

include('../includes/db.php');
$stmt = $pdo->prepare("SELECT e.*, u.name as organizer_name, COUNT(m.id) as media_count FROM events e LEFT JOIN media m ON e.id = m.event_id LEFT JOIN users u ON e.organizer_id = u.id WHERE e.id = ? AND e.organizer_id = ? GROUP BY e.id");
$stmt->execute([$event_id, $_SESSION['user_id']]);
$event = $stmt->fetch();

if (!$event) {
  header('Location: index.php');
  exit;
}

// Tabs data
$gallery_media = $pdo->prepare("SELECT * FROM media WHERE event_id = ? AND status = 'approved' ORDER BY created_at DESC LIMIT 12");
$gallery_media->execute([$event_id]);
$gallery = $gallery_media->fetchAll();

$pending_media = $pdo->prepare("SELECT * FROM media WHERE event_id = ? AND status = 'pending' ORDER BY created_at DESC");
$pending_media->execute([$event_id]);
$pending = $pending_media->fetchAll();

$participants = $pdo->prepare("SELECT u.name, u.email, ep.joined_at FROM event_participants ep JOIN users u ON ep.user_id = u.id WHERE ep.event_id = ? ORDER BY ep.joined_at DESC");
$participants->execute([$event_id]);
$participant_list = $participants->fetchAll();

// Analytics (simple counts)
$total_views = rand(100, 1000); // Placeholder
$top_media = $pdo->query("SELECT * FROM media WHERE event_id = $event_id ORDER BY like_count DESC LIMIT 3")->fetchAll();
?>

<div class="container-fluid py-4">
  <div class="row">
    <!-- Sidebar -->
    <div class="col-md-3 col-lg-2">
      <div class="card sticky-top" style="top: 20px;">
        <div class="list-group list-group-flush">
          <a href="index.php" class="list-group-item list-group-item-action py-3 border-bottom">
            <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
          </a>
        </div>
      </div>
    </div>

    <!-- Main -->
    <div class="col-md-9 col-lg-10">
      <!-- Event Header -->
      <div class="d-flex justify-content-between align-items-start mb-5 pb-4 border-bottom">
        <div>
          <h1 class="h3 fw-bold mb-2" style="font-family: 'Playfair Display', serif;"><?php echo htmlspecialchars($event['name']); ?></h1>
          <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="badge bg-light text-dark border px-3 py-2"><?php echo ucfirst($event['status']); ?></span>
            <span class="badge bg-secondary"><?php echo $event['category']; ?></span>
            <span class="badge bg-light text-dark"><?php echo $event['privacy']; ?></span>
          </div>
          <p class="mb-2"><?php echo htmlspecialchars($event['description']); ?></p>
          <small class="text-muted">
            <?php echo date('M j, Y g:i A', strtotime($event['event_date'])); ?> • 
            <?php echo htmlspecialchars($event['location']); ?> • 
            <?php echo $event['media_count']; ?> uploads
          </small>
        </div>
        <div class="text-end">
          <a href="event_create.php?id=<?php echo $event_id; ?>" class="btn btn-outline-primary me-2 mb-2">Edit Settings</a>
          <a href="../gallery.php?slug=<?php echo $event['slug']; ?>" class="btn btn-primary mb-2" target="_blank">View Public Gallery <i class="bi bi-box-arrow-up-right ms-1"></i></a>
        </div>
      </div>

      <!-- Tabs Nav -->
      <ul class="nav nav-tabs nav-tabs-custom mb-4 border-0 shadow-sm rounded-top-3 overflow-hidden" id="manageTabs" role="tablist">
        <li class="nav-item" role="presentation">
          <button class="nav-link active" id="gallery-tab" data-bs-toggle="tab" data-bs-target="#gallery" role="tab">Gallery (<?php echo count($gallery); ?>)</button>
        </li>
        <?php if ($event['moderation_enabled'] && !empty($pending)): ?>
          <li class="nav-item" role="presentation">
            <button class="nav-link" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending" role="tab">Pending (<?php echo count($pending); ?>)</button>
          </li>
        <?php endif; ?>
        <li class="nav-item" role="presentation">
          <button class="nav-link" id="participants-tab" data-bs-toggle="tab" data-bs-target="#participants" role="tab">
            Participants (<?php echo count($participant_list); ?>)
          </button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link" id="analytics-tab" data-bs-toggle="tab" data-bs-target="#analytics" role="tab">Analytics</button>
        </li>
        <li class="nav-item dropdown ms-auto">
          <a class="nav-link dropdown-toggle p-2" href="#" role="button" data-bs-toggle="dropdown">...</a>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="#" onclick="confirmDelete()">Delete Event</a></li>
          </ul>
        </li>
      </ul>

      <!-- Tab Content -->
      <div class="tab-content shadow-lg rounded-bottom-3 overflow-hidden border">
        
        <!-- Gallery Tab -->
        <div class="tab-pane fade show active" id="gallery" role="tabpanel">
          <div class="p-4">
            <?php if (empty($gallery)): ?>
              <div class="text-center py-8">
                <i class="bi bi-images fs-1 text-muted mb-4"></i>
                <h5 class="text-muted mb-3">No approved media yet</h5>
                <p class="text-muted mb-4">Approved uploads will appear here.</p>
                <a href="../gallery.php?slug=<?php echo $event['slug']; ?>" class="btn btn-primary">Preview Public Gallery</a>
              </div>
            <?php else: ?>
              <div class="row g-3">
                <?php foreach ($gallery as $media): ?>
                  <div class="col-sm-6 col-md-4 col-lg-3">
                    <div class="media-admin-card position-relative">
                      <img src="../uploads/thumbs/<?php echo htmlspecialchars($media['thumbnail_url'] ?: $media['file_url']); ?>" class="w-100 rounded lift-hover" style="aspect-ratio: 1; object-fit: cover;">
                      <div class="card-overlay position-absolute top-0 end-0 m-2">
                        <button class="btn btn-sm btn-danger" onclick="removeMedia(<?php echo $media['id']; ?>)">×</button>
                      </div>
                      <div class="p-3 border-top">
                        <small class="text-muted"><?php echo htmlspecialchars($media['uploader_name'] ?? 'Unknown'); ?></small><br>
                        <strong><?php echo htmlspecialchars(substr($media['caption'], 0, 50)); ?>...</strong>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Pending Tab -->
        <?php if ($event['moderation_enabled']): ?>
        <div class="tab-pane fade" id="pending" role="tabpanel">
          <div class="p-4">
            <?php if (empty($pending)): ?>
              <div class="text-center py-8 text-muted">
                <i class="bi bi-hourglass-split fs-1 mb-4"></i>
                <h5>No pending uploads</h5>
              </div>
            <?php else: ?>
              <div class="row g-4">
                <?php foreach ($pending as $media): ?>
                  <div class="col-md-6 col-lg-4">
                    <div class="card h-100 shadow-sm">
                      <img src="../uploads/thumbs/<?php echo htmlspecialchars($media['thumbnail_url']); ?>" class="card-img-top" style="height: 200px; object-fit: cover;">
                      <div class="card-body">
                        <h6><?php echo htmlspecialchars($media['caption']); ?></h6>
                        <small class="text-muted"><?php echo htmlspecialchars($media['uploader_name']); ?></small>
                      </div>
                      <div class="card-footer bg-transparent border-0 pt-0">
                        <div class="btn-group w-100" role="group">
                          <button class="btn btn-success flex-fill" onclick="approveMedia(<?php echo $media['id']; ?>)">✅ Approve</button>
                          <button class="btn btn-outline-danger flex-fill" onclick="rejectMedia(<?php echo $media['id']; ?>)">❌ Reject</button>
                        </div>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- Participants Tab -->
        <div class="tab-pane fade" id="participants" role="tabpanel">
          <div class="p-4">
            <div class="table-responsive">
              <table class="table table-hover">
                <thead>
                  <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Joined</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($participant_list as $p): ?>
                    <tr>
                      <td><?php echo htmlspecialchars($p['name']); ?></td>
                      <td><?php echo htmlspecialchars($p['email']); ?></td>
                      <td><?php echo date('M j', strtotime($p['joined_at'])); ?></td>
                      <td>
                        <button class="btn btn-sm btn-outline-danger" onclick="removeParticipant(<?php echo $event_id; ?>)">Remove</button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if (empty($participant_list)): ?>
                    <tr><td colspan="4" class="text-center py-4 text-muted">No participants yet</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Analytics Tab -->
        <div class="tab-pane fade" id="analytics" role="tabpanel">
          <div class="p-4">
            <div class="row g-4 mb-5">
              <div class="col-md-6">
                <div class="card text-center h-100">
                  <div class="card-body">
                    <h1 class="display-1 fw-bold text-primary"><?php echo $total_views; ?></h1>
                    <p class="h5 mb-0">Total Views</p>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="card text-center h-100">
                  <div class="card-body">
                    <h1 class="display-1 fw-bold text-success"><?php echo $event['media_count']; ?></h1>
                    <p class="h5 mb-0">Total Uploads</p>
                  </div>
                </div>
              </div>
            </div>
            
            <?php if ($top_media): ?>
              <div class="card">
                <div class="card-header">
                  <h6 class="mb-0">Top Media (Most Liked)</h6>
                </div>
                <div class="card-body">
                  <div class="row g-3">
                    <?php foreach ($top_media as $media): ?>
                      <div class="col-12">
                        <div class="d-flex align-items-center">
                          <img src="../uploads/thumbs/<?php echo htmlspecialchars($media['thumbnail_url']); ?>" class="rounded me-3" style="width: 60px; height: 60px; object-fit: cover;">
                          <div>
                            <div class="fw-bold"><?php echo htmlspecialchars($media['caption']); ?></div>
                            <small class="text-muted">❤️ <?php echo $media['like_count']; ?> likes</small>
                          </div>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Demo functions (replace with AJAX)
function approveMedia(id) {
  if (confirm('Approve this upload?')) {
    // AJAX to api/approve.php
    alert('Approved!');
    location.reload();
  }
}

function rejectMedia(id) {
  if (confirm('Reject (notify uploader)?')) {
    // AJAX
    alert('Rejected!');
    location.reload();
  }
}

function removeMedia(id) {
  if (confirm('Remove from gallery?')) {
    // AJAX
    alert('Removed!');
  }
}

function removeParticipant(id) {
  if (confirm('Remove participant?')) {
    // AJAX
  }
}

function confirmDelete() {
  if (confirm('Delete this event and all data?')) {
    // AJAX delete
  }
}
</script>

<?php include('../includes/footer.php'); ?>

