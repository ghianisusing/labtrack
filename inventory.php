<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

$sql = "SELECT * FROM equipment";
$result = $conn->query($sql);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory - Science Lab Equipment Tracking System</title>
    <link rel="stylesheet" href="dashboard.css?v=<?php echo time(); ?>">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .inventory-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        .equipment-card {
            background: white;
            border-radius: 12px;
            border: 2px solid #1a1a1a;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
        }
        .equipment-card:hover {
            transform: translateY(-5px);
        }
        .equipment-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: #f5f5f5;
        }
        .equipment-details {
            padding: 1.5rem;
        }
        .equipment-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }
        .equipment-meta {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            color: var(--text-light);
        }
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        .status-available {
            background: #e8f5e9;
            color: #2e7d32;
        }
        .status-low {
            background: #fff3e0;
            color: #ef6c00;
        }
        .status-out {
            background: #ffebee;
            color: #c62828;
        }
        .borrow-btn {
            width: 100%;
            padding: 0.75rem;
            background: var(--primary-green);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        .borrow-btn:hover {
            background: var(--accent-green);
        }
        .borrow-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            backdrop-filter: blur(5px);
        }
        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 16px;
            width: 90%;
            max-width: 450px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            animation: modalSlideUp 0.3s ease;
        }
        @keyframes modalSlideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .modal-header {
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .modal-header h2 {
            color: var(--text-dark);
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }
        .modal-header p {
            color: #666;
            font-size: 0.9rem;
        }
        .form-group {
            margin-bottom: 1.25rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-dark);
            font-size: 0.9rem;
        }
        .form-group input {
            width: 100%;
            padding: 0.8rem;
            border: 1.5px solid #ddd;
            border-radius: 8px;
            font-family: inherit;
            transition: border-color 0.3s;
        }
        .form-group input:focus {
            outline: none;
            border-color: var(--primary-green);
        }
        .checkbox-group {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            margin-top: 1.5rem;
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: #f9f9f9;
            border-radius: 8px;
            cursor: pointer;
        }
        .checkbox-group input {
            width: 18px;
            height: 18px;
            margin-top: 2px;
        }
        .checkbox-group span {
            font-size: 0.85rem;
            color: #444;
            line-height: 1.4;
        }
        .modal-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        .cancel-btn {
            padding: 0.8rem;
            background: #f5f5f5;
            color: #666;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .cancel-btn:hover {
            background: #eee;
        }
        .confirm-btn {
            padding: 0.8rem;
            background: var(--primary-green);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .confirm-btn:hover {
            background: var(--accent-green);
        }
        .confirm-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
    </style>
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
            <a href="inventory.php" class="nav-link active"><i class='bx bx-box'></i> Equipment Inventory</a>
            <a href="borrow_return.php" class="nav-link"><i class='bx bx-transfer'></i> Borrow / Return</a>
            <a href="logs.php" class="nav-link"><i class='bx bx-history'></i> Logs</a>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <a href="admin_page.php" class="nav-link">
                <i class='bx bx-shield-quarter'></i> Admin
                <?php if ($pending_count > 0): ?>
                    <span class="nav-badge"><?php echo $pending_count; ?></span>
                <?php endif; ?>
            </a>
            <?php endif; ?>
        </nav>

        <div class="user-actions">
            <a href="settings.php" class="action-btn"><i class='bx bx-cog'></i></a>
            <a href="logout.php" class="action-btn"><i class='bx bx-log-out'></i></a>
        </div>
    </header>

    <main class="main-content">
        <div class="welcome-section">
            <h1>Equipment Inventory</h1>
            <p>Browse and borrow available equipment</p>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a href="add_equipment.php" class="borrow-btn" style="display: inline-block; width: auto; background: #2196F3; margin-top: 1rem;">
                    <i class='bx bx-plus'></i> Add New Equipment
                </a>
            <?php endif; ?>
        </div>

        <div class="inventory-grid">
            <?php
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $status_class = '';
                    switch($row['status']) {
                        case 'Available': $status_class = 'status-available'; break;
                        case 'Low Stock': $status_class = 'status-low'; break;
                        case 'Out of Stock': $status_class = 'status-out'; break;
                    }
                    
                    $image_url = !empty($row['image_url']) ? $row['image_url'] : 'https://placehold.co/600x400?text=No+Image';
            ?>
            <div class="equipment-card">
                <img src="<?php echo htmlspecialchars($image_url); ?>" alt="<?php echo htmlspecialchars($row['name']); ?>" class="equipment-image">
                <div class="equipment-details">
                    <h3 class="equipment-title"><?php echo htmlspecialchars($row['name']); ?></h3>
                    <div class="equipment-meta">
                        <span><?php echo htmlspecialchars($row['category']); ?></span>
                        <span class="status-badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($row['status']); ?></span>
                    </div>
                    <p style="margin-bottom: 1rem; color: #666; font-size: 0.9rem;"><?php echo htmlspecialchars($row['description']); ?></p>
                    <div style="margin-bottom: 1rem; font-size: 0.9rem;">
                        <strong>Available:</strong> <?php echo $row['available_quantity']; ?> / <?php echo $row['total_quantity']; ?>
                    </div>
                    
                    <?php if ($row['available_quantity'] > 0): ?>
                    <button type="button" class="borrow-btn" onclick="openBorrowModal(<?php echo $row['id']; ?>, '<?php echo addslashes($row['name']); ?>', <?php echo $row['available_quantity']; ?>)">Borrow Item</button>
                    <?php endif; ?>


                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <form action="actions.php" method="POST" style="margin-top: 0.5rem;" onsubmit="return confirm('Are you sure you want to delete this item?');">
                            <input type="hidden" name="action" value="delete_equipment">
                            <input type="hidden" name="equipment_id" value="<?php echo $row['id']; ?>">
                            <button type="submit" class="borrow-btn" style="background: #ef5350;">
                                <i class='bx bx-trash'></i> Delete Item
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php
                }
            } else {
                echo "<p style='color: white;'>No equipment found.</p>";
            }
            ?>
        </div>
    </main>

    <!-- Borrow Confirmation Modal -->
    <div id="borrowModal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Confirm Borrowing</h2>
                <p id="modalItemName">Item Name</p>
            </div>
            <form id="borrowForm" action="actions.php" method="POST">
                <input type="hidden" name="action" value="borrow">
                <input type="hidden" name="equipment_id" id="modalEquipmentId">
                
                <div class="form-group">
                    <label for="borrow_date">Borrow Date</label>
                    <input type="date" id="borrow_date" name="borrow_date" required value="<?php echo date('Y-m-d'); ?>">
                </div>
                
                <div class="form-group">
                    <label for="borrow_time">Borrow Time</label>
                    <input type="time" id="borrow_time" name="borrow_time" required value="<?php echo date('H:i'); ?>">
                </div>
                
                <div class="form-group">
                    <label for="section">Section/Class</label>
                    <input type="text" id="section" name="section" placeholder="e.g. Grade 10 - Newton" required>
                </div>

                <div class="form-group">
                    <label for="quantity">Quantity to Borrow (Available: <span id="modalAvailableQty">0</span>)</label>
                    <input type="number" id="quantity" name="quantity" min="1" value="1" required>
                </div>

                
                <label class="checkbox-group">
                    <input type="checkbox" id="confirmCheckbox" required>
                    <span>I confirm that I will be responsible for this equipment and return it in good condition.</span>
                </label>
                
                <div class="modal-actions">
                    <button type="button" class="cancel-btn" onclick="closeBorrowModal()">Cancel</button>
                    <button type="submit" id="confirmSubmitBtn" class="confirm-btn">Confirm Borrow</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openBorrowModal(id, name, availableQty) {
            document.getElementById('modalEquipmentId').value = id;
            document.getElementById('modalItemName').textContent = name;
            document.getElementById('modalAvailableQty').textContent = availableQty;
            document.getElementById('quantity').max = availableQty;
            document.getElementById('borrowModal').style.display = 'flex';
            document.body.style.overflow = 'hidden'; // Prevent scroll
        }


        function closeBorrowModal() {
            document.getElementById('borrowModal').style.display = 'none';
            document.body.style.overflow = 'auto';
            document.getElementById('borrowForm').reset();
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('borrowModal');
            if (event.target == modal) {
                closeBorrowModal();
            }
        }
    </script>
</body>
</html>
