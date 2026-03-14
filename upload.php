<?php 
session_start();
if (!isset($_SESSION['user_id'])) {
  header('Location: login.php?return=upload.php');
  exit;
}

$page_title = 'Upload Memories';
include('includes/header.php'); 

$event_id = $_GET['event'] ?? 0;
$error = $success = '';

if (!$event_id) {
  $error = 'Select an event first.';
}

// Verify event access
include('includes/db.php');
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND status = 'approved'");
$stmt->execute([$event_id]);
$event = $stmt->fetch();
if (!$event) {
  $error = 'Invalid event.';
}

if ($_POST && !empty($_FILES['files']['name'][0])) {
  $upload_dir = $event['type'] == 'photo' ? 'uploads/photos/' : 'uploads/videos/';
  $thumb_dir = 'uploads/thumbs/';
  $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'video/mp4', 'video/quicktime'];
  
  $upload_ok = true;
  $uploaded_files = [];
  
  foreach ($_FILES['files']['name'] as $key => $name) {
    if ($_FILES['files']['error'][$key] == 0) {
      $file_tmp = $_FILES['files']['tmp_name'][$key];
      $file_size = $_FILES['files']['size'][$key];
      $file_type = $_FILES['files']['type'][$key];
      
      if ($file_size > 50 * 1024 * 1000) {
        $error = 'File too large (max 50MB).';
        $upload_ok = false;
        break;
      }
      
      if (!in_array($file_type, $allowed_types)) {
        $error = 'Invalid file type.';
        $upload_ok = false;
        break;
      }
      
      $file_ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
      $new_name = uniqid() . '_' . time() . '.' . $file_ext;
      $thumb_name = 'thumb_' . $new_name;
      
      if (move_uploaded_file($file_tmp, $upload_dir . $new_name)) {
        // Generate thumbnail (simple for images)
        if (strpos($file_type, 'image') === 0) {
          $img = imagecreatefromstring(file_get_contents($upload_dir . $new_name));
          $thumb = imagecreatetruecolor(400, 300);
          imagecopyresampled($thumb, $img, 0,0,0,0, 400, 300, imagesx($img), imagesy($img));
          imagejpeg($thumb, $thumb_dir . $thumb_name, 85);
          imagedestroy($img);
          imagedestroy($thumb);
        }
        
        // DB insert
        $type = strpos($file_type, 'image') === 0 ? 'photo' : 'video';
        $caption = trim($_POST['caption_' . $key] ?? '');
        $status = $event['moderation_enabled'] ? 'pending' : 'approved';
        
        $insert = $pdo->prepare("INSERT INTO media (event_id, uploader_id, file_url, thumbnail_url, type, caption, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $insert->execute([$event_id, $_SESSION['user_id'], $new_name, $thumb_name, $type, $caption, $status]);
        
        $uploaded_files[] = $new_name;
      }
    }
  }
  
  if ($upload_ok && $uploaded_files) {
    $success = count($uploaded_files) . ' file(s) uploaded successfully!';
  }
}
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-10">
      <div class="d-flex align-items-center mb-5">
        <a href="javascript:history.back()" class="btn btn-outline-secondary me-3">&larr; Back</a>
        <div>
          <h1 class="display-6 fw-bold mb-1">Upload Memories</h1>
          <p class="text-muted mb-0">Share to <strong><?php echo htmlspecialchars($event['name']); ?></strong></p>
        </div>
      </div>
      
      <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>
      
      <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?> <a href="gallery.php?slug=<?php echo htmlspecialchars($event['slug']); ?>">View gallery</a></div>
      <?php endif; ?>

      <div class="card shadow-lg border-0 rounded-4">
        <div class="card-body p-5">
          <form method="POST" enctype="multipart/form-data" id="uploadForm">
            <!-- Drag & Drop Zone -->
            <div id="drop-zone" class="drop-zone border-3 border-dashed rounded-4 p-6 text-center mb-5 position-relative overflow-hidden">
              <i class="bi bi-cloud-upload fs-1 text-muted mb-3 d-block"></i>
              <h4 class="mb-2">Drop photos & videos here</h4>
              <p class="text-muted mb-4">or <strong>browse files</strong> (max 50MB each, JPG/PNG/WEBP/MP4)</p>
              <input type="file" name="files[]" id="fileInput" multiple accept="image/*,video/*" class="d-none">
              <label for="fileInput" class="btn btn-primary px-4 py-2 cursor-pointer">Choose Files</label>
              <div class="file-list mt-4" id="fileList"></div>
              <div class="progress mt-4 d-none" id="progress">
                <div class="progress-bar" role="progressbar" style="width: 0%"></div>
              </div>
            </div>
            
            <!-- Captions (JS populated) -->
            <div id="captions" class="mb-4"></div>
            
            <button type="submit" class="btn btn-success btn-lg px-5 py-3 w-100 rounded-3 fw-bold" id="submitBtn" disabled>
              <i class="bi bi-upload me-2"></i>Upload Files
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
const dropZone = document.getElementById('drop-zone');
const fileInput = document.getElementById('fileInput');
const fileList = document.getElementById('fileList');
const captions = document.getElementById('captions');
const submitBtn = document.getElementById('submitBtn');
let selectedFiles = [];

