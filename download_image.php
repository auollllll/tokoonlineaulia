<?php
require_once 'koneksi.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

// Get image filename
if (!isset($_GET['file'])) {
    header('HTTP/1.0 404 Not Found');
    exit();
}

 $filename = $_GET['file'];
 $filepath = 'uploads/products/' . $filename;

// Check if file exists
if (!file_exists($filepath)) {
    header('HTTP/1.0 404 Not Found');
    exit();
}

// Get file extension
 $file_ext = pathinfo($filepath, PATHINFO_EXTENSION);

// Set appropriate content type
switch ($file_ext) {
    case 'jpg':
    case 'jpeg':
        $content_type = 'image/jpeg';
        break;
    case 'png':
        $content_type = 'image/png';
        break;
    default:
        header('HTTP/1.0 403 Forbidden');
        exit();
}

// Set headers
header('Content-Type: ' . $content_type);
header('Content-Length: ' . filesize($filepath));
header('Cache-Control: public, max-age=86400'); // Cache for 1 day

// Output file
readfile($filepath);
exit();
?>