<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/function.php';

if (!is_logged_in()) {
    header("Location: " . BASE_URL . "login");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// FIXED: Updated column names and status values
$stats_sql = "SELECT 
    SUM(type = 'lost') AS lost_count,
    SUM(type = 'found') AS found_count,
    SUM(status = 'returned') AS returns_count
    FROM items WHERE user_id = ?";
    
$stmt = $pdo->prepare($stats_sql);
$stmt->execute([$user_id]);
$stats = $stmt->fetch();
$lost_count = $stats['lost_count'] ?? 0;
$found_count = $stats['found_count'] ?? 0;
$returns_count = $stats['returns_count'] ?? 0;

// Get unread message count
$messages_count = get_unread_message_count($pdo, $user_id);

// FIXED: Specify columns to avoid issues
$stmt = $pdo->prepare("SELECT 
    items.id, items.user_id, items.title, items.description, 
    items.type, items.status, categories.name AS category_name, 
    items.location, items.date_lost_found, items.image_path, items.created_at 
    FROM items 
    LEFT JOIN categories ON items.category_id = categories.id 
    WHERE items.user_id = ? 
    ORDER BY items.created_at DESC");
$stmt->execute([$user_id]);
$items = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Dashboard Overview Section -->
<div class="dashboard-overview mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>Dashboard Overview</h2>
            <p class="text-muted">Welcome to your lost and found management dashboard. Monitor activity and manage items efficiently.</p>
        </div>
    </div>
    
    <div class="row">
        <!-- Lost Items Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-start border-primary border-4 shadow h-100 py-2">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-xs fw-bold text-primary text-uppercase mb-1">
                                Lost Items
                            </div>
                            <div class="h5 mb-0 fw-bold"><?= $lost_count ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-search fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Found Items Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-start border-success border-4 shadow h-100 py-2">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-xs fw-bold text-success text-uppercase mb-1">
                                Found Items
                            </div>
                            <div class="h5 mb-0 fw-bold"><?= $found_count ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-hand-holding fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Returns Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-start border-info border-4 shadow h-100 py-2">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-xs fw-bold text-info text-uppercase mb-1">
                                Successful Returns
                            </div>
                            <div class="h5 mb-0 fw-bold"><?= $returns_count ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Messages Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-start border-warning border-4 shadow h-100 py-2">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-xs fw-bold text-warning text-uppercase mb-1">
                                Pending Messages
                            </div>
                            <div class="h5 mb-0 fw-bold"><?= $messages_count ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-envelope fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Rest of your existing dashboard content -->
<div class="row">
    <div class="col-md-8">
        <h3>My Reported Items</h3>
        
        <?php if (empty($items)): ?>
            <div class="alert alert-info">You haven't reported any items yet.</div>
        <?php else: ?>
            <div class="list-group">
                <?php foreach ($items as $item): ?>
                    <div class="list-group-item">
                        <div class="d-flex w-100 justify-content-between">
                            <h5 class="mb-1"><?php echo htmlspecialchars($item['title']); ?></h5>
                            <small class="text-<?php echo $item['type'] == 'lost' ? 'danger' : 'success'; ?>">
                                <?php echo ucfirst($item['type']); ?>
                            </small>
                        </div>
                        <p class="mb-1"><?php echo htmlspecialchars($item['description']); ?></p>

                      <small>Category: <?= safe_html($item['category_name']) ?></small>
  <div class="mt-2">
    <a href="<?= BASE_URL ?>item_details?id=<?= $item['id'] ?>" class="btn btn-sm btn-outline-primary">View Details</a>
    <a href="<?= BASE_URL ?>conversation?item_id=<?= $item['id'] ?>&user_id=<?= $item['user_id'] ?>" 
       class="btn btn-sm btn-outline-success">
        <i class="fas fa-envelope"></i> Messages
    </a>

                            
                            <?php if ($item['status'] == 'open'): ?>
                                <span class="badge bg-warning">Open</span>
                            <?php elseif ($item['status'] == 'claimed'): ?>
                                <span class="badge bg-info">Claimed</span>
                            <?php else: ?>
                                <span class="badge bg-success">Returned</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="col-md-4">
        <!-- Your existing messages panel -->
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';

 ?>