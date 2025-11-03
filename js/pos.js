// Dynamic POS System JavaScript

// Global variables
let currentOrder = [];
let recentOrders = [];
let selectedCategory = 'all';
let searchQuery = '';
let menuItems = [];

// DOM Elements
const menuContainer = document.getElementById('menu-container');
const orderList = document.getElementById('order-list');
const totalElement = document.getElementById('total');
const paymentInput = document.getElementById('payment');
const changeDisplay = document.getElementById('change-display');
const searchInput = document.getElementById('search');
const searchBtn = document.getElementById('search-btn');
const filterBtns = document.querySelectorAll('.filter-btn');
const quickAmountBtns = document.querySelectorAll('.quick-amount');
const payBtn = document.getElementById('pay-btn');
const resetBtn = document.getElementById('reset-btn');
const recentOrdersList = document.getElementById('recent-orders-list');
const currentDateTimeElement = document.getElementById('current-date-time');

// Initialize the POS system
async function initPOS() {
    // Display current date and time
    updateDateTime();
    setInterval(updateDateTime, 1000);
    
    // Load menu items from database
    await loadMenuItems();
    
    // Load recent transactions
    await loadRecentOrders();
    
    // Render menu
    renderMenu();
    
    // Event listeners
    setupEventListeners();
}

// Setup event listeners
function setupEventListeners() {
    searchInput.addEventListener('input', handleSearch);
    searchBtn.addEventListener('click', handleSearch);
    
    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            filterBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            selectedCategory = btn.dataset.category;
            renderMenu();
        });
    });
    
    quickAmountBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            paymentInput.value = btn.dataset.amount;
            updateChangeDisplay();
        });
    });
    
    paymentInput.addEventListener('input', updateChangeDisplay);
    
    payBtn.addEventListener('click', payNow);
    resetBtn.addEventListener('click', resetOrder);
}

// Update date and time display
function updateDateTime() {
    const now = new Date();
    const options = { 
        weekday: 'long', 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    };
    currentDateTimeElement.textContent = now.toLocaleDateString('en-US', options);
}

// Load menu items from API
async function loadMenuItems() {
    try {
        const response = await fetch('api/products.php');
        const data = await response.json();
        
        if (data.success) {
            menuItems = data.products;
        } else {
            console.error('Error loading products:', data.message);
            menuItems = [];
        }
    } catch (error) {
        console.error('Error loading products:', error);
        menuItems = [];
    }
}

// Load recent transactions
async function loadRecentOrders() {
    try {
        const response = await fetch('api/transactions.php?recent=5');
        const data = await response.json();
        
        if (data.success) {
            recentOrders = data.transactions || [];
            renderRecentOrders();
        }
    } catch (error) {
        console.error('Error loading recent orders:', error);
    }
}

// Filter menu items based on search query and category
function filterMenuItems() {
    return menuItems.filter(item => {
        const matchesCategory = selectedCategory === 'all' || item.category === selectedCategory;
        const matchesSearch = item.name.toLowerCase().includes(searchQuery.toLowerCase());
        return matchesCategory && matchesSearch;
    });
}

// Handle search input
function handleSearch() {
    searchQuery = searchInput.value.trim();
    renderMenu();
}

// Render menu items
function renderMenu() {
    const filteredItems = filterMenuItems();
    
    menuContainer.innerHTML = '';
    
    if (filteredItems.length === 0) {
        menuContainer.innerHTML = '<p class="no-results">No items found. Try a different search or category.</p>';
        return;
    }
    
    filteredItems.forEach(item => {
        const menuCard = document.createElement('div');
        menuCard.className = 'menu-card';
        
        menuCard.innerHTML = `
            <img src="${item.image}" alt="${item.name}">
            <div class="menu-card-content">
                <h3>${item.name}</h3>
                <p class="price">₱${parseFloat(item.price).toFixed(2)}</p>
                <div class="quantity-control">
                    <button class="qty-btn minus">-</button>
                    <input type="number" min="1" value="1" class="qty-input">
                    <button class="qty-btn plus">+</button>
                </div>
                <button class="add-btn" data-id="${item.id}">Add to Order</button>
            </div>
        `;
        
        menuContainer.appendChild(menuCard);
        
        // Add event listeners for quantity controls
        const qtyInput = menuCard.querySelector('.qty-input');
        const minusBtn = menuCard.querySelector('.minus');
        const plusBtn = menuCard.querySelector('.plus');
        const addBtn = menuCard.querySelector('.add-btn');
        
        minusBtn.addEventListener('click', () => {
            const currentValue = parseInt(qtyInput.value);
            if (currentValue > 1) {
                qtyInput.value = currentValue - 1;
            }
        });
        
        plusBtn.addEventListener('click', () => {
            const currentValue = parseInt(qtyInput.value);
            qtyInput.value = currentValue + 1;
        });
        
        addBtn.addEventListener('click', () => {
            const quantity = parseInt(qtyInput.value);
            addToOrder(item.id, quantity);
            qtyInput.value = 1;
        });
    });
}

// Add item to order
function addToOrder(itemId, quantity) {
    const item = menuItems.find(item => item.id == itemId);
    
    if (!item) return;
    
    const existingItem = currentOrder.find(orderItem => orderItem.id == itemId);
    
    if (existingItem) {
        existingItem.quantity += quantity;
    } else {
        currentOrder.push({
            id: item.id,
            name: item.name,
            price: parseFloat(item.price),
            quantity: quantity
        });
    }
    
    renderOrder();
    updateTotal();
    
    // Show confirmation message
    showToast(`Added ${quantity} ${item.name} to order`);
}

