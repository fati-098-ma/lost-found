<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/function.php';

// 3. Your page logic here
if (!is_logged_in()) {
    header("Location: " . BASE_URL . "login");
    exit;
}

 ?>

<?php
// Get all found items
$stmt = $pdo->query("SELECT i.*, u.username FROM items i JOIN users u ON i.user_id = u.id WHERE i.type = 'found' ORDER BY i.created_at DESC");
$items = $stmt->fetchAll();
?>

<?php 
require_once __DIR__ . '/../includes/header.php';

 ?>

<h2 class="mb-4">Found Items</h2>

<div class="row">
    <?php if (empty($items)): ?>
        <div class="col-12">
            <div class="alert alert-info">No found items found.</div>
        </div>
    <?php else: ?>
        <?php foreach ($items as $item): ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <?php if ($item['image_path']): ?>
                        <img src="<?php echo $item['image_path']; ?>" class="card-img-top" alt="Item image" style="height: 200px; object-fit: cover;">
                    <?php endif; ?>
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($item['title']); ?></h5>
                        <p class="card-text"><?php echo substr(htmlspecialchars($item['description']), 0, 100); ?>...</p>
                        <p class="text-muted">Category: <?php echo htmlspecialchars($item['category']); ?></p>
                    </div>
                    <div class="card-footer bg-transparent">
                        <a href="item_details.php?id=<?php echo $item['id']; ?>" class="btn btn-primary">View Details</a>
                        <span class="badge bg-<?php 
                            if ($item['status'] == 'open') echo 'warning';
                            elseif ($item['status'] == 'claimed') echo 'info';
                            else echo 'success';
                        ?> float-end">
                            <?php echo ucfirst($item['status']); ?>
                        </span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php';
 ?>