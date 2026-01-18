<?php
/**
 * Project: Micro2Media Board
 * Version: 1.1
 * File: storage.php
 */

class Storage {
    private $dir = 'data/';

    public function __construct() {
        if (!is_dir($this->dir)) {
            mkdir($this->dir, 0777, true);
        }
    }

    public function save($collection, $data) {
        file_put_contents($this->dir . $collection . '.json', json_encode($data, JSON_PRETTY_PRINT));
    }

    public function load($collection) {
        $file = $this->dir . $collection . '.json';
        if (!file_exists($file)) return [];
        return json_decode(file_get_contents($file), true) ?: [];
    }
}