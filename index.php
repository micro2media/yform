<?php
require_once 'core.php';
$taskService = AppCore::getService('task');

$action = $_REQUEST['action'] ?? null;
$view = $_GET['view'] ?? 'dashboard';
$id = $_REQUEST['id'] ?? ($_POST['id'] ?? null);

// 1. Authentication & Logout
if ($action === 'login') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Admin hardcoded credentials
    if ($username === 'admin' && $password === 'ares34seli44') {
        $_SESSION['user'] = ['id' => 'admin', 'name' => 'System Admin', 'role' => 'ADMIN', 'account_type' => 'admin'];
        header("Location: index.php"); exit;
    }
    
    // Check user accounts
    $userService = AppCore::getService('user');
    $users = $userService->getAll();
    
    foreach($users as $user) {
        $userIdentifier = $user['email'] ?? $user['username'] ?? '';
        if ($userIdentifier === $username || $userIdentifier === $username . '@micro2media.com') {
            if (isset($user['password']) && password_verify($password, $user['password'])) {
                $_SESSION['user'] = $user;
                $_SESSION['user']['id'] = $user['id'] ?? $username;
                // Ensure organization_id is set for members
                if (($user['account_type'] ?? '') === 'member' && empty($_SESSION['user']['organization_id'])) {
                    $_SESSION['user']['organization_id'] = $user['organization_id'] ?? '';
                }
                header("Location: index.php"); exit;
            }
        }
    }
    
    header("Location: index.php?view=login&error=" . urlencode("Invalid username or password.")); exit;
}

if ($action === 'register') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    $accountType = $_POST['account_type'] ?? '';
    
    if (empty($name) || empty($email) || empty($password) || empty($accountType)) {
        header("Location: index.php?view=login&signup=1&error=" . urlencode("All fields are required.")); exit;
    }
    
    if ($password !== $passwordConfirm) {
        header("Location: index.php?view=login&signup=1&error=" . urlencode("Passwords do not match.")); exit;
    }
    
    if (strlen($password) < 6) {
        header("Location: index.php?view=login&signup=1&error=" . urlencode("Password must be at least 6 characters.")); exit;
    }
    
    $userService = AppCore::getService('user');
    $users = $userService->getAll();
    
    // Check if email already exists
    foreach($users as $user) {
        if (($user['email'] ?? '') === $email) {
            header("Location: index.php?view=login&signup=1&error=" . urlencode("Email already registered.")); exit;
        }
    }
    
    // Create new user
    $userId = 'U-' . strtoupper(substr(uniqid(), -6));
    $newUser = [
        'id' => $userId,
        'name' => $name,
        'email' => $email,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'account_type' => $accountType,
        'role' => $accountType === 'organization' ? 'ORGANIZATION' : 'MEMBER',
        'status' => 'active',
        'created_at' => date('Y-m-d H:i:s'),
        'organization_id' => $accountType === 'organization' ? $userId : ($_POST['organization_id'] ?? '')
    ];
    
    // If member, need to link to organization
    if ($accountType === 'member' && empty($newUser['organization_id'])) {
        header("Location: index.php?view=login&signup=1&error=" . urlencode("Members must select an organization.")); exit;
    }
    
    $users[] = $newUser;
    file_put_contents(__DIR__ . '/data/users.json', json_encode($users, JSON_PRETTY_PRINT));
    
    header("Location: index.php?view=login&success=" . urlencode("Account created successfully! Please login.")); exit;
}

if ($action === 'logout') {
    // Clear all session data
    $_SESSION = array();
    
    // Destroy the session cookie if it exists
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy the session
    session_destroy();
    
    // Start a new session
    session_start();
    
    // Redirect to login page
    header("Location: index.php?view=login");
    exit;
}

// Form Actions
if ($action === 'save_form') {
    // Validate form title
    if (empty($_POST['title']) || trim($_POST['title']) === '') {
        $errorMsg = urlencode("Form Title is required. Please enter a title before saving.");
        if (!empty($_POST['id'])) {
            header("Location: index.php?view=form_builder&id=" . urlencode($_POST['id']) . "&error=" . $errorMsg); exit;
        } else {
            header("Location: index.php?view=form_builder&error=" . $errorMsg); exit;
        }
    }
    
    $formService = AppCore::getService('form');
    
    // Debug: Log what we're saving
    error_log("Saving form - ID: " . ($_POST['id'] ?? 'NEW') . ", Title: " . ($_POST['title'] ?? '') . ", Fields: " . (isset($_POST['fields']) ? (is_string($_POST['fields']) ? 'STRING' : 'ARRAY') : 'NOT SET'));
    
    $formId = $formService->persist($_POST);
    header("Location: index.php?view=form_builder&id=" . $formId . "&success=" . urlencode("Form saved successfully!")); exit;
}

if ($action === 'save_confirmation_settings') {
    // Save only confirmation settings without submitting entire form
    $formService = AppCore::getService('form');
    $formId = $_POST['id'] ?? '';
    
    if (empty($formId)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Form ID is required']);
        exit;
    }
    
    $form = $formService->getOne($formId);
    if (!$form) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Form not found']);
        exit;
    }
    
    // Update only confirmation settings
    $form['confirmation_page'] = $_POST['confirmation_page'] ?? '';
    $form['confirmation_redirect_url'] = $_POST['confirmation_redirect_url'] ?? '';
    
    $formService->persist($form);
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Confirmation settings saved']);
    exit;
}

