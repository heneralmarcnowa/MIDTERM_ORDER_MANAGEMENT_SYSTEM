<?php
require_once '../config/database.php';
require_once '../config/session.php';

requireLogin();

$conn = getDBConnection();

// Handle product deletion
if (isset($_GET['delete']) && $_GET['delete']) {
    $productId = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $stmt->close();
    header('Location: products.php?deleted=1');
    exit();
}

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
$stmt->close();
closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - COFFEE LAB</title>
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
        .btn-danger {
            background-color: #e74c3c;
            color: white;
        }
        .btn-danger:hover {
            background-color: #c0392b;
        }
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }
        .product-card {
            background-color: var(--surface-color);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        .product-card img {
            width: 100%;
            height: 150px;
            object-fit: contain;
            background-color: #f1f2f3;
            padding: 10px;
        }
        .product-card-content {
            padding: 15px;
        }
        .product-card h3 {
            font-family: var(--heading-font);
            font-size: 20px;
            color: var(--heading-color);
            margin-bottom: 8px;
        }
        .product-card .price {
            font-size: 24px;
            font-weight: 600;
            color: var(--accent-color);
            margin-bottom: 10px;
        }
        .product-card .category {
            display: inline-block;
            padding: 4px 12px;
            background-color: var(--background-color-alt);
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
            color: var(--default-color);
            margin-bottom: 10px;
        }
        .product-card .info {
            font-size: 12px;
            color: rgba(42, 27, 16, 0.6);
            margin-bottom: 15px;
        }
        .product-card-actions {
            display: flex;
            gap: 10px;
        }
        .product-card-actions button {
            flex: 1;
            padding: 8px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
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
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid rgba(42, 27, 16, 0.1);
            border-radius: 8px;
            font-size: 14px;
        }
        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }
        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-success {
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
    </style>
</head>
<body>
    <div class="page-header">
        <h1><i class="fas fa-box"></i> Products Management</h1>
        <div>
            <a href="../index.php" class="btn btn-primary"><i class="fas fa-arrow-left"></i> Back to POS</a>
            <button class="btn btn-primary" onclick="openAddModal()"><i class="fas fa-plus"></i> Add Product</button>
        </div>
    </div>
    
    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success">Product deleted successfully!</div>
    <?php endif; ?>
    
    <div class="products-grid">
        <?php foreach ($products as $product): ?>
            <div class="product-card">
                <img src="../<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                <div class="product-card-content">
                    <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                    <div class="price">₱<?php echo number_format($product['price'], 2); ?></div>
                    <span class="category"><?php echo ucfirst($product['category']); ?></span>
                    <?php if ($product['description']): ?>
                        <p><?php echo htmlspecialchars($product['description']); ?></p>
                    <?php endif; ?>
                    <div class="info">
                        Added by: <?php echo htmlspecialchars($product['added_by_name']); ?><br>
                        Date: <?php echo date('M d, Y', strtotime($product['date_added'])); ?>
                    </div>
                    <div class="product-card-actions">
                        <button class="btn-danger" onclick="deleteProduct(<?php echo $product['id']; ?>)">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Add Product Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <h2 style="margin-bottom: 20px;">Add New Product</h2>
            <form id="addProductForm">
                <div class="form-group">
                    <label for="name">Product Name *</label>
                    <input type="text" id="name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="price">Price (₱) *</label>
                    <input type="number" id="price" name="price" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="category">Category *</label>
                    <select id="category" name="category" required>
                        <option value="">Select Category</option>
                        <option value="coffee">Coffee</option>
                        <option value="food">Food</option>
                        <option value="dessert">Dessert</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="image">Image Path</label>
                    <input type="text" id="image" name="image" placeholder="e.g., assets/img/product.png">
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description"></textarea>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Add Product</button>
                    <button type="button" class="btn" onclick="closeAddModal()" style="flex: 1; background-color: #6c757d; color: white;">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openAddModal() {
            document.getElementById('addModal').style.display = 'block';
        }
        
        function closeAddModal() {
            document.getElementById('addModal').style.display = 'none';
            document.getElementById('addProductForm').reset();
        }
        
        function deleteProduct(id) {
            if (confirm('Are you sure you want to delete this product?')) {
                window.location.href = 'products.php?delete=' + id;
            }
        }
        
        document.getElementById('addProductForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = {
                name: formData.get('name'),
                price: parseFloat(formData.get('price')),
                category: formData.get('category'),
                image: formData.get('image') || 'default.png',
                description: formData.get('description')
            };
            
            try {
                const response = await fetch('../api/products.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('Product added successfully!');
                    location.reload();
                } else {
                    alert('Error adding product: ' + result.message);
                }
            } catch (error) {
                alert('Error adding product. Please try again.');
            }
        });
        
        window.onclick = function(event) {
            const modal = document.getElementById('addModal');
            if (event.target == modal) {
                closeAddModal();
            }
        }
    </script>
</body>
</html>

