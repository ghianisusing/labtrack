<?php
session_start();
if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Equipment - Science Lab Equipment</title>
    <link rel="stylesheet" href="dashboard.css?v=<?php echo time(); ?>">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <header class="header">
        <div class="logo-container">
            <i class='bx bx-test-tube logo-icon'></i>
            <div class="logo-text">
                <h3>Science Lab Equipment</h3>
                <span>Tracking System</span>
            </div>
        </div>
        
        <nav class="navbar">
            <a href="dashboard.php" class="nav-link"><i class='bx bxs-dashboard'></i> Dashboard</a>
            <a href="inventory.php" class="nav-link"><i class='bx bx-box'></i> Inventory</a>
            <a href="borrow_return.php" class="nav-link"><i class='bx bx-transfer'></i> Borrow/Return</a>
            <a href="#" class="nav-link active"><i class='bx bx-plus-circle'></i> Add Equipment</a>
        </nav>

        <div class="user-actions">
            <a href="settings.php" class="action-btn"><i class='bx bx-cog'></i></a>
            <a href="admin_page.php" class="action-btn" title="Back to Admin Dashboard"><i class='bx bx-arrow-back'></i></a>
        </div>
    </header>

    <main class="main-content">
        <div class="welcome-section">
            <h1>Add New Tool</h1>
            <p>Expand your laboratory inventory</p>
        </div>

        <div class="form-card">
            <form action="actions.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_equipment">
                
                <div class="form-group">
                    <label class="form-label">Equipment Name</label>
                    <input type="text" name="name" class="form-input" placeholder="e.g. Bunsen Burner" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Category</label>
                    <input type="text" name="category" class="form-input" placeholder="e.g. Glassware, Optics, Heating" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Total Quantity</label>
                    <input type="number" name="quantity" class="form-input" placeholder="0" min="1" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-input" rows="4" placeholder="Brief description of the item..." required style="height: auto;"></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Equipment Image</label>
                    <input type="file" name="image_file" class="form-input" accept="image/*" style="padding: 0.5rem;">
                </div>

                <div class="form-group">
                    <label class="form-label" style="font-size: 0.9rem; color: #888;">Or Image URL</label>
                    <input type="text" name="image_url" class="form-input" placeholder="https://...">
                </div>

                <div style="display: flex; gap: 1rem;">
                    <a href="inventory.php" class="btn-secondary" style="flex: 1;">Cancel</a>
                    <button type="submit" class="btn-primary" style="flex: 1;">Add Equipment</button>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