if ($action === 'save_conditional_logic') {
    // Save only conditional logic settings without submitting entire form
    $formService = AppCore::getService('form');
    $formId = $_POST['id'] ?? '';
    
    if (empty($formId)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Form ID is required']);
        exit;
    }
    
    $form = $formService->getOne($formId);
    if (!$form) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Form not found']);
        exit;
    }
    
    // Update only conditional logic settings
    $conditionalLogic = $_POST['conditional_logic'] ?? '[]';
    // Decode if it's a JSON string
    if (is_string($conditionalLogic)) {
        $decoded = json_decode($conditionalLogic, true);
        $form['conditional_logic'] = (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) ? $decoded : [];
    } else {
        $form['conditional_logic'] = is_array($conditionalLogic) ? $conditionalLogic : [];
    }
    
    $formService->persist($form);
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Conditional logic saved']);
    exit;
}

if ($action === 'delete_form') {
    $formService = AppCore::getService('form');
    $formService->delete($id);
    header("Location: index.php?view=forms"); exit;
}

// Form embed view - public access
if ($view === 'form_embed') {
    $formService = AppCore::getService('form');
    $form = $formService->getOne($id);
    if (!$form) {
        die('Form not found');
    }
    include 'views/form_embed.php';
    exit;
}

// Form submission handler - creates task from form entry
if ($action === 'submit_form') {
    $formService = AppCore::getService('form');
    $form = $formService->getOne($_POST['form_id'] ?? '');
    
    if (!$form) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Form not found']);
        exit;
    }
    
    // Collect form data
    $entryData = [];
    foreach ($_POST as $key => $value) {
        if ($key !== 'form_id' && $key !== 'action') {
            $entryData[$key] = $value;
        }
    }
    
    // Save form entry
    $entryService = AppCore::getService('entry');
    $entryId = $entryService->persist([
        'form_id' => $form['id'],
        'form_title' => $form['title'] ?? '',
        'data' => $entryData,
        'submitted_at' => date('Y-m-d H:i:s')
    ]);
    
    // Create task if entry type is set
    $taskCreated = false;
    if (!empty($form['entry_type'])) {
        $taskService = AppCore::getService('task');
        
        // Generate task title from form data
        $taskTitle = $form['title'] . ' - Entry';
        if (!empty($entryData)) {
            $firstField = reset($entryData);
            if (is_string($firstField) && strlen($firstField) > 0) {
                $taskTitle = substr($firstField, 0, 50);
            }
        }
        
        // Build description with field labels
        $formFields = $form['fields'] ?? [];
        if (is_string($formFields)) {
            $formFields = json_decode($formFields, true) ?: [];
        }
        
        // Helper function to get field label by name
        function getFieldLabelByName($fields, $fieldName) {
            if (!is_array($fields)) return $fieldName;
            foreach ($fields as $field) {
                if (isset($field['name']) && $field['name'] === $fieldName) {
                    return $field['label'] ?? $fieldName;
                }
                if (isset($field['fields']) && is_array($field['fields'])) {
                    $label = getFieldLabelByName($field['fields'], $fieldName);
                    if ($label !== $fieldName) {
                        return $label;
                    }
                }
            }
            return $fieldName;
        }
        
        $descriptionParts = [];
        foreach ($entryData as $key => $value) {
            $fieldLabel = getFieldLabelByName($formFields, $key);
            $descriptionParts[] = $fieldLabel . ' (' . $key . '): ' . (is_string($value) ? $value : json_encode($value));
        }
        $description = implode("\n", $descriptionParts);
        
        $taskData = [
            'title' => $taskTitle,
            'task_type' => $form['entry_type'],
            'description' => $description,
            'status' => 'NEW',
            'priority' => 'MEDIUM',
            'created_at' => date('Y-m-d'),
            'form_id' => $form['id'],
            'entry_id' => $entryId,
            'form_entry_data' => $entryData
        ];
        
        try {
            $taskId = $taskService->persist($taskData);
            $taskCreated = true;
        } catch (Exception $e) {
            error_log('Error creating task from form: ' . $e->getMessage());
            $taskCreated = false;
        }
    }
    
    // Return confirmation page or success message
    $confirmationPage = $form['confirmation_page'] ?? '<h2>Thank you!</h2><p>Your form has been submitted successfully.</p>';
    $redirectUrl = $form['confirmation_redirect_url'] ?? '';
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Form submitted successfully',
        'task_created' => $taskCreated,
        'entry_id' => $entryId,
        'confirmation' => $confirmationPage,
        'redirect_url' => $redirectUrl
    ]);
    exit;
}

// Entry Actions
if ($action === 'delete_entry') {
    $entryService = AppCore::getService('entry');
    $entryService->delete($id);
    $formId = $_GET['form_id'] ?? '';
    header("Location: index.php?view=form_entries&form_id=" . urlencode($formId) . "&success=" . urlencode("Entry deleted successfully!")); exit;
}

