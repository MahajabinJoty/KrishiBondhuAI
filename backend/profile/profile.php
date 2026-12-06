<?php
// GET/PUT /api/profile — View or update current user's profile and dashboard stats

require_once dirname(__DIR__) . '/includes/helpers.php';

$user = requireAuth();
$pdo  = getDB();
$userId = (int)$user['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->prepare(
        'SELECT u.user_id, u.full_name, u.email, u.phone_number, u.role, u.status, u.created_at,
                fp.district, fp.upazila, fp.land_area_bigha, fp.primary_crop
         FROM users u
         LEFT JOIN farmer_profiles fp ON fp.user_id = u.user_id
         WHERE u.user_id = ?'
    );
    $stmt->execute([$userId]);
    $profile = $stmt->fetch();

    // Dashboard summary counts
    $scans = (int)$pdo->query("SELECT COUNT(*) FROM disease_screening_reports WHERE user_id = $userId")->fetchColumn();
    $chats = (int)$pdo->query("SELECT COUNT(*) FROM bengali_chat_sessions WHERE user_id = $userId")->fetchColumn();
    $calcs = (int)$pdo->query("SELECT COUNT(*) FROM fertilizer_calculations WHERE user_id = $userId")->fetchColumn();

    sendJson([
        'status'  => 'success',
        'profile' => $profile,
        'stats'   => [
            'total_scans'        => $scans,
            'total_ai_queries'   => $chats,
            'total_calculations' => $calcs,
        ],
    ]);
}

if ($method === 'PUT' || $method === 'POST') {
    $data     = getJsonBody();
    $fullName = trim($data['full_name'] ?? $user['full_name']);
    $phone    = trim($data['phone_number'] ?? '');
    $district = trim($data['district'] ?? 'Dhaka');
    $upazila  = trim($data['upazila'] ?? '');
    $landArea = (float)($data['land_area_bigha'] ?? 1.0);
    $primary  = trim($data['primary_crop'] ?? '');

    if ($fullName === '') {
        sendJson(['status' => 'error', 'message' => 'Full name cannot be empty.'], 400);
    }

    if ($phone !== '') {
        $dup = $pdo->prepare('SELECT user_id FROM users WHERE phone_number = ? AND user_id <> ?');
        $dup->execute([$phone, $userId]);
        if ($dup->fetch()) {
            sendJson(['status' => 'error', 'message' => 'This phone number is already used by another account.'], 409);
        }
    }

    $pdo->prepare('UPDATE users SET full_name = ?, phone_number = ? WHERE user_id = ?')
        ->execute([$fullName, $phone !== '' ? $phone : null, $userId]);

    $upsert = $pdo->prepare(
        'INSERT INTO farmer_profiles (user_id, district, upazila, land_area_bigha, primary_crop)
         VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
           district = VALUES(district),
           upazila = VALUES(upazila),
           land_area_bigha = VALUES(land_area_bigha),
           primary_crop = VALUES(primary_crop)'
    );
    $upsert->execute([$userId, $district ?: 'Dhaka', $upazila, max(0.1, $landArea), $primary]);

    logActivity($pdo, $userId, 'PROFILE_UPDATE', 'Updated farmer profile');

    sendJson([
        'status'  => 'success',
        'message' => 'Profile updated successfully.',
    ]);
}

sendJson(['status' => 'error', 'message' => 'Method not allowed.'], 405);
