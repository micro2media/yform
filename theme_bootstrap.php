<?php
/**
 * Project: Micro2Media Board
 * Version: 3.1 - Unified UI & Smart Views
 */

/**
 * 1. HEADER & SIDEBAR
 */
function renderHeader($user, $search, $viewMode, $sort, $pm, $activeFilters) { 
    $queryString = function($newParams) use ($viewMode, $sort, $search, $activeFilters) {
        $params = array_merge([
            'view' => $viewMode, 
            'sort' => $sort, 
            'q' => $search,
            'f_priority' => $activeFilters['Priority'] ?? '',
            'f_status' => $activeFilters['Status'] ?? '',
            'f_late' => $activeFilters['Late'] ?? ''
        ], $newParams);
        return '?' . http_build_query(array_filter($params));
    };
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><title>µ2m DevBoard Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { --primary: #54b689; --dark: #1e2125; }
        body { background: #f4f7f6; font-family: 'Inter', sans-serif; font-size: 0.85rem; }
        .sidebar { background: var(--dark); color: white; min-height: 100vh; width: 260px; position: fixed; left: 0; top: 0; overflow-y: auto; z-index: 1000; }
        .main-content { margin-left: 260px; padding: 2rem; }
        .section-label { font-size: 0.65rem; font-weight: 800; color: #6c757d; letter-spacing: 1.2px; padding: 1.5rem 1.25rem 0.5rem; text-transform: uppercase; }
        .nav-link { color: #aab0b6; padding: 0.5rem 1.25rem; border-left: 3px solid transparent; transition: 0.2s; }
        .nav-link:hover { background: rgba(255,255,255,0.05); color: #fff; }
        .nav-link.active { background: rgba(84, 182, 137, 0.1); color: var(--primary); border-left: 3px solid var(--primary); font-weight: 600; }
        .clickable-row { cursor: pointer; }
        .clickable-row:hover { background-color: rgba(84, 182, 137, 0.05) !important; }
        .task-card { cursor: pointer; transition: transform 0.2s; border-left: 4px solid var(--primary); }
        .task-card:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.1) !important; }
        .kanban-col { min-width: 300px; background: #e9ecef; border-radius: 12px; padding: 1rem; margin-right: 1.5rem; height: fit-content; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="p-4"><h4 class="fw-bold m-0 text-white">µ2m <span style="color:var(--primary)">DEV</span></h4></div>
    <nav class="nav flex-column">
        <div class="section-label">Main</div>
        <a class="nav-link <?= $viewMode=='dashboard'?'active':'' ?>" href="<?= $queryString(['view'=>'dashboard']) ?>">🏠 Dashboard</a>
        <a class="nav-link <?= $viewMode=='kanban'?'active':'' ?>" href="<?= $queryString(['view'=>'kanban']) ?>">📊 Kanban Board</a>
        <a class="nav-link <?= $viewMode=='list'?'active':'' ?>" href="<?= $queryString(['view'=>'list']) ?>">📋 Task List</a>

        <div class="section-label">Smart Views</div>
        <a class="nav-link <?= ($activeFilters['Late']??'')?'active':'' ?> text-warning" href="<?= $queryString(['f_late'=>'1', 'view'=>'list']) ?>">⏰ Late Tasks</a>
        
        <div class="section-label">Status Filters</div>
        <?php foreach($pm->config['workflow'] as $s): ?>
            <a class="nav-link small <?= ($activeFilters['Status']??'')==$s?'active':'' ?>" href="<?= $queryString(['f_status'=>$s]) ?>">▢ <?= $s ?></a>
        <?php endforeach; ?>

        <?php if($user['role'] == 'admin'): ?>
            <div class="section-label">Admin</div>
            <a class="nav-link" href="#" onclick="new bootstrap.Modal('#userModal').show()">👥 Users</a>
        <?php endif; ?>
        
        <a class="nav-link text-danger mt-3 small" href="index.php">❌ Reset All</a>
    </nav>
</div>
<div class="main-content">
<?php }

/**
 * 2. DASHBOARD VIEW (With Evolution Chart)
 */
function renderDashboard($stats) { ?>
    <div class="row g-4 mb-4">
        <div class="col-md-8">
            <div class="card p-4 shadow-sm border-0">
                <h6 class="fw-bold mb-4">Task Creation Evolution</h6>
                <canvas id="evolutionChart" height="100"></canvas>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-4 shadow-sm border-0">
                <h6 class="fw-bold mb-4">Status Distribution</h6>
                <canvas id="statusChart"></canvas>
            </div>
        </div>
    </div>
    <script>
        new Chart(document.getElementById('evolutionChart'), {
            type: 'line',
            data: {
                labels: <?= json_encode(array_keys($stats['evolution'])) ?>,
                datasets: [{ label: 'Created', data: <?= json_encode(array_values($stats['evolution'])) ?>, borderColor: '#54b689', fill: true, backgroundColor: 'rgba(84, 182, 137, 0.1)', tension: 0.4 }]
            }
        });
        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_keys($stats['status'])) ?>,
                datasets: [{ data: <?= json_encode(array_values($stats['status'])) ?>, backgroundColor: ['#54b689', '#ffc107', '#0dcaf0', '#6c757d'] }]
            },
            options: { plugins: { legend: { position: 'bottom' } } }
        });
    </script>
<?php }

/**
 * 3. KANBAN VIEW
 */