if ($action === 'bulk_delete_entries') {
    $entryService = AppCore::getService('entry');
    $entryIds = $_POST['entry_ids'] ?? [];
    if (!empty($entryIds)) {
        $entryService->deleteMultiple($entryIds);
    }
    $formId = $_POST['form_id'] ?? '';
    header("Location: index.php?view=form_entries&form_id=" . urlencode($formId) . "&success=" . urlencode("Selected entries deleted successfully!")); exit;
}

if ($action === 'get_entry') {
    $entryService = AppCore::getService('entry');
    $entry = $entryService->getOne($id);
    header('Content-Type: application/json');
    if ($entry) {
        echo json_encode(['success' => true, 'entry' => $entry]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Entry not found']);
    }
    exit;
}

if ($action === 'export_entries') {
    $formService = AppCore::getService('form');
    $entryService = AppCore::getService('entry');
    $formId = $_GET['form_id'] ?? '';
    
    if (empty($formId)) {
        header("Location: index.php?view=forms&error=" . urlencode("Form ID is required"));
        exit;
    }
    
    $form = $formService->getOne($formId);
    if (!$form) {
        header("Location: index.php?view=forms&error=" . urlencode("Form not found"));
        exit;
    }
    
    $entries = $entryService->getAll(['form_id' => $formId]);
    
    // Get form fields to determine column headers
    $fields = $form['fields'] ?? [];
    if (is_string($fields)) {
        $fields = json_decode($fields, true) ?: [];
    }
    
    // Extract field names and labels
    $fieldMap = []; // fieldName => label
    function extractFieldNamesAndLabels($fields, &$fieldMap) {
        foreach ($fields as $field) {
            if (isset($field['name']) && !empty($field['name'])) {
                $fieldMap[$field['name']] = $field['label'] ?? $field['name'];
            }
            if (isset($field['fields']) && is_array($field['fields'])) {
                extractFieldNamesAndLabels($field['fields'], $fieldMap);
            }
        }
    }
    extractFieldNamesAndLabels($fields, $fieldMap);
    
    // Output CSV
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="form_entries_' . $formId . '_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Headers with labels
    $headers = ['Entry ID', 'Submitted At'];
    foreach ($fieldMap as $fieldName => $label) {
        $headers[] = $label . ' (' . $fieldName . ')';
    }
    fputcsv($output, $headers);
    
    // Data rows
    foreach ($entries as $entry) {
        $row = [$entry['id'] ?? '', $entry['submitted_at'] ?? $entry['created_at'] ?? ''];
        $data = $entry['data'] ?? [];
        foreach (array_keys($fieldMap) as $fieldName) {
            $row[] = $data[$fieldName] ?? '';
        }
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}

// Form embed view - public access (before auth check)
if ($view === 'form_embed') {
    $formService = AppCore::getService('form');
    $form = $formService->getOne($id);
    if (!$form) {
        die('Form not found');
    }
    include 'views/form_embed.php';
    exit;
}

// Redirect to login if not authenticated
if (!isset($_SESSION['user']) && $view !== 'login' && $view !== 'form_embed') {
    header("Location: index.php?view=login"); exit;
}

$currentUser = $_SESSION['user'] ?? null;

// 2. Task Actions with Persistence of Context
if ($action === 'save_task') {
    // Check if trying to assign to a released version
    if (!empty($_POST['release'])) {
        $versionService = AppCore::getService('version');
        if ($versionService->isReleased($_POST['release'])) {
            // If editing existing task, check if it already has this released version
            $existingTask = !empty($_POST['id']) ? $taskService->getOne($_POST['id']) : null;
            if (!$existingTask || ($existingTask['release'] ?? '') !== $_POST['release']) {
                // Trying to assign to a released version - prevent it
                $originView = $_POST['origin_view'] ?? 'kanban';
                $errorMsg = urlencode("Cannot assign tasks to released versions. Please select an unreleased version.");
                if (empty($_POST['id'])) {
                    header("Location: index.php?view=task_detail&origin=" . urlencode($originView) . "&error=" . $errorMsg); exit;
                } else {
                    header("Location: index.php?view=task_detail&id=" . $_POST['id'] . "&origin=" . urlencode($originView) . "&error=" . $errorMsg); exit;
                }
            }
        }
    }
    
    // Handle substatus - only save if status is ONGOING AND task type is Requirement
    if (($_POST['status'] ?? '') !== 'ONGOING' || ($_POST['task_type'] ?? '') !== 'Requirement') {
        $_POST['substatus'] = '';
    }
    
    // Handle task linking
    $linkedTasks = [];
    if (!empty($_POST['linked_requirements'])) {
        $reqs = is_array($_POST['linked_requirements']) ? $_POST['linked_requirements'] : [$_POST['linked_requirements']];
        $linkedTasks = array_merge($linkedTasks, $reqs);
    }
    $_POST['linked_tasks'] = array_values(array_unique(array_filter($linkedTasks)));
    $_POST['parent_task'] = !empty($_POST['parent_task']) ? $_POST['parent_task'] : '';
    
    // For Bug tasks, if parent_task is set, ensure it's a single value (not array)
    if (($_POST['task_type'] ?? '') === 'Bug' && !empty($_POST['parent_task'])) {
        if (is_array($_POST['parent_task'])) {
            $_POST['parent_task'] = $_POST['parent_task'][0]; // Take first value only
        }
    }
    
    // Store linked_bugs (multiple bugs) for processing after task is saved (to get the task ID for new tasks)
    $linkedBugsToProcess = [];
    if (!empty($_POST['linked_bugs']) && ($_POST['task_type'] ?? '') === 'Requirement') {
        $linkedBugsToProcess = is_array($_POST['linked_bugs']) ? $_POST['linked_bugs'] : [$_POST['linked_bugs']];
        $linkedBugsToProcess = array_filter($linkedBugsToProcess); // Remove empty values
    }
    
    // Set organization_id for new tasks
    if (empty($_POST['id']) && $currentUser) {
        $userOrgId = $currentUser['organization_id'] ?? ($currentUser['id'] ?? '');
        $accountType = $currentUser['account_type'] ?? '';
        if ($accountType === 'organization') {
            $_POST['organization_id'] = $currentUser['id'];
        } elseif ($accountType === 'member') {
            $_POST['organization_id'] = $userOrgId;
        }
    }
    
    // Validate requirement->bug linking: cannot set requirement to DONE if linked bugs are not all DONE
    if (!empty($_POST['id'])) {
        $existingTask = $taskService->getOne($_POST['id']);
        if ($existingTask && ($existingTask['task_type'] ?? '') === 'Requirement' && ($_POST['status'] ?? '') === 'DONE') {
            // Check bugs linked via linked_tasks (for backward compatibility)
            $linkedTasks = $_POST['linked_tasks'] ?? [];
            if (!empty($linkedTasks)) {
                foreach ($linkedTasks as $linkedId) {
                    $linkedTask = $taskService->getOne($linkedId);
                    if ($linkedTask && ($linkedTask['task_type'] ?? '') === 'Bug' && ($linkedTask['status'] ?? '') !== 'DONE') {
                        $originView = $_POST['origin_view'] ?? 'kanban';
                        $versionId = $_POST['version_id'] ?? $_GET['version_id'] ?? '';
                        $errorMsg = urlencode("Cannot set requirement to DONE. Linked bug task #{$linkedId} is not DONE.");
                        if ($originView === 'version_detail' && !empty($versionId)) {
                            header("Location: index.php?view=version_detail&version_id=" . urlencode($versionId) . "&error=" . $errorMsg); exit;
                        } else {
                            header("Location: index.php?view=task_detail&id=" . $_POST['id'] . "&origin=" . urlencode($originView) . "&error=" . $errorMsg); exit;
                        }
                    }
                }
            }
            
            // Also check bugs linked via parent_task (new method - single requirement per bug)
            $allTasks = $taskService->getAll();
            foreach ($allTasks as $bug) {
                if (($bug['task_type'] ?? '') === 'Bug' && ($bug['parent_task'] ?? '') === $_POST['id']) {
                    if (($bug['status'] ?? '') !== 'DONE') {
                        $originView = $_POST['origin_view'] ?? 'kanban';
                        $versionId = $_POST['version_id'] ?? $_GET['version_id'] ?? '';
                        $errorMsg = urlencode("Cannot set requirement to DONE. Linked bug task #{$bug['id']} is not DONE.");
                        if ($originView === 'version_detail' && !empty($versionId)) {
                            header("Location: index.php?view=version_detail&version_id=" . urlencode($versionId) . "&error=" . $errorMsg); exit;
                        } else {
                            header("Location: index.php?view=task_detail&id=" . $_POST['id'] . "&origin=" . urlencode($originView) . "&error=" . $errorMsg); exit;
                        }
                    }
                }
            }
        }
    }
    
    // Save the task
    $newId = $taskService->persist($_POST);
    $taskId = $_POST['id'] ?? $newId;
    
    // Handle bugs linked to requirement via linked_bugs[] (multiple bugs from task detail form)
    // Bugs will be linked via parent_task
    // Process for both new and existing tasks (after task is saved so we have the task ID)
    if (!empty($linkedBugsToProcess) && ($_POST['task_type'] ?? '') === 'Requirement') {
        $requirementId = $taskId;
        
        // Get all tasks to find bugs
        $allTasks = $taskService->getAll();
        
        // First, unlink any bugs that were previously linked to this requirement
        foreach ($allTasks as $bug) {
            if (($bug['task_type'] ?? '') === 'Bug' && ($bug['parent_task'] ?? '') === $requirementId) {
                // Unlink this bug if it's not in the newly selected list
                if (!in_array($bug['id'], $linkedBugsToProcess)) {
                    $bug['parent_task'] = '';
                    $taskService->persist($bug);
                }
            }
        }
        
        // Now link the selected bugs to this requirement
        foreach ($linkedBugsToProcess as $bugId) {
            if (!empty($bugId)) {
                $bug = $taskService->getOne($bugId);
                if ($bug && ($bug['task_type'] ?? '') === 'Bug') {
                    // Only link if bug is not already linked to another requirement
                    $currentParent = $bug['parent_task'] ?? '';
                    if (empty($currentParent) || $currentParent === $requirementId) {
                        $bug['parent_task'] = $requirementId;
                        $taskService->persist($bug);
                    }
                }
            }
        }
    }
    
    $originView = $_POST['origin_view'] ?? 'kanban';
    $versionId = $_POST['version_id'] ?? $_GET['version_id'] ?? '';
    
    // If editing an existing task, always redirect back to task_detail to remain on same screen
    if (!empty($_POST['id'])) {
        $redirectUrl = "index.php?view=task_detail&id=" . urlencode($taskId) . "&origin=" . urlencode($originView);
        if (!empty($versionId)) {
            $redirectUrl .= "&version_id=" . urlencode($versionId);
        }
        header("Location: " . $redirectUrl); exit;
    }
    
    // For new tasks, also redirect to task_detail to remain on same screen
    if (empty($_POST['id'])) {
        $redirectUrl = "index.php?view=task_detail&id=" . urlencode($taskId) . "&origin=" . urlencode($originView);
        if (!empty($versionId)) {
            $redirectUrl .= "&version_id=" . urlencode($versionId);
        }
        header("Location: " . $redirectUrl); exit;
    }
}

if ($action === 'update_status') {
    $task = $taskService->getOne($id);
    if ($task) {
        $task['status'] = $_GET['status'];
        $taskService->persist($task);
    }
    // Redirect back to kanban/list view, preserving filters and pagination
    $view = $_GET['view'] ?? 'kanban';
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    if ($referer && (strpos($referer, 'view=kanban') !== false || strpos($referer, 'view=list') !== false)) {
        // Parse referer to preserve filters and pagination (including column-specific pages for kanban)
        $urlParts = parse_url($referer);
        $queryParams = [];
        if (isset($urlParts['query'])) {
            parse_str($urlParts['query'], $queryParams);
        }
        $queryParams['view'] = $view;
        $redirectUrl = 'index.php?' . http_build_query($queryParams);
    } else {
        // Fallback: preserve any page parameters from GET
        $queryParams = ['view' => $view];
        // Preserve column-specific page parameters (page_NEW, page_ONGOING, etc.)
        foreach ($_GET as $key => $value) {
            if (strpos($key, 'page_') === 0) {
                $queryParams[$key] = $value;
            } elseif ($key === 'page' && $view === 'list') {
                $queryParams[$key] = $value;
            }
        }
        $redirectUrl = 'index.php?' . http_build_query($queryParams);
    }
    header("Location: " . $redirectUrl); exit;
}

if ($action === 'add_comment') {
    $taskId = $_POST['task_id'] ?? '';
    $task = $taskService->getOne($taskId);
    if ($task) {
        // Initialize comments array if it doesn't exist
        if (!isset($task['comments']) || !is_array($task['comments'])) {
            $task['comments'] = [];
        }
        $commentText = trim($_POST['comment_text'] ?? '');
        if (!empty($commentText)) {
            $task['comments'][] = [
                'user' => $currentUser['name'] ?? 'Unknown User',
                'text' => $commentText,
                'date' => date('Y-m-d H:i:s')
            ];
            $taskService->persist($task);
        }
    }
    // Preserve origin and version_id in redirect
    $origin = $_GET['origin'] ?? $_POST['origin'] ?? 'task_detail';
    $versionId = $_GET['version_id'] ?? $_POST['version_id'] ?? '';
    $redirectUrl = "index.php?view=task_detail&id=" . $taskId . "&origin=" . urlencode($origin);
    if (!empty($versionId)) {
        $redirectUrl .= "&version_id=" . urlencode($versionId);
    }
    header("Location: " . $redirectUrl); exit;
}

if ($action === 'link_bugs_to_requirement') {
    $requirementId = $_POST['requirement_id'] ?? '';
    $bugIds = $_POST['bug_ids'] ?? [];
    
    if (!empty($requirementId)) {
        $taskService = AppCore::getService('task');
        $requirement = $taskService->getOne($requirementId);
        
        if ($requirement) {
            // Link bugs to requirement via parent_task (single requirement per bug)
            // First, unlink any bugs that were previously linked to this requirement
            $allTasks = $taskService->getAll();
            foreach ($allTasks as $bug) {
                if (($bug['task_type'] ?? '') === 'Bug' && ($bug['parent_task'] ?? '') === $requirementId) {
                    // Unlink this bug if it's not in the new selection
                    if (!in_array($bug['id'], $bugIds)) {
                        $bug['parent_task'] = '';
                        $taskService->persist($bug);
                    }
                }
            }
            
            // Now link the selected bugs to this requirement
            if (is_array($bugIds)) {
                foreach ($bugIds as $bugId) {
                    $bug = $taskService->getOne($bugId);
                    if ($bug && ($bug['task_type'] ?? '') === 'Bug') {
                        $bug['parent_task'] = $requirementId;
                        $taskService->persist($bug);
                    }
                }
            }
        }
    }
    
    // Redirect back to task relationships
    $search = $_POST['search'] ?? '';
    $reqPage = $_POST['req_page'] ?? '';
    $redirectUrl = "index.php?view=task_relationships&requirement_id=" . urlencode($requirementId);
    if (!empty($search)) {
        $redirectUrl .= "&search=" . urlencode($search);
    }
    if (!empty($reqPage)) {
        $redirectUrl .= "&req_page=" . urlencode($reqPage);
    }
    header("Location: " . $redirectUrl); exit;
}

// Version Management Actions
if ($action === 'save_version') {
    $versionService = AppCore::getService('version');
    $taskService = AppCore::getService('task');
    
    // Handle archive action - move tasks to archived JSON
    if (($_POST['status'] ?? 'unreleased') === 'archived') {
        $versionId = $_POST['id'] ?? '';
        if (!empty($versionId)) {
            $existingVersion = $versionService->getOne($versionId);
            if ($existingVersion) {
                $versionName = $existingVersion['name'];
                // Archive all tasks for this version
                $archivedCount = $taskService->archiveTasksByVersion($versionName);
                $_POST['archived_at'] = date('Y-m-d H:i:s');
            }
        }
    }
    
    // Check if trying to release a version
    if (($_POST['status'] ?? 'unreleased') === 'released') {
        // Get the version (existing or new)
        $versionId = $_POST['id'] ?? '';
        $newVersionName = $_POST['name'] ?? '';
        $versionName = $newVersionName;
        
        // If editing existing version, check tasks using the current version name
        // (in case name is being changed, we need to check tasks under the old name)
        if (!empty($versionId)) {
            $existingVersion = $versionService->getOne($versionId);
            if ($existingVersion) {
                // Use existing name to find tasks (tasks are linked by version name, not ID)
                $versionName = $existingVersion['name'];
            }
        }
        
        // Get all tasks for this version (using the current/existing name)
        if (!empty($versionName)) {
            $versionTasks = $taskService->getAll(['f_release' => $versionName]);
            
            // Check if any task is not DONE
            $incompleteTasks = array_filter($versionTasks, function($t) {
                $status = strtoupper(trim($t['status'] ?? ''));
                return $status !== 'DONE' && $status !== 'ARCHIVED';
            });
            
            if (!empty($incompleteTasks)) {
                $incompleteCount = count($incompleteTasks);
                $errorMsg = "Cannot release version. There are {$incompleteCount} incomplete task(s). All tasks must be DONE before releasing.";
                header("Location: index.php?view=versions&error=" . urlencode($errorMsg)); exit;
            }
        }
    }
    
    $versionService->persist($_POST);
    header("Location: index.php?view=versions"); exit;
}

if ($action === 'delete_version') {
    $versionService = AppCore::getService('version');
    $taskService = AppCore::getService('task');
    $version = $versionService->getOne($id);
    
    if ($version) {
        // Check if version has any tasks assigned
        $versionTasks = $taskService->getAll(['f_release' => $version['name']]);
        if (!empty($versionTasks)) {
            $taskCount = count($versionTasks);
            $errorMsg = urlencode("Cannot delete version. There are {$taskCount} task(s) assigned to this version. Please remove all tasks first.");
            header("Location: index.php?view=versions&error=" . $errorMsg); exit;
        }
        
        // Safe to delete - no tasks assigned
        $versionService->delete($id);
    }
    header("Location: index.php?view=versions"); exit;
}

if ($action === 'assign_task_to_version') {
    $taskId = $_POST['task_id'] ?? $_GET['task_id'] ?? '';
    $versionId = $_POST['version_id'] ?? $_GET['version_id'] ?? '';
    $origin = $_POST['origin'] ?? $_GET['origin'] ?? 'backlog';
    
    $task = $taskService->getOne($taskId);
    $versionService = AppCore::getService('version');
    $version = $versionService->getOne($versionId);
    
    if ($task && $version) {
        // Check if version is released
        if (($version['status'] ?? 'unreleased') === 'released') {
            $errorMsg = urlencode("Cannot add tasks to released versions.");
            if ($origin === 'backlog') {
                header("Location: index.php?view=backlog&error=" . $errorMsg); exit;
            } else {
                header("Location: index.php?view=version_detail&version_id=" . urlencode($versionId) . "&error=" . $errorMsg); exit;
            }
        }
        
        $task['release'] = $version['name'];
        $taskService->persist($task);
    }
    
    if ($origin === 'backlog') {
        header("Location: index.php?view=backlog"); exit;
    } else {
        header("Location: index.php?view=version_detail&version_id=" . urlencode($versionId)); exit;
    }
}

if ($action === 'upload_attachment') {
    // Check if this is an AJAX request
    $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    
    $taskId = $_POST['task_id'] ?? '';
    $task = $taskService->getOne($taskId);
    
    if ($task && isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $file = $_FILES['attachment'];
        $originalName = $file['name'];
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $filename = 'T-' . $taskId . '-' . time() . '.' . $extension;
        $filepath = $uploadDir . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            $attachments = $task['attachments'] ?? [];
            
            // Check max 5 files limit
            if (count($attachments) >= 5) {
                // Delete the uploaded file since we can't add it
                unlink($filepath);
                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'error' => 'Maximum 5 files allowed. Please delete a file first.']);
                    exit;
                }
                $origin = $_GET['origin'] ?? $_POST['origin'] ?? 'task_detail';
                $versionId = $_GET['version_id'] ?? $_POST['version_id'] ?? '';
                header("Location: index.php?view=task_detail&id=" . $taskId . "&origin=" . urlencode($origin) . ($versionId ? "&version_id=" . urlencode($versionId) : "") . "&error=" . urlencode("Maximum 5 files allowed. Please delete a file first.")); exit;
            }
            
            $attachments[] = [
                'filename' => $filename,
                'original_name' => $originalName,
                'size' => intval($file['size']),
                'uploaded_at' => date('Y-m-d H:i:s'),
                'uploaded_by' => $currentUser['name'] ?? 'Unknown'
            ];
            $task['attachments'] = $attachments;
            $taskService->persist($task);
            
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'File uploaded successfully']);
                exit;
            }
            
            // Preserve origin and version_id in redirect
            $origin = $_GET['origin'] ?? $_POST['origin'] ?? 'task_detail';
            $versionId = $_GET['version_id'] ?? $_POST['version_id'] ?? '';
            $redirectUrl = "index.php?view=task_detail&id=" . $taskId . "&origin=" . urlencode($origin) . "&success=" . urlencode("File uploaded successfully");
            if (!empty($versionId)) {
                $redirectUrl .= "&version_id=" . urlencode($versionId);
            }
            header("Location: " . $redirectUrl); exit;
        } else {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Failed to upload file']);
                exit;
            }
            $origin = $_GET['origin'] ?? $_POST['origin'] ?? 'task_detail';
            $versionId = $_GET['version_id'] ?? $_POST['version_id'] ?? '';
            header("Location: index.php?view=task_detail&id=" . $taskId . "&origin=" . urlencode($origin) . ($versionId ? "&version_id=" . urlencode($versionId) : "") . "&error=" . urlencode("Failed to upload file")); exit;
        }
    } else {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'No file selected or upload error']);
            exit;
        }
        $origin = $_GET['origin'] ?? $_POST['origin'] ?? 'task_detail';
        $versionId = $_GET['version_id'] ?? $_POST['version_id'] ?? '';
        header("Location: index.php?view=task_detail&id=" . $taskId . "&origin=" . urlencode($origin) . ($versionId ? "&version_id=" . urlencode($versionId) : "") . "&error=" . urlencode("No file selected or upload error")); exit;
    }
}

