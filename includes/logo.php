<?php
class LogoManager {
    private $logoPath;
    
    public function __construct() {
        $this->logoPath = __DIR__ . '/../assets/logo.png';
    }
    
    public function render() {
        if (!file_exists($this->logoPath)) {
            return null;
        }
        
        ob_start();
        readfile($this->logoPath);
        return ob_get_clean();
    }
    
    public function getBase64() {
        if (!file_exists($this->logoPath)) {
            return null;
        }
        
        $imageData = file_get_contents($this->logoPath);
        return 'data:image/png;base64,' . base64_encode($imageData);
    }
}

$logoManager = new LogoManager();
?>