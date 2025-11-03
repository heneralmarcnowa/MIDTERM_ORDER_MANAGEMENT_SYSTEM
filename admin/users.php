<?php
require_once '../config/database.php';
require_once '../config/session.php';

requireRole('superadmin');

$conn = getDBConnection();
$success = '';
$error = '';

// Handle user suspension/reactivation
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $userId = $_GET['id'];
    $stmt = $conn->prepare("SELECT is_active FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    $newStatus = $user['is_active'] == 1 ? 0 : 1;
    $stmt = $conn->prepare("UPDATE users SET is_active = ? WHERE id = ?");
    $stmt->bind_param("ii", $newStatus, $userId);
    $stmt->execute();
    $stmt->close();
    
    $success = $newStatus == 0 ? 'User suspended successfully!' : 'User reactivated successfully!';
}

// Handle user registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_admin'])) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $full_name = $_POST['full_name'] ?? '';
    $email = $_POST['email'] ?? '';
    
    if (!empty($username) && !empty($password) && !empty($full_name)) {
        // Check if username already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Username already exists!';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $createdBy = getCurrentUserId();
            
            $stmt = $conn->prepare("INSERT INTO users (username, password, role, full_name, email, created_by) 
                                    VALUES (?, ?, 'admin', ?, ?, ?)");
            $stmt->bind_param("ssssi", $username, $hashedPassword, $full_name, $email, $createdBy);
            
            if ($stmt->execute()) {
                $success = 'Admin registered successfully!';
            } else {
                $error = 'Error registering admin: ' . $conn->error;
            }
        }
        $stmt->close();
    } else {
        $error = 'Please fill in all required fields.';
    }
}

// Get all users
$stmt = $conn->prepare("SELECT u.*, creator.full_name as created_by_name 
                        FROM users u 
                        LEFT JOIN users creator ON u.created_by = creator.id 
                        ORDER BY u.date_added DESC");
$stmt->execute();
$result = $stmt->get_result();
$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
$stmt->close();
closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - COFFEE LAB</title>
    <link href="../assets/img/favicon.png" rel="icon">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Montserrat:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <style>
        body {
            background-color: var(--background-color);
            padding: 20px;
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .page-header h1 {
            font-family: var(--heading-font);
            font-size: 32px;
            color: var(--heading-color);
        }
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-primary {
            background-color: var(--accent-color);
            color: white;
        }
        .btn-primary:hover {
            background-color: var(--accent-color-dark);
        }
        .btn-warning {
            background-color: #ffc107;
            color: white;
        }
        .btn-warning:hover {
            background-color: #e0a800;
        }
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-success {
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        .alert-danger {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        table {
            width: 100%;
            background-color: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }
        thead {
            background-color: var(--accent-color);
            color: white;
        }
        th, td {
            padding: 15px;
            text-align: left;
        }
        th {
            font-weight: 600;
        }
        tbody tr {
            border-bottom: 1px solid rgba(42, 27, 16, 0.05);
        }
        tbody tr:last-child {
            border-bottom: none;
        }
        .badge {
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-superadmin {
            background-color: #9b59b6;
            color: white;
        }
        .badge-admin {
            background-color: var(--accent-color);
            color: white;
        }
        .badge-active {
            background-color: #27ae60;
            color: white;
        }
        .badge-suspended {
            background-color: #e74c3c;
            color: white;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid rgba(42, 27, 16, 0.1);
            border-radius: 8px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="page-header">
        <h1><i class="fas fa-users"></i> User Management</h1>
        <div>
            <a href="../index.php" class="btn btn-primary"><i class="fas fa-arrow-left"></i> Back to POS</a>
            <button class="btn btn-primary" onclick="openRegisterModal()"><i class="fas fa-user-plus"></i> Register Admin</button>
        </div>
    </div>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Created By</th>
                <th>Date Added</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?php echo $user['id']; ?></td>
                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($user['email'] ?? '-'); ?></td>
                    <td>
                        <span class="badge badge-<?php echo $user['role']; ?>">
                            <?php echo strtoupper($user['role']); ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge badge-<?php echo $user['is_active'] ? 'active' : 'suspended'; ?>">
                            <?php echo $user['is_active'] ? 'Active' : 'Suspended'; ?>
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars($user['created_by_name'] ?? 'System'); ?></td>
                    <td><?php echo date('M d, Y', strtotime($user['date_added'])); ?></td>
                    <td>
                        <?php if ($user['id'] != getCurrentUserId() && $user['role'] == 'admin'): ?>
                            <a href="?toggle=1&id=<?php echo $user['id']; ?>" 
                               class="btn btn-warning" 
                               onclick="return confirm('Are you sure you want to <?php echo $user['is_active'] ? 'suspend' : 'reactivate'; ?> this user?')">
                                <i class="fas fa-<?php echo $user['is_active'] ? 'ban' : 'check'; ?>"></i>
                                <?php echo $user['is_active'] ? 'Suspend' : 'Reactivate'; ?>
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <!-- Register Admin Modal -->
    <div id="registerModal" class="modal">
        <div class="modal-content">
            <h2 style="margin-bottom: 20px;">Register New Admin</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="username">Username *</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email">
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" name="register_admin" class="btn btn-primary" style="flex: 1;">Register</button>
                    <button type="button" class="btn" onclick="closeRegisterModal()" style="flex: 1; background-color: #6c757d; color: white;">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openRegisterModal() {
            document.getElementById('registerModal').style.display = 'block';
        }
        
        function closeRegisterModal() {
            document.getElementById('registerModal').style.display = 'none';
            document.querySelector('#registerModal form').reset();
        }
        
        window.onclick = function(event) {
            const modal = document.getElementById('registerModal');
            if (event.target == modal) {
                closeRegisterModal();
            }
        }
    </script>
</body>
</html>

