<?php
// Database and application configuration
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'ecommerce_template');
define('DB_USER', 'ishak');
define('DB_PASS', 'isaacan@11');

define('BASE_URL', 'http://localhost/ecmmerce_procject');
define('UPLOAD_DIR', __DIR__ . '/../uploads/products/');
define('UPLOAD_URL', BASE_URL . '/uploads/products/');

define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024); // 2MB

define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);
define('ALLOWED_IMAGE_EXTENSIONS', ['jpg', 'jpeg', 'png', 'webp']);
