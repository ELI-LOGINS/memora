<?php 
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'organizer') {
  header('Location: ../login.php');
  exit;
}

$page_title = 'Create Event';
include('../includes/header.php'); 

$success = $error = '';
$editing = isset($_GET['id']);
$event_id = $_GET['id'] ?? 0;

if ($editing) {
  include('../includes/db.php');
  $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND organizer_id = ?");
  $stmt->execute([$event_id, $_SESSION['user_id']]);
  $event = $stmt->fetch();
  if (!$event) {
    header('Location: index.php');
    exit;
  }
}

if ($_POST) {
  try {
    include('../includes/db.php');
    $data = [
      'name' => trim($_POST['name']),
      'slug' => strtolower(preg_replace('/[^a-z0-9]+/', '-', trim($_POST['name']))),
      'description' => trim($_POST['description']),
'event_date' => ($_POST['event_date'] ?? '') . ' ' . ($_POST['event_time'] ?? '00:00:00'),
      'location' => trim($_POST['location']),
'category' => $_POST['category'] ?? '',
'privacy' => $_POST['privacy'] ?? 'public',
      'moderation_enabled' => isset($_POST['moderation_enabled']),
      'allow_downloads' => !isset($_POST['disable_downloads'])
    ];
    
    if (empty($data['name'])) throw new Exception('Event name required');
    
    // Slug unique check
    $slug_check = $pdo->prepare("SELECT id FROM events WHERE slug = ? AND id != ?");
    $slug_check->execute([$data['slug'], $event_id]);
    if ($slug_check->fetch()) {
      $data['slug'] .= '-' . time();
    }
    
    if ($editing) {
      $stmt = $pdo->prepare("UPDATE events SET name=?, slug=?, description=?, event_date=?, location=?, category=?, privacy=?, moderation_enabled=?, allow_downloads=? WHERE id=? AND organizer_id=?");
      $stmt->execute(array_merge(array_values($data), [$event_id, $_SESSION['user_id']]));
      $success = 'Event updated! <a href="index.php">View dashboard</a>';
    } else {
      $stmt = $pdo->prepare("INSERT INTO events (organizer_id, name, slug, description, event_date, location, category, privacy, moderation_enabled, allow_downloads, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
      $stmt->execute([$_SESSION['user_id'], ...array_values($data)]);
      $success = 'Event created and sent for approval! <a href="index.php">Dashboard</a>';
    }
  } catch (Exception $e) {
    $error = $e->getMessage();
  }
}

// Pre-fill form
$form_data = $event ?? [];
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-10 col-xl-8">
      <div class="mb-5">
        <a href="index.php" class="btn btn-outline-secondary mb-3">&larr; Dashboard</a>
        <h1 class="display-5 fw-bold mb-1" style="font-family: 'Playfair Display', serif;">
          <?php echo $editing ? 'Edit' : 'Create New'; ?> Event
        </h1>
        <p class="lead text-muted mb-0">All events require admin approval before going public.</p>
      </div>
      
      <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>
      
      <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
      <?php else: ?>
        <form method="POST" enctype="multipart/form-data">
          <div class="card shadow-lg border-0 rounded-4">
            <div class="card-body p-5">
              <div class="row g-4">
                <div class="col-md-8">
                  <div class="mb-4">
                    <label class="form-label fw-bold fs-5 mb-2">Event Name *</label>
                    <input type="text" name="name" class="form-control form-control-lg rounded-3" required 
                           value="<?php echo htmlspecialchars($form_data['name'] ?? ''); ?>" maxlength="255">
                    <div class="form-text">This will appear in searches and galleries</div>
                  </div>
                  
                  <div class="mb-4">
                    <label class="form-label fw-bold fs-5 mb-2">Description</label>
                    <textarea name="description" rows="4" class="form-control rounded-3"><?php echo htmlspecialchars($form_data['description'] ?? ''); ?></textarea>
                    <div class="form-text">Tell guests what to expect</div>
                  </div>
                  
                  <div class="row g-4">
                    <div class="col-md-6">
                      <label class="form-label fw-bold mb-2">Event Date *</label>
                      <input type="date" name="event_date" class="form-control form-control-lg rounded-3" required 
                             value="<?php echo $form_data['event_date'] ? date('Y-m-d', strtotime($form_data['event_date'])) : ''; ?>">
                    </div>
                    <div class="col-md-6">
                      <label class="form-label fw-bold mb-2">Time</label>
                      <input type="time" name="event_time" class="form-control form-control-lg rounded-3" 
                             value="<?php echo $form_data['event_date'] ? date('H:i', strtotime($form_data['event_date'])) : ''; ?>">
                    </div>
                  </div>
                  
                  <div class="row g-4 mt-2">
                    <div class="col-md-6">
                      <label class="form-label fw-bold mb-2">Location</label>
                      <input type="text" name="location" class="form-control form-control-lg rounded-3" 
                             value="<?php echo htmlspecialchars($form_data['location'] ?? ''); ?>" placeholder="Venue or city">
                    </div>
                    <div class="col-md-6">
                      <label class="form-label fw-bold mb-2">Category *</label>
                      <select name="category" class="form-select form-select-lg rounded-3" required>
                        <option value="">Select category</option>
                        <?php 
                        $categories = ['Wedding', 'Birthday', 'Conference', 'Concert', 'Graduation', 'Other'];
                        foreach ($categories as $cat): 
                        ?>
                          <option value="<?php echo $cat; ?>" <?php echo ($form_data['category'] ?? '') == $cat ? 'selected' : ''; ?>>
                            <?php echo $cat; ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  </div>
                </div>
                
                <div class="col-md-4">
                  <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center p-4">
                      <label class="form-label fw-bold mb-3 d-block">Event Link</label>
                      <div class="input-group input-group-lg mb-3">
                        <input type="text" class="form-control" id="eventSlug" value="<?php echo htmlspecialchars($form_data['slug'] ?? ''); ?>" readonly>
                        <button class="btn btn-outline-secondary" type="button" onclick="copySlug()">Copy</button>
                      </div>
                      <small class="text-muted">Generated automatically from name</small>
                      
                      <hr class="my-4">
                      
                      <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="privacy" id="private" value="private" <?php echo ($form_data['privacy'] ?? 'public') == 'private' ? 'checked' : ''; ?>>
                        <label class="form-check-label fw-medium" for="private">
                          Private (access code required)
                        </label>
                      </div>
                      
                      <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="moderation_enabled" id="moderation" value="1" <?php echo !empty($form_data['moderation_enabled']) ? 'checked' : ''; ?>>
                        <label class="form-check-label fw-medium" for="moderation">
                          Moderate uploads (approve before public)
                        </label>
                      </div>
                      
                      <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="disable_downloads" id="disable_dl" value="1" <?php echo empty($form_data['allow_downloads']) ? 'checked' : ''; ?>>
                        <label class="form-check-label fw-medium" for="disable_dl">
                          Disable downloads
                        </label>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              
              <div class="mt-5 pt-4 border-top">
                <button type="submit" class="btn btn-success btn-lg px-5 py-3 fw-bold">
                  <i class="bi bi-check-circle me-2"></i>
                  <?php echo $editing ? 'Update Event' : 'Create & Submit for Approval'; ?>
                </button>
              </div>
            </div>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
function copySlug() {
  navigator.clipboard.writeText('memora.com/gallery.php?slug=' + document.getElementById('eventSlug').value);
  alert('Link copied!');
}

// Auto-generate slug from name
document.querySelector('input[name="name"]').addEventListener('input', function() {
  const slug = this.value.toLowerCase().replace(/[^a-z0-9\s-]/g, '').trim().replace(/\s+/g, '-');
  document.getElementById('eventSlug').value = slug || 'event-slug';
});
</script>

<?php include('../includes/footer.php'); ?>

