<?php
/**
 * Project: Micro2Media Board
 * Version: 3.3
 */
require_once 'storage.php';

class ProjectManager {
    private $storage;
    public $config;

    public function __construct() {
        $this->storage = new Storage();
        $this->config = $this->storage->load('config') ?: [
            'workflow' => ['NEW', 'ONGOING', 'DONE'],
            'priorities' => ['Low', 'Medium', 'High', 'Critical'],
            'priority_map' => ['Critical' => 0, 'High' => 1, 'Medium' => 2, 'Low' => 3],
            'status_map' => ['NEW' => 0, 'ONGOING' => 1, 'DONE' => 2]
        ];
    }

    // --- MISSING METHOD RESTORED ---
    public function getIssue($id) {
        $issues = $this->storage->load('issues') ?: [];
        return $issues[$id] ?? null;
    }

    public function getIssues($search = '', $sortBy = 'Priority', $filters = []) {
        $issues = $this->storage->load('issues') ?: [];
        
        if (!empty($search)) {
            $issues = array_filter($issues, fn($i) => str_contains(strtolower($i['Title'].($i['Description']??'')), strtolower($search)));
        }
        if (!empty($filters['Priority'])) $issues = array_filter($issues, fn($i) => $i['Priority'] === $filters['Priority']);
        if (!empty($filters['Status'])) $issues = array_filter($issues, fn($i) => $i['Status'] === $filters['Status']);
        if (!empty($filters['Late'])) {
            $issues = array_filter($issues, fn($i) => !empty($i['DueDate']) && strtotime($i['DueDate']) < time() && $i['Status'] !== 'DONE');
        }

        uasort($issues, function($a, $b) use ($sortBy) {
            if ($sortBy === 'Priority') return $this->config['priority_map'][$a['Priority'] ?? 'Low'] <=> $this->config['priority_map'][$b['Priority'] ?? 'Low'];
            return strnatcasecmp($a[$sortBy] ?? '', $b[$sortBy] ?? '');
        });
        return $issues;
    }

    public function getStats() {
        $issues = $this->storage->load('issues') ?: [];
        $stats = ['status' => [], 'priority' => [], 'total' => count($issues), 'evolution' => []];
        foreach ($issues as $i) {
            @$stats['status'][$i['Status']]++;
            @$stats['priority'][$i['Priority']]++;
            $date = $i['CreatedAt'] ?? date('Y-m-d');
            @$stats['evolution'][$date]++;
        }
        ksort($stats['evolution']);
        return $stats;
    }

    public function saveIssue($data) {
        $issues = $this->storage->load('issues') ?: [];
        $id = !empty($data['id']) ? $data['id'] : 'T-'.strtoupper(substr(uniqid(), -4));
        
        $issues[$id] = [
            'id' => $id,
            'Title' => htmlspecialchars($data['Title']),
            'Description' => htmlspecialchars($data['Description']),
            'Priority' => $data['Priority'],
            'Status' => $data['Status'],
            'DueDate' => $data['DueDate'] ?? '',
            'Labels' => htmlspecialchars($data['Labels'] ?? ''),
            'CreatedAt' => $issues[$id]['CreatedAt'] ?? date('Y-m-d'),
            'comments' => $issues[$id]['comments'] ?? []
        ];
        
        $this->storage->save('issues', $issues);
        return $id;
    }

    public function deleteTask($id) {
        $issues = $this->storage->load('issues');
        if (isset($issues[$id])) {
            unset($issues[$id]);
            $this->storage->save('issues', $issues);
        }
    }

    public function updateStatus($id, $status) {
        $issues = $this->storage->load('issues');
        if (isset($issues[$id])) { 
            $issues[$id]['Status'] = $status; 
            return $this->storage->save('issues', $issues);
        }
        return false;
    }

    public function getPendingUsers() {
        $users = $this->storage->load('user_accounts') ?: [];
        return array_filter($users, fn($u) => ($u['status'] ?? '') === 'pending');
    }

    public function approveUser($email) {
        $users = $this->storage->load('user_accounts');
        if (isset($users[$email])) { 
            $users[$email]['status'] = 'active'; 
            $this->storage->save('user_accounts', $users); 
        }
    }
}