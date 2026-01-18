<?php
session_start();

class AppCore {
    public static function getService($service, $organizationId = null) {
        $serviceName = ucfirst(strtolower($service)) . "Service";
        $path = __DIR__ . "/services/{$serviceName}.php";
        if(!file_exists($path)) throw new Exception("Service $serviceName missing.");
        require_once $path;
        
        // Get organization_id from session if not provided
        if ($organizationId === null && isset($_SESSION['user'])) {
            $user = $_SESSION['user'];
            // Admin sees all data (pass null)
            if (($user['account_type'] ?? '') === 'admin' || ($user['role'] ?? '') === 'ADMIN') {
                $organizationId = null; // Admin sees all
            } elseif (($user['account_type'] ?? '') === 'organization') {
                $organizationId = $user['id'];
            } elseif (($user['account_type'] ?? '') === 'member') {
                $organizationId = $user['organization_id'] ?? '';
            }
        }
        
        return new $serviceName($organizationId);
    }
    
    public static function render($view, $data = []) {
        // This 'extract' is the key: it turns ['tasks' => $tasks] into a real $tasks variable
        extract($data);
        
        $layoutPath = __DIR__ . "/themes/startbootstrap-sb-admin-2-gh-pages/theme_wrapper.php";
        if (!file_exists($layoutPath)) {
            die("Critical Error: theme_wrapper.php missing in theme folder.");
        }
        include $layoutPath;
    }
}