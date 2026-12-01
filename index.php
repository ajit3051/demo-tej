<?php
include_once('include/config.php');
if (!empty($_SESSION['login_user']) && !empty($_SESSION['IS_LOGIN']) && $_SESSION['IS_LOGIN'] === 'yes') {
    header('location: fh_dashboard.php');
    exit();
}
if(isset($_POST['Login']))
{
    $myusername = mysqli_real_escape_string($conn, $_POST['username']);
    $mypassword = mysqli_real_escape_string($conn, $_POST['password']);
    
    // Authenticate user against tbl_user_master
    $result = mysqli_query($conn, "SELECT * FROM tbl_user_master WHERE (user_name = '$myusername' OR user_code = '$myusername')");
    
    $authenticated = false;
    $user_row = null;
    
    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $db_pass = $row['password'];
            if (password_verify($mypassword, $db_pass) || $mypassword === $db_pass) {
                $authenticated = true;
                $user_row = $row;
                break;
            }
        }
    }

    if ($authenticated && $user_row) {
        $_SESSION['login_user'] = $user_row['user_name'];
        $_SESSION['user_code']  = $user_row['user_code'];
        $_SESSION['user_type']  = $user_row['user_type'];
        $_SESSION['ROLE']       = $user_row['user_type'];
        $_SESSION['store_code'] = $user_row['store_code'] ?? '';
        $_SESSION['warehouse_code'] = $user_row['warehouse_code'] ?? '';

        $resolved_store_name = '';
        $resolved_store_id = 0;
        if (!empty($_SESSION['store_code'])) {
            $st_res = mysqli_query($conn, "SELECT id, store_name, warehouse_code FROM tbl_store_master WHERE store_code = '" . mysqli_real_escape_string($conn, $_SESSION['store_code']) . "' LIMIT 1");
            if ($st_res && $st_row = mysqli_fetch_assoc($st_res)) {
                $resolved_store_name = $st_row['store_name'];
                $resolved_store_id   = (int)$st_row['id'];
                if (empty($_SESSION['warehouse_code']) && !empty($st_row['warehouse_code'])) {
                    $_SESSION['warehouse_code'] = $st_row['warehouse_code'];
                }
            }
        }
        $_SESSION['store_name'] = $resolved_store_name;
        $_SESSION['store_id']   = $resolved_store_id;

        $resolved_wh_name = '';
        if (!empty($_SESSION['warehouse_code'])) {
            $wh_res = mysqli_query($conn, "SELECT warehouse_name FROM tbl_warehouse_master WHERE warehouse_code = '" . mysqli_real_escape_string($conn, $_SESSION['warehouse_code']) . "' LIMIT 1");
            if ($wh_res && $wh_row = mysqli_fetch_assoc($wh_res)) {
                $resolved_wh_name = $wh_row['warehouse_name'];
            }
        }
        $_SESSION['warehouse_name'] = $resolved_wh_name;

        $rawRole = trim((string)($user_row['user_type'] ?? 'Store'));
        $userTypeLower = strtolower($rawRole);
        $isAdmin = in_array($userTypeLower, ['admin', 'super admin'], true);
        $isWhManager = in_array($userTypeLower, ['warehouse', 'warehouse manager', 'warehouse user'], true) || (!empty($_SESSION['warehouse_code']) && empty($_SESSION['store_code']) && !$isAdmin);

        if ($isAdmin) {
            $_SESSION['user_type'] = 'Admin';
            $_SESSION['ROLE']      = 'Admin';
            $_SESSION['active_warehouse']  = '';
            $_SESSION['active_store']      = 'ALL';
            $_SESSION['active_store_code'] = 'ALL';
            $_SESSION['active_store_id']   = 0;
        } elseif ($isWhManager) {
            $_SESSION['user_type'] = 'Warehouse';
            $_SESSION['ROLE']      = 'Warehouse';
            $_SESSION['active_warehouse']  = $_SESSION['warehouse_code'];
            $_SESSION['active_store']      = 'WH:' . $_SESSION['warehouse_code'];
            $_SESSION['active_store_code'] = 'WH:' . $_SESSION['warehouse_code'];
            $_SESSION['active_store_id']   = 0;
        } else {
            $_SESSION['user_type'] = 'Store';
            $_SESSION['ROLE']      = 'Store';
            $_SESSION['active_warehouse']  = $_SESSION['warehouse_code'];
            $_SESSION['active_store']      = $resolved_store_name;
            $_SESSION['active_store_code'] = $_SESSION['store_code'];
            $_SESSION['active_store_id']   = $resolved_store_id;
        }

        $_SESSION['IS_LOGIN']   = 'yes';
        $redirectTo = !empty($_SESSION['redirect_after_login']) ? $_SESSION['redirect_after_login'] : 'fh_dashboard.php';
        unset($_SESSION['redirect_after_login']);
        header('location: ' . $redirectTo);
        exit();
    } else {
        $error = 'Please enter correct login details';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title> Admin Login</title>
        <link rel="shortcut icon" href="assets/dist/img/ico/favicon.png" type="image/x-icon">
        <link href="assets/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css"/>
        <link href="assets/pe-icon-7-stroke/css/pe-icon-7-stroke.css" rel="stylesheet" type="text/css"/>
        <link href="assets/dist/css/stylecrm.css" rel="stylesheet" type="text/css"/>
    </head>
    <body>
        <div class="login-wrapper">
            <div class="container-center">
            <div class="login-area">
                <div class="panel panel-bd panel-custom">
                    <div class="panel-heading">
                        <div class="view-header">
                            <div class="header-icon">
                                <i class="pe-7s-unlock"></i>
                            </div>
                            <div class="header-title">
                                <h3>Login</h3>
                                <small><strong class="text-danger"><?php echo @$error;?> </strong></small>
                            </div>
                        </div>
                    </div>
                    <div class="panel-body">
                        <form method="post">
                            <div class="form-group">
                                <label class="control-label" for="username">Username</label>
                                <input type="text" placeholder="Username" title="Please enter you username" name="username" class="form-control">
                               
                            </div>
                            <div class="form-group">
                                <label class="control-label" for="password">Password</label>
                                <input type="password" title="Please enter your password" placeholder="******" name="password" class="form-control">
                                <!-- <span class="help-block small">Your strong password</span> -->
                            </div>
                            <div>
                                <button class="btn btn-add" name="Login">Login</button>
                              <!--   <a class="btn btn-warning" href="register.html">Register</a> -->
                            </div>
                        </form>
                        </div>
                        </div>
                </div>
            </div>
        </div>
        <script src="assets/plugins/jQuery/jquery-1.12.4.min.js" type="text/javascript"></script>
        <script src="assets/bootstrap/js/bootstrap.min.js" type="text/javascript"></script>
    </body>
</html>