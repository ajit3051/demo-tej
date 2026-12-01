<?php


function setSytemMailConstants($template_file)
{
    $mail_body_template = file_get_contents(_BASEPATH . "pdf_templates/header.html") .
        file_get_contents(_BASEPATH . "pdf_templates/" . $template_file) .
        file_get_contents(_BASEPATH . "pdf_templates/footer.html");

    $mail_body = str_replace("[GENERATED_DATE]", date('Y-m-d H:i:s'), $mail_body_template);
    // $mail_body = str_replace("[CLOUD_NAME]", _CLOUD_NAME_, $mail_body);
    // $mail_body = str_replace("[CLOUD_URL]", _CLOUD_URL_, $mail_body);
    // $mail_body = str_replace("[_BASEURL]", _BASEURL, $mail_body);
    // $mail_body = str_replace("[_PORTAL_LOGO]", _PORTAL_LOGO, $mail_body);
    return $mail_body;
}

function dateformat($date, $time = 0)
{
    if (!empty($date) && $date != '0000-00-00 00:00:00' && $date != '0000-00-00') {
        if ($time == 1) {
            return date('d-m-Y h:i:s A', strtotime($date));
        } else {
            return date('d-m-Y', strtotime($date));
        }
    }
}

function timeformat($time, $timeformat = 0)
{
    if (!empty($time) && $time != '00:00:00') {
        if ($timeformat == 1) {
            return  date('H:i:s', strtotime($time)); //24 Hrs
        } else {
            return date('h:i:s A', strtotime($time)); //12 Hrs
        }
    } else {
        //return '00:00:00'; 
    }
}

function isDateExist($date)
{
    if (!empty($date) && $date != '0000-00-00 00:00:00' && $date != '0000-00-00') {

        return $date;
    }
}

function getLocation($id)
{
    global $conn;
    $query = mysqli_query($conn, "SELECT description FROM tbl_store_master where id = $id");
    $row = mysqli_fetch_array($query);
    return $row['description'];
}

function getBrandName($id)
{
    global $conn;
    $query = mysqli_query($conn, "SELECT description FROM tbl_brand_master where id = $id");
    $row = mysqli_fetch_array($query);
    return $row['description'];
}

function getGroupName($id)
{
    global $conn;
    $query = mysqli_query($conn, "SELECT description FROM tbl_group_master where id = $id");
    $row = mysqli_fetch_array($query);
    return $row['description'];
}

function generateBillNo($table, $column, $prefix)
{
    $db = connect();
    $query = $db->select("select $column as bill from $table ORDER BY $column DESC LIMIT 0,1");

    $row = $query->fetch_assoc();
    // echo "select $column as bill from $table ORDER BY $column DESC LIMIT 0,1"; die;
    $billArray = explode('-', $row['bill']);
    $billno = (int)$billArray[1] + 1;

    return ucwords($prefix) . '-' . sprintf('%04d', $billno);
}

function generateAutoBarcode($db = null, $excludeList = [])
{
    if (!$db) {
        $db = connect();
    }
    static $lastGenerated = null;

    if ($lastGenerated === null) {
        $maxVal = 10000000;

        $q1 = $db->select("SELECT MAX(CAST(barcode_number AS UNSIGNED)) AS max_bc FROM tbl_purchase WHERE barcode_number REGEXP '^[0-9]{8,12}$'");
        if ($q1 && $r1 = $q1->fetch_assoc()) {
            if (!empty($r1['max_bc']) && (int)$r1['max_bc'] > $maxVal) {
                $maxVal = (int)$r1['max_bc'];
            }
        }

        $q2 = $db->select("SELECT MAX(CAST(barcode_no AS UNSIGNED)) AS max_bc FROM tbl_item_master WHERE barcode_no REGEXP '^[0-9]{8,12}$'");
        if ($q2 && $r2 = $q2->fetch_assoc()) {
            if (!empty($r2['max_bc']) && (int)$r2['max_bc'] > $maxVal) {
                $maxVal = (int)$r2['max_bc'];
            }
        }

        $lastGenerated = $maxVal;
    }

    do {
        $lastGenerated++;
        $candidate = (string)$lastGenerated;

        if (in_array($candidate, (array)$excludeList, true)) {
            continue;
        }

        $check1 = $db->select("SELECT id FROM tbl_purchase WHERE barcode_number=? LIMIT 1", 's', $candidate);
        if ($check1 && $check1->num_rows() > 0) {
            continue;
        }

        $check2 = $db->select("SELECT id FROM tbl_item_master WHERE barcode_no=? LIMIT 1", 's', $candidate);
        if ($check2 && $check2->num_rows() > 0) {
            continue;
        }

        return $candidate;
    } while (true);
}


