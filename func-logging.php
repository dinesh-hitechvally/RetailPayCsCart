<?php
/**
 * RetailPay Logging Helper Functions
 */

if (!defined('BOOTSTRAP')) {
    die('Access denied');
}

/**
 * Get CyberSource authorization logs
 *
 * @param int $limit
 * @param int $offset
 * @param array $filters
 * @return array
 */
function fn_retailpay_get_auth_logs($limit = 50, $offset = 0, $filters = [])
{
    /** @var \Tygh\Database\Connection $db */
    $db = Tygh::$app['db'];
    
    $where = '';
    $params = [];
    
    if (!empty($filters['order_id'])) {
        $where .= " AND order_id = ?i";
        $params[] = $filters['order_id'];
    }
    
    if (!empty($filters['storefront_id'])) {
        $where .= " AND storefront_id = ?i";
        $params[] = $filters['storefront_id'];
    }
    
    if (!empty($filters['company_id'])) {
        $where .= " AND company_id = ?i";
        $params[] = $filters['company_id'];
    }

    if (!empty($filters['customer_id'])) {
        $where .= " AND customer_id = ?i";
        $params[] = $filters['customer_id'];
    }
    
    if (!empty($filters['status'])) {
        $where .= " AND status = ?i";
        $params[] = $filters['status'];
    }
    
    $sql = "SELECT * FROM ?:cybersource_authorize_details WHERE 1=1 {$where} ORDER BY created_at DESC LIMIT ?i OFFSET ?i";
    
    $query_params = array_merge($params, [$limit, $offset]);
    $result = $db->query($sql, ...$query_params);
    
    $logs = [];
    while ($row = $db->fetchArray($result)) {
        $logs[] = $row;
    }
    
    return $logs;
}

/**
 * Get CyberSource capture logs
 *
 * @param int $limit
 * @param int $offset
 * @param array $filters
 * @return array
 */
function fn_retailpay_get_capture_logs($limit = 50, $offset = 0, $filters = [])
{
    /** @var \Tygh\Database\Connection $db */
    $db = Tygh::$app['db'];
    
    $where = '';
    $params = [];
    
    if (!empty($filters['order_id'])) {
        $where .= " AND order_id = ?i";
        $params[] = $filters['order_id'];
    }
    
    if (!empty($filters['storefront_id'])) {
        $where .= " AND storefront_id = ?i";
        $params[] = $filters['storefront_id'];
    }
    
    if (!empty($filters['company_id'])) {
        $where .= " AND company_id = ?i";
        $params[] = $filters['company_id'];
    }

    if (!empty($filters['customer_id'])) {
        $where .= " AND customer_id = ?i";
        $params[] = $filters['customer_id'];
    }
    
    if (!empty($filters['status'])) {
        $where .= " AND status = ?i";
        $params[] = $filters['status'];
    }
    
    $sql = "SELECT * FROM ?:cybersource_capture_details WHERE 1=1 {$where} ORDER BY created_at DESC LIMIT ?i OFFSET ?i";
    
    $query_params = array_merge($params, [$limit, $offset]);
    $result = $db->query($sql, ...$query_params);
    
    $logs = [];
    while ($row = $db->fetchArray($result)) {
        $logs[] = $row;
    }
    
    return $logs;
}

/**
 * Get CyberSource error logs
 *
 * @param int $limit
 * @param int $offset
 * @param array $filters
 * @return array
 */
function fn_retailpay_get_error_logs($limit = 50, $offset = 0, $filters = [])
{
    /** @var \Tygh\Database\Connection $db */
    $db = Tygh::$app['db'];
    
    $where = '';
    $params = [];
    
    if (!empty($filters['order_id'])) {
        $where .= " AND order_id = ?i";
        $params[] = $filters['order_id'];
    }
    
    if (!empty($filters['storefront_id'])) {
        $where .= " AND storefront_id = ?i";
        $params[] = $filters['storefront_id'];
    }
    
    if (!empty($filters['company_id'])) {
        $where .= " AND company_id = ?i";
        $params[] = $filters['company_id'];
    }

    if (!empty($filters['customer_id'])) {
        $where .= " AND customer_id = ?i";
        $params[] = $filters['customer_id'];
    }
    
    if (!empty($filters['error_code'])) {
        $where .= " AND error_code = ?i";
        $params[] = $filters['error_code'];
    }
    
    $sql = "SELECT * FROM ?:cybersource_error_logs WHERE 1=1 {$where} ORDER BY created_at DESC LIMIT ?i OFFSET ?i";
    
    $query_params = array_merge($params, [$limit, $offset]);
    $result = $db->query($sql, ...$query_params);
    
    $logs = [];
    while ($row = $db->fetchArray($result)) {
        $logs[] = $row;
    }
    
    return $logs;
}

