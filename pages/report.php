<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/function.php';

if (!is_logged_in()) {
    header("Location: " . BASE_URL . "login");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$unread_count = get_unread_message_count($pdo, $user_id);

// Get type from URL
$type = isset($_GET['type']) && in_array($_GET['type'], ['lost', 'found']) 
    ? $_GET['type'] 
    : 'lost';

$errors = [];
$success = false;

// Define categories and subcategories
$categories = [
    'Electronics' => ['Phone', 'Laptop', 'Tablet', 'Headphones', 'Charger', 'Other'],
    'Accessories' => ['Wallet', 'Keys', 'Watch', 'Jewelry', 'Glasses', 'Other'],
    'Documents' => ['ID Card', 'Passport', 'Notebook', 'Textbook', 'Folder', 'Other'],
    'Clothing' => ['Jacket', 'Hat', 'Scarf', 'Gloves', 'Uniform', 'Other'],
    'Bags' => ['Backpack', 'Handbag', 'Wallet', 'Luggage', 'Purse', 'Other'],
    'Other' => ['Water Bottle', 'Umbrella', 'Sports Equipment', 'Musical Instrument', 'Other']
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

     // CSRF Validation START
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF token validation failed");
    }
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $type = $_POST['type']; 
    $category = $_POST['category'] ?? '';
    $subcategory = $_POST['subcategory'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $date_lost_found = $_POST['date_lost_found'] ?? '';
    $image_path = null;
    
    // Validate inputs
    if (empty($title)) $errors[] = 'Item title is required';
    if (empty($description)) $errors[] = 'Description is required';
    if (empty($category)) $errors[] = 'Category is required';
    if (empty($location)) $errors[] = 'Location is required';
    if (empty($date_lost_found)) $errors[] = 'Date is required';
    
    // Handle image upload
   if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    // FIXED: Correct uploads directory path
    $targetDir = ROOT_PATH . "/uploads/";
    
    // Create directory if it doesn't exist
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    
    $fileName = uniqid() . '_' . basename($_FILES['image']['name']);
    $targetFile = $targetDir . $fileName;
    
    // FIXED: Add security checks
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    $fileType = mime_content_type($_FILES['image']['tmp_name']);
    
    if (!in_array($fileType, $allowedTypes)) {
        $errors[] = 'Only JPG, PNG, and GIF images are allowed';
    } elseif (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
        $image_path = 'uploads/' . $fileName;
    } else {
        $errors[] = 'Failed to upload image. Please try again.';
        error_log("Upload failed: " . $_FILES['image']['error']);
      }
}
    // Insert into database if no errors
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO items (
                user_id, title, description, type, category, subcategory, 
                location, date_lost_found, image_path
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->execute([
                $user_id,
                $title,
                $description,
                $type,
                $category,
                $subcategory,
                $location,
                $date_lost_found,
                $image_path
            ]);
            
            $item_id = $pdo->lastInsertId();
            $_SESSION['success'] = 'Item reported successfully!';
            header("Location: " . BASE_URL . "item_details?id=$item_id");
            exit;
            
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <h2 class="mb-4">Report <?= ucfirst($type) ?> Item</h2>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= safe_html($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <form method="POST" enctype="multipart/form-data">
         <?= csrf_field() ?>
        <input type="hidden" name="type" value="<?= $type ?>">
        
        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="title" class="form-label">Item Title</label>
                    <input type="text" class="form-control" id="title" name="title" 
                           value="<?= safe_html($_POST['title'] ?? '') ?>" required>
                    <div class="form-text">Brief description of the item</div>
                </div>
                
                <div class="mb-3">
                    <label for="category" class="form-label">Category</label>
                    <select class="form-select" id="category" name="category" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $catName => $subcats): ?>
                            <option value="<?= safe_html($catName) ?>" 
                                <?= ($_POST['category'] ?? '') === $catName ? 'selected' : '' ?>>
                                <?= safe_html($catName) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label for="subcategory" class="form-label">Subcategory</label>
                    <select class="form-select" id="subcategory" name="subcategory" required>
                        <option value="">Select Subcategory</option>
                        <?php 
                        $selectedCat = $_POST['category'] ?? '';
                        if ($selectedCat && isset($categories[$selectedCat])): 
                            foreach ($categories[$selectedCat] as $subcat): ?>
                                <option value="<?= safe_html($subcat) ?>" 
                                    <?= ($_POST['subcategory'] ?? '') === $subcat ? 'selected' : '' ?>>
                                    <?= safe_html($subcat) ?>
                                </option>
                            <?php endforeach; 
                        endif; ?>
                    </select>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="location" class="form-label">Location</label>
                    <input type="text" class="form-control" id="location" name="location" 
                           value="<?= safe_html($_POST['location'] ?? '') ?>" required>
                    <div class="form-text">Where did you lose/find this item?</div>

                    

                </div>
                
                <div class="mb-3">
                    <label for="date_lost_found" class="form-label">Date Lost/Found</label>
                    <input type="datetime-local" class="form-control" id="date_lost_found" 
                           name="date_lost_found" value="<?= safe_html($_POST['date_lost_found'] ?? '') ?>" required>
                </div>
                
                <div class="mb-3">
                    <label for="image" class="form-label">Item Image</label>
                    <input type="file" class="form-control" id="image" name="image">
                    <div class="form-text">Upload a clear photo of the item</div>
                </div>
            </div>
        </div>
        
        <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea class="form-control" id="description" name="description" rows="4" required><?= safe_html($_POST['description'] ?? '') ?></textarea>
            <div class="form-text">Provide detailed information about the item</div>
        </div>
        
        <button type="submit" class="btn btn-<?= $type == 'lost' ? 'danger' : 'success' ?> w-100 py-2">
            <i class="fas fa-<?= $type == 'lost' ? 'exclamation-triangle' : 'hand-holding-heart' ?> me-2"></i>
            Report <?= ucfirst($type) ?> Item
        </button>
    </form>
</div>

<script>
// JavaScript to update subcategories when category changes
document.getElementById('category').addEventListener('change', function() {
    const category = this.value;
    const subcategorySelect = document.getElementById('subcategory');
    
    // Clear existing options
    subcategorySelect.innerHTML = '<option value="">Select Subcategory</option>';
    
    // Define categories and subcategories (same as PHP array)
    const categories = {
        'Electronics': ['Phone', 'Laptop', 'Tablet', 'Headphones', 'Charger', 'Other'],
        'Accessories': ['Wallet', 'Keys', 'Watch', 'Jewelry', 'Glasses', 'Other'],
        'Documents': ['ID Card', 'Passport', 'Notebook', 'Textbook', 'Folder', 'Other'],
        'Clothing': ['Jacket', 'Hat', 'Scarf', 'Gloves', 'Uniform', 'Other'],
        'Bags': ['Backpack', 'Handbag', 'Wallet', 'Luggage', 'Purse', 'Other'],
        'Other': ['Water Bottle', 'Umbrella', 'Sports Equipment', 'Musical Instrument', 'Other']
    };
    
    // Add new options if category is selected
    if (category && categories[category]) {
        categories[category].forEach(subcat => {
            const option = document.createElement('option');
            option.value = subcat;
            option.textContent = subcat;
            subcategorySelect.appendChild(option);
        });
    }
    
    // Enable the subcategory select
    subcategorySelect.disabled = !category;
});

// Initialize subcategories if category is already selected
document.addEventListener('DOMContentLoaded', function() {
    const categorySelect = document.getElementById('category');
    if (categorySelect.value) {
        categorySelect.dispatchEvent(new Event('change'));
        
        // Set the previously selected subcategory if available
        const subcategory = "<?= safe_html($_POST['subcategory'] ?? '') ?>";
        if (subcategory) {
            document.getElementById('subcategory').value = subcategory;
        }
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>