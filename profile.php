<?php
$page_title = 'My Profile - Buy-Yeah';
require_once 'includes/header.php';
requireLogin();

if (isAdmin()) {
    header('Location: admin/dashboard.php');
    exit();
}

$pdo = getDbConnection();
$error = '';
$success = '';

// Get current user data
$user = getCurrentUser();

if ($_POST && isset($_POST['update_profile'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $state = trim($_POST['state']);
    $zip_code = trim($_POST['zip_code']);
    
    if (empty($first_name) || empty($last_name)) {
        $error = 'First name and last name are required.';
    } else {
        $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, phone = ?, address = ?, city = ?, state = ?, zip_code = ? WHERE id = ?");
        if ($stmt->execute([$first_name, $last_name, $phone, $address, $city, $state, $zip_code, $_SESSION['user_id']])) {
            $success = 'Profile updated successfully!';
            $_SESSION['first_name'] = $first_name;
            // Refresh user data
            $user = getCurrentUser();
        } else {
            $error = 'Failed to update profile. Please try again.';
        }
    }
}

if ($_POST && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'All password fields are required.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New passwords do not match.';
    } elseif (strlen($new_password) < 6) {
        $error = 'New password must be at least 6 characters long.';
    } elseif ($current_password !== $user['password']) {
        $error = 'Current password is incorrect.';
    } else {
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        if ($stmt->execute([$new_password, $_SESSION['user_id']])) {
            $success = 'Password changed successfully!';
        } else {
            $error = 'Failed to change password. Please try again.';
        }
    }
}
?>

<div class="container">
    <h1 style="color: var(--primary); margin-bottom: 2rem; text-align: center; font-size: 2.5rem;">My Profile</h1>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
        <!-- Profile Information -->
        <div class="form-container">
            <h3 style="color: var(--primary); margin-bottom: 1.5rem;">Profile Information</h3>
            
            <form method="POST">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="first_name">First Name: *</label>
                        <input type="text" id="first_name" name="first_name" required value="<?php echo htmlspecialchars($user['first_name']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name">Last Name: *</label>
                        <input type="text" id="last_name" name="last_name" required value="<?php echo htmlspecialchars($user['last_name']); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly style="background-color: var(--accent); color: var(--primary);">
                    <small style="color: var(--text);">Email cannot be changed</small>
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone:</label>
                    <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
                </div>
                
                <div class="form-group">
                    <label for="address">Address:</label>
                    <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($user['address']); ?></textarea>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="city">City:</label>
                        <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($user['city']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="state">State:</label>
                        <input type="text" id="state" name="state" value="<?php echo htmlspecialchars($user['state']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="zip_code">ZIP Code:</label>
                        <input type="text" id="zip_code" name="zip_code" value="<?php echo htmlspecialchars($user['zip_code']); ?>">
                    </div>
                </div>
                
                <button type="submit" name="update_profile" class="btn btn-primary" style="width: 100%;">Update Profile</button>
            </form>
        </div>
        
        <!-- Change Password -->
        <div class="form-container">
            <h3 style="color: var(--primary); margin-bottom: 1.5rem;">Change Password</h3>
            
            <form method="POST">
                <div class="form-group">
                    <label for="current_password">Current Password: *</label>
                    <input type="password" id="current_password" name="current_password" required>
                </div>
                
                <div class="form-group">
                    <label for="new_password">New Password: *</label>
                    <input type="password" id="new_password" name="new_password" required minlength="6">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password: *</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <button type="submit" name="change_password" class="btn btn-primary" style="width: 100%;">Change Password</button>
            </form>
            
            <div style="margin-top: 2rem; padding: 1rem; background-color: var(--accent); border-radius: 5px;">
                <h4 style="color: var(--primary); margin-bottom: 0.5rem;">Account Information</h4>
                <p style="color: var(--primary); margin-bottom: 0.5rem;"><strong>Member since:</strong> <?php echo date('F j, Y', strtotime($user['created_at'])); ?></p>
                <p style="color: var(--primary);"><strong>Account Type:</strong> <?php echo ucfirst($user['role']); ?></p>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div style="text-align: center; margin-top: 2rem;">
        <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
            <a href="orders.php" class="btn">View Order History</a>
            <a href="cart.php" class="btn">View Shopping Cart</a>
            <a href="index.php" class="btn btn-primary">Continue Shopping</a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>