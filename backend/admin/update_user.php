<?php
// POST /api/admin/users/update — Admin-only user management & reference updates

require_once dirname(__DIR__) . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(['status' => 'error', 'message' => 'Method not allowed. Use POST.'], 405);
}

$admin = requireAdmin();
$pdo   = getDB();
$data  = getJsonBody();

$action = trim((string)($data['action'] ?? 'update_user'));

if ($action === 'update_guideline') {
    $guidelineId = (int)($data['guideline_id'] ?? 0);
    $urea = (float)($data['urea_rate_bigha'] ?? 0);
    $tsp  = (float)($data['tsp_rate_bigha'] ?? 0);
    $mop  = (float)($data['mop_rate_bigha'] ?? 0);

    if ($guidelineId <= 0 || $urea < 0 || $tsp < 0 || $mop < 0) {
        sendJson(['status' => 'error', 'message' => 'Invalid fertilizer guideline values.'], 400);
    }

    $stmt = $pdo->prepare(
        'UPDATE fertilizer_guidelines SET urea_rate_bigha = ?, tsp_rate_bigha = ?, mop_rate_bigha = ? WHERE guideline_id = ?'
    );
    $stmt->execute([$urea, $tsp, $mop, $guidelineId]);
    logActivity($pdo, (int)$admin['user_id'], 'ADMIN_UPDATE_GUIDELINE', "Updated guideline #$guidelineId");

    sendJson(['status' => 'success', 'message' => 'Fertilizer reference guideline updated.']);
}

$targetId = (int)($data['user_id'] ?? 0);
$status   = trim((string)($data['status'] ?? ''));
$role     = trim((string)($data['role'] ?? ''));

if ($targetId <= 0) {
    sendJson(['status' => 'error', 'message' => 'Valid user_id is required.'], 400);
}

if ($targetId === (int)$admin['user_id'] && ($status === 'inactive' || $role === 'farmer')) {
    sendJson(['status' => 'error', 'message' => 'You cannot deactivate or demote your own admin account.'], 400);
}

$fields = [];
$params = [];

if (in_array($status, ['active', 'inactive'], true)) {
    $fields[] = 'status = ?';
    $params[] = $status;
}
if (in_array($role, ['farmer', 'admin'], true)) {
    $fields[] = 'role = ?';
    $params[] = $role;
}

if (!$fields) {
    sendJson(['status' => 'error', 'message' => 'Provide valid status (active/inactive) or role (farmer/admin).'], 400);
}

$params[] = $targetId;
$sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE user_id = ?';
$pdo->prepare($sql)->execute($params);

logActivity($pdo, (int)$admin['user_id'], 'ADMIN_UPDATE_USER', "Updated user #$targetId");

sendJson([
    'status'  => 'success',
    'message' => 'User account updated successfully.',
]);