function get_current_store_context(): array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    global $conn;
    if (!isset($conn) || !($conn instanceof mysqli)) {
        require_once(__DIR__ . '/config.php');
        $conn = connect();
    }

    if (function_exists('handle_store_warehouse_switch')) {
        handle_store_warehouse_switch($conn);
    }

    $userType = strtolower(trim((string)($_SESSION['user_type'] ?? $_SESSION['ROLE'] ?? '')));
    $isAdmin = in_array($userType, ['admin', 'super admin'], true);

    $userWhCode    = trim((string)($_SESSION['warehouse_code'] ?? ''));
    $userStoreCode = trim((string)($_SESSION['store_code'] ?? ''));
    $userStoreName = trim((string)($_SESSION['store_name'] ?? ''));
    $userStoreId   = (int)($_SESSION['store_id'] ?? 0);

    $isWhRole = in_array($userType, ['warehouse', 'warehouse manager', 'warehouse user'], true) || (!empty($userWhCode) && empty($userStoreCode));

    $activeStore     = trim((string)($_SESSION['active_store'] ?? ''));
    $activeStoreCode = trim((string)($_SESSION['active_store_code'] ?? ''));
    $activeStoreId   = (int)($_SESSION['active_store_id'] ?? 0);
    $activeWh        = trim((string)($_SESSION['active_warehouse'] ?? ''));

    $scope  = 'global';
    $whCode = '';
    $whName = '';
    $stCode = '';
    $stName = '';
    $stId   = 0;

    if ($isAdmin) {
        if (!empty($activeStore) && $activeStore !== 'ALL' && strpos($activeStore, 'WH:') !== 0) {
            $scope  = 'store';
            $stCode = ($activeStoreCode !== 'ALL') ? $activeStoreCode : '';
            $stName = $activeStore;
            $stId   = $activeStoreId;
            $whCode = !empty($activeWh) ? $activeWh : '';
        } elseif (strpos($activeStore, 'WH:') === 0 || (!empty($activeWh) && empty($activeStore))) {
            $scope  = 'warehouse';
            $whCode = !empty($activeWh) ? $activeWh : substr($activeStore, 3);
        } else {
            $scope  = 'global';
        }
    } elseif ($isWhRole) {
        // Warehouse user
        if (!empty($activeStore) && $activeStore !== 'ALL' && strpos($activeStore, 'WH:') !== 0) {
            $scope  = 'store';
            $stCode = $activeStoreCode;
            $stName = $activeStore;
            $stId   = $activeStoreId;
            $whCode = !empty($activeWh) ? $activeWh : $userWhCode;
        } else {
            $scope  = 'warehouse';
            $whCode = !empty($activeWh) ? $activeWh : $userWhCode;
        }
    } else {
        // Store user
        $scope  = 'store';
        $stCode = (!empty($userStoreCode) && $userStoreCode !== 'null') ? $userStoreCode : $activeStoreCode;
        $stName = (!empty($userStoreName) && $userStoreName !== 'null') ? $userStoreName : $activeStore;
        $stId   = $userStoreId > 0 ? $userStoreId : $activeStoreId;
    }

    $storeIds   = [];
    $storeCodes = [];
    $storeNames = [];

    if ($scope === 'warehouse') {
        if (!empty($whCode)) {
            // Get Warehouse Name
            $stmt = mysqli_prepare($conn, "SELECT warehouse_name FROM tbl_warehouse_master WHERE warehouse_code = ? LIMIT 1");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 's', $whCode);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                if ($row = mysqli_fetch_assoc($res)) {
                    $whName = $row['warehouse_name'];
                }
            }
            // Get all stores under this warehouse
            $stmt = mysqli_prepare($conn, "SELECT id, store_code, store_name FROM tbl_store_master WHERE warehouse_code = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 's', $whCode);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                while ($row = mysqli_fetch_assoc($res)) {
                    $storeIds[]   = (int)$row['id'];
                    if (!empty($row['store_code'])) $storeCodes[] = $row['store_code'];
                    if (!empty($row['store_name'])) $storeNames[] = $row['store_name'];
                }
            }
        }
    } elseif ($scope === 'store') {
        if (($stId === 0 || empty($stName) || empty($stCode)) && (!empty($stCode) || !empty($stName))) {
            $checkVal = !empty($stCode) ? $stCode : $stName;
            $stmt = mysqli_prepare($conn, "SELECT id, store_code, store_name, warehouse_code FROM tbl_store_master WHERE store_code = ? OR store_name = ? LIMIT 1");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ss', $checkVal, $checkVal);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                if ($row = mysqli_fetch_assoc($res)) {
                    $stId   = (int)$row['id'];
                    $stCode = $row['store_code'];
                    $stName = $row['store_name'];
                    if (empty($whCode)) $whCode = $row['warehouse_code'] ?? '';
                }
            }
        }
        if ($stId > 0) $storeIds[] = $stId;
        if (!empty($stCode)) $storeCodes[] = $stCode;
        if (!empty($stName)) $storeNames[] = $stName;
    }

    return [
        'is_admin'       => $isAdmin,
        'is_global'      => ($scope === 'global'),
        'is_warehouse'   => ($scope === 'warehouse'),
        'is_store'       => ($scope === 'store'),
        'scope'          => $scope,
        'warehouse_code' => $whCode,
        'warehouse_name' => $whName,
        'store_name'     => $stName,
        'store_code'     => $stCode,
        'store_id'       => $stId,
        'store_ids'      => array_values(array_unique($storeIds)),
        'store_codes'    => array_values(array_unique($storeCodes)),
        'store_names'    => array_values(array_unique($storeNames)),
    ];
}

