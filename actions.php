<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

$email = $_SESSION['email'];
$user_sql = "SELECT id FROM users WHERE email = '$email'";
$user_result = $conn->query($user_sql);
$user_id = null;
if ($user_result && $user_row = $user_result->fetch_assoc()) {
    $user_id = $user_row['id'];
}


function logDebug($msg) {
    file_put_contents('debug.log', date('[Y-m-d H:i:s] ') . $msg . "\n", FILE_APPEND);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'];
    logDebug("Action received: " . $action . " for User ID: " . $user_id);
    logDebug("Current Session Role: " . $_SESSION['role']);

    if ($action == 'borrow') {
        $equipment_id = (int)$_POST['equipment_id'];
        $quantity = (int)$_POST['quantity'];
        
        // Use prepared statements for security
        $stmt = $conn->prepare("SELECT available_quantity FROM equipment WHERE id = ?");
        $stmt->bind_param("i", $equipment_id);
        $stmt->execute();
        $item = $stmt->get_result()->fetch_assoc();

        if ($item['available_quantity'] >= $quantity) {
            $borrow_date = $_POST['borrow_date'];
            $borrow_time = $_POST['borrow_time'];
            $section = $_POST['section'];

            $stmt = $conn->prepare("INSERT INTO borrowings (user_id, equipment_id, quantity, borrow_date, borrow_time, section, status) VALUES (?, ?, ?, ?, ?, ?, 'Pending')");
            $stmt->bind_param("iiisss", $user_id, $equipment_id, $quantity, $borrow_date, $borrow_time, $section);
            
            if ($stmt->execute()) {
                echo "<script>alert('Borrowing request for $quantity item(s) submitted and is pending admin approval!'); window.location.href='inventory.php';</script>";
            } else {
                echo "<script>alert('Error submitting request.'); window.location.href='inventory.php';</script>";
            }
        } else {
            echo "<script>alert('Insufficient stock. Only " . $item['available_quantity'] . " available.'); window.location.href='inventory.php';</script>";
        }


    } elseif ($action == 'approve_borrow') {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            die("Unauthorized");
        }

        $borrow_id = (int)$_POST['borrow_id'];
        
        $stmt = $conn->prepare("SELECT equipment_id, status FROM borrowings WHERE id = ?");
        $stmt->bind_param("i", $borrow_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if ($row['status'] == 'Pending') {
            $equipment_id = $row['equipment_id'];
            
            // Get quantity from borrowing record
            $stmt_qty = $conn->prepare("SELECT quantity FROM borrowings WHERE id = ?");
            $stmt_qty->bind_param("i", $borrow_id);
            $stmt_qty->execute();
            $qty_row = $stmt_qty->get_result()->fetch_assoc();
            $quantity = $qty_row['quantity'];

            $conn->begin_transaction();
            try {
                $stmt1 = $conn->prepare("UPDATE borrowings SET status = 'Borrowed' WHERE id = ?");
                $stmt1->bind_param("i", $borrow_id);
                $stmt1->execute();

                $stmt2 = $conn->prepare("UPDATE equipment SET available_quantity = available_quantity - ? WHERE id = ?");
                $stmt2->bind_param("ii", $quantity, $equipment_id);
                $stmt2->execute();


                $conn->commit();
                echo "<script>alert('Request approved!'); window.location.href='admin_page.php';</script>";
            } catch (Exception $e) {
                $conn->rollback();
                echo "<script>alert('Error approving request.'); window.location.href='admin_page.php';</script>";
            }
        } else {
            echo "<script>alert('Request is not in pending status.'); window.location.href='admin_page.php';</script>";
        }

    } elseif ($action == 'deny_borrow') {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            die("Unauthorized");
        }

        $borrow_id = (int)$_POST['borrow_id'];
        $stmt = $conn->prepare("UPDATE borrowings SET status = 'Denied' WHERE id = ?");
        $stmt->bind_param("i", $borrow_id);

        if ($stmt->execute()) {
            echo "<script>alert('Request denied.'); window.location.href='admin_page.php';</script>";
        } else {
            echo "<script>alert('Error denying request.'); window.location.href='admin_page.php';</script>";
        }

    } elseif ($action == 'return') {
        $borrow_id = (int)$_POST['borrow_id'];
        $return_description = $_POST['return_description'] ?? '';

        $stmt = $conn->prepare("SELECT user_id, equipment_id, status FROM borrowings WHERE id = ?");
        $stmt->bind_param("i", $borrow_id);
        $stmt->execute();
        $borrow_row = $stmt->get_result()->fetch_assoc();

        // Security check: only borrower or admin can return
        if ($borrow_row['user_id'] != $user_id && $_SESSION['role'] !== 'admin') {
            die("Unauthorized");
        }

        if ($borrow_row['status'] == 'Borrowed') {
            $equipment_id = $borrow_row['equipment_id'];
            
            // Get quantity from borrowing record
            $stmt_qty = $conn->prepare("SELECT quantity FROM borrowings WHERE id = ?");
            $stmt_qty->bind_param("i", $borrow_id);
            $stmt_qty->execute();
            $qty_row = $stmt_qty->get_result()->fetch_assoc();
            $quantity = $qty_row['quantity'];

            $conn->begin_transaction();
            try {
                $stmt1 = $conn->prepare("UPDATE borrowings SET return_date = NOW(), status = 'Returning', return_condition = ? WHERE id = ?");
                $stmt1->bind_param("si", $return_description, $borrow_id);
                $stmt1->execute();

                $conn->commit();
                echo "<script>alert('Return request submitted! Please wait for admin approval.'); window.location.href='borrow_return.php';</script>";
            } catch (Exception $e) {
                $conn->rollback();
                echo "<script>alert('Error processing return request.'); window.location.href='borrow_return.php';</script>";
            }
        } else {
            echo "<script>alert('Item is not in borrowed status.'); window.location.href='borrow_return.php';</script>";
        }
    } elseif ($action == 'approve_return') {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            die("Unauthorized");
        }

        $borrow_id = (int)$_POST['borrow_id'];
        
        $stmt = $conn->prepare("SELECT equipment_id, status, quantity FROM borrowings WHERE id = ?");
        $stmt->bind_param("i", $borrow_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if ($row && $row['status'] == 'Returning') {
            $equipment_id = $row['equipment_id'];
            $quantity = $row['quantity'];

            $conn->begin_transaction();
            try {
                $admin_remarks = $_POST['admin_remarks'] ?? '';
                // Set status to Returned and save remarks
                $stmt1 = $conn->prepare("UPDATE borrowings SET status = 'Returned', return_condition = ? WHERE id = ?");
                $stmt1->bind_param("si", $admin_remarks, $borrow_id);
                $stmt1->execute();

                // Increment available quantity
                $stmt2 = $conn->prepare("UPDATE equipment SET available_quantity = available_quantity + ? WHERE id = ?");
                $stmt2->bind_param("ii", $quantity, $equipment_id);
                $stmt2->execute();

                $conn->commit();
                echo "<script>alert('Return approved and stock updated!'); window.location.href='admin_page.php';</script>";
            } catch (Exception $e) {
                $conn->rollback();
                echo "<script>alert('Error approving return.'); window.location.href='admin_page.php';</script>";
            }
        } else {
            echo "<script>alert('Request is not in returning status.'); window.location.href='admin_page.php';</script>";
        }
    } elseif ($action == 'deny_return') {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            die("Unauthorized");
        }

        $borrow_id = (int)$_POST['borrow_id'];
        // Option: reset to Borrowed status?
        $stmt = $conn->prepare("UPDATE borrowings SET status = 'Borrowed' WHERE id = ?");
        $stmt->bind_param("i", $borrow_id);

        if ($stmt->execute()) {
            echo "<script>alert('Return request denied. Status reset to Borrowed.'); window.location.href='admin_page.php';</script>";
        } else {
            echo "<script>alert('Error denying return request.'); window.location.href='admin_page.php';</script>";
        }
    } elseif ($action == 'add_equipment') {
        // Admin only check
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            die("Unauthorized");
        }

        $name = $_POST['name'];
        $category = $_POST['category'];
        $quantity = $_POST['quantity'];
        $description = $_POST['description'];
        $imageUrl = 'https://placehold.co/600x400?text=No+Image'; // Default

        // Handle Image Upload
        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] == 0) {
            $targetDir = "images/";
            if (!file_exists($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            $fileName = basename($_FILES["image_file"]["name"]);
            $targetFilePath = $targetDir . $fileName;
            $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);
            
            // Allow certain file formats
            $allowTypes = array('jpg','png','jpeg','gif');
            if(in_array(strtolower($fileType), $allowTypes)){
                // Upload file to server
                if(move_uploaded_file($_FILES["image_file"]["tmp_name"], $targetFilePath)){
                    $imageUrl = $targetFilePath;
                }
            }
        } elseif (!empty($_POST['image_url'])) {
            $imageUrl = $_POST['image_url'];
        }

        $stmt = $conn->prepare("INSERT INTO equipment (name, category, total_quantity, available_quantity, description, image_url, status) VALUES (?, ?, ?, ?, ?, ?, 'Available')");
        $stmt->bind_param("ssiiss", $name, $category, $quantity, $quantity, $description, $imageUrl);

        if ($stmt->execute()) {
             echo "<script>alert('Equipment added successfully!'); window.location.href='inventory.php';</script>";
        } else {
             echo "<script>alert('Error adding equipment: " . $conn->error . "'); window.location.href='add_equipment.php';</script>";
        }

    } elseif ($action == 'delete_equipment') {
        // Admin only check
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            die("Unauthorized");
        }
        
        $id = isset($_POST['equipment_id']) ? (int)$_POST['equipment_id'] : 0;
        logDebug("Delete attempt for Equipment ID: " . $id);

        if ($id <= 0) {
            echo "<script>alert('Invalid Equipment ID.'); window.location.href='inventory.php';</script>";
            exit();
        }
        
        // Use a transaction to ensure both deletions happen or none
        $conn->begin_transaction();
        try {
            // 1. Manually delete associated borrowing records first to avoid FK constraint errors
            $stmt1 = $conn->prepare("DELETE FROM borrowings WHERE equipment_id = ?");
            $stmt1->bind_param("i", $id);
            $stmt1->execute();
            
            // 2. Delete the equipment
            $stmt2 = $conn->prepare("DELETE FROM equipment WHERE id = ?");
            $stmt2->bind_param("i", $id);
            $stmt2->execute();
            
            if ($stmt2->affected_rows > 0) {
                $conn->commit();
                logDebug("Equipment ID $id and its history deleted successfully.");
                echo "<script>alert('Equipment and its history deleted successfully.'); window.location.href='inventory.php';</script>";
            } else {
                $conn->rollback();
                logDebug("Delete failed: Equipment ID $id not found.");
                echo "<script>alert('Error: Equipment not found.'); window.location.href='inventory.php';</script>";
            }
        } catch (Exception $e) {
            $conn->rollback();
            logDebug("Delete failed: SQL Error - " . $e->getMessage());
            echo "<script>alert('Error deleting equipment: " . addslashes($e->getMessage()) . "'); window.location.href='inventory.php';</script>";
        }

    } elseif ($action == 'exit_admin') {
        logDebug("Executing exit_admin...");
        // Update database to ensure persistence
        $stmt = $conn->prepare("UPDATE users SET role = 'user' WHERE id = ?");
        if (!$stmt) {
            logDebug("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            logDebug("Database updated role to 'user' for ID: " . $user_id);
        } else {
            logDebug("Execute failed: " . $stmt->error);
        }
        
        $_SESSION['role'] = 'user';
        logDebug("Session role set to 'user'. Redirecting...");
        header("Location: dashboard.php");
        exit();
    }
}
?>
