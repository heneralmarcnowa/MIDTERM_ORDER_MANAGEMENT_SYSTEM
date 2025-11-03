<?php
require_once '../config/database.php';
require_once '../config/session.php';

header('Content-Type: application/json');
requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$conn = getDBConnection();

switch ($method) {
    case 'GET':
        // Get all products
        $stmt = $conn->prepare("SELECT p.*, u.full_name as added_by_name FROM products p 
                                LEFT JOIN users u ON p.added_by = u.id 
                                ORDER BY p.date_added DESC");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $products = [];
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'products' => $products
        ]);
        break;
    
    case 'POST':
        // Add new product
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['name']) || !isset($data['price']) || !isset($data['category'])) {
            echo json_encode([
                'success' => false,
                'message' => 'Missing required fields'
            ]);
            break;
        }
        
        $name = $data['name'];
        $price = $data['price'];
        $category = $data['category'];
        $description = $data['description'] ?? '';
        $image = $data['image'] ?? 'default.png';
        $added_by = getCurrentUserId();
        
        $stmt = $conn->prepare("INSERT INTO products (name, price, category, description, image, added_by) 
                                VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sddssi", $name, $price, $category, $description, $image, $added_by);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Product added successfully',
                'product_id' => $conn->insert_id
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Error adding product: ' . $conn->error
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