if ($action === 'get_attachments') {
    $taskId = $_GET['task_id'] ?? '';
    $task = $taskService->getOne($taskId);
    $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    
    if ($isAjax && $task) {
        $attachments = $task['attachments'] ?? [];
        $originView = $_GET['origin'] ?? 'task_detail';
        $versionId = $_GET['version_id'] ?? '';
        
        ob_start();
        if(!empty($attachments)): 
        ?>
            <div class="mb-3">
                <?php foreach($attachments as $att): 
                    $filename = $att['filename'] ?? '';
                    $filePath = 'uploads/' . htmlspecialchars($filename);
                    $absolutePath = __DIR__ . '/uploads/' . $filename;
                    $fileExists = !empty($filename) && file_exists($absolutePath);
                ?>
                    <div class="d-flex justify-content-between align-items-center mb-2 p-2 bg-light rounded attachment-item">
                        <div class="flex-grow-1">
                            <i class="fas fa-file text-primary"></i> 
                            <?php if($fileExists): ?>
                                <a href="<?= htmlspecialchars($filePath) ?>" target="_blank" class="ml-2 text-primary font-weight-bold" download>
                                    <i class="fas fa-download"></i> <?= htmlspecialchars($att['original_name'] ?? $filename ?? 'Unknown') ?>
                                </a>
                            <?php else: ?>
                                <span class="ml-2 text-muted">
                                    <?= htmlspecialchars($att['original_name'] ?? $filename ?? 'Unknown') ?>
                                    <small class="text-danger">(File not found)</small>
                                </span>
                            <?php endif; ?>
                            <small class="text-muted ml-2 d-block">
                                <?= !empty($att['size']) ? number_format(intval($att['size']) / 1024, 2) . ' KB' : 'N/A' ?>
                                <?php if(!empty($att['uploaded_at'])): ?>
                                    - <?= htmlspecialchars($att['uploaded_at']) ?>
                                <?php endif; ?>
                                <?php if(!empty($att['uploaded_by'])): ?>
                                    - by <?= htmlspecialchars($att['uploaded_by']) ?>
                                <?php endif; ?>
                            </small>
                        </div>
                        <a href="index.php?action=delete_attachment&task_id=<?= $taskId ?>&file=<?= urlencode($att['filename'] ?? '') ?>&origin=<?= urlencode($originView) ?><?= !empty($versionId) ? '&version_id=' . urlencode($versionId) : '' ?>" 
                           class="btn btn-sm btn-danger ml-2" 
                           onclick="return confirm('Delete this file?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-muted small">No attachments yet.</p>
        <?php endif; 
        $html = ob_get_clean();
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'html' => $html]);
        exit;
    }
}

