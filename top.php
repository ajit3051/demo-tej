<?php
include_once('include/config.php');

if (!isset($_SESSION['login_user'])) {
    header("location:index.php");
    die();
}

$user_check = mysqli_real_escape_string($conn, $_SESSION['login_user']);
$ses_sql = mysqli_query($conn, "SELECT u.*, s.id as store_id, s.store_name, s.warehouse_code as store_wh_code, w.warehouse_name 
    FROM tbl_user_master u 
    LEFT JOIN tbl_store_master s ON u.store_code = s.store_code 
    LEFT JOIN tbl_warehouse_master w ON COALESCE(NULLIF(u.warehouse_code, ''), s.warehouse_code) = w.warehouse_code 
    WHERE u.user_name = '$user_check' OR u.user_code = '$user_check'");
$row = mysqli_fetch_array($ses_sql, MYSQLI_ASSOC);
$login_session = $row['user_name'] ?? $user_check;
$_SESSION['ROLE'] = $row['user_type'] ?? '';
$_SESSION['user_type'] = $row['user_type'] ?? '';

$userRoleLower = strtolower(trim((string)$_SESSION['ROLE']));
$isAdmin = in_array($userRoleLower, ['admin', 'super admin'], true);

if (!empty($row['store_code'])) {
    $_SESSION['store_code'] = $row['store_code'];
}
if (!empty($row['store_name'])) {
    $_SESSION['store_name'] = $row['store_name'];
}
if (!empty($row['store_id'])) {
    $_SESSION['store_id'] = (int)$row['store_id'];
}
if (!empty($row['warehouse_code'])) {
    $_SESSION['warehouse_code'] = $row['warehouse_code'];
} elseif (!empty($row['store_wh_code'])) {
    $_SESSION['warehouse_code'] = $row['store_wh_code'];
}
if (!empty($row['warehouse_name'])) {
    $_SESSION['warehouse_name'] = $row['warehouse_name'];
}

$userWhCode = trim((string)($_SESSION['warehouse_code'] ?? ''));
$userStoreCode = trim((string)($_SESSION['store_code'] ?? ''));
$isWhManager = in_array($userRoleLower, ['warehouse', 'warehouse manager', 'warehouse user'], true) || (!empty($userWhCode) && empty($userStoreCode));

if ($isAdmin) {
    if (empty($_SESSION['active_store'])) {
        $_SESSION['active_store'] = 'ALL';
        $_SESSION['active_store_code'] = 'ALL';
        $_SESSION['active_store_id'] = 0;
        $_SESSION['active_warehouse'] = '';
    }
} elseif ($isWhManager) {
    if (empty($_SESSION['active_store'])) {
        $_SESSION['active_warehouse'] = $userWhCode;
        $_SESSION['active_store'] = 'WH:' . $userWhCode;
        $_SESSION['active_store_code'] = 'WH:' . $userWhCode;
        $_SESSION['active_store_id'] = 0;
    }
} else {
    if (empty($_SESSION['active_store'])) {
        $_SESSION['active_store'] = $_SESSION['store_name'] ?? '';
        $_SESSION['active_store_code'] = $_SESSION['store_code'] ?? '';
        $_SESSION['active_store_id'] = (int)($_SESSION['store_id'] ?? 0);
        $_SESSION['active_warehouse'] = $userWhCode;
    }
}
?>