['dragenter', 'dragover', 'dragleave', 'drop'].forEach(event => {
  dropZone.addEventListener(event, e => {
    e.preventDefault();
    e.stopPropagation();
  });
});

dropZone.addEventListener('dragenter', () => dropZone.classList.add('drag-over'));
dropZone.addEventListener('dragleave', () => dropZone.classList.remove('drag-over'));
dropZone.addEventListener('drop', e => {
  dropZone.classList.remove('drag-over');
  handleFiles(e.dataTransfer.files);
});

fileInput.addEventListener('change', e => handleFiles(e.target.files));

function handleFiles(files) {
  for (let file of files) {
    if (!selectedFiles.some(f => f.name === file.name + file.size)) {
      selectedFiles.push(file);
      displayFile(file);
    }
  }
  updateForm();
}

function displayFile(file) {
  const div = document.createElement('div');
  div.className = 'file-preview mb-3 p-3 border rounded-3 d-flex align-items-center gap-3';
  div.innerHTML = `
    <div class="flex-shrink-0">
      ${file.type.startsWith('image/') ? 
        `<img src="${URL.createObjectURL(file)}" class="rounded" style="width:60px;height:60px;object-fit:cover;">` :
        `<video src="${URL.createObjectURL(file)}" class="rounded" style="width:60px;height:60px;object-fit:cover;" muted></video>`
      }
    </div>
    <div class="flex-grow-1">
      <strong>${file.name}</strong><br>
      <small class="text-muted">${formatBytes(file.size)}</small>
    </div>
    <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeFile('${file.name + file.size}')">×</button>
  `;
  fileList.appendChild(div);
  
  // Caption input
  const captionDiv = document.createElement('div');
  captionDiv.className = 'caption-group mb-3';
  captionDiv.innerHTML = `
    <label class="form-label small">Caption for ${file.name}</label>
    <input type="text" name="caption_${file.name + file.size}" class="form-control caption-input" placeholder="Optional description...">
  `;
  captions.appendChild(captionDiv);
}

function removeFile(id) {
  selectedFiles = selectedFiles.filter(f => f.name + f.size !== id);
  document.querySelector(`[onclick="removeFile('${id}')"]`).closest('.file-preview').remove();
  document.querySelector('.caption-group:last-child').remove();
  updateForm();
}

function updateForm() {
  submitBtn.disabled = selectedFiles.length === 0;
  fileInput.files = new DataTransfer(); // Clear input
}

function formatBytes(bytes) {
  return (bytes / 1024 / 1024).toFixed(1) + ' MB';
}

// Form preview files
document.getElementById('uploadForm').addEventListener('submit', function() {
  const dt = new DataTransfer();
  selectedFiles.forEach(f => dt.items.add(f));
  fileInput.files = dt.files;
});
</script>

<style>
.drop-zone {
  border: 3px dashed var(--primary);
  transition: all 0.3s ease;
  background: linear-gradient(135deg, rgba(212,132,90,0.05) 0%, transparent 100%);
}
.drop-zone.drag-over {
  border-color: var(--accent);
  background: linear-gradient(135deg, rgba(242,192,120,0.15) 0%, rgba(212,132,90,0.1) 100%);
  transform: scale(1.02);
}
.file-preview img, .file-preview video { border: 2px solid rgba(30, 26, 23, 0.15); }
</style>

<?php include('includes/footer.php'); ?>