if ($action === 'delete_attachment') {
    $taskId = $_GET['task_id'] ?? '';
    $filename = $_GET['file'] ?? '';
    $task = $taskService->getOne($taskId);
    
    if ($task && !empty($filename)) {
        $attachments = $task['attachments'] ?? [];
        $task['attachments'] = array_filter($attachments, function($att) use ($filename) {
            return ($att['filename'] ?? '') !== $filename;
        });
        $taskService->persist($task);
        
        // Delete file
        $filepath = __DIR__ . '/uploads/' . $filename;
        if (file_exists($filepath)) {
            unlink($filepath);
        }
    }
    
    // Preserve origin and version_id in redirect
    $origin = $_GET['origin'] ?? 'task_detail';
    $versionId = $_GET['version_id'] ?? '';
    $redirectUrl = "index.php?view=task_detail&id=" . $taskId . "&origin=" . urlencode($origin);
    if (!empty($versionId)) {
        $redirectUrl .= "&version_id=" . urlencode($versionId);
    }
    header("Location: " . $redirectUrl); exit;
}

if ($action === 'remove_task_from_version') {
    $task = $taskService->getOne($_GET['task_id']);
    $versionService = AppCore::getService('version');
    $version = $versionService->getOne($_GET['version_id']);
    
    if ($task && $version) {
        // Check if version is released
        if (($version['status'] ?? 'unreleased') === 'released') {
            header("Location: index.php?view=version_detail&version_id=" . urlencode($_GET['version_id']) . "&error=" . urlencode("Cannot remove tasks from released versions.")); exit;
        }
        
        $task['release'] = '';
        $taskService->persist($task);
    }
    header("Location: index.php?view=version_detail&version_id=" . urlencode($_GET['version_id'])); exit;
}