// Render order items
function renderOrder() {
    orderList.innerHTML = '';
    
    if (currentOrder.length === 0) {
        orderList.innerHTML = '<p class="empty-order">No items in order yet.</p>';
        return;
    }
    
    currentOrder.forEach(item => {
        const orderItem = document.createElement('div');
        orderItem.className = 'ordered-item';
        
        orderItem.innerHTML = `
            <div class="ordered-item-info">
                <div class="ordered-item-name">${item.name}</div>
                <div class="ordered-item-price">₱${item.price.toFixed(2)} × ${item.quantity} = ₱${(item.price * item.quantity).toFixed(2)}</div>
            </div>
            <div class="ordered-item-controls">
                <div class="ordered-item-qty">
                    <button class="qty-change-btn minus" data-id="${item.id}">-</button>
                    <span>${item.quantity}</span>
                    <button class="qty-change-btn plus" data-id="${item.id}">+</button>
                </div>
                <button class="ordered-item-remove" data-id="${item.id}">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        `;
        
        orderList.appendChild(orderItem);
        
        // Add event listeners
        const minusBtn = orderItem.querySelector('.minus');
        const plusBtn = orderItem.querySelector('.plus');
        const removeBtn = orderItem.querySelector('.ordered-item-remove');
        
        minusBtn.addEventListener('click', () => {
            updateOrderItemQuantity(item.id, item.quantity - 1);
        });
        
        plusBtn.addEventListener('click', () => {
            updateOrderItemQuantity(item.id, item.quantity + 1);
        });
        
        removeBtn.addEventListener('click', () => {
            removeFromOrder(item.id);
        });
    });
}

// Update order item quantity
function updateOrderItemQuantity(itemId, newQuantity) {
    if (newQuantity <= 0) {
        removeFromOrder(itemId);
        return;
    }
    
    const item = currentOrder.find(item => item.id == itemId);
    if (item) {
        item.quantity = newQuantity;
        renderOrder();
        updateTotal();
    }
}

// Remove item from order
function removeFromOrder(itemId) {
    currentOrder = currentOrder.filter(item => item.id != itemId);
    renderOrder();
    updateTotal();
}

// Update total amount
function updateTotal() {
    const total = currentOrder.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    totalElement.textContent = `Total: ₱${total.toFixed(2)}`;
    updateChangeDisplay();
}

// Update change display
function updateChangeDisplay() {
    const total = currentOrder.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const payment = parseFloat(paymentInput.value) || 0;
    const change = payment - total;
    
    if (change >= 0) {
        changeDisplay.textContent = `Change: ₱${change.toFixed(2)}`;
        changeDisplay.style.color = 'var(--default-color)';
    } else {
        changeDisplay.textContent = `Insufficient: ₱${Math.abs(change).toFixed(2)}`;
        changeDisplay.style.color = '#e74c3c';
    }
}

// Process payment
async function payNow() {
    const total = currentOrder.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const payment = parseFloat(paymentInput.value) || 0;
    
    if (currentOrder.length === 0) {
        alert('Please add items to your order first.');
        return;
    }
    
    if (payment < total) {
        alert('Insufficient payment amount.');
        return;
    }
    
    const change = payment - total;
    
    // Create transaction
    try {
        const response = await fetch('api/transactions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                items: currentOrder,
                total: total,
                payment: payment,
                change: change
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert(`Payment successful! Transaction #${data.transaction_number}\nChange: ₱${change.toFixed(2)}`);
            
            // Reset order
            resetOrder();
            
            // Reload recent orders
            await loadRecentOrders();
        } else {
            alert('Error processing payment: ' + data.message);
        }
    } catch (error) {
        console.error('Error processing payment:', error);
        alert('Error processing payment. Please try again.');
    }
}

// Reset order
function resetOrder() {
    currentOrder = [];
    renderOrder();
    updateTotal();
    paymentInput.value = '';
    changeDisplay.textContent = 'Change: ₱0.00';
    changeDisplay.style.color = 'var(--default-color)';
}

// Render recent orders
function renderRecentOrders() {
    recentOrdersList.innerHTML = '';
    
    if (recentOrders.length === 0) {
        recentOrdersList.innerHTML = '<p class="no-recent-orders">No recent orders.</p>';
        return;
    }
    
    recentOrders.forEach(order => {
        const orderItem = document.createElement('div');
        orderItem.className = 'recent-order-item';
        
        const date = new Date(order.date_added);
        const timeOptions = { hour: '2-digit', minute: '2-digit' };
        const dateOptions = { month: 'short', day: 'numeric' };
        
        const time = date.toLocaleTimeString('en-US', timeOptions);
        const dateStr = date.toLocaleDateString('en-US', dateOptions);
        
        orderItem.innerHTML = `
            <div class="recent-order-time">${dateStr}, ${time}</div>
            <div class="recent-order-total">₱${parseFloat(order.total_amount).toFixed(2)}</div>
        `;
        
        recentOrdersList.appendChild(orderItem);
    });
}

// Show toast notification
function showToast(message) {
    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.classList.add('show');
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => {
                document.body.removeChild(toast);
            }, 300);
        }, 2000);
    }, 100);
}

// Initialize the POS system when the DOM is loaded
document.addEventListener('DOMContentLoaded', initPOS);

