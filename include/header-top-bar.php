<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once(__DIR__ . '/store_permissions.php');
$activeStoreData = get_active_store();
$activeStoreName = $activeStoreData['store_name'];
$isStoreAdmin    = $activeStoreData['is_admin'];
$activeWhCode    = $activeStoreData['warehouse_code'] ?? '';
$activeWhName    = $activeStoreData['warehouse_name'] ?? '';
$isWhScope       = $activeStoreData['is_warehouse'] ?? false;
$isGlobalScope   = $activeStoreData['is_global'] ?? false;

$userRole = strtolower(trim((string)($_SESSION['user_type'] ?? $_SESSION['ROLE'] ?? '')));
$userWhCode = trim((string)($_SESSION['warehouse_code'] ?? ''));
$userStoreCode = trim((string)($_SESSION['store_code'] ?? ''));
$isWhUser = in_array($userRole, ['warehouse', 'warehouse manager', 'warehouse user'], true) || (!empty($userWhCode) && empty($userStoreCode));
$canSwitch = $isStoreAdmin || $isWhUser;

if (!isset($conn) || !($conn instanceof mysqli)) {
    require_once(__DIR__ . '/config.php');
    $conn = connect();
}

$topbarWarehouses = [];
$topbarStoresByWh = [];
$topbarUnassignedStores = [];

if ($canSwitch && isset($conn) && ($conn instanceof mysqli)) {
    $whSql = "SELECT id, warehouse_code, warehouse_name FROM tbl_warehouse_master WHERE status = 'true' ORDER BY warehouse_name ASC";
    if (!$isStoreAdmin && $isWhUser && !empty($userWhCode)) {
        $whSql = "SELECT id, warehouse_code, warehouse_name FROM tbl_warehouse_master WHERE status = 'true' AND warehouse_code = '" . mysqli_real_escape_string($conn, $userWhCode) . "' ORDER BY warehouse_name ASC";
    }
    $wq = mysqli_query($conn, $whSql);
    if ($wq) {
        while ($wr = mysqli_fetch_assoc($wq)) {
            $topbarWarehouses[$wr['warehouse_code']] = $wr;
            $topbarStoresByWh[$wr['warehouse_code']] = [];
        }
    }

    $stSql = "SELECT id, store_code, store_name, location_name, warehouse_code FROM tbl_store_master WHERE status = 'true' ORDER BY store_name ASC";
    $sq = mysqli_query($conn, $stSql);
    if ($sq) {
        while ($sr = mysqli_fetch_assoc($sq)) {
            $wcode = trim((string)($sr['warehouse_code'] ?? ''));
            if (!empty($wcode) && isset($topbarStoresByWh[$wcode])) {
                $topbarStoresByWh[$wcode][] = $sr;
            } elseif ($isStoreAdmin && empty($wcode)) {
                $topbarUnassignedStores[] = $sr;
            }
        }
    }
}
$currentUsername = $_SESSION['login_user'] ?? 'Admin';
?>
<style>
/* MODERN TOP BAR STYLING */
.main-header.tej-top-navbar {
    position: relative;
    max-height: 56px;
    z-index: 1030;
    margin-bottom:10px;
}

/* Ensure sidebar starts below top bar */
.main-sidebar {
    padding-top: 56px !important;
}

.tej-top-navbar .navbar {
    background-color: #1e293b !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
    min-height: 56px !important;
    margin-left: 250px !important;
    transition: margin-left 0.3s ease-in-out;
}

body.sidebar-collapse .tej-top-navbar .navbar {
    margin-left: 50px !important;
}

.tej-top-navbar .logo {
    background-color: #0f172a !important;
    color: #ffffff !important;
    height: 56px !important;
    line-height: 56px !important;
    font-weight: 700 !important;
    font-size: 18px !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    text-decoration: none !important;
    width: 250px !important;
    float: left !important;
    transition: width 0.3s ease-in-out;
}

body.sidebar-collapse .tej-top-navbar .logo {
    width: 50px !important;
}

body.sidebar-collapse .tej-top-navbar .logo .logo-lg {
    display: none !important;
}

body.sidebar-collapse .tej-top-navbar .logo .logo-mini {
    display: block !important;
}

.tej-top-navbar .logo .logo-mini {
    display: none;
    font-size: 16px;
    color: #009688;
}

.tej-top-navbar .logo .logo-lg {
    color: #ffffff !important;
    font-size: 18px !important;
    letter-spacing: 0.5px;
}

.tej-top-navbar .logo .logo-lg span {
    color: #009688;
}

.tej-top-navbar .sidebar-toggle {
    color: #cbd5e1 !important;
    padding: 16px 18px !important;
    font-size: 18px !important;
    line-height: 24px !important;
    float: left !important;
    text-decoration: none !important;
    transition: color 0.2s ease;
}

.tej-top-navbar .sidebar-toggle:hover {
    color: #38bdf8 !important;
    background-color: rgba(255, 255, 255, 0.05) !important;
}

