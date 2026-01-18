<?php
/**
 * Project: Micro2Media Board
 * Version: 2.2
 * File: auth.php
 */
require_once 'storage.php';

class Auth {
    private $storage;
    public function __construct() {
        $this->storage = new Storage();
    }

    public function login($email, $password) {
        if (session_status() === PHP_SESSION_NONE) session_start();

        // Admin hardcoded credentials
        if ($email === 'admin@micro2media.com' && $password === 'Ares34!@#') {
            $_SESSION['user'] = [
                'email' => $email, 
                'role' => 'admin', 
                'status' => 'active', 
                'name' => 'System Admin'
            ];
            return true;
        }

        $users = $this->storage->load('user_accounts');
        if (isset($users[$email]) && password_verify($password, $users[$email]['password'])) {
            if ($users[$email]['status'] !== 'active') return 'pending';
            
            $_SESSION['user'] = $users[$email];
            $_SESSION['user']['email'] = $email; // Ensure email is in the array
            return true;
        }
        return false;
    }

    public function register($name, $email, $password, $role) {
        $users = $this->storage->load('user_accounts');
        if (isset($users[$email])) return false;
        
        $users[$email] = [
            'name' => htmlspecialchars($name),
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => ($role === 'developer') ? 'developer' : 'client',
            'status' => 'pending'
        ];
        $this->storage->save('user_accounts', $users);
        return true;
    }

    public static function check() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        return (isset($_SESSION['user']) && is_array($_SESSION['user']));
    }

    public static function isAdmin() {
        return (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin');
    }
}