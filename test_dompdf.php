<?php
// Test Dompdf installation
echo "<h2>Dompdf Test</h2>";

$dompdf_autoload = __DIR__ . '/vendor/dompdf/vendor/autoload.php';
echo "Looking for: " . $dompdf_autoload . "<br>";
echo "Exists: " . (file_exists($dompdf_autoload) ? "YES" : "NO") . "<br>";

if (file_exists($dompdf_autoload)) {
    try {
        require_once $dompdf_autoload;
        echo "Autoloader loaded successfully<br>";
        
        // Check if class exists
        if (class_exists('\Dompdf\Dompdf')) {
            echo "Dompdf class found!<br>";
            
            $dompdf = new \Dompdf\Dompdf();
            echo "Dompdf instantiated successfully!<br>";
            
            // Try simple HTML
            $html = "<html><body><h1>Test Invoice</h1><p>This is a test PDF</p></body></html>";
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            
            echo "PDF rendered successfully!<br>";
            
            $output = $dompdf->output();
            echo "PDF output size: " . strlen($output) . " bytes<br>";
            
            // Try to save
            $test_file = __DIR__ . '/test_invoice.pdf';
            file_put_contents($test_file, $output);
            echo "Test PDF saved to: " . $test_file . "<br>";
            echo "<strong>SUCCESS! Dompdf is working correctly</strong>";
        } else {
            echo "ERROR: Dompdf class not found!<br>";
            echo "Available classes:<br>";
            echo "<pre>" . print_r(get_declared_classes(), true) . "</pre>";
        }
    } catch (Exception $e) {
        echo "ERROR: " . $e->getMessage() . "<br>";
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
    }
} else {
    echo "ERROR: Autoloader file not found!<br>";
    echo "Files in vendor/dompdf:<br>";
    $files = scandir(__DIR__ . '/vendor/dompdf');
    echo "<pre>" . print_r($files, true) . "</pre>";
}
?>
