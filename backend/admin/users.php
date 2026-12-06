<?php
// GET /api/admin/users — Admin-only registered user listing

require_once dirname(__DIR__) . '/includes/helpers.php';

requireAdmin();
$pdo = getDB();

$users = $pdo->query(
    'SELECT u.user_id, u.full_name, u.email, u.phone_number, u.role, u.status, u.created_at,
            fp.district, fp.upazila, fp.land_area_bigha
     FROM users u
     LEFT JOIN farmer_profiles fp ON fp.user_id = u.user_id
     ORDER BY u.user_id ASC'
)->fetchAll();

$guidelines = $pdo->query(
    'SELECT g.guideline_id, g.crop_id, c.crop_name_bn, c.crop_name_en,
            g.urea_rate_bigha, g.tsp_rate_bigha, g.mop_rate_bigha
     FROM fertilizer_guidelines g
     INNER JOIN crops c ON c.crop_id = g.crop_id
     ORDER BY c.crop_id ASC'
)->fetchAll();

sendJson([
    'status'     => 'success',
    'users'      => $users,
    'guidelines' => $guidelines,
]);