function build_store_filter_sql(string $table, string $alias = '', string &$params = '', array &$fields = [], ?array $context = null): string
{
    $ctx = $context ?? get_current_store_context();

    if (!empty($ctx['is_global'])) {
        return "";
    }

    $prefix = !empty($alias) ? rtrim($alias, '.') . '.' : '';

    if (!empty($ctx['is_warehouse'])) {
        $whCode = trim((string)($ctx['warehouse_code'] ?? ''));
        $whName = trim((string)($ctx['warehouse_name'] ?? ''));
        $ids    = $ctx['store_ids'] ?? [];
        $codes  = $ctx['store_codes'] ?? [];
        $names  = $ctx['store_names'] ?? [];

        // Collect all warehouse names/codes for direct warehouse records
        $allNames = [];
        if (!empty($whName)) $allNames[] = $whName;
        if (!empty($whCode) && !in_array($whCode, $allNames, true)) $allNames[] = $whCode;
        foreach ($names as $nm) {
            if (!empty($nm) && !in_array($nm, $allNames, true)) {
                $allNames[] = $nm;
            }
        }

        $allCodes = [];
        if (!empty($whCode)) $allCodes[] = $whCode;
        foreach ($codes as $cd) {
            if (!empty($cd) && !in_array($cd, $allCodes, true)) {
                $allCodes[] = $cd;
            }
        }

        if (empty($ids) && empty($allCodes) && empty($allNames)) {
            return " (1 = 0) ";
        }

        if ($table === 'tbl_store_items') {
            $parts = [];
            if (!empty($ids)) {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $parts[] = "{$prefix}store_id IN ($placeholders)";
                $params .= str_repeat('i', count($ids));
                foreach ($ids as $id) {
                    $fields[] = (int)$id;
                }
            }
            if (!empty($allNames)) {
                $placeholders = implode(',', array_fill(0, count($allNames), '?'));
                $parts[] = "{$prefix}store_name IN ($placeholders)";
                $params .= str_repeat('s', count($allNames));
                foreach ($allNames as $nm) {
                    $fields[] = (string)$nm;
                }
            }
            return !empty($parts) ? " (" . implode(' OR ', $parts) . ") " : " (1 = 0) ";
        } else {
            // tbl_purchase or tbl_bill
            $parts = [];
            if (!empty($allCodes)) {
                $placeholders = implode(',', array_fill(0, count($allCodes), '?'));
                $parts[] = "{$prefix}s_code IN ($placeholders)";
                $params .= str_repeat('s', count($allCodes));
                foreach ($allCodes as $cd) {
                    $fields[] = (string)$cd;
                }
            }
            if (!empty($allNames)) {
                $placeholders = implode(',', array_fill(0, count($allNames), '?'));
                $parts[] = "{$prefix}store_name IN ($placeholders)";
                $params .= str_repeat('s', count($allNames));
                foreach ($allNames as $nm) {
                    $fields[] = (string)$nm;
                }
            }
            return !empty($parts) ? " (" . implode(' OR ', $parts) . ") " : " (1 = 0) ";
        }
    }

    // Store scope
    $stId   = (int)($ctx['store_id'] ?? 0);
    $stCode = trim((string)($ctx['store_code'] ?? ''));
    $stName = trim((string)($ctx['store_name'] ?? ''));

    if ($stId === 0 && empty($stCode) && empty($stName)) {
        return " (1 = 0) ";
    }

    if ($table === 'tbl_store_items') {
        if ($stId > 0 && !empty($stName)) {
            $params .= 'is';
            $fields[] = $stId;
            $fields[] = $stName;
            return " ({$prefix}store_id = ? OR {$prefix}store_name = ?) ";
        } elseif ($stId > 0) {
            $params .= 'i';
            $fields[] = $stId;
            return " ({$prefix}store_id = ?) ";
        } else {
            $params .= 's';
            $fields[] = $stName;
            return " ({$prefix}store_name = ?) ";
        }
    } else {
        // tbl_purchase or tbl_bill
        if (!empty($stCode) && !empty($stName)) {
            $params .= 'ss';
            $fields[] = $stCode;
            $fields[] = $stName;
            return " ({$prefix}s_code = ? OR {$prefix}store_name = ?) ";
        } elseif (!empty($stCode)) {
            $params .= 's';
            $fields[] = $stCode;
            return " ({$prefix}s_code = ?) ";
        } else {
            $params .= 's';
            $fields[] = $stName;
            return " ({$prefix}store_name = ?) ";
        }
    }
}