.tej-profile-dropdown {
    position: relative;
    list-style: none;
    margin: 0;
    padding: 0;
}

.tej-profile-toggle {
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
    padding: 10px 18px !important;
    color: #f1f5f9 !important;
    text-decoration: none !important;
    font-weight: 600 !important;
    font-size: 13.5px !important;
    border-radius: 6px;
    height: 56px;
    box-sizing: border-box;
    transition: background-color 0.2s ease;
}

.tej-profile-toggle:hover,
.tej-profile-toggle:focus,
.tej-profile-dropdown.open .tej-profile-toggle {
    background-color: rgba(255, 255, 255, 0.08) !important;
    color: #ffffff !important;
}

.tej-avatar-circle {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: linear-gradient(135deg, #009688, #0284c7);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    font-weight: bold;
    box-shadow: 0 2px 6px rgba(0,0,0,0.25);
    border: 2px solid rgba(255,255,255,0.2);
}

.tej-profile-menu {
    border-radius: 8px !important;
    box-shadow: 0 10px 25px rgba(0,0,0,0.3) !important;
    border: 1px solid #334155 !important;
    background-color: #1e293b !important;
    padding: 6px 0 !important;
    min-width: 200px !important;
    margin-top: 2px !important;
    right: 15px !important;
    left: auto !important;
}

.tej-profile-menu-header {
    padding: 12px 16px;
    border-bottom: 1px solid #334155;
    margin-bottom: 4px;
}

.tej-profile-menu-header .name {
    font-size: 14px;
    font-weight: 700;
    color: #f8fafc;
}

.tej-profile-menu-header .role {
    font-size: 11.5px;
    color: #94a3b8;
    margin-top: 2px;
}

.tej-profile-menu > li > a {
    color: #cbd5e1 !important;
    padding: 9px 16px !important;
    font-size: 13px !important;
    font-weight: 500 !important;
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
    transition: all 0.2s ease !important;
    text-decoration: none !important;
}

.tej-profile-menu > li > a:hover {
    background-color: #334155 !important;
    color: #ffffff !important;
}

.tej-profile-menu > li > a .fa {
    font-size: 15px;
    width: 18px;
    text-align: center;
}

.tej-profile-menu .divider {
    height: 1px;
    margin: 4px 0;
    overflow: hidden;
    background-color: #334155;
}
</style>

<header class="main-header tej-top-navbar">
   <!-- Logo -->
   <a href="fh_dashboard.php" class="logo">
      <span class="logo-mini"><b>T</b>ERP</span>
      <span class="logo-lg"><b>TEJAS</b><span>ERP</span></span>
   </a>
   
   <!-- Header Navbar -->
   <nav class="navbar navbar-static-top">
      <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button" title="Toggle Sidebar">
         <span class="sr-only">Toggle navigation</span>
         <i class="fa fa-bars"></i>
      </a>

      <div class="navbar-custom-menu">
         <ul class="nav navbar-nav" style="display: flex; align-items: center;">
            <!-- Active Warehouse / Store Switcher / Badge -->
            <li class="dropdown dropdown-store tej-profile-dropdown" style="margin-right: 8px;">
               <?php
                  $badgeIcon = 'fa-building';
                  $badgeColor = '#38bdf8';
                  $badgeText = 'No Store';

                  if ($isGlobalScope) {
                     $badgeIcon = 'fa-globe';
                     $badgeColor = '#38bdf8';
                     $badgeText = 'All Stores (Global)';
                  } elseif ($isWhScope) {
                     $badgeIcon = 'fa-cubes';
                     $badgeColor = '#f59e0b';
                     $badgeText = 'WH: ' . ($activeWhName ?: $activeWhCode);
                  } elseif (!empty($activeStoreName)) {
                     $badgeIcon = 'fa-building';
                     $badgeColor = '#10b981';
                     $badgeText = 'Store: ' . $activeStoreName;
                  }
               ?>
               <a href="#" class="dropdown-toggle tej-profile-toggle" data-toggle="<?= $canSwitch ? 'dropdown' : '' ?>" aria-expanded="false" style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.15); border-radius: 20px; padding: 5px 14px; height: 36px; display: inline-flex; align-items: center; gap: 6px;">
                  <i class="fa <?= $badgeIcon ?>" style="font-size: 13px; color: <?= $badgeColor ?>;"></i>
                  <span style="font-size: 12.5px; font-weight: 600; color: #f8fafc;">
                     <?= htmlspecialchars($badgeText) ?>
                  </span>
                  <?php if ($canSwitch): ?>
                     <i class="fa fa-angle-down" style="font-size: 11px; color: #94a3b8; margin-left: 2px;"></i>
                  <?php endif; ?>
               </a>
               <?php if ($canSwitch): ?>
               <ul class="dropdown-menu tej-profile-menu dropdown-menu-right" style="min-width: 290px; max-height: 430px; overflow-y: auto;">
                  <li class="tej-profile-menu-header">
                     <div class="name" style="font-size: 11px; text-transform: uppercase; color: #94a3b8;"><i class="fa fa-exchange"></i> Switch Scope / Store</div>
                  </li>
                  <?php if ($isStoreAdmin): ?>
                  <li>
                     <a href="?switch_store=ALL" style="<?= $isGlobalScope ? 'background: #009688; color: #fff !important; font-weight: 700;' : '' ?>">
                        <i class="fa fa-globe" style="color: #38bdf8;"></i>
                        <span>All Stores & Warehouses (Global)</span>
                     </a>
                  </li>
                  <li class="divider"></li>
                  <?php endif; ?>

                  <?php foreach ($topbarWarehouses as $wcode => $wh): 
                     $isCurrentWh = ($isWhScope && $activeWhCode === $wcode);
                  ?>
                     <li>
                        <a href="?switch_warehouse=<?= urlencode($wcode) ?>" style="font-weight: 600; <?= $isCurrentWh ? 'background: #009688; color: #fff !important;' : 'background: rgba(245, 158, 11, 0.1); color: #f59e0b !important;' ?>">
                           <i class="fa fa-cubes" style="color: <?= $isCurrentWh ? '#fff' : '#f59e0b' ?>;"></i>
                           <span>Warehouse: <?= htmlspecialchars($wh['warehouse_name']) ?> <small>(All Stores)</small></span>
                        </a>
                     </li>
                     <?php if (!empty($topbarStoresByWh[$wcode])): ?>
                        <?php foreach ($topbarStoresByWh[$wcode] as $ts): 
                           $isCurrentStore = (!$isWhScope && !$isGlobalScope && ($activeStoreName === $ts['store_name'] || ($activeStoreData['store_code'] ?? '') === $ts['store_code']));
                        ?>
                           <li>
                              <a href="?switch_store=<?= urlencode($ts['store_code']) ?>" style="padding-left: 28px !important; <?= $isCurrentStore ? 'background: #009688; color: #fff !important; font-weight: 700;' : '' ?>">
                                 <i class="fa fa-angle-right" style="color: #94a3b8; font-size: 11px;"></i>
                                 <span><?= htmlspecialchars($ts['store_name']) ?> <small style="color: #94a3b8; font-size: 10.5px;">(<?= htmlspecialchars($ts['store_code']) ?>)</small></span>
                              </a>
                           </li>
                        <?php endforeach; ?>
                     <?php else: ?>
                        <li style="padding: 4px 28px; font-size: 11px; color: #64748b; font-style: italic;">No stores in this warehouse</li>
                     <?php endif; ?>
                     <li class="divider"></li>
                  <?php endforeach; ?>

                  <?php if (!empty($topbarUnassignedStores)): ?>
                     <li class="tej-profile-menu-header" style="padding-top: 4px; padding-bottom: 4px;">
                        <div class="name" style="font-size: 10.5px; text-transform: uppercase; color: #94a3b8;">Other Stores</div>
                     </li>
                     <?php foreach ($topbarUnassignedStores as $ts): 
                        $isCurrentStore = (!$isWhScope && !$isGlobalScope && ($activeStoreName === $ts['store_name'] || ($activeStoreData['store_code'] ?? '') === $ts['store_code']));
                     ?>
                        <li>
                           <a href="?switch_store=<?= urlencode($ts['store_code']) ?>" style="<?= $isCurrentStore ? 'background: #009688; color: #fff !important; font-weight: 700;' : '' ?>">
                              <i class="fa fa-building" style="color: #10b981;"></i>
                              <span><?= htmlspecialchars($ts['store_name']) ?> <small style="color: #94a3b8; font-size: 10.5px;">(<?= htmlspecialchars($ts['store_code']) ?>)</small></span>
                           </a>
                        </li>
                     <?php endforeach; ?>
                  <?php endif; ?>
               </ul>
               <?php endif; ?>
            </li>

            <li class="dropdown dropdown-user tej-profile-dropdown">
               <a href="#" class="dropdown-toggle tej-profile-toggle" data-toggle="dropdown" aria-expanded="false">
                  <div class="tej-avatar-circle">
                     <i class="fa fa-user"></i>
                  </div>
                  <span><?php echo htmlspecialchars($currentUsername); ?></span>
                  <i class="fa fa-angle-down" style="margin-left: 2px; font-size: 12px; color: #94a3b8;"></i>
               </a>
               <ul class="dropdown-menu tej-profile-menu dropdown-menu-right">
                  <li class="tej-profile-menu-header">
                     <div class="name"><?php echo htmlspecialchars($currentUsername); ?></div>
                     <div class="role">Administrator</div>
                  </li>
                  <li>
                     <a href="profile.php">
                        <i class="fa fa-user-circle" style="color: #38bdf8;"></i>
                        <span>Profile</span>
                     </a>
                  </li>
                  <li class="divider"></li>
                  <li>
                     <a href="logout.php">
                        <i class="fa fa-sign-out" style="color: #f87171;"></i>
                        <span>Logout</span>
                     </a>
                  </li>
               </ul>
            </li>
         </ul>
      </div>
   </nav>
</header>
