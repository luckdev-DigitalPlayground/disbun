<?php
/**
 * Database Class untuk JSON-based storage
 * File: includes/database.php
 */

class Database {
    private static $dataFile = __DIR__ . '/../data/berita.json';
    
    /**
     * Ambil semua berita
     */
    public static function getAllNews() {
        if (!file_exists(self::$dataFile)) {
            return [];
        }
        
        $json = file_get_contents(self::$dataFile);
        $data = json_decode($json, true);
        
        return is_array($data) ? $data : [];
    }
    
    /**
     * Ambil berita berdasarkan ID
     */
    public static function getNewsById($id) {
        $allNews = self::getAllNews();
        
        foreach ($allNews as $news) {
            if (isset($news['id']) && $news['id'] == $id) {
                return $news;
            }
        }
        
        return null;
    }
    
    /**
     * Ambil berita berdasarkan kategori
     */
    public static function getNewsByCategory($category) {
        $allNews = self::getAllNews();
        $result = [];
        
        foreach ($allNews as $news) {
            if (isset($news['category']) && $news['category'] === $category) {
                $result[] = $news;
            }
        }
        
        return $result;
    }
    
    /**
     * Ambil berita terbaru
     */
    public static function getLatestNews($limit = 5) {
        $allNews = self::getAllNews();
        
        usort($allNews, function($a, $b) {
            $dateA = strtotime($a['date'] ?? '');
            $dateB = strtotime($b['date'] ?? '');
            return $dateB - $dateA;
        });
        
        return array_slice($allNews, 0, $limit);
    }
    
    /**
     * Cari berita berdasarkan keyword
     */
    public static function searchNews($keyword) {
        $allNews = self::getAllNews();
        $keyword = strtolower($keyword);
        $result = [];
        
        foreach ($allNews as $news) {
            $title = strtolower($news['title'] ?? '');
            $content = strtolower($news['content'] ?? '');
            
            if (strpos($title, $keyword) !== false || strpos($content, $keyword) !== false) {
                $result[] = $news;
            }
        }
        
        return $result;
    }
    
    /**
     * Tambah berita baru
     */
    public static function addNews($title, $category, $date, $content, $image = null, $images = null) {
        $allNews = self::getAllNews();
        
        // Generate ID
        $newId = 1;
        foreach ($allNews as $news) {
            if (isset($news['id']) && $news['id'] >= $newId) {
                $newId = $news['id'] + 1;
            }
        }
        
        // Buat object berita baru
        $newNews = [
            'id' => $newId,
            'title' => $title,
            'category' => $category,
            'date' => $date,
            'content' => $content,
            'image' => $image,
            'images' => $images ? (array)$images : []
        ];
        
        $allNews[] = $newNews;
        
        return self::saveNews($allNews);
    }
    
    /**
     * Update berita
     */
    public static function updateNews($id, $title, $category, $date, $content, $image = null, $images = null) {
        $allNews = self::getAllNews();
        
        foreach ($allNews as $key => $news) {
            if (isset($news['id']) && $news['id'] == $id) {
                $allNews[$key]['title'] = $title;
                $allNews[$key]['category'] = $category;
                $allNews[$key]['date'] = $date;
                $allNews[$key]['content'] = $content;
                
                if ($image !== null) {
                    $allNews[$key]['image'] = $image;
                }
                
                if ($images !== null) {
                    $allNews[$key]['images'] = (array)$images;
                } elseif (!isset($allNews[$key]['images'])) {
                    $allNews[$key]['images'] = [];
                }
                
                return self::saveNews($allNews);
            }
        }
        
        return false;
    }
    
    /**
     * Hapus berita
     */
    public static function deleteNews($id) {
        $allNews = self::getAllNews();
        
        foreach ($allNews as $key => $news) {
            if (isset($news['id']) && $news['id'] == $id) {
                unset($allNews[$key]);
                return self::saveNews(array_values($allNews));
            }
        }
        
        return false;
    }
    
    /**
     * Simpan data ke JSON file
     */
    private static function saveNews($data) {
        $jsonData = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
        if ($jsonData === false) {
            return false;
        }
        
        return file_put_contents(self::$dataFile, $jsonData) !== false;
    }
}

/**
 * Upload gambar berita (single)
 */
function uploadNewsImage() {
    if (!isset($_FILES['image'])) {
        return null;
    }
    
    $file = $_FILES['image'];
    $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    
    // Cek ukuran file
    if ($file['size'] > $maxSize) {
        $_SESSION['error'] = 'File terlalu besar! Max 5MB.';
        return null;
    }
    
    // Cek tipe file
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime, $allowedMimes)) {
        $_SESSION['error'] = 'Tipe file tidak didukung!';
        return null;
    }
    
    // Buat folder jika belum ada
    $uploadDir = __DIR__ . '/../assets/berita';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Generate nama file unik
    $filename = 'berita_' . time() . '_' . bin2hex(random_bytes(5)) . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
    $filepath = $uploadDir . '/' . $filename;
    
    // Upload file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        $_SESSION['success'] = 'Gambar berhasil diupload!';
        return $filename;
    } else {
        $_SESSION['error'] = 'Gagal upload gambar!';
        return null;
    }
}

/**
 * Upload multiple gambar berita
 */
function uploadNewsImages() {
    if (!isset($_FILES['images'])) {
        return [];
    }
    
    $files = $_FILES['images'];
    $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    $uploadedFiles = [];
    
    // Buat folder jika belum ada
    $uploadDir = __DIR__ . '/../assets/berita';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $fileCount = count($files['name']);
    for ($i = 0; $i < $fileCount; $i++) {
        $file = [
            'name' => $files['name'][$i],
            'type' => $files['type'][$i],
            'tmp_name' => $files['tmp_name'][$i],
            'error' => $files['error'][$i],
            'size' => $files['size'][$i]
        ];
        
        // Skip jika ada error
        if ($file['error'] !== UPLOAD_ERR_OK) {
            continue;
        }
        
        // Cek ukuran file
        if ($file['size'] > $maxSize) {
            continue;
        }
        
        // Cek tipe file
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mime, $allowedMimes)) {
            continue;
        }
        
        // Generate nama file unik
        $filename = 'berita_' . time() . '_' . $i . '_' . bin2hex(random_bytes(5)) . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
        $filepath = $uploadDir . '/' . $filename;
        
        // Upload file
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            $uploadedFiles[] = $filename;
        }
    }
    
    return $uploadedFiles;
}

?>
