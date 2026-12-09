<?php
/**
 * Queries list — shared with the office dashboard (no duplicated table).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_role(['office_operator', 'office_incharge']);

$query = $_GET;
unset($query['page']);
$qs = http_build_query($query);
$target = base_path('office/dashboard.php' . ($qs !== '' ? '?' . $qs : ''));
header('Location: ' . $target);
exit;
