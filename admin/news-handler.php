<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';

/**
 * Helper functions untuk manajemen berita
 * Menggunakan fungsi uploadNewsImage() dari database.php
 */

/**
 * Tambah berita baru dengan upload gambar
 */
function addNews($title, $category, $date, $content) {
    $image = null;
    $images = [];
    
    // Upload single gambar (untuk backward compatibility)
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $image = uploadNewsImage();
        if ($image !== null) {
            $images[] = $image;
        }
    }
    
    // Upload multiple gambar
    if (isset($_FILES['images'])) {
        $uploadedImages = uploadNewsImages();
        $images = array_merge($images, $uploadedImages);
    }
    
    $db = USE_MYSQL ? 'DatabaseMySQL' : 'Database';
    return $db::addNews($title, $category, $date, $content, $image, $images);
}

/**
 * Update berita dengan gambar
 */
function updateNews($id, $title, $category, $date, $content) {
    $image = null;
    $images = [];
    
    // Upload single gambar (untuk backward compatibility)
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $image = uploadNewsImage();
        if ($image !== null) {
            $images[] = $image;
        }
    }
    
    // Upload multiple gambar
    if (isset($_FILES['images'])) {
        $uploadedImages = uploadNewsImages();
        $images = array_merge($images, $uploadedImages);
    }
    
    $db = USE_MYSQL ? 'DatabaseMySQL' : 'Database';
    
    // Jika ada gambar baru, update dengan gambar baru
    if (!empty($images)) {
        return $db::updateNews($id, $title, $category, $date, $content, $image, $images);
    } else {
        // Jika tidak ada gambar baru, update tanpa gambar
        return $db::updateNews($id, $title, $category, $date, $content);
    }
}

function deleteNews($id) {
    $db = USE_MYSQL ? 'DatabaseMySQL' : 'Database';
    return $db::deleteNews($id);
}

function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function desanitize($input) {
    return htmlspecialchars_decode($input, ENT_QUOTES);
}
?>