function renderKanban($issues, $workflow) { ?>
    <div class="d-flex overflow-auto pb-4">
        <?php foreach($workflow as $status): ?>
            <div class="kanban-col shadow-sm" ondragover="event.preventDefault()" ondrop="drop(event, '<?= $status ?>')">
                <h6 class="fw-bold text-muted text-uppercase mb-3 small"><?= $status ?></h6>
                <?php foreach($issues as $issue): if($issue['Status'] == $status): ?>
                    <div class="card task-card mb-3 shadow-sm" onclick="location='?id=<?= $issue['id'] ?>'" draggable="true" ondragstart="drag(event, '<?= $issue['id'] ?>')">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between mb-2 small">
                                <span class="text-muted fw-bold"><?= $issue['id'] ?></span>
                                <?php if(!empty($issue['DueDate']) && strtotime($issue['DueDate']) < time()): ?>
                                    <span class="text-danger fw-bold">⏰ LATE</span>
                                <?php endif; ?>
                            </div>
                            <h6 class="fw-bold mb-2"><?= $issue['Title'] ?></h6>
                            <span class="badge bg-light text-dark border"><?= $issue['Priority'] ?></span>
                        </div>
                    </div>
                <?php endif; endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php }

/**
 * 4. LIST VIEW
 */
function renderListView($issues) { ?>
    <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th class="ps-4">Task</th><th>Status</th><th>Due Date</th><th>Priority</th></tr></thead>
            <tbody>
                <?php foreach($issues as $i): 
                    $isLate = !empty($i['DueDate']) && strtotime($i['DueDate']) < time() && $i['Status'] !== 'DONE';
                ?>
                <tr class="clickable-row <?= $isLate ? 'table-danger' : '' ?>" onclick="location='?id=<?= $i['id'] ?>'">
                    <td class="ps-4 py-3"><div class="fw-bold"><?= $i['Title'] ?></div><small class="text-muted"><?= $i['id'] ?></small></td>
                    <td><span class="badge bg-info-subtle text-info"><?= $i['Status'] ?></span></td>
                    <td><span class="<?= $isLate ? 'text-danger fw-bold' : '' ?>"><?= $i['DueDate'] ?: '-' ?></span></td>
                    <td><span class="badge bg-light text-dark border"><?= $i['Priority'] ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php }

/**
 * 5. TASK DETAIL VIEW (With Delete & Due Date)
 */
function renderTaskDetail($task, $workflow, $priorities) { ?>
    <div class="card shadow-lg p-5 mx-auto border-0" style="max-width: 800px; border-radius: 20px;">
        <div class="d-flex justify-content-between mb-4">
            <a href="index.php" class="btn btn-sm btn-light border">← Back</a>
            <a href="?action=delete&id=<?= $task['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this task?')">🗑 Delete Task</a>
        </div>
        <form action="index.php" method="POST">
            <input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $task['id'] ?>">
            <label class="small fw-bold text-muted">TITLE</label>
            <input name="Title" class="form-control form-control-lg fw-bold bg-light border-0 mb-4" value="<?= $task['Title'] ?>">
            <div class="row g-4 mb-4">
                <div class="col-md-4"><label class="small fw-bold">STATUS</label><select name="Status" class="form-select border-0 bg-light"><?php foreach($workflow as $s) echo "<option ".($task['Status']==$s?'selected':'').">$s</option>"; ?></select></div>
                <div class="col-md-4"><label class="small fw-bold">PRIORITY</label><select name="Priority" class="form-select border-0 bg-light"><?php foreach($priorities as $p) echo "<option ".($task['Priority']==$p?'selected':'').">$p</option>"; ?></select></div>
                <div class="col-md-4"><label class="small fw-bold">DUE DATE</label><input type="date" name="DueDate" class="form-control border-0 bg-light" value="<?= $task['DueDate'] ?? '' ?>"></div>
            </div>
            <textarea name="Description" class="form-control border-0 bg-light mb-4" rows="5"><?= $task['Description'] ?></textarea>
            <button class="btn btn-primary px-5 rounded-pill fw-bold">Update Record</button>
        </form>
    </div>
<?php }

/**
 * 6. LOGIN VIEW
 */
function renderLogin($error = null) { ?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>µ2m Login</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-dark d-flex align-items-center justify-content-center" style="height:100vh">
    <div class="card p-5 border-0 shadow" style="width:400px; border-radius: 20px;">
        <h3 class="fw-bold text-center mb-4">µ2m <span class="text-success">DEV</span></h3>
        <form method="POST"><input type="hidden" name="action" value="login">
            <input type="email" name="email" class="form-control mb-3" placeholder="Email" required>
            <input type="password" name="password" class="form-control mb-4" placeholder="Password" required>
            <button class="btn btn-success w-100 fw-bold rounded-pill">Sign In</button>
        </form>
    </div>
</body></html>
<?php }

/**
 * 7. FOOTER
 */
function renderFooter($pm) { ?>
</div>
<div class="modal fade" id="userModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content border-0 shadow">
    <div class="modal-header"><h5>User Approvals</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <?php foreach($pm->getPendingUsers() as $email => $u): ?>
            <div class="d-flex justify-content-between p-2 border-bottom"><span><?= $email ?></span><a href="?action=approve&email=<?= urlencode($email) ?>" class="btn btn-sm btn-success">Approve</a></div>
        <?php endforeach; ?>
    </div>
</div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function drag(ev, id) { ev.dataTransfer.setData("text", id); }
    function drop(ev, status) {
        ev.preventDefault();
        const id = ev.dataTransfer.getData("text");
        fetch(`index.php?action=updateStatus&id=${id}&status=${status}`).then(() => location.reload());
    }
</script>
</body></html>
<?php } ?>