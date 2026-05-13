<?php
/**
 * RetailPay Addon - Database Installation Script
 * Creates required tables for CyberSource payment logging
 */

if (!defined('BOOTSTRAP')) {
    die('Access denied');
}

// Create cybersource_authorize_details table
$db->query("CREATE TABLE IF NOT EXISTS ?:cybersource_authorize_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    storefront_id INT UNSIGNED,
    company_id INT UNSIGNED,
    customer_id INT UNSIGNED,
    order_id INT UNSIGNED NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    paymentID VARCHAR(255) UNIQUE,
    status INT(3),
    body LONGTEXT,
    header LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_order_id (order_id),
    INDEX idx_storefront_id (storefront_id),
    INDEX idx_company_id (company_id),
    INDEX idx_customer_id (customer_id),
    INDEX idx_paymentID (paymentID),
    INDEX idx_created_at (created_at)
)");

// Create cybersource_capture_details table
$db->query("CREATE TABLE IF NOT EXISTS ?:cybersource_capture_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    storefront_id INT UNSIGNED,
    company_id INT UNSIGNED,
    customer_id INT UNSIGNED,
    order_id INT UNSIGNED NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    captureID VARCHAR(255) UNIQUE,
    paymentID VARCHAR(255),
    status INT(3),
    body LONGTEXT,
    header LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_order_id (order_id),
    INDEX idx_storefront_id (storefront_id),
    INDEX idx_company_id (company_id),
    INDEX idx_customer_id (customer_id),
    INDEX idx_captureID (captureID),
    INDEX idx_paymentID (paymentID),
    INDEX idx_created_at (created_at)
)");

// Create cybersource_refund_payments table
$db->query("CREATE TABLE IF NOT EXISTS ?:cybersource_refund_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    storefront_id INT UNSIGNED,
    company_id INT UNSIGNED,
    customer_id INT UNSIGNED,
    order_id INT UNSIGNED NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    paymentID VARCHAR(255),
    refundID VARCHAR(255) UNIQUE,
    status INT(3),
    reason TEXT,
    body LONGTEXT,
    header LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_order_id (order_id),
    INDEX idx_storefront_id (storefront_id),
    INDEX idx_company_id (company_id),
    INDEX idx_customer_id (customer_id),
    INDEX idx_refundID (refundID),
    INDEX idx_paymentID (paymentID),
    INDEX idx_created_at (created_at)
)");

// Create cybersource_error_logs table for general error tracking
$db->query("CREATE TABLE IF NOT EXISTS ?:cybersource_error_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    storefront_id INT UNSIGNED,
    company_id INT UNSIGNED,
    customer_id INT UNSIGNED,
    order_id INT UNSIGNED,
    error_code INT(3),
    error_message TEXT NOT NULL,
    exception_message LONGTEXT,
    stack_trace LONGTEXT,
    request_data LONGTEXT,
    response_data LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_order_id (order_id),
    INDEX idx_storefront_id (storefront_id),
    INDEX idx_company_id (company_id),
    INDEX idx_customer_id (customer_id),
    INDEX idx_error_code (error_code),
    INDEX idx_created_at (created_at)
)");