function countRecords($table, $column)
{
    $db = connect();
    $params = "";
    $fields = [];
    $filter = build_store_filter_sql($table, '', $params, $fields);
    $where = !empty($filter) ? " WHERE " . $filter : "";

    if (empty($fields)) {
        $stmt = $db->select("SELECT SUM($column) AS cnt FROM $table");
    } else {
        $stmt = $db->select("SELECT SUM($column) AS cnt FROM $table $where", $params, $fields);
    }
    $row = $stmt ? $stmt->fetch_assoc() : null;
    return $row['cnt'] ?? 0;
}

function countLatestRecords($table, $column)
{
    $db = connect();
    $today = date("Y-m-d");
    $dateCol = ($table === 'tbl_bill' || $table === 'tbl_purchase') ? 'COALESCE(created_date, purchage_date)' : 'created_date';
    $params = "s";
    $fields = [$today];
    $filter = build_store_filter_sql($table, '', $params, $fields);
    $where = " WHERE DATE($dateCol) = ?";
    if (!empty($filter)) {
        $where .= " AND " . $filter;
    }

    $stmt = $db->select("SELECT SUM($column) AS cnt FROM $table $where", $params, $fields);
    $row = $stmt ? $stmt->fetch_assoc() : null;
    return $row['cnt'] ?? 0;
}

function getTotalValue($table, $column)
{
    $db = connect();
    $params = "";
    $fields = [];
    $filter = build_store_filter_sql($table, '', $params, $fields);
    $where = !empty($filter) ? " WHERE " . $filter : "";

    if (empty($fields)) {
        $stmt = $db->select("SELECT SUM(CAST($column AS DECIMAL(10,2))) AS totalvalue FROM $table");
    } else {
        $stmt = $db->select("SELECT SUM(CAST($column AS DECIMAL(10,2))) AS totalvalue FROM $table $where", $params, $fields);
    }
    $row = $stmt ? $stmt->fetch_assoc() : null;
    return $row['totalvalue'] ?? '0.00';
}

function getTotalLatestValue($table, $column)
{
    $db = connect();
    $today = date("Y-m-d");
    $dateCol = ($table === 'tbl_bill' || $table === 'tbl_purchase') ? 'COALESCE(created_date, purchage_date)' : 'created_date';
    $params = "s";
    $fields = [$today];
    $filter = build_store_filter_sql($table, '', $params, $fields);
    $where = " WHERE DATE($dateCol) = ?";
    if (!empty($filter)) {
        $where .= " AND " . $filter;
    }

    $stmt = $db->select("SELECT SUM(CAST($column AS DECIMAL(10,2))) AS totalvalue FROM $table $where", $params, $fields);
    $row = $stmt ? $stmt->fetch_assoc() : null;
    return $row['totalvalue'] ?? '0.00';
}

function redirectTo($pageName, $message = '', $error = '')
{
    $_SESSION['showMessages'] = $message;
    $_SESSION['errorMessages'] = $error;
    header("location:" . $pageName);
    exit;
}

function xssSafe($str)
{

    if (!empty($str)) {
        return htmlspecialchars(strip_tags($str));
    } else {
        return $str;
    }
}

