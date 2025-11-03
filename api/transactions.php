<?php
require_once '../config/database.php';
require_once '../config/session.php';

header('Content-Type: application/json');
requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$conn = getDBConnection();

switch ($method) {
    case 'GET':
        // Get transactions
        $recent = $_GET['recent'] ?? null;
        
        if ($recent) {
            // Get recent transactions
            $stmt = $conn->prepare("SELECT * FROM transactions WHERE cashier_id = ? 
                                    ORDER BY date_added DESC LIMIT ?");
            $cashierId = getCurrentUserId();
            $stmt->bind_param("ii", $cashierId, $recent);
        } else {
            // Get all transactions
            $stmt = $conn->prepare("SELECT * FROM transactions ORDER BY date_added DESC");
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $transactions = [];
        while ($row = $result->fetch_assoc()) {
            $transactions[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'transactions' => $transactions
        ]);
        break;
    
    case 'POST':
        // Create new transaction
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['items']) || !isset($data['total']) || !isset($data['payment']) || !isset($data['change'])) {
            echo json_encode([
                'success' => false,
                'message' => 'Missing required fields'
            ]);
            break;
        }
        
        // Generate transaction number
        $transactionNumber = 'TXN-' . date('YmdHis') . '-' . rand(1000, 9999);
        $totalAmount = $data['total'];
        $paymentAmount = $data['payment'];
        $changeAmount = $data['change'];
        $cashierId = getCurrentUserId();
        $items = $data['items'];
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Insert transaction
            $stmt = $conn->prepare("INSERT INTO transactions (transaction_number, total_amount, payment_amount, change_amount, cashier_id) 
                                    VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sdddi", $transactionNumber, $totalAmount, $paymentAmount, $changeAmount, $cashierId);
            $stmt->execute();
            $transactionId = $conn->insert_id;
            
            // Insert transaction items
            foreach ($items as $item) {
                $productId = $item['id'];
                $quantity = $item['quantity'];
                $price = $item['price'];
                $subtotal = $price * $quantity;
                
                $stmt = $conn->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, price, subtotal) 
                                        VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iiidd", $transactionId, $productId, $quantity, $price, $subtotal);
                $stmt->execute();
            }
            
            // Commit transaction
            $conn->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'Transaction created successfully',
                'transaction_number' => $transactionNumber
            ]);
        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            echo json_encode([
                'success' => false,
                'message' => 'Error creating transaction: ' . $e->getMessage()
            ]);
        }
        break;
    
    default:
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed'
        ]);
}

closeDBConnection($conn);
?>

