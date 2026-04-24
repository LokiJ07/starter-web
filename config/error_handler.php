<?php
// config/error_handler.php
// Error reporting settings for development
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Create logs directory if it doesn't exist
$logDir = __DIR__ . '/../logs';
if (!file_exists($logDir)) {
    mkdir($logDir, 0755, true);
}

// Custom error handler
function customErrorHandler($errno, $errstr, $errfile, $errline) {
    $logMessage = date('Y-m-d H:i:s') . " - Error: [$errno] $errstr in $errfile on line $errline\n";
    error_log($logMessage, 3, __DIR__ . '/../logs/error.log');
    
    // Don't display errors in production
    if (ini_get('display_errors')) {
        echo "<div style='color: red;'>Error: $errstr</div>";
    }
    return true;
}

// Custom exception handler
function customExceptionHandler($exception) {
    $logMessage = date('Y-m-d H:i:s') . " - Exception: " . $exception->getMessage() . 
                  " in " . $exception->getFile() . " on line " . $exception->getLine() . "\n";
    error_log($logMessage, 3, __DIR__ . '/../logs/error.log');
    
    if (ini_get('display_errors')) {
        echo "<div style='color: red;'>Exception: " . $exception->getMessage() . "</div>";
    }
}

set_error_handler("customErrorHandler");
set_exception_handler("customExceptionHandler");
?>