function beautify($str)
{

    if (!empty($str)) {
        return ucwords(str_replace('_', ' ', htmlspecialchars(strip_tags($str))));
    } else {
        return $str;
    }
}

function menuFoodBtn($day, $startTime, $endTime)
{

    $currentDate = date('Y-m-d H:i:s');
    $currentDay = date("l");
    $startDate = date('Y-m-d') . ' ' . $startTime;
    $date = new DateTime();

    if ($startTime < $endTime) {
        // Format the date to 'Y-m-d'
        $endDate = $date->format('Y-m-d') . ' ' . $endTime;
    } else {
        // Add one day
        $date->modify('+1 day');

        // Format the date to 'Y-m-d'
        $endDate = $date->format('Y-m-d') . ' ' . $endTime;

        $today = date('Y-m-d');
        $dateTime = new DateTime($today);
        $dateTime->modify('-1 day');
        $currentDay = $dateTime->format('l');
    }

    //$time24 = date('H:i:s'); // current time in 24-hour format
    //$time12 = date('h:i:s', strtotime($time24)); // Convert to 12-hour format

    if ($currentDay == $day && $startDate <= $currentDate && $endDate >= $currentDate) {
        return true;
    }
    return false;
}

function nightAuditDate($nightAudit)
{

    if ($nightAudit == 'yes') {

        //$time24 = date('H:i:s'); // current time in 24-hour format
        $time24 = '06:00:00'; // current time in 24-hour format
        if ($time24 >= '00:00:00' && $time24 <= '07:00:00') {
            return date('Y-m-d', strtotime('-1 day'));
        } else {
            return date('Y-m-d');
        }
    }
    return date('Y-m-d');
}

/* ============== End Restrict Document Access ============== */

function getMIMETypes($allowedFileType)
{
    $validMimeTypeArr = array();
    foreach ($allowedFileType as $fkey => $fvalue) {
        switch ($fvalue) {
            case 'xls':
                $validMimeTypeArr[] = 'text/xml';
                break;
            case 'xlsx':
                $validMimeTypeArr[] = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
                break;

            case 'pdf':
                $validMimeTypeArr[] = 'application/pdf';
                $validMimeTypeArr[] = 'application/octet-stream';
                break;

            case 'png':
                $validMimeTypeArr[] = 'image/png';
                break;

            case 'jpg':
                $validMimeTypeArr[] = 'image/jpg';
                break;

            case 'jpeg':
                $validMimeTypeArr[] = 'image/jpeg';
                break;

            case 'gif':
                $validMimeTypeArr[] = 'image/gif';
                break;

            case 'docx':
                $validMimeTypeArr[] = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
                $validMimeTypeArr[] = 'application/octet-stream';
                break;

            case 'doc':
                $validMimeTypeArr[] = 'application/msword';
                break;
            case 'zip':
                $validMimeTypeArr[] = 'application/zip';
                break;
        }
    }

    return $validMimeTypeArr;
}

function validateUploadedFile($filesData, $allowedFileType, $errorMessageArr, $uploadSize = 5)
{

    if (!($uploadSize <= 5)) {
        $errorMessageArr[] = "Invalid File Upload Size. It should be up to 5MB";
    }

    if ($filesData["name"] == "") {
        $errorMessageArr[] = "Please select a file to upload";
    } else if ($filesData["name"] != "") {
        $file_ext = pathinfo($filesData["name"], PATHINFO_EXTENSION);

        if (!in_array($file_ext, $allowedFileType)) {
            $errorMessageArr[] = ' File extension not allowed, please choose ' . implode('/', $allowedFileType) . ' file.';
        }


        ////////////////Size check /////////////////
        $_1_MB_Bytes = 1048576; // MB in Bytes
        if ($filesData['size'] > ($_1_MB_Bytes * $uploadSize)) {
            $errorMessageArr[] = " File size must be up to $uploadSize MB";
        }


        ////////////////mime type check /////////////////
        if (function_exists(mime_content_type)) {
            $mimeType = mime_content_type($filesData['tmp_name']);

            if (!in_array($mimeType, getMIMETypes($allowedFileType))) {
                $errorMessageArr[] = 'Invalid File:' . $mimeType . '. Please upload ' . implode('/', $allowedFileType) . ' files only.';
            }
        }
    }

    return $errorMessageArr;
}

function generateDocName($temp_filename)
{

    return md5(substr(md5(microtime()), 1, 8)) . '_' . preg_replace('/[\W]/', '', pathinfo($temp_filename, PATHINFO_FILENAME)) . '.' . pathinfo($temp_filename, PATHINFO_EXTENSION);
}

