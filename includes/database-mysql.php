<?php
require_once __DIR__ . '/db-config.php';

if (!class_exists('DatabaseMySQL')) {
class DatabaseMySQL {
    private static $mysqli;
    
    public static function init() {
        global $mysqli;
        self::$mysqli = $mysqli;
    }
    
    // NEWS FUNCTIONS
    public static function getAllNews() {
        global $mysqli;
        
        $query = "SELECT * FROM berita ORDER BY date DESC";
        $result = $mysqli->query($query);
        
        if (!$result) {
            return [];
        }
        
        $news = [];
        while ($row = $result->fetch_assoc()) {
            $news[] = $row;
        }
        
        return $news;
    }
    
    public static function getNewsById($id) {
        global $mysqli;
        
        $id = intval($id);
        $query = "SELECT * FROM berita WHERE id = $id LIMIT 1";
        $result = $mysqli->query($query);
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        return null;
    }
    
    public static function getNewsByCategory($category) {
        global $mysqli;
        
        $category = $mysqli->real_escape_string($category);
        $query = "SELECT * FROM berita WHERE category = '$category' ORDER BY date DESC";
        $result = $mysqli->query($query);
        
        $news = [];
        while ($row = $result->fetch_assoc()) {
            $news[] = $row;
        }
        
        return $news;
    }
    
    public static function getLatestNews($limit = 6) {
        global $mysqli;
        
        $limit = intval($limit);
        $query = "SELECT * FROM berita ORDER BY date DESC LIMIT $limit";
        $result = $mysqli->query($query);
        
        $news = [];
        while ($row = $result->fetch_assoc()) {
            $news[] = $row;
        }
        
        return $news;
    }

    // User functions (for authentication)
    public static function getUserByUsername($username) {
        global $mysqli;

        $username = trim($username);

        // Legacy admin fallback using config constants
        if (defined('ADMIN_USER') && $username === ADMIN_USER) {
            return [
                'id' => 1,
                'username' => ADMIN_USER,
                'password' => ADMIN_PASS,
                'role' => defined('ROLE_SUPER_ADMIN') ? ROLE_SUPER_ADMIN : 'super_admin',
                'nama_lengkap' => 'Administrator',
                'email' => null,
                'daerah' => null
            ];
        }

        // Jika tabel users tidak ada, kembalikan null
        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'users'");
            if (!$check || $check->num_rows === 0) {
                return null;
            }

            $stmt = $mysqli->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
            if (!$stmt) {
                return null;
            }

            $stmt->bind_param('s', $username);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res && $res->num_rows > 0) {
                return $res->fetch_assoc();
            }
        } catch (Exception $e) {
            return null;
        }

        return null;
    }

    public static function getUserById($id) {
        global $mysqli;

        $id = intval($id);

        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'users'");
            if (!$check || $check->num_rows === 0) {
                return null;
            }

            $stmt = $mysqli->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
            if (!$stmt) {
                return null;
            }

            $stmt->bind_param('i', $id);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res && $res->num_rows > 0) {
                return $res->fetch_assoc();
            }
        } catch (Exception $e) {
            return null;
        }

        return null;
    }

    // Get all users
    public static function getAllUsers() {
        global $mysqli;

        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'users'");
            if (!$check || $check->num_rows === 0) {
                return [];
            }

            $result = $mysqli->query("SELECT id, username, nama_lengkap, email, no_hp, role, daerah, is_active, created_at FROM users ORDER BY created_at DESC");
            $users = [];
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $users[] = $row;
                }
            }

            return $users;
        } catch (Exception $e) {
            return [];
        }
    }

    // Create a new user
    public static function createUser($username, $password, $email, $nama_lengkap, $role = 'admin_daerah', $daerah = null, $no_hp = null) {
        global $mysqli;

        $username = trim($username);
        $email = trim($email);
        $nama_lengkap = trim($nama_lengkap);
        $role = trim($role);
        $daerah = $daerah !== null ? trim($daerah) : null;
        $no_hp = $no_hp !== null ? trim($no_hp) : null;

        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'users'");
            if (!$check || $check->num_rows === 0) {
                return false;
            }

            // check username exists
            $stmt = $mysqli->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
            if (!$stmt) return false;
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res && $res->num_rows > 0) {
                return false;
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $mysqli->prepare("INSERT INTO users (username, password, nama_lengkap, email, no_hp, role, daerah, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())");
            if (!$stmt) return false;
            $stmt->bind_param('sssssss', $username, $hash, $nama_lengkap, $email, $no_hp, $role, $daerah);
            return $stmt->execute();
        } catch (Exception $e) {
            return false;
        }
    }

    public static function deactivateUser($user_id) {
        global $mysqli;

        $user_id = intval($user_id);
        if ($user_id <= 0) return false;

        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'users'");
            if (!$check || $check->num_rows === 0) {
                return false;
            }

            $stmt = $mysqli->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
            if (!$stmt) return false;
            $stmt->bind_param('i', $user_id);
            return $stmt->execute();
        } catch (Exception $e) {
            return false;
        }
    }

    public static function activateUser($user_id) {
        global $mysqli;
        $user_id = intval($user_id);
        if ($user_id <= 0) return false;
        try {
            $stmt = $mysqli->prepare("UPDATE users SET is_active = 1 WHERE id = ?");
            if (!$stmt) return false;
            $stmt->bind_param('i', $user_id);
            return $stmt->execute();
        } catch (Exception $e) {
            return false;
        }
    }

    public static function deleteUser($user_id) {
        global $mysqli;
        $user_id = intval($user_id);
        if ($user_id <= 0) return false;
        try {
            $stmt = $mysqli->prepare("DELETE FROM users WHERE id = ?");
            if (!$stmt) return false;
            $stmt->bind_param('i', $user_id);
            return $stmt->execute();
        } catch (Exception $e) {
            return false;
        }
    }

    public static function updateUser($user_id, $nama_lengkap, $email, $role, $daerah = null, $no_hp = null) {
        global $mysqli;
        $user_id = intval($user_id);
        $nama_lengkap = trim($nama_lengkap);
        $email = trim($email);
        $role = trim($role);
        $daerah = ($daerah !== null && trim($daerah) !== '') ? trim($daerah) : null;
        $no_hp = ($no_hp !== null && trim($no_hp) !== '') ? trim($no_hp) : null;
        if ($user_id <= 0 || empty($nama_lengkap) || empty($email) || empty($role)) return false;
        try {
            $stmt = $mysqli->prepare("UPDATE users SET nama_lengkap = ?, email = ?, no_hp = ?, role = ?, daerah = ? WHERE id = ?");
            if (!$stmt) return false;
            $stmt->bind_param('sssssi', $nama_lengkap, $email, $no_hp, $role, $daerah, $user_id);
            return $stmt->execute();
        } catch (Exception $e) {
            return false;
        }
    }

    public static function resetUserPassword($user_id, $new_password) {
        global $mysqli;
        $user_id = intval($user_id);
        $new_password = trim($new_password);
        if ($user_id <= 0 || empty($new_password)) return false;
        try {
            $hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $mysqli->prepare("UPDATE users SET password = ? WHERE id = ?");
            if (!$stmt) return false;
            $stmt->bind_param('si', $hash, $user_id);
            return $stmt->execute();
        } catch (Exception $e) {
            return false;
        }
    }
    
    public static function searchNews($keyword) {
        global $mysqli;
        
        $keyword = '%' . $mysqli->real_escape_string($keyword) . '%';
        $query = "SELECT * FROM berita 
                  WHERE title LIKE '$keyword' OR content LIKE '$keyword' 
                  ORDER BY date DESC";
        $result = $mysqli->query($query);
        
        $news = [];
        while ($row = $result->fetch_assoc()) {
            $news[] = $row;
        }
        
        return $news;
    }
    
    public static function addNews($title, $category, $date, $content, $image = null) {
        global $mysqli;
        
        $title = $mysqli->real_escape_string($title);
        $category = $mysqli->real_escape_string($category);
        $date = $mysqli->real_escape_string($date);
        $content = $mysqli->real_escape_string($content);
        $image = $image ? $mysqli->real_escape_string($image) : null;
        
        $imageSQL = $image ? "'$image'" : "NULL";
        
        $query = "INSERT INTO berita (title, category, date, content, image) 
                  VALUES ('$title', '$category', '$date', '$content', $imageSQL)";
        
        if ($mysqli->query($query)) {
            return [
                'id' => $mysqli->insert_id,
                'title' => $title,
                'category' => $category,
                'date' => $date,
                'content' => $content,
                'image' => $image
            ];
        }
        
        return null;
    }
    
    public static function updateNews($id, $title, $category, $date, $content, $image = null) {
        global $mysqli;
        
        $id = intval($id);
        $title = $mysqli->real_escape_string($title);
        $category = $mysqli->real_escape_string($category);
        $date = $mysqli->real_escape_string($date);
        $content = $mysqli->real_escape_string($content);
        
        $imageSQL = "";
        if ($image) {
            $image = $mysqli->real_escape_string($image);
            $imageSQL = ", image = '$image'";
        }
        
        $query = "UPDATE berita SET title = '$title', category = '$category', 
                  date = '$date', content = '$content' $imageSQL 
                  WHERE id = $id";
        
        return $mysqli->query($query);
    }
    
    public static function deleteNews($id) {
        global $mysqli;
        
        $id = intval($id);
        
        // Ambil data berita untuk hapus gambar
        $news = self::getNewsById($id);
        if ($news && !empty($news['image'])) {
            $imagePath = __DIR__ . '/../assets/berita/' . $news['image'];
            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }
        
        $query = "DELETE FROM berita WHERE id = $id";
        return $mysqli->query($query);
    }

    // ============================================================
    // MODUL SIG - PERKEBUNAN FUNCTIONS
    // ============================================================
    
    public static function getAllPerkebunan() {
        global $mysqli;
        
        $query = "SELECT * FROM perkebunan ORDER BY nama_perkebunan ASC";
        $result = $mysqli->query($query);
        
        $data = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
        }
        
        return $data;
    }
    
    public static function getPerkebunanById($id) {
        global $mysqli;
        
        $id = intval($id);
        $query = "SELECT * FROM perkebunan WHERE id = $id LIMIT 1";
        $result = $mysqli->query($query);
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        return null;
    }
    
    public static function getPerkebunanByStatus($status) {
        global $mysqli;
        
        $status = $mysqli->real_escape_string($status);
        $query = "SELECT * FROM perkebunan WHERE status_lahan = '$status' ORDER BY nama_perkebunan ASC";
        $result = $mysqli->query($query);
        
        $data = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
        }
        
        return $data;
    }
    
    public static function getPerkebunanByKomoditas($komoditas) {
        global $mysqli;
        
        $komoditas = $mysqli->real_escape_string($komoditas);
        $query = "SELECT * FROM perkebunan WHERE jenis_komoditas = '$komoditas' ORDER BY nama_perkebunan ASC";
        $result = $mysqli->query($query);
        
        $data = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
        }
        
        return $data;
    }
    
    public static function checkAndMigratePerkebunanTable() {
        global $mysqli;
        if (!$mysqli) return;
        static $migrated = false;
        if ($migrated) return;
        $migrated = true;
        
        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'perkebunan'");
            if ($check && $check->num_rows > 0) {
                $col = $mysqli->query("SHOW COLUMNS FROM perkebunan LIKE 'foto_perkebunan'");
                if ($col && $col->num_rows === 0) {
                    @$mysqli->query("ALTER TABLE perkebunan ADD COLUMN foto_perkebunan VARCHAR(255) NULL AFTER deskripsi");
                }
                @$mysqli->query("ALTER TABLE perkebunan MODIFY COLUMN daerah VARCHAR(255) NOT NULL");
            }
        } catch (Exception $e) {
            // Ignore migration error
        }
    }

    public static function addPerkebunan($data) {
        global $mysqli;
        self::checkAndMigratePerkebunanTable();
        
        $fields = [
            'nama_perkebunan', 'jenis_komoditas', 'luas_area', 'daerah', 'status_lahan', 
            'kepemilikan', 'tahun_tanam', 'varietas', 'pemilik_nama', 
            'pemilik_kontak', 'pemilik_email', 'deskripsi', 'foto_perkebunan'
        ];
        
        $values = [];
        foreach ($fields as $field) {
            if ($field === 'luas_area') {
                $val = floatval(str_replace(',', '.', $data[$field] ?? 0));
                $values[$field] = $val;
            } elseif ($field === 'tahun_tanam') {
                $val = !empty($data[$field]) ? intval($data[$field]) : "NULL";
                $values[$field] = $val;
            } else {
                $val = isset($data[$field]) ? "'" . $mysqli->real_escape_string($data[$field]) . "'" : "''";
                $values[$field] = $val;
            }
        }
        
        $fieldStr = implode(', ', array_keys($values));
        $valueStr = implode(', ', array_values($values));
        
        $query = "INSERT INTO perkebunan ($fieldStr) VALUES ($valueStr)";
        
        if ($mysqli->query($query)) {
            return $mysqli->insert_id;
        }
        
        return false;
    }
    
    public static function updatePerkebunan($id, $data) {
        global $mysqli;
        self::checkAndMigratePerkebunanTable();
        
        $id = intval($id);
        $updates = [];
        
        $fields = [
            'nama_perkebunan', 'jenis_komoditas', 'luas_area', 'daerah', 'status_lahan', 
            'kepemilikan', 'tahun_tanam', 'varietas', 'pemilik_nama', 
            'pemilik_kontak', 'pemilik_email', 'deskripsi', 'foto_perkebunan'
        ];
        
        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                if ($field === 'luas_area') {
                    $val = floatval(str_replace(',', '.', $data[$field]));
                    $updates[] = "$field = $val";
                } elseif ($field === 'tahun_tanam') {
                    $val = !empty($data[$field]) ? intval($data[$field]) : "NULL";
                    $updates[] = "$field = $val";
                } else {
                    $value = $mysqli->real_escape_string($data[$field]);
                    $updates[] = "$field = '$value'";
                }
            }
        }
        
        if (empty($updates)) {
            return false;
        }
        
        $query = "UPDATE perkebunan SET " . implode(', ', $updates) . " WHERE id = $id";
        
        return $mysqli->query($query);
    }
    
    public static function deletePerkebunan($id) {
        global $mysqli;
        
        $id = intval($id);
        
        // Hapus related data terlebih dahulu (cascade)
        $mysqli->query("DELETE FROM perkebunan_polygon WHERE perkebunan_id = $id");
        $mysqli->query("DELETE FROM perkebunan_koordinat WHERE perkebunan_id = $id");
        $mysqli->query("DELETE FROM observasi_lapangan WHERE perkebunan_id = $id");
        
        $query = "DELETE FROM perkebunan WHERE id = $id";
        return $mysqli->query($query);
    }
    
    public static function deleteKoordinatPerkebunan($perkebunan_id) {
        global $mysqli;
        $perkebunan_id = intval($perkebunan_id);
        return $mysqli->query("DELETE FROM perkebunan_koordinat WHERE perkebunan_id = $perkebunan_id");
    }

    
    // ============================================================
    // MODUL SIG - POLYGON & COORDINATE FUNCTIONS
    // ============================================================
    
    public static function addPolygonPerkebunan($perkebunan_id, $geojson, $luas_terukur = null) {
        global $mysqli;
        
        $perkebunan_id = intval($perkebunan_id);
        $geojson = $mysqli->real_escape_string($geojson);
        $luas_terukur = $luas_terukur ? floatval($luas_terukur) : 'NULL';
        
        // Extract center point dari GeoJSON
        $geoData = json_decode($geojson, true);
        $centerLat = 0;
        $centerLng = 0;
        
        if ($geoData && isset($geoData['geometry']['coordinates'])) {
            $coords = $geoData['geometry']['coordinates'][0];
            $centerLat = array_sum(array_map(function($c) { return $c[1]; }, $coords)) / count($coords);
            $centerLng = array_sum(array_map(function($c) { return $c[0]; }, $coords)) / count($coords);
        }
        
        $query = "INSERT INTO perkebunan_polygon (perkebunan_id, polygon_geojson, koordinat_pusat, luas_terukur) 
                  VALUES ($perkebunan_id, '$geojson', POINT($centerLng, $centerLat), $luas_terukur)";
        
        if ($mysqli->query($query)) {
            return $mysqli->insert_id;
        }
        
        return false;
    }
    
    public static function getPolygonByPerkebunan($perkebunan_id) {
        global $mysqli;
        
        $perkebunan_id = intval($perkebunan_id);
        $query = "SELECT * FROM perkebunan_polygon WHERE perkebunan_id = $perkebunan_id";
        $result = $mysqli->query($query);
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        return null;
    }
    
    public static function addKoordinatPerkebunan($perkebunan_id, $latitude, $longitude, $tipe_titik = 'pusat', $data = []) {
        global $mysqli;
        
        $perkebunan_id = intval($perkebunan_id);
        $latitude = floatval($latitude);
        $longitude = floatval($longitude);
        $tipe_titik = $mysqli->real_escape_string($tipe_titik);
        
        $elevasi = isset($data['elevasi']) ? floatval($data['elevasi']) : 'NULL';
        $deskripsi = isset($data['deskripsi']) ? $mysqli->real_escape_string($data['deskripsi']) : '';
        $foto = isset($data['foto']) ? $mysqli->real_escape_string($data['foto']) : '';
        $input_method = isset($data['input_method']) ? $mysqli->real_escape_string($data['input_method']) : 'manual';
        
        $query = "INSERT INTO perkebunan_koordinat 
                  (perkebunan_id, latitude, longitude, koordinat, tipe_titik, elevasi, deskripsi, foto, input_method) 
                  VALUES ($perkebunan_id, $latitude, $longitude, POINT($longitude, $latitude), '$tipe_titik', $elevasi, '$deskripsi', '$foto', '$input_method')";
        
        if ($mysqli->query($query)) {
            return $mysqli->insert_id;
        }
        
        return false;
    }
    
    public static function getKoordinatPerkebunan($perkebunan_id) {
        global $mysqli;
        
        $perkebunan_id = intval($perkebunan_id);
        $query = "SELECT * FROM perkebunan_koordinat WHERE perkebunan_id = $perkebunan_id ORDER BY tipe_titik, created_at ASC";
        $result = $mysqli->query($query);
        
        $data = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                unset($row['koordinat']);
                $data[] = $row;
            }
        }
        
        return $data;
    }
    
    public static function getAllKoordinatGeoJSON() {
        global $mysqli;
        
        $bantuan_map = [];
        if (defined('USE_MYSQL') && USE_MYSQL && $mysqli) {
            try {
                $b_result = $mysqli->query("SELECT * FROM distribusi_bantuan ORDER BY tanggal_bantuan DESC, created_at DESC");
                if ($b_result) {
                    while ($b_row = $b_result->fetch_assoc()) {
                        $pid = intval($b_row['perkebunan_id']);
                        $bantuan_map[$pid][] = [
                            'id' => intval($b_row['id']),
                            'jenis_bantuan' => $b_row['jenis_bantuan'],
                            'tanggal_bantuan' => $b_row['tanggal_bantuan'],
                            'jumlah_bantuan' => $b_row['jumlah_bantuan'],
                            'status_penyaluran' => $b_row['status_penyaluran'],
                            'diberikan_oleh' => $b_row['diberikan_oleh']
                        ];
                    }
                }
            } catch (Exception $e) {
                // Ignore if table does not exist
            }
        } else {
            if (isset($_SESSION['distribusi_bantuan_session'])) {
                foreach ($_SESSION['distribusi_bantuan_session'] as $b) {
                    $pid = intval($b['perkebunan_id']);
                    $bantuan_map[$pid][] = $b;
                }
            }
        }

        if (!defined('USE_MYSQL') || !USE_MYSQL || !$mysqli) {
            return [
                'type' => 'FeatureCollection',
                'features' => []
            ];
        }
        
        $query = "SELECT pk.id, pk.perkebunan_id, pk.latitude, pk.longitude, pk.tipe_titik, pk.deskripsi, 
                          p.nama_perkebunan, p.jenis_komoditas, p.daerah, p.luas_area, p.status_lahan,
                          p.kepemilikan, p.tahun_tanam, p.varietas, p.pemilik_nama, p.pemilik_kontak, p.pemilik_email, p.foto_perkebunan
                  FROM perkebunan_koordinat pk
                  JOIN perkebunan p ON pk.perkebunan_id = p.id
                  ORDER BY pk.created_at DESC";
        
        $result = $mysqli->query($query);
        
        $features = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $pid = intval($row['perkebunan_id']);
                $features[] = [
                    'type' => 'Feature',
                    'geometry' => [
                        'type' => 'Point',
                        'coordinates' => [floatval($row['longitude']), floatval($row['latitude'])]
                    ],
                    'properties' => [
                        'id' => $row['id'],
                        'perkebunan_id' => $row['perkebunan_id'],
                        'nama_perkebunan' => $row['nama_perkebunan'],
                        'jenis_komoditas' => $row['jenis_komoditas'],
                        'daerah' => $row['daerah'],
                        'luas_area' => $row['luas_area'],
                        'status' => $row['status_lahan'],
                        'tipe_titik' => $row['tipe_titik'],
                        'deskripsi' => $row['deskripsi'],
                        'kepemilikan' => $row['kepemilikan'],
                        'tahun_tanam' => $row['tahun_tanam'],
                        'varietas' => $row['varietas'],
                        'pemilik_nama' => $row['pemilik_nama'],
                        'pemilik_kontak' => $row['pemilik_kontak'],
                        'pemilik_email' => $row['pemilik_email'],
                        'foto_perkebunan' => $row['foto_perkebunan'],
                        'bantuan' => $bantuan_map[$pid] ?? []
                    ]
                ];
            }
        }
        
        return [
            'type' => 'FeatureCollection',
            'features' => $features
        ];
    }
    
    public static function getAllPolygonGeoJSON() {
        global $mysqli;
        
        $bantuan_map = [];
        if (defined('USE_MYSQL') && USE_MYSQL && $mysqli) {
            try {
                $b_result = $mysqli->query("SELECT * FROM distribusi_bantuan ORDER BY tanggal_bantuan DESC, created_at DESC");
                if ($b_result) {
                    while ($b_row = $b_result->fetch_assoc()) {
                        $pid = intval($b_row['perkebunan_id']);
                        $bantuan_map[$pid][] = [
                            'id' => intval($b_row['id']),
                            'jenis_bantuan' => $b_row['jenis_bantuan'],
                            'tanggal_bantuan' => $b_row['tanggal_bantuan'],
                            'jumlah_bantuan' => $b_row['jumlah_bantuan'],
                            'status_penyaluran' => $b_row['status_penyaluran'],
                            'diberikan_oleh' => $b_row['diberikan_oleh']
                        ];
                    }
                }
            } catch (Exception $e) {
                // Ignore if table does not exist
            }
        } else {
            if (isset($_SESSION['distribusi_bantuan_session'])) {
                foreach ($_SESSION['distribusi_bantuan_session'] as $b) {
                    $pid = intval($b['perkebunan_id']);
                    $bantuan_map[$pid][] = $b;
                }
            }
        }

        if (!defined('USE_MYSQL') || !USE_MYSQL || !$mysqli) {
            return [
                'type' => 'FeatureCollection',
                'features' => []
            ];
        }
        
        $query = "SELECT p.id, p.perkebunan_id, p.polygon_geojson, p.luas_terukur, 
                          pk.nama_perkebunan, pk.jenis_komoditas, pk.luas_area, pk.daerah, pk.status_lahan,
                          pk.kepemilikan, pk.tahun_tanam, pk.varietas, pk.pemilik_nama, pk.pemilik_kontak, pk.pemilik_email, pk.foto_perkebunan
                  FROM perkebunan_polygon p
                  JOIN perkebunan pk ON p.perkebunan_id = pk.id";
        
        $result = $mysqli->query($query);
        
        $features = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $geoData = json_decode($row['polygon_geojson'], true);
                if ($geoData) {
                    $pid = intval($row['perkebunan_id']);
                    $geoData['properties'] = [
                        'id' => $row['id'],
                        'perkebunan_id' => $row['perkebunan_id'],
                        'nama_perkebunan' => $row['nama_perkebunan'],
                        'jenis_komoditas' => $row['jenis_komoditas'],
                        'luas_area' => $row['luas_area'],
                        'luas_terukur' => $row['luas_terukur'],
                        'daerah' => $row['daerah'],
                        'status' => $row['status_lahan'],
                        'kepemilikan' => $row['kepemilikan'],
                        'tahun_tanam' => $row['tahun_tanam'],
                        'varietas' => $row['varietas'],
                        'pemilik_nama' => $row['pemilik_nama'],
                        'pemilik_kontak' => $row['pemilik_kontak'],
                        'pemilik_email' => $row['pemilik_email'],
                        'foto_perkebunan' => $row['foto_perkebunan'],
                        'bantuan' => $bantuan_map[$pid] ?? []
                    ];
                    $features[] = $geoData;
                }
            }
        }
        
        return [
            'type' => 'FeatureCollection',
            'features' => $features
        ];
    }
    
    // ============================================================
    // MODUL SIG - OBSERVASI LAPANGAN FUNCTIONS
    // ============================================================
    
    public static function addObservasiLapangan($perkebunan_id, $data) {
        global $mysqli;
        
        $perkebunan_id = intval($perkebunan_id);
        $latitude = floatval($data['latitude']);
        $longitude = floatval($data['longitude']);
        $tanggal = $mysqli->real_escape_string($data['tanggal_observasi']);
        $jam = isset($data['jam_observasi']) ? $mysqli->real_escape_string($data['jam_observasi']) : null;
        $tipe = $mysqli->real_escape_string($data['tipe_observasi']);
        $deskripsi = $mysqli->real_escape_string($data['deskripsi']);
        $keparahan = isset($data['tingkat_keparahan']) ? $mysqli->real_escape_string($data['tingkat_keparahan']) : null;
        $rekomendasi = isset($data['rekomendasi']) ? $mysqli->real_escape_string($data['rekomendasi']) : null;
        $foto = isset($data['foto']) ? $mysqli->real_escape_string($data['foto']) : null;
        $petugas_nama = isset($data['petugas_nama']) ? $mysqli->real_escape_string($data['petugas_nama']) : null;
        $petugas_kontak = isset($data['petugas_kontak']) ? $mysqli->real_escape_string($data['petugas_kontak']) : null;
        $petugas_id = isset($data['petugas_id']) && intval($data['petugas_id']) > 0 ? intval($data['petugas_id']) : null;
        
        $jamSQL = $jam ? "'$jam'" : "NULL";
        $keparahanSQL = $keparahan ? "'$keparahan'" : "NULL";
        $rekomendasiSQL = $rekomendasi ? "'$rekomendasi'" : "NULL";
        $fotoSQL = $foto ? "'$foto'" : "NULL";
        $petugas_namaSQL = $petugas_nama ? "'$petugas_nama'" : "NULL";
        $petugas_kontakSQL = $petugas_kontak ? "'$petugas_kontak'" : "NULL";
        $petugas_idSQL = $petugas_id ? $petugas_id : "NULL";
        
        $query = "INSERT INTO observasi_lapangan 
                  (perkebunan_id, tanggal_observasi, jam_observasi, latitude, longitude, koordinat, tipe_observasi, 
                   deskripsi, tingkat_keparahan, rekomendasi, foto, petugas_nama, petugas_kontak, petugas_id) 
                  VALUES ($perkebunan_id, '$tanggal', $jamSQL, $latitude, $longitude, POINT($longitude, $latitude), 
                          '$tipe', '$deskripsi', $keparahanSQL, $rekomendasiSQL, $fotoSQL, $petugas_namaSQL, $petugas_kontakSQL, $petugas_idSQL)";
        
        if ($mysqli->query($query)) {
            return $mysqli->insert_id;
        }
        
        return false;
    }
    
    public static function getObservasiLapangan($perkebunan_id = null, $limit = 50) {
        global $mysqli;
        
        $limit = intval($limit);
        $query = "SELECT * FROM observasi_lapangan";
        
        if ($perkebunan_id) {
            $perkebunan_id = intval($perkebunan_id);
            $query .= " WHERE perkebunan_id = $perkebunan_id";
        }
        
        $query .= " ORDER BY tanggal_observasi DESC, jam_observasi DESC LIMIT $limit";
        
        $result = $mysqli->query($query);
        
        $data = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                unset($row['koordinat']);
                $data[] = $row;
            }
        }
        
        return $data;
    }

    public static function getPetugasUsers() {
        global $mysqli;
        try {
            $result = $mysqli->query("SELECT id, username, nama_lengkap, email, no_hp, role, daerah FROM users WHERE role = 'petugas' AND is_active = 1 ORDER BY nama_lengkap ASC, username ASC");
            $petugas = [];
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $petugas[] = $row;
                }
            }
            return $petugas;
        } catch (Exception $e) {
            return [];
        }
    }

    public static function getPetugasByDaerah($daerah) {
        global $mysqli;
        $daerah = $mysqli->real_escape_string($daerah);
        try {
            $result = $mysqli->query("SELECT id, username, nama_lengkap, email, no_hp, role, daerah FROM users WHERE role = 'petugas' AND daerah = '$daerah' AND is_active = 1 ORDER BY nama_lengkap ASC");
            $petugas = [];
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $petugas[] = $row;
                }
            }
            if (empty($petugas)) {
                return self::getPetugasUsers();
            }
            return $petugas;
        } catch (Exception $e) {
            return self::getPetugasUsers();
        }
    }

    public static function getObservasiByPetugas($petugas_id, $limit = 50) {
        global $mysqli;
        $petugas_id = intval($petugas_id);
        $limit = intval($limit);
        
        $query = "SELECT ol.*, p.nama_perkebunan, p.daerah, p.jenis_komoditas 
                  FROM observasi_lapangan ol 
                  JOIN perkebunan p ON ol.perkebunan_id = p.id 
                  WHERE ol.petugas_id = $petugas_id 
                  ORDER BY ol.status ASC, ol.tanggal_observasi DESC LIMIT $limit";
                  
        $result = $mysqli->query($query);
        $data = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                unset($row['koordinat']);
                $data[] = $row;
            }
        }
        return $data;
    }

    public static function getObservasiById($id) {
        global $mysqli;
        $id = intval($id);
        $result = $mysqli->query("SELECT * FROM observasi_lapangan WHERE id = $id");
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            unset($row['koordinat']);
            return $row;
        }
        return null;
    }

    public static function updateObservasi($id, $data) {
        global $mysqli;
        $id = intval($id);
        
        $fields = [
            'tipe_observasi', 'deskripsi', 'tingkat_keparahan', 'rekomendasi', 
            'petugas_id', 'petugas_nama', 'petugas_kontak'
        ];
        
        $updates = [];
        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $val = $data[$field];
                if ($val === null || $val === '') {
                    $updates[] = "$field = NULL";
                } else {
                    $escaped = $mysqli->real_escape_string($val);
                    $updates[] = "$field = '$escaped'";
                }
            }
        }
        
        if (empty($updates)) {
            return false;
        }
        
        $query = "UPDATE observasi_lapangan SET " . implode(', ', $updates) . " WHERE id = $id";
        return $mysqli->query($query);
    }

    public static function completeObservasi($id, $tanggal_selesai, $keterangan_selesai) {
        global $mysqli;
        $id = intval($id);
        $tanggal_selesai = $mysqli->real_escape_string($tanggal_selesai);
        $keterangan_selesai = $mysqli->real_escape_string($keterangan_selesai);
        
        $query = "UPDATE observasi_lapangan 
                  SET status = 'selesai', 
                      tanggal_selesai = '$tanggal_selesai', 
                      keterangan_selesai = '$keterangan_selesai' 
                  WHERE id = $id";
                  
        return $mysqli->query($query);
    }
    
    public static function deleteObservasi($id) {
        global $mysqli;
        $id = intval($id);
        return $mysqli->query("DELETE FROM observasi_lapangan WHERE id = $id");
    }
    
    public static function getObservasiGeoJSON($tipe = null) {
        global $mysqli;
        
        $query = "SELECT ol.id, ol.perkebunan_id, ol.latitude, ol.longitude, ol.tipe_observasi, 
                         ol.deskripsi, ol.tingkat_keparahan, ol.tanggal_observasi, ol.petugas_nama,
                         ol.status, ol.tanggal_selesai, ol.keterangan_selesai,
                         p.nama_perkebunan, p.daerah, p.jenis_komoditas
                  FROM observasi_lapangan ol
                  JOIN perkebunan p ON ol.perkebunan_id = p.id";
        
        if ($tipe) {
            $tipe = $mysqli->real_escape_string($tipe);
            $query .= " WHERE ol.tipe_observasi = '$tipe'";
        }
        
        $query .= " ORDER BY ol.tanggal_observasi DESC";
        
        $result = $mysqli->query($query);
        
        $features = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $features[] = [
                    'type' => 'Feature',
                    'geometry' => [
                        'type' => 'Point',
                        'coordinates' => [floatval($row['longitude']), floatval($row['latitude'])]
                    ],
                    'properties' => [
                        'id' => $row['id'],
                        'perkebunan_id' => $row['perkebunan_id'],
                        'nama_perkebunan' => $row['nama_perkebunan'],
                        'daerah' => $row['daerah'],
                        'jenis_komoditas' => $row['jenis_komoditas'],
                        'tipe_observasi' => $row['tipe_observasi'],
                        'deskripsi' => $row['deskripsi'],
                        'tingkat_keparahan' => $row['tingkat_keparahan'],
                        'tanggal_observasi' => $row['tanggal_observasi'],
                        'petugas_nama' => $row['petugas_nama'],
                        'status' => $row['status'],
                        'tanggal_selesai' => $row['tanggal_selesai'],
                        'keterangan_selesai' => $row['keterangan_selesai']
                    ]
                ];
            }
        }
        
        return [
            'type' => 'FeatureCollection',
            'features' => $features
        ];
    }
    
    // ============================================================
    // MODUL SIG - LAYER MANAGEMENT FUNCTIONS
    // ============================================================
    
    public static function getAllLayers() {
        global $mysqli;
        
        $query = "SELECT * FROM peta_layer ORDER BY urutan ASC, nama_layer ASC";
        $result = $mysqli->query($query);
        
        $data = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
        }
        
        return $data;
    }
    
    public static function getVisibleLayers() {
        global $mysqli;
        
        $query = "SELECT * FROM peta_layer WHERE is_visible = 1 ORDER BY urutan ASC";
        $result = $mysqli->query($query);
        
        $data = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
        }
        
        return $data;
    }
    
    public static function addLayer($nama, $tipe, $deskripsi = '', $warna = '#2F8F46', $icon = null) {
        global $mysqli;
        
        $nama = $mysqli->real_escape_string($nama);
        $tipe = $mysqli->real_escape_string($tipe);
        $deskripsi = $mysqli->real_escape_string($deskripsi);
        $warna = $mysqli->real_escape_string($warna);
        $icon = $icon ? $mysqli->real_escape_string($icon) : 'NULL';
        
        $query = "INSERT INTO peta_layer (nama_layer, tipe_layer, deskripsi, warna_layer, icon_layer) 
                  VALUES ('$nama', '$tipe', '$deskripsi', '$warna', " . ($icon === 'NULL' ? 'NULL' : "'$icon'") . ")";
        
        if ($mysqli->query($query)) {
            return $mysqli->insert_id;
        }
        
        return false;
    }
    
    public static function toggleLayerVisibility($layer_id) {
        global $mysqli;
        
        $layer_id = intval($layer_id);
        $query = "UPDATE peta_layer SET is_visible = NOT is_visible WHERE id = $layer_id";
        
        return $mysqli->query($query);
    }
    
    // ============================================================
    // MODUL SIG - SPATIAL QUERY FUNCTIONS
    // ============================================================
    
    public static function getPerkebunanInBoundingBox($minLat, $minLng, $maxLat, $maxLng) {
        global $mysqli;
        
        $minLat = floatval($minLat);
        $minLng = floatval($minLng);
        $maxLat = floatval($maxLat);
        $maxLng = floatval($maxLng);
        
        $query = "SELECT p.*, 
                         (SELECT COUNT(*) FROM perkebunan_koordinat pk WHERE pk.perkebunan_id = p.id) as total_koordinat,
                         (SELECT COUNT(*) FROM observasi_lapangan ol WHERE ol.perkebunan_id = p.id) as total_observasi
                  FROM perkebunan p
                  JOIN perkebunan_koordinat pk ON p.id = pk.perkebunan_id
                  WHERE pk.latitude BETWEEN $minLat AND $maxLat
                  AND pk.longitude BETWEEN $minLng AND $maxLng
                  GROUP BY p.id";
        
        $result = $mysqli->query($query);
        
        $data = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
        }
        
        return $data;
    }
    
    public static function searchPerkebunanByDistance($latitude, $longitude, $radiusKm = 5) {
        global $mysqli;
        
        $latitude = floatval($latitude);
        $longitude = floatval($longitude);
        $radiusKm = floatval($radiusKm);
        
        // Formula Haversine untuk mencari jarak
        $query = "SELECT p.*,
                         (6371 * ACOS(COS(RADIANS(90 - $latitude)) * 
                          COS(RADIANS(90 - pk.latitude)) + 
                          SIN(RADIANS(90 - $latitude)) * 
                          SIN(RADIANS(90 - pk.latitude)) * 
                          COS(RADIANS($longitude - pk.longitude)))) AS jarak_km
                  FROM perkebunan p
                  JOIN perkebunan_koordinat pk ON p.id = pk.perkebunan_id
                  WHERE pk.tipe_titik = 'pusat'
                  HAVING jarak_km <= $radiusKm
                  ORDER BY jarak_km ASC";
        
        $result = $mysqli->query($query);
        
        $data = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
        }
        
        return $data;
    }
    
    public static function getStatistikPerkebunan() {
        global $mysqli;
        
        $stats = [];
        
        // Total perkebunan
        $result = $mysqli->query("SELECT COUNT(*) as total FROM perkebunan");
        $stats['total_perkebunan'] = $result->fetch_assoc()['total'] ?? 0;
        
        // Total luas
        $result = $mysqli->query("SELECT SUM(luas_area) as total_luas FROM perkebunan WHERE luas_area > 0");
        $stats['total_luas'] = $result->fetch_assoc()['total_luas'] ?? 0;
        
        // Per status
        $result = $mysqli->query("SELECT status_lahan, COUNT(*) as jumlah FROM perkebunan GROUP BY status_lahan");
        $stats['per_status'] = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $stats['per_status'][$row['status_lahan']] = $row['jumlah'];
            }
        }
        
        // Per komoditas
        $result = $mysqli->query("SELECT jenis_komoditas, COUNT(*) as jumlah, SUM(luas_area) as total_luas 
                                 FROM perkebunan GROUP BY jenis_komoditas");
        $stats['per_komoditas'] = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $stats['per_komoditas'][$row['jenis_komoditas']] = [
                    'jumlah' => $row['jumlah'],
                    'luas' => $row['total_luas']
                ];
            }
        }
        
        // Per kabupaten/daerah
        $result = $mysqli->query("SELECT daerah, COUNT(*) as jumlah, SUM(luas_area) as total_luas 
                                 FROM perkebunan GROUP BY daerah");
        $stats['per_kabupaten'] = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $stats['per_kabupaten'][$row['daerah']] = [
                    'jumlah' => $row['jumlah'],
                    'luas' => $row['total_luas']
                ];
            }
        }
        
        // Tren tahunan
        $result = $mysqli->query("SELECT tahun_tanam, COUNT(*) as jumlah, SUM(luas_area) as total_luas 
                                  FROM perkebunan 
                                  WHERE tahun_tanam IS NOT NULL AND tahun_tanam > 0 
                                  GROUP BY tahun_tanam 
                                  ORDER BY tahun_tanam ASC");
        $stats['tren_tahunan'] = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $stats['tren_tahunan'][$row['tahun_tanam']] = [
                    'jumlah' => $row['jumlah'],
                    'luas' => $row['total_luas']
                ];
            }
        }
        
        return $stats;
    }

    public static function getStatistikPerkebunanForDaerah($daerah) {
        global $mysqli;
        
        $stats = [];
        $daerahEsc = $mysqli->real_escape_string($daerah);
        
        // Total perkebunan
        $result = $mysqli->query("SELECT COUNT(*) as total FROM perkebunan WHERE daerah = '$daerahEsc'");
        $stats['total_perkebunan'] = $result->fetch_assoc()['total'] ?? 0;
        
        // Total luas
        $result = $mysqli->query("SELECT SUM(luas_area) as total_luas FROM perkebunan WHERE daerah = '$daerahEsc' AND luas_area > 0");
        $stats['total_luas'] = $result->fetch_assoc()['total_luas'] ?? 0;
        
        // Per status
        $result = $mysqli->query("SELECT status_lahan, COUNT(*) as jumlah FROM perkebunan WHERE daerah = '$daerahEsc' GROUP BY status_lahan");
        $stats['per_status'] = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $stats['per_status'][$row['status_lahan']] = $row['jumlah'];
            }
        }
        
        // Per komoditas
        $result = $mysqli->query("SELECT jenis_komoditas, COUNT(*) as jumlah, SUM(luas_area) as total_luas 
                                 FROM perkebunan WHERE daerah = '$daerahEsc' GROUP BY jenis_komoditas");
        $stats['per_komoditas'] = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $stats['per_komoditas'][$row['jenis_komoditas']] = [
                    'jumlah' => $row['jumlah'],
                    'luas' => $row['total_luas']
                ];
            }
        }
        
        return $stats;
    }

    // ============================================================
    // FUNGSI-FUNGSI UNTUK KLASIFIKASI DAERAH
    // ============================================================

    public static function getAllDaerah() {
        return [
            'Manado',
            'Bitung',
            'Tomohon',
            'Minahasa',
            'Minahasa Utara',
            'Minahasa Tenggara',
            'Minahasa Selatan',
            'Kepulauan Sangihe',
            'Kepulauan Talaud',
            'Bolaang Mongondow',
            'Bolaang Mongondow Selatan',
            'Bolaang Mongondow Timur'
        ];
    }

    public static function getPerkebunanByDaerah($daerah) {
        global $mysqli;
        
        $daerah = $mysqli->real_escape_string($daerah);
        $query = "SELECT * FROM perkebunan WHERE daerah = '$daerah' ORDER BY nama_perkebunan ASC";
        $result = $mysqli->query($query);
        
        $perkebunan = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $perkebunan[] = $row;
            }
        }
        
        return $perkebunan;
    }

    public static function getStatistikPerDaerah() {
        global $mysqli;
        
        $stats = [];
        
        $query = "SELECT daerah, COUNT(*) as jumlah, SUM(luas_area) as total_luas,
                         SUM(CASE WHEN status_lahan = 'aktif' THEN 1 ELSE 0 END) as aktif,
                         SUM(CASE WHEN status_lahan = 'idle' THEN 1 ELSE 0 END) as idle,
                         SUM(CASE WHEN status_lahan = 'rehabilitasi' THEN 1 ELSE 0 END) as rehabilitasi
                  FROM perkebunan 
                  GROUP BY daerah 
                  ORDER BY total_luas DESC";
        
        $result = $mysqli->query($query);
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $stats[$row['daerah']] = [
                    'jumlah' => $row['jumlah'],
                    'total_luas' => $row['total_luas'],
                    'aktif' => $row['aktif'],
                    'idle' => $row['idle'],
                    'rehabilitasi' => $row['rehabilitasi']
                ];
            }
        }
        
        return $stats;
    }

    public static function getKomoditasByDaerah($daerah) {
        global $mysqli;
        
        $daerah = $mysqli->real_escape_string($daerah);
        $query = "SELECT jenis_komoditas, COUNT(*) as jumlah, SUM(luas_area) as total_luas
                  FROM perkebunan 
                  WHERE daerah = '$daerah'
                  GROUP BY jenis_komoditas
                  ORDER BY total_luas DESC";
        
        $result = $mysqli->query($query);
        
        $komoditas = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $komoditas[$row['jenis_komoditas']] = [
                    'jumlah' => $row['jumlah'],
                    'luas' => $row['total_luas']
                ];
            }
        }
        
        return $komoditas;
    }

    public static function getKoordinatGeoJSONByDaerah($daerah) {
        global $mysqli;
        
        $daerah = $mysqli->real_escape_string($daerah);
        $query = "SELECT pk.id, pk.latitude, pk.longitude, pk.tipe_titik, pk.deskripsi,
                         p.nama_perkebunan, p.jenis_komoditas, p.luas_area, p.status_lahan
                  FROM perkebunan_koordinat pk
                  JOIN perkebunan p ON pk.perkebunan_id = p.id
                  WHERE p.daerah = '$daerah'
                  ORDER BY pk.created_at DESC";
        
        $result = $mysqli->query($query);
        
        $features = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $features[] = [
                    'type' => 'Feature',
                    'geometry' => [
                        'type' => 'Point',
                        'coordinates' => [(float)$row['longitude'], (float)$row['latitude']]
                    ],
                    'properties' => [
                        'id' => $row['id'],
                        'nama_perkebunan' => $row['nama_perkebunan'],
                        'jenis_komoditas' => $row['jenis_komoditas'],
                        'luas_area' => $row['luas_area'],
                        'status' => $row['status_lahan'],
                        'tipe_titik' => $row['tipe_titik'],
                        'deskripsi' => $row['deskripsi']
                    ]
                ];
            }
        }
        
        return [
            'type' => 'FeatureCollection',
            'features' => $features
        ];
    }

    public static function getPolygonGeoJSONByDaerah($daerah) {
        global $mysqli;
        
        $daerah = $mysqli->real_escape_string($daerah);
        $query = "SELECT pp.id, pp.polygon_geojson, pp.luas_terukur,
                         p.nama_perkebunan, p.jenis_komoditas, p.luas_area, p.status_lahan
                  FROM perkebunan_polygon pp
                  JOIN perkebunan p ON pp.perkebunan_id = p.id
                  WHERE p.daerah = '$daerah'
                  ORDER BY pp.created_at DESC";
        
        $result = $mysqli->query($query);
        
        $features = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $polygon_data = json_decode($row['polygon_geojson'], true);
                
                if ($polygon_data && isset($polygon_data['geometry'])) {
                    $features[] = [
                        'type' => 'Feature',
                        'geometry' => $polygon_data['geometry'],
                        'properties' => [
                            'id' => $row['id'],
                            'nama_perkebunan' => $row['nama_perkebunan'],
                            'jenis_komoditas' => $row['jenis_komoditas'],
                            'luas_area' => $row['luas_area'],
                            'luas_terukur' => $row['luas_terukur'],
                            'status' => $row['status_lahan']
                        ]
                    ];
                }
            }
        }
        
        return [
            'type' => 'FeatureCollection',
            'features' => $features
        ];
    }

    // Ambil observasi lapangan untuk sebuah daerah
    public static function getObservasiByDaerah($daerah, $limit = 50) {
        global $mysqli;

        $limit = intval($limit);
        $daerah = $mysqli->real_escape_string($daerah);

        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'observasi_lapangan'");
            if (!$check || $check->num_rows === 0) {
                return [];
            }

            $query = "SELECT ol.*, p.nama_perkebunan, p.daerah, p.jenis_komoditas
                      FROM observasi_lapangan ol
                      JOIN perkebunan p ON ol.perkebunan_id = p.id
                      WHERE p.daerah = '$daerah'
                      ORDER BY ol.tanggal_observasi DESC, ol.jam_observasi DESC
                      LIMIT $limit";

            $result = $mysqli->query($query);
            $data = [];
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $data[] = $row;
                }
            }

            return $data;
        } catch (Exception $e) {
            return [];
        }
    }

    // Statistik perkebunan untuk sebuah daerah
    public static function getStatistikPerkebunanByDaerah($daerah) {
        global $mysqli;

        $daerah = $mysqli->real_escape_string($daerah);

        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'perkebunan'");
            if (!$check || $check->num_rows === 0) {
                return [];
            }

            $stats = [];

            $query = "SELECT COUNT(*) as jumlah, SUM(luas_area) as total_luas,
                             SUM(CASE WHEN status_lahan = 'aktif' THEN 1 ELSE 0 END) as aktif,
                             SUM(CASE WHEN status_lahan = 'idle' THEN 1 ELSE 0 END) as idle,
                             SUM(CASE WHEN status_lahan = 'rehabilitasi' THEN 1 ELSE 0 END) as rehabilitasi
                      FROM perkebunan
                      WHERE daerah = '$daerah'";

            $result = $mysqli->query($query);
            if ($result && $row = $result->fetch_assoc()) {
                $stats = [
                    'jumlah' => intval($row['jumlah'] ?? 0),
                    'total_luas' => floatval($row['total_luas'] ?? 0),
                    'aktif' => intval($row['aktif'] ?? 0),
                    'idle' => intval($row['idle'] ?? 0),
                    'rehabilitasi' => intval($row['rehabilitasi'] ?? 0)
                ];
            }

            return $stats;
        } catch (Exception $e) {
            return [];
        }
    }

    // ============================================================
    // GALERI FUNCTIONS
    // ============================================================

    public static function getAllGallery() {
        global $mysqli;
        
        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'galeri'");
            if (!$check || $check->num_rows === 0) {
                return [];
            }
            
            $query = "SELECT * FROM galeri ORDER BY tanggal DESC, created_at DESC";
            $result = $mysqli->query($query);
            
            $data = [];
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $data[] = $row;
                }
            }
            
            return $data;
        } catch (Exception $e) {
            return [];
        }
    }

    public static function getGalleryById($id) {
        global $mysqli;
        
        $id = intval($id);
        
        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'galeri'");
            if (!$check || $check->num_rows === 0) {
                return null;
            }
            
            $query = "SELECT * FROM galeri WHERE id = $id LIMIT 1";
            $result = $mysqli->query($query);
            
            if ($result && $result->num_rows > 0) {
                return $result->fetch_assoc();
            }
            
            return null;
        } catch (Exception $e) {
            return null;
        }
    }

    public static function addGallery($judul, $tanggal, $deskripsi = '', $foto = null) {
        global $mysqli;
        
        $judul = $mysqli->real_escape_string($judul);
        $tanggal = $mysqli->real_escape_string($tanggal);
        $deskripsi = $mysqli->real_escape_string($deskripsi);
        $foto = $foto ? $mysqli->real_escape_string($foto) : null;
        
        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'galeri'");
            if (!$check || $check->num_rows === 0) {
                return false;
            }
            
            $fotoSQL = $foto ? "'$foto'" : "NULL";
            $query = "INSERT INTO galeri (judul, tanggal, deskripsi, foto, created_at) 
                      VALUES ('$judul', '$tanggal', '$deskripsi', $fotoSQL, NOW())";
            
            if ($mysqli->query($query)) {
                return $mysqli->insert_id;
            }
            
            return false;
        } catch (Exception $e) {
            return false;
        }
    }

    public static function updateGallery($id, $judul, $tanggal, $deskripsi = '', $foto = null) {
        global $mysqli;
        
        $id = intval($id);
        $judul = $mysqli->real_escape_string($judul);
        $tanggal = $mysqli->real_escape_string($tanggal);
        $deskripsi = $mysqli->real_escape_string($deskripsi);
        
        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'galeri'");
            if (!$check || $check->num_rows === 0) {
                return false;
            }
            
            $updateSQL = "judul = '$judul', tanggal = '$tanggal', deskripsi = '$deskripsi'";
            
            if ($foto) {
                $foto = $mysqli->real_escape_string($foto);
                $updateSQL .= ", foto = '$foto'";
            }
            
            $query = "UPDATE galeri SET $updateSQL WHERE id = $id";
            
            return $mysqli->query($query);
        } catch (Exception $e) {
            return false;
        }
    }

    public static function deleteGallery($id) {
        global $mysqli;
        
        $id = intval($id);
        
        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'galeri'");
            if (!$check || $check->num_rows === 0) {
                return false;
            }
            
            // Ambil data galeri untuk hapus foto
            $gallery = self::getGalleryById($id);
            if ($gallery && !empty($gallery['foto'])) {
                $imagePath = __DIR__ . '/../assets/berita/' . $gallery['foto'];
                if (file_exists($imagePath)) {
                    unlink($imagePath);
                }
            }
            
            $query = "DELETE FROM galeri WHERE id = $id";
            return $mysqli->query($query);
        } catch (Exception $e) {
            return false;
        }
    }

    // ============================================================
    // PENGADUAN MASYARAKAT FUNCTIONS
    // ============================================================

    public static function addPengaduan($data) {
        global $mysqli;
        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'pengaduan'");
            if (!$check || $check->num_rows === 0) {
                // Fallback: simpan ke JSON
                $jsonFile = __DIR__ . '/../data/pengaduan.json';
                $existing = file_exists($jsonFile) ? json_decode(file_get_contents($jsonFile), true) : [];
                if (!is_array($existing)) $existing = [];
                $data['id'] = count($existing) + 1;
                $data['status'] = 'baru';
                $data['created_at'] = date('Y-m-d H:i:s');
                $existing[] = $data;
                file_put_contents($jsonFile, json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                return $data['id'];
            }
            $nama = $mysqli->real_escape_string($data['nama'] ?? '');
            $email = $mysqli->real_escape_string($data['email'] ?? '');
            $no_hp = $mysqli->real_escape_string($data['no_hp'] ?? '');
            $daerah = $mysqli->real_escape_string($data['daerah'] ?? '');
            $kategori = $mysqli->real_escape_string($data['kategori'] ?? 'pengaduan');
            $subjek = $mysqli->real_escape_string($data['subjek'] ?? '');
            $pesan = $mysqli->real_escape_string($data['pesan'] ?? '');
            $q = "INSERT INTO pengaduan (nama, email, no_hp, daerah, kategori, subjek, pesan) VALUES ('$nama','$email','$no_hp','$daerah','$kategori','$subjek','$pesan')";
            if ($mysqli->query($q)) return $mysqli->insert_id;
            return false;
        } catch (Exception $e) { return false; }
    }

    public static function getAllPengaduan($status = null, $daerah = null) {
        global $mysqli;
        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'pengaduan'");
            if (!$check || $check->num_rows === 0) {
                $jsonFile = __DIR__ . '/../data/pengaduan.json';
                $data = file_exists($jsonFile) ? json_decode(file_get_contents($jsonFile), true) : [];
                if ($status) $data = array_filter($data, fn($d) => ($d['status'] ?? '') === $status);
                if ($daerah) $data = array_filter($data, fn($d) => ($d['daerah'] ?? '') === $daerah);
                return array_values($data ?: []);
            }
            $q = "SELECT * FROM pengaduan";
            $where = [];
            if ($status) {
                $s = $mysqli->real_escape_string($status);
                $where[] = "status = '$s'";
            }
            if ($daerah) {
                $d = $mysqli->real_escape_string($daerah);
                $where[] = "daerah = '$d'";
            }
            if (!empty($where)) {
                $q .= " WHERE " . implode(" AND ", $where);
            }
            $q .= " ORDER BY created_at DESC";
            $result = $mysqli->query($q);
            $rows = [];
            if ($result) while ($r = $result->fetch_assoc()) $rows[] = $r;
            return $rows;
        } catch (Exception $e) { return []; }
    }

    public static function getPengaduanById($id) {
        global $mysqli;
        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'pengaduan'");
            if (!$check || $check->num_rows === 0) {
                $jsonFile = __DIR__ . '/../data/pengaduan.json';
                $data = file_exists($jsonFile) ? json_decode(file_get_contents($jsonFile), true) : [];
                foreach ($data as $d) { if ((int)($d['id'] ?? 0) === (int)$id) return $d; }
                return null;
            }
            $id = intval($id);
            $result = $mysqli->query("SELECT * FROM pengaduan WHERE id = $id LIMIT 1");
            if ($result && $result->num_rows > 0) return $result->fetch_assoc();
            return null;
        } catch (Exception $e) { return null; }
    }

    public static function updatePengaduanStatus($id, $status, $balasan = null, $oleh = null) {
        global $mysqli;
        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'pengaduan'");
            if (!$check || $check->num_rows === 0) {
                $jsonFile = __DIR__ . '/../data/pengaduan.json';
                $data = file_exists($jsonFile) ? json_decode(file_get_contents($jsonFile), true) : [];
                foreach ($data as &$d) {
                    if ((int)($d['id'] ?? 0) === (int)$id) {
                        $d['status'] = $status;
                        if ($balasan) { $d['balasan'] = $balasan; $d['dibalas_pada'] = date('Y-m-d H:i:s'); }
                        break;
                    }
                }
                file_put_contents($jsonFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                return true;
            }
            $id = intval($id);
            $s = $mysqli->real_escape_string($status);
            $extra = '';
            if ($balasan) {
                $b = $mysqli->real_escape_string($balasan);
                $o = $mysqli->real_escape_string($oleh ?? 'Admin');
                $extra = ", balasan='$b', dibalas_oleh='$o', dibalas_pada=NOW()";
            }
            return $mysqli->query("UPDATE pengaduan SET status='$s'$extra WHERE id=$id");
        } catch (Exception $e) { return false; }
    }

    public static function countPengaduanBaru($daerah = null) {
        global $mysqli;
        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'pengaduan'");
            if (!$check || $check->num_rows === 0) {
                $jsonFile = __DIR__ . '/../data/pengaduan.json';
                $data = file_exists($jsonFile) ? json_decode(file_get_contents($jsonFile), true) : [];
                $filtered = array_filter($data, fn($d) => ($d['status'] ?? '') === 'baru');
                if ($daerah) {
                    $filtered = array_filter($filtered, fn($d) => ($d['daerah'] ?? '') === $daerah);
                }
                return count($filtered);
            }
            $q = "SELECT COUNT(*) as cnt FROM pengaduan WHERE status='baru'";
            if ($daerah) {
                $d = $mysqli->real_escape_string($daerah);
                $q .= " AND daerah='$d'";
            }
            $result = $mysqli->query($q);
            if ($result) { $row = $result->fetch_assoc(); return (int)($row['cnt'] ?? 0); }
            return 0;
        } catch (Exception $e) { return 0; }
    }

    // ============================================================
    // NOTIFIKASI OBSERVASI KRITIS FUNCTIONS
    // ============================================================

    public static function getObservasiKritis($limit = 20) {
        global $mysqli;
        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'observasi_lapangan'");
            if (!$check || $check->num_rows === 0) return [];
            $limit = intval($limit);
            $q = "SELECT ol.*, p.nama_perkebunan, p.jenis_komoditas, p.daerah
                  FROM observasi_lapangan ol
                  JOIN perkebunan p ON ol.perkebunan_id = p.id
                  WHERE ol.tingkat_keparahan = 'tinggi'
                  ORDER BY ol.tanggal_observasi DESC, ol.created_at DESC
                  LIMIT $limit";
            $result = $mysqli->query($q);
            $rows = [];
            if ($result) while ($r = $result->fetch_assoc()) $rows[] = $r;
            return $rows;
        } catch (Exception $e) { return []; }
    }

    public static function countObservasiKritisAktif() {
        global $mysqli;
        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'observasi_lapangan'");
            if (!$check || $check->num_rows === 0) return 0;
            $result = $mysqli->query("SELECT COUNT(*) as cnt FROM observasi_lapangan WHERE tingkat_keparahan='tinggi' AND status='baru'");
            if ($result) { $row = $result->fetch_assoc(); return (int)($row['cnt'] ?? 0); }
            return 0;
        } catch (Exception $e) { return 0; }
    }

    public static function updateObservasiStatus($id, $status) {
        global $mysqli;
        try {
            $id = intval($id);
            $s = $mysqli->real_escape_string($status);
            return $mysqli->query("UPDATE observasi_lapangan SET status='$s' WHERE id=$id");
        } catch (Exception $e) { return false; }
    }

    // ============================================================
    // FUNGSI RIWAYAT DISTRIBUSI BANTUAN
    // ============================================================
    
    public static function addDistribusiBantuan($data) {
        global $mysqli;
        if (!defined('USE_MYSQL') || !USE_MYSQL || !$mysqli) {
            if (!isset($_SESSION['distribusi_bantuan_session'])) {
                $_SESSION['distribusi_bantuan_session'] = [];
            }
            $id = count($_SESSION['distribusi_bantuan_session']) + 1;
            $new_data = [
                'id' => $id,
                'perkebunan_id' => intval($data['perkebunan_id'] ?? 0),
                'jenis_bantuan' => $data['jenis_bantuan'] ?? '',
                'tanggal_bantuan' => $data['tanggal_bantuan'] ?? date('Y-m-d'),
                'jumlah_bantuan' => $data['jumlah_bantuan'] ?? '',
                'status_penyaluran' => $data['status_penyaluran'] ?? 'direncanakan',
                'diberikan_oleh' => $data['diberikan_oleh'] ?? 'Admin',
                'created_at' => date('Y-m-d H:i:s')
            ];
            $_SESSION['distribusi_bantuan_session'][] = $new_data;
            return $id;
        }
        try {
            $perkebunan_id = intval($data['perkebunan_id'] ?? 0);
            $jenis_bantuan = $mysqli->real_escape_string($data['jenis_bantuan'] ?? '');
            $tanggal_bantuan = $mysqli->real_escape_string($data['tanggal_bantuan'] ?? date('Y-m-d'));
            $jumlah_bantuan = $mysqli->real_escape_string($data['jumlah_bantuan'] ?? '');
            $status_penyaluran = $mysqli->real_escape_string($data['status_penyaluran'] ?? 'direncanakan');
            $diberikan_oleh = $mysqli->real_escape_string($data['diberikan_oleh'] ?? 'Admin');
            
            $q = "INSERT INTO distribusi_bantuan (perkebunan_id, jenis_bantuan, tanggal_bantuan, jumlah_bantuan, status_penyaluran, diberikan_oleh) 
                  VALUES ($perkebunan_id, '$jenis_bantuan', '$tanggal_bantuan', '$jumlah_bantuan', '$status_penyaluran', '$diberikan_oleh')";
            if ($mysqli->query($q)) {
                return $mysqli->insert_id;
            }
            return false;
        } catch (Exception $e) {
            return false;
        }
    }
    
    public static function getDistribusiBantuanByPerkebunan($perkebunan_id) {
        global $mysqli;
        $perkebunan_id = intval($perkebunan_id);
        if (!defined('USE_MYSQL') || !USE_MYSQL || !$mysqli) {
            $rows = [];
            if (isset($_SESSION['distribusi_bantuan_session'])) {
                foreach ($_SESSION['distribusi_bantuan_session'] as $b) {
                    if (intval($b['perkebunan_id']) === $perkebunan_id) {
                        $rows[] = $b;
                    }
                }
            }
            usort($rows, function($a, $b) {
                return strcmp($b['tanggal_bantuan'], $a['tanggal_bantuan']);
            });
            return $rows;
        }
        try {
            $q = "SELECT * FROM distribusi_bantuan WHERE perkebunan_id = $perkebunan_id ORDER BY tanggal_bantuan DESC, created_at DESC";
            $result = $mysqli->query($q);
            $rows = [];
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $rows[] = $row;
                }
            }
            return $rows;
        } catch (Exception $e) {
            return [];
        }
    }
    
    public static function getAllDistribusiBantuan() {
        global $mysqli;
        if (!defined('USE_MYSQL') || !USE_MYSQL || !$mysqli) {
            $rows = [];
            if (isset($_SESSION['distribusi_bantuan_session'])) {
                $dummy_perkebunans = [
                    1 => ['nama_perkebunan' => 'Perkebunan Kelapa Kaima', 'jenis_komoditas' => 'Kelapa', 'daerah' => 'Minahasa Utara'],
                    2 => ['nama_perkebunan' => 'Perkebunan Cengkeh Ranoyapo', 'jenis_komoditas' => 'Cengkeh', 'daerah' => 'Minahasa Tenggara'],
                    3 => ['nama_perkebunan' => 'Perkebunan Pala Sangihe', 'jenis_komoditas' => 'Pala', 'daerah' => 'Kepulauan Sangihe']
                ];
                
                foreach ($_SESSION['distribusi_bantuan_session'] as $b) {
                    $pid = intval($b['perkebunan_id']);
                    $p_info = $dummy_perkebunans[$pid] ?? ['nama_perkebunan' => 'Perkebunan #' . $pid, 'jenis_komoditas' => 'Komoditas', 'daerah' => 'Sulut'];
                    
                    $row = $b;
                    $row['nama_perkebunan'] = $p_info['nama_perkebunan'];
                    $row['jenis_komoditas'] = $p_info['jenis_komoditas'];
                    $row['daerah'] = $p_info['daerah'];
                    $rows[] = $row;
                }
            }
            usort($rows, function($a, $b) {
                return strcmp($b['tanggal_bantuan'], $a['tanggal_bantuan']);
            });
            return $rows;
        }
        try {
            $q = "SELECT db.*, p.nama_perkebunan, p.jenis_komoditas, p.daerah 
                  FROM distribusi_bantuan db
                  JOIN perkebunan p ON db.perkebunan_id = p.id
                  ORDER BY db.tanggal_bantuan DESC, db.created_at DESC";
            $result = $mysqli->query($q);
            $rows = [];
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $rows[] = $row;
                }
            }
            return $rows;
        } catch (Exception $e) {
            return [];
        }
    }

    public static function updateStatusDistribusiBantuan($id, $status) {
        global $mysqli;
        $id = intval($id);
        if (!defined('USE_MYSQL') || !USE_MYSQL || !$mysqli) {
            if (isset($_SESSION['distribusi_bantuan_session'])) {
                foreach ($_SESSION['distribusi_bantuan_session'] as &$b) {
                    if (intval($b['id']) === $id) {
                        $b['status_penyaluran'] = $status;
                        return true;
                    }
                }
            }
            return false;
        }
        try {
            $status = $mysqli->real_escape_string($status);
            $q = "UPDATE distribusi_bantuan SET status_penyaluran = '$status' WHERE id = $id";
            return $mysqli->query($q);
        } catch (Exception $e) {
            return false;
        }
    }

    // ============================================================
    // MODUL KENDALA PETUGAS - FUNGSI MANAJEMEN LAPORAN
    // ============================================================

    /**
     * Ambil semua observasi/kendala untuk petugas.
     * Penugasan langsung dari Admin (status 'baru' tanpa foto / 'dikerjakan' / 'selesai') akan LANGSUNG TAMPIL.
     * Laporan dari Petugas ke Admin (status 'baru' DENGAN foto real-time) akan disembunyikan sampai diverifikasi & dikembalikan oleh Admin.
     */
    public static function getAllObservasiForPetugas($petugas_id, $status_filter = null) {
        global $mysqli;
        $petugas_id = intval($petugas_id);

        $user = self::getUserById($petugas_id);
        $daerah = $user['daerah'] ?? '';
        $daerah_sql = $daerah ? $mysqli->real_escape_string($daerah) : '';

        $query = "SELECT ol.*, p.nama_perkebunan, p.daerah, p.jenis_komoditas, p.luas_area,
                         p.status_lahan, p.pemilik_nama, p.pemilik_kontak, p.kepemilikan
                  FROM observasi_lapangan ol
                  JOIN perkebunan p ON ol.perkebunan_id = p.id
                  WHERE (ol.petugas_id = $petugas_id";

        if ($daerah_sql) {
            $query .= " OR (ol.petugas_id IS NULL AND p.daerah = '$daerah_sql')";
        }
        $query .= ") AND NOT (ol.status = 'baru' AND ol.foto IS NOT NULL AND ol.foto != '')";

        if ($status_filter && in_array($status_filter, ['baru','dikerjakan','selesai'])) {
            $status_filter = $mysqli->real_escape_string($status_filter);
            $query .= " AND ol.status = '$status_filter'";
        }
        $query .= " ORDER BY FIELD(ol.status,'baru','dikerjakan','selesai'), ol.tanggal_observasi DESC";
        $result = $mysqli->query($query);
        $data = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) { $data[] = $row; }
        }
        return $data;
    }

    /**
     * Hitung laporan baru dari petugas (untuk badge admin)
     */
    public static function countLaporanPetugasBaru($daerah = null) {
        global $mysqli;
        try {
            $check = $mysqli->query("SHOW TABLES LIKE 'observasi_lapangan'");
            if (!$check || $check->num_rows === 0) return 0;

            $where = "WHERE ol.status = 'baru' AND ol.foto IS NOT NULL AND ol.foto != ''";
            if ($daerah) {
                $daerah = $mysqli->real_escape_string($daerah);
                $where .= " AND p.daerah = '$daerah'";
            }
            $res = $mysqli->query("SELECT COUNT(*) as total FROM observasi_lapangan ol JOIN perkebunan p ON ol.perkebunan_id = p.id $where");
            if ($res && $row = $res->fetch_assoc()) {
                return intval($row['total']);
            }
            return 0;
        } catch (Exception $e) { return 0; }
    }

    /**
     * Update status & catatan laporan petugas oleh Admin
     */
    public static function updateLaporanPetugasStatus($id, $status, $catatan_admin = '', $petugas_id = null, $petugas_nama = null) {
        global $mysqli;
        $id = intval($id);
        $status = $mysqli->real_escape_string($status);
        $catatan_admin = $mysqli->real_escape_string($catatan_admin);
        
        $extra = "";
        if ($catatan_admin !== '') {
            $extra .= ", keterangan_selesai = '$catatan_admin'";
        }
        if ($petugas_id !== null && $petugas_id > 0) {
            $pid = intval($petugas_id);
            $extra .= ", petugas_id = $pid";
        }
        if ($petugas_nama !== null && $petugas_nama !== '') {
            $pn = $mysqli->real_escape_string($petugas_nama);
            $extra .= ", petugas_nama = '$pn'";
        }
        if ($status === 'selesai') {
            $today = date('Y-m-d');
            $extra .= ", tanggal_selesai = '$today'";
        }

        $query = "UPDATE observasi_lapangan SET status = '$status' $extra WHERE id = $id";
        return $mysqli->query($query);
    }

    /**
     * Ambil semua observasi/kendala dari semua perkebunan (untuk admin)
     */
    public static function getAllObservasiWithPerkebunan($limit = 100) {
        global $mysqli;
        $limit = intval($limit);
        try {
            $query = "SELECT ol.*, p.nama_perkebunan, p.daerah, p.jenis_komoditas, p.kepemilikan,
                             u.nama_lengkap AS nama_petugas_user
                      FROM observasi_lapangan ol
                      JOIN perkebunan p ON ol.perkebunan_id = p.id
                      LEFT JOIN users u ON ol.petugas_id = u.id
                      ORDER BY FIELD(ol.status,'baru','dikerjakan','selesai'),
                               ol.tanggal_observasi DESC
                      LIMIT $limit";
            $result = $mysqli->query($query);
            $data = [];
            if ($result) {
                while ($row = $result->fetch_assoc()) { $data[] = $row; }
            }
            return $data;
        } catch (Exception $e) { return []; }
    }

    /**
     * Terima laporan kendala: ubah status dari 'baru' ke 'dikerjakan'
     */
    public static function acceptObservasi($id, $petugas_id = null) {
        global $mysqli;
        $id = intval($id);
        $today = date('Y-m-d');
        $extra = "";
        if ($petugas_id) {
            $petugas_id = intval($petugas_id);
            $extra = ", petugas_id = $petugas_id";
        }
        $query = "UPDATE observasi_lapangan
                  SET status = 'dikerjakan', tanggal_diterima = '$today' $extra
                  WHERE id = $id AND status = 'baru'";
        return $mysqli->query($query);
    }

    /**
     * Selesaikan laporan dengan detail lengkap (foto bukti, jenis tindakan, kondisi akhir)
     */
    public static function completeObservasiDetail($id, $data) {
        global $mysqli;
        $id = intval($id);
        $tanggal_selesai = $mysqli->real_escape_string($data['tanggal_selesai']);
        $keterangan_selesai = $mysqli->real_escape_string($data['keterangan_selesai'] ?? '');
        $jenis_tindakan = $mysqli->real_escape_string($data['jenis_tindakan'] ?? '');
        $kondisi_akhir_val = $data['kondisi_akhir'] ?? 'baik';
        if (!in_array($kondisi_akhir_val, ['baik','cukup_baik','perlu_tindak_lanjut'])) {
            $kondisi_akhir_val = 'baik';
        }
        $kondisi_akhir = $mysqli->real_escape_string($kondisi_akhir_val);
        $foto_penyelesaian = !empty($data['foto_penyelesaian']) ?
            "'" . $mysqli->real_escape_string($data['foto_penyelesaian']) . "'" : "NULL";
        $query = "UPDATE observasi_lapangan
                  SET status = 'selesai',
                      tanggal_selesai = '$tanggal_selesai',
                      keterangan_selesai = '$keterangan_selesai',
                      jenis_tindakan = '$jenis_tindakan',
                      kondisi_akhir = '$kondisi_akhir',
                      foto_penyelesaian = $foto_penyelesaian
                  WHERE id = $id";
        return $mysqli->query($query);
    }

    /**
     * Statistik kendala untuk dashboard petugas
     */
    public static function getKendalaStatsForPetugas($petugas_id) {
        global $mysqli;
        $petugas_id = intval($petugas_id);
        $stats = ['baru' => 0, 'dikerjakan' => 0, 'selesai' => 0, 'tinggi' => 0, 'total' => 0];
        try {
            $user = self::getUserById($petugas_id);
            $daerah = $user['daerah'] ?? '';
            $daerah_sql = $daerah ? $mysqli->real_escape_string($daerah) : '';

            $query = "SELECT ol.status, ol.tingkat_keparahan, COUNT(*) as jml
                      FROM observasi_lapangan ol
                      JOIN perkebunan p ON ol.perkebunan_id = p.id
                      WHERE (ol.petugas_id = $petugas_id";
            if ($daerah_sql) {
                $query .= " OR (ol.petugas_id IS NULL AND p.daerah = '$daerah_sql')";
            }
            $query .= ") AND NOT (ol.status = 'baru' AND ol.foto IS NOT NULL AND ol.foto != '')
                      GROUP BY ol.status, ol.tingkat_keparahan";
            $result = $mysqli->query($query);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $s = $row['status'];
                    if (isset($stats[$s])) $stats[$s] += intval($row['jml']);
                    $stats['total'] += intval($row['jml']);
                    if ($row['tingkat_keparahan'] === 'tinggi') {
                        $stats['tinggi'] += intval($row['jml']);
                    }
                }
            }
        } catch (Exception $e) {}
        return $stats;
    }

    /**
     * Ambil laporan terbaru yang dikembalikan/ditugaskan oleh admin ke petugas
     */
    public static function getKendalaBaruForPetugas($petugas_id, $limit = 5) {
        global $mysqli;
        $petugas_id = intval($petugas_id);
        $limit = intval($limit);
        try {
            $user = self::getUserById($petugas_id);
            $daerah = $user['daerah'] ?? '';
            $daerah_sql = $daerah ? $mysqli->real_escape_string($daerah) : '';

            $query = "SELECT ol.id, ol.perkebunan_id, ol.tanggal_observasi,
                             ol.tipe_observasi, ol.tingkat_keparahan, ol.deskripsi,
                             p.nama_perkebunan, p.daerah
                      FROM observasi_lapangan ol
                      JOIN perkebunan p ON ol.perkebunan_id = p.id
                      WHERE (ol.petugas_id = $petugas_id";
            if ($daerah_sql) {
                $query .= " OR (ol.petugas_id IS NULL AND p.daerah = '$daerah_sql')";
            }
            $query .= ") AND ol.status = 'baru' AND (ol.foto IS NULL OR ol.foto = '')
                      ORDER BY ol.tanggal_observasi DESC LIMIT $limit";
            $result = $mysqli->query($query);
            $data = [];
            if ($result) {
                while ($row = $result->fetch_assoc()) { $data[] = $row; }
            }
            return $data;
        } catch (Exception $e) { return []; }
    }

    /**
     * Tambah laporan kendala langsung dari form perkebunan
     * Dipanggil dari sig-handler.php action 'add_kendala_perkebunan'
     */
    public static function addKendalaPerkebunan($perkebunan_id, $data) {
        global $mysqli;
        $perkebunan_id = intval($perkebunan_id);
        $tipe = $mysqli->real_escape_string($data['tipe_observasi'] ?? 'kendala');
        $deskripsi = $mysqli->real_escape_string($data['deskripsi'] ?? '');
        $keparahan = in_array($data['tingkat_keparahan'] ?? '', ['tinggi','sedang','rendah'])
            ? $mysqli->real_escape_string($data['tingkat_keparahan']) : 'sedang';
        $rekomendasi = $mysqli->real_escape_string($data['rekomendasi'] ?? '');
        $petugas_id = !empty($data['petugas_id']) ? intval($data['petugas_id']) : null;
        $petugas_nama = $mysqli->real_escape_string($data['petugas_nama'] ?? '');
        $tanggal = date('Y-m-d');
        $petugas_id_sql = $petugas_id ? $petugas_id : 'NULL';
        // Ambil koordinat perkebunan sebagai lokasi default observasi
        $lat = 0; $lng = 0;
        $coords = self::getKoordinatPerkebunan($perkebunan_id);
        if (!empty($coords)) { $lat = floatval($coords[0]['latitude']); $lng = floatval($coords[0]['longitude']); }
        $query = "INSERT INTO observasi_lapangan
                  (perkebunan_id, tanggal_observasi, latitude, longitude, koordinat,
                   tipe_observasi, deskripsi, tingkat_keparahan, rekomendasi,
                   petugas_id, petugas_nama, status)
                  VALUES ($perkebunan_id, '$tanggal', $lat, $lng, POINT($lng, $lat),
                          '$tipe', '$deskripsi', '$keparahan', '$rekomendasi',
                          $petugas_id_sql, '$petugas_nama', 'baru')";
        if ($mysqli->query($query)) {
            return $mysqli->insert_id;
        }
        return false;
    }

    public static function salurkanBantuan($id, $foto_url, $jumlah_bantuan = null, $tanggal_bantuan = null) {
        global $mysqli;
        $id = intval($id);
        if (!defined('USE_MYSQL') || !USE_MYSQL || !$mysqli) {
            if (isset($_SESSION['distribusi_bantuan_session'])) {
                foreach ($_SESSION['distribusi_bantuan_session'] as &$b) {
                    if (intval($b['id']) === $id) {
                        $b['status_penyaluran'] = 'disalurkan';
                        $b['bukti_foto'] = $foto_url;
                        if ($jumlah_bantuan) $b['jumlah_bantuan'] = $jumlah_bantuan;
                        if ($tanggal_bantuan) $b['tanggal_bantuan'] = $tanggal_bantuan;
                        return true;
                    }
                }
            }
            return false;
        }
        try {
            $foto_url = $mysqli->real_escape_string($foto_url);
            $extra = "";
            if ($jumlah_bantuan) {
                $jumlah_bantuan = $mysqli->real_escape_string($jumlah_bantuan);
                $extra .= ", jumlah_bantuan = '$jumlah_bantuan'";
            }
            if ($tanggal_bantuan) {
                $tanggal_bantuan = $mysqli->real_escape_string($tanggal_bantuan);
                $extra .= ", tanggal_bantuan = '$tanggal_bantuan'";
            }
            $q = "UPDATE distribusi_bantuan 
                  SET status_penyaluran = 'disalurkan', bukti_foto = '$foto_url' $extra 
                  WHERE id = $id";
            return $mysqli->query($q);
        } catch (Exception $e) {
            return false;
        }
    }
}
}

if (class_exists('DatabaseMySQL')) {
    DatabaseMySQL::init();
}
?>
