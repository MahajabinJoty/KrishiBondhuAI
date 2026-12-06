<?php
// POST /api/crop/upload — Validate and store crop leaf image

require_once dirname(__DIR__) . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(['status' => 'error', 'message' => 'Method not allowed. Use POST.'], 405);
}

$user   = requireAuth();
$userId = (int)$user['user_id'];
$cropId = !empty($_POST['crop_id']) ? (int)$_POST['crop_id'] : null;

$file = $_FILES['leaf_image'] ?? $_FILES['image'] ?? null;
if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
    sendJson(['status' => 'error', 'message' => 'Please select a valid leaf image to upload.'], 400);
}

// Max 5 MB
if ($file['size'] > 5 * 1024 * 1024) {
    sendJson(['status' => 'error', 'message' => 'Image is too large. Maximum allowed size is 5 MB.'], 400);
}

// Validate real MIME type on server
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime  = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

$allowed = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

if (!isset($allowed[$mime])) {
    sendJson(['status' => 'error', 'message' => 'Unsupported image format. Please upload JPG, PNG, or WEBP.'], 400);
}

$uploadsDir = dirname(__DIR__, 2) . '/uploads';
if (!is_dir($uploadsDir)) {
    mkdir($uploadsDir, 0755, true);
}

$filename = 'leaf_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
$destPath = $uploadsDir . '/' . $filename;

if (!move_uploaded_file($file['tmp_name'], $destPath)) {
    sendJson(['status' => 'error', 'message' => 'Failed to save uploaded image. Please try again.'], 500);
}

$relPath = 'uploads/' . $filename;
$pdo = getDB();

$stmt = $pdo->prepare(
    'INSERT INTO disease_screening_reports (user_id, crop_id, leaf_image_path, status)
     VALUES (?, ?, ?, "uploaded")'
);
$stmt->execute([$userId, $cropId, $relPath]);
$imageId = (int)$pdo->lastInsertId();

logActivity($pdo, $userId, 'CROP_UPLOAD', "Uploaded leaf image #$imageId");

sendJson([
    'status'    => 'success',
    'message'   => 'Leaf image uploaded successfully.',
    'image_id'  => $imageId,
    'image_url' => $relPath,
], 201);