function uploadValidatedFile($filesData, $uploadLocation, $temp_filename = '')
{

    if ($temp_filename == '') {
        $fileName = generateDocName($filesData['name']);
    } else {
        $fileName = generateDocName($temp_filename);
    }
    $targetPath = $uploadLocation . $fileName;

    if ($targetPath) {

        if (file_exists($uploadLocation)) { // check Directory exists
            move_uploaded_file($filesData['tmp_name'], $targetPath);
        } else {
            mkdir($uploadLocation, 0777, true);
            move_uploaded_file($filesData['tmp_name'], $targetPath);
        }
        return $fileName;
    }
    return false;
}

function getSessionUserId()
{
    return $_SESSION['auth_user']['user_id'];
}

function getTotalPrice($cart_id)
{
    $db = connect();
    $user_id = getSessionUserId();

    $cart_stmt = $db->select("SELECT (C.quantity * FO.mrp) as price FROM tbl_cart as C INNER JOIN tbl_food_order as FO ON FO.id = C.item_id WHERE C.user_id=? AND C.id=?", 'ii', $user_id, $cart_id);

    $item_res = $cart_stmt->fetch_assoc();
    $cart_stmt->close();
    return $item_res['price'];
}

function getCartTotalPriceForCheckout($extra_charges = [], $discounts = [])
{
    $db = connect();
    $user_id = getSessionUserId();

    // Add extra charges
    $extraCharges = 0;
    if (!empty($extra_charges)) {

        $extraCharges = array_sum($extra_charges);
    }

    // discount price
    $discountPrice = 0;
    if (!empty($discounts)) {

        $discountPrice = array_sum($discounts);
    }

    $cart_stmt = $db->select("SELECT SUM(C.quantity * FO.mrp) as price FROM tbl_cart as C INNER JOIN tbl_food_order as FO ON FO.id = C.item_id WHERE C.user_id=?", 'i', $user_id);

    $item_res = $cart_stmt->fetch_assoc();
    $cart_stmt->close();
    $price = $item_res['price'];

    $total_price = ($price + $extraCharges) - $discountPrice;

    return number_format($total_price, 2);
}

function getPreparedAddressById($id)
{
    $validationHelper = new validation();

    $db = connect();
    $user_stmt = $db->select("SELECT * FROM tbl_order_address WHERE id=?", 'i', $id);

    $add_res = $user_stmt->fetch_assoc();

    foreach ($add_res as $key => $value) {
        $$key = $validationHelper->filterText($value);
    }
    $user_stmt->close();
    $db->close();

    $address = $name . ', ' . $mobile . ', ' . $address . ', ' . $landmark . ', ' . $country . ', ' . $state . ', ' . $city . ', ' . $pincode;

    return $address;
}

function getGSTValueBygstType($gst)
{
    return (float) $gst / 2;
}

function dateInSQLFormat($date)
{
    return date('Y-m-d', strtotime($date));
}

function getPayModeByCode($code)
{
    if (empty($code)) {
        return '';
    }
    $db = connect();

    $stmt = $db->select("SELECT paymode_name FROM tbl_paymode_master WHERE paymode_code=?", 's', $code);

    if ($stmt) {
        $item_res = $stmt->fetch_assoc();
        $stmt->close();
        if ($item_res && isset($item_res['paymode_name'])) {
            return $item_res['paymode_name'];
        }
    }
    return $code;
}

function getAccountEmailBymobile($mobile)
{
    $db = connect();

    $stmt = $db->select("SELECT email_id_1 FROM tbl_account_master WHERE mobile_no_1=?", 's', $mobile);

    $item_res = $stmt->fetch_assoc();
    $stmt->close();
    return $item_res['email_id_1'];
}

function calculateTotalPrice($extra_charges = [], $discounts = [])
{
    $db = connect();

    // Add extra charges
    $extraCharges = 0;
    if (!empty($extra_charges)) {

        $extraCharges = array_sum($extra_charges);
    }

    // discount price
    $discountPrice = 0;
    if (!empty($discounts)) {

        $discountPrice = array_sum($discounts);
    }

    $total_price = $extraCharges - $discountPrice;

    return number_format($total_price, 2);
}

