<?php
header('Content-Type: application/json');

// Test if connect.php can be included
ob_start();
$error_msg = '';

try {
    include 'connect.php';
    echo json_encode(['success' => true, 'message' => 'connect.php included successfully', 'connection' => is_object($conn) ? 'mysqli object' : gettype($conn)]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Exception: ' . $e->getMessage()]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Throwable: ' . $e->getMessage()]);
}

if (ob_get_level()) {
    $output = ob_get_clean();
    if (!empty($output) && $output !== json_encode(['success' => true])) {
        file_put_contents(__DIR__ . '/test_check.log', "Unexpected output: " . $output . "\n", FILE_APPEND);
    }
    echo $output;
}
?>