/**
 * Get CyberSource refund logs
 *
 * @param int $limit
 * @param int $offset
 * @param array $filters
 * @return array
 */
function fn_retailpay_get_refund_logs($limit = 50, $offset = 0, $filters = [])
{
    /** @var \Tygh\Database\Connection $db */
    $db = Tygh::$app['db'];
    
    $where = '';
    $params = [];
    
    if (!empty($filters['order_id'])) {
        $where .= " AND order_id = ?i";
        $params[] = $filters['order_id'];
    }
    
    if (!empty($filters['storefront_id'])) {
        $where .= " AND storefront_id = ?i";
        $params[] = $filters['storefront_id'];
    }
    
    if (!empty($filters['company_id'])) {
        $where .= " AND company_id = ?i";
        $params[] = $filters['company_id'];
    }

    if (!empty($filters['customer_id'])) {
        $where .= " AND customer_id = ?i";
        $params[] = $filters['customer_id'];
    }
    
    if (!empty($filters['status'])) {
        $where .= " AND status = ?i";
        $params[] = $filters['status'];
    }
    
    $sql = "SELECT * FROM ?:cybersource_refund_payments WHERE 1=1 {$where} ORDER BY created_at DESC LIMIT ?i OFFSET ?i";
    
    $query_params = array_merge($params, [$limit, $offset]);
    $result = $db->query($sql, ...$query_params);
    
    $logs = [];
    while ($row = $db->fetchArray($result)) {
        $logs[] = $row;
    }
    
    return $logs;
}

/**
 * Get total count of authorization logs
 *
 * @param array $filters
 * @return int
 */
function fn_retailpay_get_auth_logs_count($filters = [])
{
    /** @var \Tygh\Database\Connection $db */
    $db = Tygh::$app['db'];
    
    $where = '';
    $params = [];
    
    if (!empty($filters['order_id'])) {
        $where .= " AND order_id = ?i";
        $params[] = $filters['order_id'];
    }
    
    if (!empty($filters['storefront_id'])) {
        $where .= " AND storefront_id = ?i";
        $params[] = $filters['storefront_id'];
    }
    
    if (!empty($filters['company_id'])) {
        $where .= " AND company_id = ?i";
        $params[] = $filters['company_id'];
    }

    if (!empty($filters['customer_id'])) {
        $where .= " AND customer_id = ?i";
        $params[] = $filters['customer_id'];
    }
    
    if (!empty($filters['status'])) {
        $where .= " AND status = ?i";
        $params[] = $filters['status'];
    }
    
    return $db->getField("SELECT COUNT(*) FROM ?:cybersource_authorize_details WHERE 1=1 {$where}", ...$params);
}

/**
 * Get total count of error logs
 *
 * @param array $filters
 * @return int
 */
function fn_retailpay_get_error_logs_count($filters = [])
{
    /** @var \Tygh\Database\Connection $db */
    $db = Tygh::$app['db'];
    
    $where = '';
    $params = [];
    
    if (!empty($filters['order_id'])) {
        $where .= " AND order_id = ?i";
        $params[] = $filters['order_id'];
    }
    
    if (!empty($filters['storefront_id'])) {
        $where .= " AND storefront_id = ?i";
        $params[] = $filters['storefront_id'];
    }
    
    if (!empty($filters['company_id'])) {
        $where .= " AND company_id = ?i";
        $params[] = $filters['company_id'];
    }

    if (!empty($filters['customer_id'])) {
        $where .= " AND customer_id = ?i";
        $params[] = $filters['customer_id'];
    }
    
    if (!empty($filters['error_code'])) {
        $where .= " AND error_code = ?i";
        $params[] = $filters['error_code'];
    }
    
    return $db->getField("SELECT COUNT(*) FROM ?:cybersource_error_logs WHERE 1=1 {$where}", ...$params);
}

/**
 * Clear old logs (older than specified days)
 *
 * @param int $days Number of days to keep
 * @return void
 */
function fn_retailpay_cleanup_old_logs($days = 90)
{
    /** @var \Tygh\Database\Connection $db */
    $db = Tygh::$app['db'];
    
    $cutoff_date = date('Y-m-d H:i:s', strtotime("-{$days} days"));
    
    // Delete old logs from all tables
    $db->query("DELETE FROM ?:cybersource_authorize_details WHERE created_at < ?s", $cutoff_date);
    $db->query("DELETE FROM ?:cybersource_capture_details WHERE created_at < ?s", $cutoff_date);
    $db->query("DELETE FROM ?:cybersource_refund_payments WHERE created_at < ?s", $cutoff_date);
    $db->query("DELETE FROM ?:cybersource_error_logs WHERE created_at < ?s", $cutoff_date);
}
