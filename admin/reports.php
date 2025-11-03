<?php
require_once '../config/database.php';
require_once '../config/session.php';

requireLogin();

$conn = getDBConnection();

// Get date filters
$dateStart = $_GET['date_start'] ?? date('Y-m-01'); // First day of current month
$dateEnd = $_GET['date_end'] ?? date('Y-m-t'); // Last day of current month

// Build where clause based on role
$whereClause = "WHERE DATE(t.date_added) BETWEEN ? AND ?";
$params = [$dateStart, $dateEnd];
$paramTypes = "ss";

// If not superadmin, filter by cashier
if (getCurrentUserRole() !== 'superadmin') {
    $whereClause .= " AND t.cashier_id = ?";
    $params[] = getCurrentUserId();
    $paramTypes .= "i";
}

// Get transactions with details
$sql = "SELECT t.*, u.full_name as cashier_name 
        FROM transactions t 
        LEFT JOIN users u ON t.cashier_id = u.id 
        $whereClause 
        ORDER BY t.date_added DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($paramTypes, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$transactions = [];
while ($row = $result->fetch_assoc()) {
    $transactions[] = $row;
}
$stmt->close();

// Calculate total
$totalAmount = array_sum(array_column($transactions, 'total_amount'));

// Handle PDF generation
if (isset($_GET['pdf'])) {
    // If you later add Dompdf/TCPDF, you can require it here conditionally.
    // For now, just show a printable HTML view.
    ob_start();
    include 'pdf_template.php';
    $html = ob_get_clean();
    header('Content-Type: text/html');
    echo $html;
    exit();
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - COFFEE LAB</title>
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
        .btn-success {
            background-color: #27ae60;
            color: white;
        }
        .btn-success:hover {
            background-color: #229954;
        }
        .filter-section {
            background-color: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }
        .filter-form {
            display: flex;
            gap: 15px;
            align-items: flex-end;
        }
        .form-group {
            flex: 1;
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
        tfoot {
            background-color: var(--background-color-alt);
            font-weight: 600;
        }
        .no-transactions {
            text-align: center;
            padding: 40px;
            color: rgba(42, 27, 16, 0.6);
        }
    </style>
</head>
<body>
    <div class="page-header">
        <h1><i class="fas fa-chart-bar"></i> Transaction Reports</h1>
        <div>
            <a href="../index.php" class="btn btn-primary"><i class="fas fa-arrow-left"></i> Back to POS</a>
        </div>
    </div>
    
    <div class="filter-section">
        <form method="GET" class="filter-form">
            <div class="form-group">
                <label for="date_start">Start Date</label>
                <input type="date" id="date_start" name="date_start" value="<?php echo htmlspecialchars($dateStart); ?>" required>
            </div>
            <div class="form-group">
                <label for="date_end">End Date</label>
                <input type="date" id="date_end" name="date_end" value="<?php echo htmlspecialchars($dateEnd); ?>" required>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary" style="width: 100%;"><i class="fas fa-search"></i> Filter</button>
            </div>
            <div class="form-group">
                <a href="?date_start=<?php echo htmlspecialchars($dateStart); ?>&date_end=<?php echo htmlspecialchars($dateEnd); ?>&pdf=1" 
                   class="btn btn-success" 
                   style="width: 100%;" 
                   target="_blank">
                    <i class="fas fa-file-pdf"></i> Print PDF
                </a>
            </div>
        </form>
    </div>
    
    <?php if (count($transactions) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Transaction #</th>
                    <th>Date</th>
                    <?php if (getCurrentUserRole() === 'superadmin'): ?>
                        <th>Cashier</th>
                    <?php endif; ?>
                    <th>Total Amount</th>
                    <th>Payment</th>
                    <th>Change</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $transaction): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($transaction['transaction_number']); ?></td>
                        <td><?php echo date('M d, Y H:i', strtotime($transaction['date_added'])); ?></td>
                        <?php if (getCurrentUserRole() === 'superadmin'): ?>
                            <td><?php echo htmlspecialchars($transaction['cashier_name']); ?></td>
                        <?php endif; ?>
                        <td>₱<?php echo number_format($transaction['total_amount'], 2); ?></td>
                        <td>₱<?php echo number_format($transaction['payment_amount'], 2); ?></td>
                        <td>₱<?php echo number_format($transaction['change_amount'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="<?php echo getCurrentUserRole() === 'superadmin' ? '5' : '4'; ?>" style="text-align: right; font-size: 18px;">
                        TOTAL SALES:
                    </td>
                    <td style="font-size: 18px; color: var(--accent-color);">
                        ₱<?php echo number_format($totalAmount, 2); ?>
                    </td>
                </tr>
            </tfoot>
        </table>
    <?php else: ?>
        <table>
            <tbody>
                <tr>
                    <td class="no-transactions">
                        <i class="fas fa-inbox" style="font-size: 48px; opacity: 0.3; margin-bottom: 15px;"></i>
                        <p>No transactions found for the selected date range.</p>
                    </td>
                </tr>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>