/*-====Function for Pagination =====-*/
function showPagingInfoTxt($pageno, $perpage, $totalrecords)
{

    if ($totalrecords == 0) {
        return "No records found";
    }

    if ($perpage > $totalrecords) {
        $perpage = $totalrecords;
    }

    $maxpageno = (int)ceil($totalrecords / $perpage);
    if ($pageno > $maxpageno || $pageno < 1) {
        $pageno = 1;
    }

    $offset = $perpage * ($pageno - 1);
    $limit = ($perpage * $pageno);
    if ($limit > $totalrecords) {
        $limit = $totalrecords;
    }

    return "Showing " . ($offset + 1) . " to  $limit of $totalrecords records";
}

function include_pagination_component($offset, $recordsPerPage, $totalRecords)
{
    $htmltext = '
    <div class="row pagination-wrapper-row">
    <div class="col-sm-6 col-md-5">
        <div class="select-pagination select-pagination-box">
            <select class="recordsPerPage form-control recordsPerPage-select">';
    $pagingRecords = _PAGEARRY_;
    foreach ($pagingRecords as $record) {
        $htmltext .= '<option value="' . $record . '"' . ($recordsPerPage == $record ? "Selected" : "") . '>' . $record . '</option>';
    }
    $htmltext .= '</select><span class="pagination-info-text">' . showPagingInfoTxt($offset, $recordsPerPage, $totalRecords) . '</span>
        </div>
    </div>';

    $URL = "{@PAGE}";
    $pager = new pager_v2($URL, $totalRecords, $recordsPerPage, $offset);

    $htmltext .= '<div class="col-sm-6 col-md-7 text-right pull-right">';
    if ($pager->totalpages > 1) {
        $htmltext .= $pager->outputlinks();
    }
    $htmltext .= '</div></div>';

    return $htmltext;
}

require_once(_BASEPATH . 'include/download_excel_report.php');
require_once(_BASEPATH . 'include/download_pdf_report.php');

function check_session_authentication(?mysqli $conn = null): void
{
    // Skip session check for CLI environments
    if (php_sapi_name() === 'cli') {
        return;
    }

    $scriptFilename = $_SERVER['SCRIPT_FILENAME'] ?? '';
    $currentScript  = strtolower(basename($scriptFilename ?: ($_SERVER['PHP_SELF'] ?? '')));

    // Skip public pages
    $publicPages = ['index.php', 'logout.php'];
    if (in_array($currentScript, $publicPages, true)) {
        return;
    }

    // Skip API endpoints
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    if (strpos($requestUri, '/api/') !== false) {
        return;
    }

    // Resolve login URL dynamically based on web root path
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']), '/') : '';
    $baseDir = rtrim(str_replace('\\', '/', _BASEPATH), '/');
    $webPath = !empty($docRoot) ? str_replace($docRoot, '', $baseDir) : '';
    $loginUrl = rtrim($webPath, '/') . '/index';
    if (empty($loginUrl) || $loginUrl[0] !== '/') {
        $loginUrl = '/' . ltrim($loginUrl, '/');
    }

    $isLoggedIn = !empty($_SESSION['login_user']) && !empty($_SESSION['IS_LOGIN']) && $_SESSION['IS_LOGIN'] === 'yes';

    // Verify user still exists and is active in database
    if ($isLoggedIn && $conn instanceof mysqli && @$conn->ping()) {
        $user_check = mysqli_real_escape_string($conn, $_SESSION['login_user']);
        $u_stmt = mysqli_query($conn, "SELECT id, status FROM tbl_user_master WHERE (user_name = '$user_check' OR user_code = '$user_check') AND status = 'true' LIMIT 1");
        if (!$u_stmt || mysqli_num_rows($u_stmt) === 0) {
            $isLoggedIn = false;
            $_SESSION = [];
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_destroy();
            }
        }
    }

    if (!$isLoggedIn) {
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false)
            || (strpos($requestUri, '/ajax/') !== false)
            || ($currentScript === 'get_ajaxdata.php');

        if ($isAjax) {
            header('HTTP/1.1 401 Unauthorized');
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status'          => false,
                'session_expired' => true,
                'redirect'        => $loginUrl,
                'message'         => 'Session expired. Please log in again.'
            ]);
            exit();
        }

        // Store requested URL to redirect back after login (only for GET requests)
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !empty($requestUri)) {
            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['redirect_after_login'] = $requestUri;
            }
        }

        if (!headers_sent()) {
            header("Location: " . $loginUrl);
        } else {
            echo '<script>window.location.replace(' . json_encode($loginUrl) . ');</script>';
        }
        exit();
    }
}

/**
 * Record an immutable stock movement or quantity audit entry in tbl_stock_ledger.
 */