if ($action === 'delete_task') {
    $taskId = $_GET['id'] ?? $_POST['id'] ?? '';
    $originView = $_GET['origin'] ?? $_POST['origin'] ?? 'kanban';
    $versionId = $_GET['version_id'] ?? $_POST['version_id'] ?? '';
    
    // Check if user has permission (Organization or Admin)
    $currentUser = $_SESSION['user'] ?? null;
    $canDelete = false;
    if ($currentUser) {
        $accountType = $currentUser['account_type'] ?? '';
        $role = $currentUser['role'] ?? '';
        if ($accountType === 'organization' || $accountType === 'admin' || $role === 'ADMIN' || $role === 'ORGANIZATION') {
            $canDelete = true;
        }
    }
    
    if ($canDelete && !empty($taskId)) {
        $taskService = AppCore::getService('task');
        $deleted = $taskService->delete($taskId);
        
        if ($deleted) {
            // Redirect based on origin
            if ($originView === 'version_detail' && !empty($versionId)) {
                header("Location: index.php?view=version_detail&version_id=" . urlencode($versionId) . "&success=" . urlencode("Task deleted successfully")); exit;
            } else {
                header("Location: index.php?view=" . urlencode($originView) . "&success=" . urlencode("Task deleted successfully")); exit;
            }
        } else {
            header("Location: index.php?view=task_detail&id=" . urlencode($taskId) . "&origin=" . urlencode($originView) . "&error=" . urlencode("Failed to delete task")); exit;
        }
    } else {
        header("Location: index.php?view=task_detail&id=" . urlencode($taskId) . "&origin=" . urlencode($originView) . "&error=" . urlencode("You do not have permission to delete tasks")); exit;
    }
}

