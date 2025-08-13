<?php
$page_title = 'Products - Buy-Yeah';
require_once 'includes/header.php';

// Get all active products
$pdo = getDbConnection();
$stmt = $pdo->prepare("SELECT * FROM products WHERE is_active = 1 ORDER BY created_at DESC");
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle add to cart
if ($_POST && isset($_POST['add_to_cart']) && isLoggedIn()) {
    $product_id = $_POST['product_id'];
    $quantity = (int)$_POST['quantity'];
    
    if ($quantity > 0) {
        $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?) 
                              ON DUPLICATE KEY UPDATE quantity = quantity + ?");
        $stmt->execute([$_SESSION['user_id'], $product_id, $quantity, $quantity]);
        
        echo "<div class='container'><div class='alert alert-success'>Product added to cart!</div></div>";
    }
}
?>

<div class="container">
    <h1 style="color: var(--primary); margin-bottom: 2rem; text-align: center; font-size: 2.5rem;">Our Products</h1>
    
    <?php if (empty($products)): ?>
        <div class="alert alert-info">
            <p>No products available at the moment.</p>
        </div>
    <?php else: ?>
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <div class="product-image">
                        <?php if (!empty($product['image_path'])): ?>
                            <img src="public/images/<?php echo htmlspecialchars($product['image_path']); ?>" 
                            alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php else: ?>
                            <img src="path/to/placeholder.jpg" alt="No image available">
                        <?php endif; ?>
                    </div>
                    <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                    <div class="product-description"><?php echo htmlspecialchars($product['description']); ?></div>
                    <div class="product-price"><?php echo formatPrice($product['price']); ?></div>
                    <div style="margin-bottom: 1rem; color: var(--secondary); font-weight: bold;">
                        Stock: <?php echo $product['stock']; ?> available
                    </div>
                    
                    <?php if (isLoggedIn() && !isAdmin()): ?>
                        <?php if ($product['stock'] > 0): ?>
                            <form method="POST" class="product-actions">
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <input type="number" name="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>" 
                                       style="width: 80px; padding: 0.5rem; margin-right: 1rem; border: 2px solid var(--accent); border-radius: 5px;">
                                <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-error" style="text-align: center; margin-top: 1rem;">Out of Stock</div>
                        <?php endif; ?>
                    <?php elseif (!isLoggedIn()): ?>
                        <div style="text-align: center;">
                            <a href="login.php" class="btn">Login to Purchase</a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>