function record_stock_ledger($conn, array $entry): bool
{
    if (!($conn instanceof mysqli)) {
        return false;
    }

    $purchaseId  = isset($entry['purchase_id']) && $entry['purchase_id'] !== null ? (int)$entry['purchase_id'] : null;
    $barcode     = (string)($entry['barcode_number'] ?? '');
    $itemName    = (string)($entry['item_name'] ?? '');
    $sCode       = (string)($entry['s_code'] ?? '');
    $storeName   = (string)($entry['store_name'] ?? '');
    $actionType  = (string)($entry['action_type'] ?? 'PURCHASE_EDIT');
    $refNo       = (string)($entry['reference_no'] ?? '');
    $oldQty      = (int)($entry['old_qty'] ?? 0);
    $changeQty   = (int)($entry['change_qty'] ?? 0);
    $newQty      = (int)($entry['new_qty'] ?? 0);
    $remarks     = (string)($entry['remarks'] ?? '');
    $createdBy   = (string)($entry['created_by'] ?? ($_SESSION['login_user'] ?? 'system'));

    $sql = "INSERT INTO tbl_stock_ledger
        (purchase_id, barcode_number, item_name, s_code, store_name, action_type, reference_no, old_qty, change_qty, new_qty, remarks, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param(
        $stmt,
        'issssssiiiss',
        $purchaseId,
        $barcode,
        $itemName,
        $sCode,
        $storeName,
        $actionType,
        $refNo,
        $oldQty,
        $changeQty,
        $newQty,
        $remarks,
        $createdBy
    );
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return (bool)$ok;
}

/**
 * Compute remaining available quantity for a single tbl_purchase row.
 */
function get_purchase_row_available_qty(array $row): int
{
    $qty         = (int)($row['qty'] ?? 0);
    $billed      = (int)($row['billed_qty'] ?? 0);
    $transferred = (int)($row['transferred_qty'] ?? 0);
    return max(0, $qty - $billed - $transferred);
}

/**
 * Sync tbl_purchase.billed_qty in FIFO/LIFO order when bills are created, edited, or deleted.
 */
function adjust_purchase_billed_qty($conn, string $barcode, int $delta, string $sCode = '', string $storeName = ''): void
{
    if (!($conn instanceof mysqli) || $barcode === '' || $delta === 0) {
        return;
    }

    $whereStore = '';
    $types = 's';
    $params = [$barcode];
    if ($sCode !== '' && $storeName !== '') {
        $whereStore = " AND (s_code = ? OR store_name = ?)";
        $types .= 'ss';
        $params[] = $sCode;
        $params[] = $storeName;
    } elseif ($sCode !== '') {
        $whereStore = " AND s_code = ?";
        $types .= 's';
        $params[] = $sCode;
    } elseif ($storeName !== '') {
        $whereStore = " AND store_name = ?";
        $types .= 's';
        $params[] = $storeName;
    }

    if ($delta > 0) {
        // Allocate billed quantity FIFO across purchase rows with available stock
        $sql = "SELECT id, CAST(qty AS SIGNED) AS qty, billed_qty, transferred_qty
                FROM tbl_purchase
                WHERE barcode_number = ? AND status = 'success' $whereStore
                ORDER BY id ASC";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            return;
        }
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $remaining = $delta;
        while ($res && $remaining > 0 && ($row = mysqli_fetch_assoc($res))) {
            $avail = max(0, (int)$row['qty'] - (int)$row['billed_qty'] - (int)$row['transferred_qty']);
            if ($avail <= 0) {
                continue;
            }
            $take = min($remaining, $avail);
            $pid = (int)$row['id'];
            mysqli_query($conn, "UPDATE tbl_purchase SET billed_qty = billed_qty + $take WHERE id = $pid");
            $remaining -= $take;
        }
        mysqli_stmt_close($stmt);
    } else {
        // Release billed quantity LIFO when a bill is reduced or deleted
        $sql = "SELECT id, billed_qty
                FROM tbl_purchase
                WHERE barcode_number = ? AND status = 'success' AND billed_qty > 0 $whereStore
                ORDER BY id DESC";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            return;
        }
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $remaining = abs($delta);
        while ($res && $remaining > 0 && ($row = mysqli_fetch_assoc($res))) {
            $billed = (int)$row['billed_qty'];
            $giveBack = min($remaining, $billed);
            $pid = (int)$row['id'];
            mysqli_query($conn, "UPDATE tbl_purchase SET billed_qty = GREATEST(0, billed_qty - $giveBack) WHERE id = $pid");
            $remaining -= $giveBack;
        }
        mysqli_stmt_close($stmt);
    }
}