if ($action === 'set_active_release') {
    $versionId = $_GET['version_id'] ?? $_POST['version_id'] ?? '';
    $versionService = AppCore::getService('version');
    if (!empty($versionId)) {
        $versionService->setActiveRelease($versionId);
    }
    header("Location: index.php?view=versions"); exit;
}

// 3. Services are now automatically filtered by organization via AppCore::getService()
// Admin users will see all organizations' data
// No need to manually filter here as services handle it
$taskFilters = $_GET;

// 3. Render
$formService = AppCore::getService('form');
$formStats = null;
if ($view === 'dashboard') {
    $allForms = $formService->getAll();
    $currentUserId = $currentUser['id'] ?? '';
    $userForms = array_filter($allForms, function($form) use ($currentUserId) {
        return ($form['user_id'] ?? '') === $currentUserId;
    });
    $userForms = array_values($userForms);
    
    $totalFields = 0;
    foreach ($userForms as $form) {
        $fields = $form['fields'] ?? [];
        if (is_string($fields)) {
            $fields = json_decode($fields, true) ?: [];
        }
        $totalFields += is_array($fields) ? count($fields) : 0;
    }
    
    $formStats = [
        'total_forms' => count($userForms),
        'total_fields' => $totalFields,
        'recent_forms' => array_slice($userForms, 0, 5)
    ];
}

$data = [
    'view' => $view,
    'tasks' => $taskService->getAll($taskFilters),
    'stats' => $taskService->getStats(),
    'task' => ($view === 'task_detail' && $id) ? $taskService->getOne($id) : ($view === 'task_detail' ? null : ($id ? $taskService->getOne($id) : null)),
    'forms' => ($view === 'forms' || $view === 'form_builder') ? $formService->getAll() : [],
    'form' => ($view === 'form_builder' && $id) ? $formService->getOne($id) : ($view === 'form_builder' ? null : null),
    'formStats' => $formStats,
    'currentUser' => $currentUser
];

// For version_detail view, we don't need to pass tasks via $data as it loads them directly
AppCore::render($view, $data);