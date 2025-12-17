<?php
// FILE: inventory.php
// PURPOSE: Manage laundry supplies and stock levels.
// FEATURES: Add Items, Update Stock, Low Stock Alerts, Admin Dropdown.

require_once "auth.php"; 
// Note: Assuming 'auth.php' defines check_authentication() and provides $pdo connection.
check_authentication(); 

// Set the timezone
date_default_timezone_set('Asia/Manila');

// ----------------------------------------------------
// DYNAMIC USER DATA & UI SETUP
// ----------------------------------------------------
$userName = $_SESSION['user_name'] ?? 'Admin';
$userRole = $_SESSION['user_role'] ?? 'Manager';
$nameParts = explode(' ', $userName);
$firstName = $nameParts[0];
$avatarName = urlencode($userName);

// Logic for Time-based Greeting
$hour = date('H');
if ($hour >= 5 && $hour <= 11) {
    $greeting = 'Good Morning';
} elseif ($hour >= 12 && $hour <= 17) {
    $greeting = 'Good Afternoon';
} else {
    $greeting = 'Good Evening';
}

$isOrdersActive = false; 
$currentSubPage = 'inventory'; 

// Filter and Search
$searchTerm = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? 'All'; // 'All', 'LowStock', 'OutStock', 'InStock'

$inventoryItems = [];
$message = '';
$messageType = '';

// ----------------------------------------------------
// HELPER FUNCTIONS 
// ----------------------------------------------------

function formatCurrency($amount) {
    $num = (float)$amount;
    return '₱' . number_format($num, 2);
}

function getStockStatus($stock, $threshold) {
    if ($stock <= 0.01) {
        return ['status' => 'Out of Stock', 'class' => 'bg-red-100 text-red-700 border border-red-200'];
    } elseif ($stock <= $threshold) {
        return ['status' => 'Low Stock', 'class' => 'bg-yellow-100 text-yellow-700 border border-yellow-200'];
    } else {
        return ['status' => 'In Stock', 'class' => 'bg-green-100 text-green-700 border border-green-200'];
    }
}

// ----------------------------------------------------
// INVENTORY UPDATE/ADD LOGIC (Handles POST)
// ----------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    global $pdo;
    
    $action = $_POST['action'] ?? '';
    
    // Inputs
    $itemId = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
    $itemName = filter_input(INPUT_POST, 'item_name', FILTER_SANITIZE_SPECIAL_CHARS);
    $stockLevel = filter_input(INPUT_POST, 'stock_level', FILTER_VALIDATE_FLOAT);
    $unit = filter_input(INPUT_POST, 'unit', FILTER_SANITIZE_SPECIAL_CHARS);
    $costPerUnit = filter_input(INPUT_POST, 'cost_per_unit', FILTER_VALIDATE_FLOAT);
    $threshold = filter_input(INPUT_POST, 'low_stock_threshold', FILTER_VALIDATE_FLOAT);

    // ADD NEW ITEM
    if ($action === 'add' && $itemName && $stockLevel !== false && $unit && $costPerUnit !== false) {
        try {
            $sql = "INSERT INTO inventory (item_name, stock_level, unit, cost_per_unit, low_stock_threshold) VALUES (?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$itemName, $stockLevel, $unit, $costPerUnit, $threshold]);
            
            $message = "Successfully added new item: **{$itemName}**.";
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = "Database Error: Failed to add item. " . $e->getMessage();
            $messageType = 'error';
        }
    } 
    // UPDATE STOCK LEVEL
    elseif ($action === 'update_stock' && $itemId && $stockLevel !== false) {
        try {
            $sql = "UPDATE inventory SET stock_level = ? WHERE item_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$stockLevel, $itemId]);
            
            $message = "Stock level updated successfully.";
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = "Database Error: Failed to update stock. " . $e->getMessage();
            $messageType = 'error';
        }
    }
    
    // Redirect to clear POST data and display toast
    header("Location: inventory.php?search={$searchTerm}&status={$statusFilter}&msg=" . urlencode($message) . "&type=" . urlencode($messageType));
    exit;
}

// ----------------------------------------------------
// DATABASE FETCHING LOGIC 
// ----------------------------------------------------

if (isset($pdo)) {
    try {
        $sql = "
            SELECT 
                item_id, item_name, stock_level, unit, cost_per_unit, low_stock_threshold
            FROM 
                inventory
            WHERE 
                1=1
        ";
        $params = [];

        // 1. Status Filter
        if ($statusFilter === 'LowStock') {
            $sql .= " AND stock_level <= low_stock_threshold AND stock_level > 0.01";
        } elseif ($statusFilter === 'OutStock') {
            $sql .= " AND stock_level <= 0.01";
        } elseif ($statusFilter === 'InStock') {
            $sql .= " AND stock_level > low_stock_threshold";
        }
        
        // 2. Search Term Filter
        if ($searchTerm) {
            $sql .= " AND (CAST(item_id AS CHAR) LIKE ? OR item_name LIKE ?)";
            $searchParam = "%{$searchTerm}%";
            $params[] = $searchParam;
            $params[] = $searchParam;
        }

        // Order by: Out of Stock -> Low Stock -> Normal
        $sql .= " ORDER BY 
                    CASE 
                        WHEN stock_level <= 0.01 THEN 1
                        WHEN stock_level <= low_stock_threshold THEN 2
                        ELSE 3 
                    END, 
                    item_name ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $inventoryItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        $errorMessage = "Database Error: Failed to fetch inventory. " . $e->getMessage();
    }
} else {
    $errorMessage = "System Error: Database connection object (\$pdo) is not available.";
}

// Get message from GET parameters for JS Toast
if (isset($_GET['msg']) && isset($_GET['type'])) {
    $message = filter_input(INPUT_GET, 'msg', FILTER_SANITIZE_SPECIAL_CHARS);
    $messageType = filter_input(INPUT_GET, 'type', FILTER_SANITIZE_SPECIAL_CHARS);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory - Laundry Service Management System</title>
    
    <link rel="icon" type="image/png" href="images/washing_machine.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        
        /* Custom Colors */
        :root {
            --color-primary: #007BFF;
            --color-accent: #FFD700;
            --color-primary-light: #E6F0FF;
        }

        .bg-primary { background-color: var(--color-primary); }
        .text-primary { color: var(--color-primary); }
        .hover\:bg-primary-light:hover { background-color: var(--color-primary-light); }
        .text-accent { color: var(--color-accent); }
        
        /* Modal Styles */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.75);
            display: none; 
            z-index: 50;
            justify-content: center;
            align-items: center;
        }

        /* Toast Notification (Center Position) */
        #toast-notification {
            position: fixed;
            top: 50%;     
            left: 50%;    
            z-index: 100;
            opacity: 0;
            transform: translate(-50%, -150%);
            transition: opacity 0.3s ease-in-out, transform 0.3s ease-in-out;
            max-width: 350px;
            pointer-events: none; 
        }
        #toast-notification.show {
            opacity: 1;
            transform: translate(-50%, -50%);
            pointer-events: auto; 
        }
        .toast-success { border-left: 5px solid #10B981; } 
        .toast-error { border-left: 5px solid #EF4444; } 

    </style>
</head>
<body class="bg-gray-100 text-slate-800 antialiased">

    <div class="flex h-screen overflow-hidden">
        
        <aside class="w-64 bg-primary text-white border-r border-gray-700 hidden md:flex flex-col justify-between shadow-xl shadow-blue-900/50">
            <div>
                <div class="h-20 flex items-center px-8 border-b border-blue-700">
                    <a href="dashboard.php" class="flex items-center gap-2 text-white hover:opacity-80 transition">
                        <div class="w-10 h-10 rounded-full bg-white text-primary flex items-center justify-center font-bold text-lg border-2 border-accent">
                            TL
                        </div>
                        <div>
                            <h1 class="font-black text-2xl tracking-tight leading-none text-accent">Thirdy's Labada</h1>
                        </div>
                    </a>
                </div>

                <nav class="mt-6 px-4 space-y-1">
                    <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200 group">
                        <i class="fa-solid fa-chart-pie w-5"></i> Dashboard
                    </a>
                    <a href="customers.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200 group">
                        <i class="fa-solid fa-users w-5"></i> Customers
                    </a>
                    <div class="relative">
                        <button id="ordersDropdownToggle" class="w-full flex items-center justify-between gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200 group" aria-expanded="false">
                            <div class="flex items-center gap-3">
                                <i class="fa-solid fa-basket-shopping w-5"></i>
                                Laundry Services
                            </div>
                            <i class="fa-solid fa-chevron-up text-xs transition-transform rotate-180"></i>
                        </button>
                        
                        <div id="ordersDropdownMenu" class="pl-6 pt-1 space-y-1 hidden">
                            <a href="add_order.php" class="flex items-center gap-3 px-4 py-2 text-sm text-blue-100 hover:bg-blue-700 rounded-lg transition-all duration-200 group">
                                <i class="fa-solid fa-plus text-xs w-5"></i> Add New Services
                            </a>
                            <a href="orders.php" class="flex items-center gap-3 px-4 py-2 text-sm text-blue-100 hover:bg-blue-700 rounded-lg transition-all duration-200 group">
                                <i class="fa-solid fa-list-ul text-xs w-5"></i> All Services
                            </a>
                            <a href="track_progress.php" class="flex items-center gap-3 px-4 py-2 text-sm text-blue-100 hover:bg-blue-700 rounded-lg transition-all duration-200 group">
                                <i class="fa-solid fa-hourglass-half text-xs w-5"></i> Track Progress
                            </a>
                        </div>
                    </div>
                    <a href="payments.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200 group">
                        <i class="fa-solid fa-credit-card w-5"></i> Payments
                    </a>
                    <a href="inventory.php" class="flex items-center gap-3 px-4 py-3 bg-white text-primary rounded-xl font-bold transition-all duration-200 group shadow-md">
                        <i class="fa-solid fa-boxes-stacked w-5"></i> Inventory
                    </a>   
                    <a href="reports.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200 group">
                        <i class="fa-solid fa-chart-line w-5"></i> Reports
                    </a>
                    <a href="settings.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200 group">
                        <i class="fa-solid fa-gear w-5"></i> Settings
                    </a>
                </nav>
            </div>

            <div class="p-4 border-t border-blue-700">
                <p class="text-xs text-center text-blue-300">© 2025 Thirdy's Labada Management</p>
            </div>
        </aside>

        <main class="flex-1 flex flex-col h-full overflow-hidden relative">
            
            <header class="h-20 bg-white border-b border-gray-200 flex items-center justify-between px-8 z-10 shadow-md">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800">Inventory Management</h2>
                    <p class="text-sm text-gray-500">Track and manage laundry supplies and stock levels.</p>
                </div>
                
                <div class="flex items-center gap-6">
                    <button class="relative text-gray-400 hover:text-primary transition transform hover:scale-110">
                        <i class="fa-solid fa-bell text-xl"></i>
                        <span class="absolute -top-1 -right-1 w-2.5 h-2.5 bg-red-500 rounded-full border-2 border-white animate-pulse"></span>
                    </button>

                    <div class="relative pl-6 border-l border-gray-200">
                        <div id="profileToggle" class="flex items-center gap-3 cursor-pointer hover:opacity-80 transition" aria-haspopup="true" aria-expanded="false">
                            <div class="text-right hidden sm:block">
                                <p class="text-sm font-bold text-gray-800"><?php echo htmlspecialchars($userName); ?></p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($userRole); ?></p>
                            </div>
                            <img src="https://ui-avatars.com/api/?name=<?php echo $avatarName; ?>&background=007BFF&color=fff" alt="Profile" class="w-10 h-10 rounded-full border-2 border-white shadow-sm cursor-pointer hover:shadow-md transition hover:scale-105">
                        </div>
                        
                        <div id="profileDropdown" class="absolute right-0 mt-3 w-48 bg-white rounded-xl shadow-2xl border border-gray-100 z-20 opacity-0 invisible transition-all duration-200 transform translate-y-1 origin-top-right scale-95" role="menu" aria-orientation="vertical" aria-labelledby="profileToggle" tabindex="-1">
                            <div class="p-3 border-b border-gray-50">
                                <p class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($userName); ?></p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($userRole); ?></p>
                            </div>
                            <a href="settings.php" class="flex items-center gap-2 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 transition" role="menuitem" tabindex="-1">
                                <i class="fa-solid fa-user-gear w-4"></i> Profile Settings
                            </a>
                            <div class="border-t border-gray-100"></div>
                            <a href="logout.php" class="flex items-center gap-2 px-3 py-2 text-sm text-red-500 hover:bg-red-50 transition rounded-b-xl font-medium" role="menuitem" tabindex="-1">
                                <i class="fa-solid fa-right-from-bracket w-4"></i> Logout
                            </a>
                        </div>
                    </div>
                </div>
                </header>
            
            <div class="flex-1 overflow-y-auto px-8 py-8"> 
                
                <?php if (isset($errorMessage)): ?>
                    <div class="p-4 mb-4 text-sm rounded-lg bg-red-100 text-red-700" role="alert">
                        <span class="font-medium">Error!</span> <?php echo $errorMessage; ?>
                    </div>
                <?php endif; ?>

                <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
                     <button onclick="openAddItemModal()" class="flex items-center gap-2 px-4 py-3 bg-green-600 text-white font-medium rounded-xl hover:bg-green-700 transition shadow-lg shadow-green-500/50">
                        <i class="fa-solid fa-plus text-sm"></i> Add New Item
                    </button>
                    
                    <form method="GET" action="inventory.php" class="flex gap-4 items-center w-full md:w-2/3">
                        <select id="status-filter" name="status" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary transition duration-150">
                            <option value="All" <?php echo $statusFilter === 'All' ? 'selected' : ''; ?>>All Statuses</option>
                            <option value="InStock" <?php echo $statusFilter === 'InStock' ? 'selected' : ''; ?>>In Stock Only</option>
                            <option value="LowStock" <?php echo $statusFilter === 'LowStock' ? 'selected' : ''; ?>>Low Stock Only</option>
                            <option value="OutStock" <?php echo $statusFilter === 'OutStock' ? 'selected' : ''; ?>>Out of Stock</option>
                        </select>
                        <div class="relative flex-1">
                             <input type="text" name="search" placeholder="Search by Item ID or Name" 
                                class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary transition-all text-sm"
                                value="<?php echo htmlspecialchars($searchTerm); ?>">
                             <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 text-sm"></i>
                        </div>
                        <button type="submit" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-blue-700 transition duration-150">
                            <i class="fa-solid fa-filter"></i>
                        </button>
                    </form>
                </div>


                <div class="bg-white p-6 rounded-xl shadow-lg overflow-x-auto border border-gray-100">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Item ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Item Name</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Stock Level</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Cost/Unit</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (empty($inventoryItems)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">
                                        No inventory items found. Click "Add New Item" to start.
                                    </td>
                                </tr>
                            <?php endif; ?>

                            <?php foreach ($inventoryItems as $item): 
                                $status = getStockStatus($item['stock_level'], $item['low_stock_threshold']);
                            ?>
                                <tr class="hover:bg-gray-50 transition"
                                    data-item-id="<?php echo $item['item_id']; ?>" 
                                    data-item-name="<?php echo htmlspecialchars($item['item_name']); ?>"
                                    data-stock="<?php echo number_format($item['stock_level'], 2, '.', ''); ?>"
                                    data-unit="<?php echo htmlspecialchars($item['unit']); ?>"
                                    data-cost="<?php echo number_format($item['cost_per_unit'], 2, '.', ''); ?>"
                                    data-threshold="<?php echo number_format($item['low_stock_threshold'], 2, '.', ''); ?>">

                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-primary">#<?php echo $item['item_id']; ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($item['item_name']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-bold">
                                        <?php echo number_format($item['stock_level'], 2); ?> <span class="text-gray-500 text-xs font-normal"><?php echo htmlspecialchars($item['unit']); ?></span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium">
                                        <?php echo formatCurrency($item['cost_per_unit']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status['class']; ?>">
                                            <?php echo $status['status']; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium text-center">
                                        <button onclick="openUpdateStockModal(this)" class="text-primary hover:text-blue-700 transition duration-150 p-2 rounded-lg hover:bg-blue-50" title="Update Stock">
                                            <i class="fa-solid fa-pen-to-square mr-1"></i> Update
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </main>
    </div>
    
    <div id="updateStockModal" class="modal">
        <div class="modal-content bg-white rounded-lg shadow-2xl p-6 w-full max-w-md">
            <h3 class="text-xl font-bold text-gray-800 border-b pb-3 mb-4">Update Stock Level</h3>
            <form id="updateStockForm" method="POST" action="inventory.php">
                <input type="hidden" name="action" value="update_stock">
                <input type="hidden" id="modal-update-item-id" name="item_id">

                <div class="space-y-4">
                    <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <p class="text-sm font-semibold text-gray-600">Item Name:</p>
                        <p class="text-lg font-bold text-gray-900" id="modal-update-item-name">--</p>
                        <p class="text-sm font-semibold text-gray-600 mt-2">Current Stock:</p>
                        <p class="text-lg font-bold text-primary" id="modal-update-current-stock">--</p>
                    </div>

                    <div>
                        <label for="modal-new-stock" class="block text-sm font-medium text-gray-700 mb-1">New Total Stock Level <span class="text-red-500">*</span></label>
                        <input type="number" step="0.01" id="modal-new-stock" name="stock_level" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary transition duration-150" placeholder="Enter new quantity">
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" onclick="closeUpdateStockModal()" class="px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-xl text-gray-700 bg-white hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-primary hover:bg-blue-700 transition duration-150">
                        <i class="fa-solid fa-floppy-disk mr-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <div id="addItemModal" class="modal">
        <div class="modal-content bg-white rounded-lg shadow-2xl p-6 w-full max-w-md">
            <h3 class="text-xl font-bold text-gray-800 border-b pb-3 mb-4">Add New Inventory Item</h3>
            <form id="addItemForm" method="POST" action="inventory.php">
                <input type="hidden" name="action" value="add">

                <div class="space-y-4">
                    <div>
                        <label for="item_name" class="block text-sm font-medium text-gray-700 mb-1">Item Name <span class="text-red-500">*</span></label>
                        <input type="text" id="item_name" name="item_name" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary transition duration-150" placeholder="e.g., Premium Detergent">
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                             <label for="stock_level" class="block text-sm font-medium text-gray-700 mb-1">Initial Stock <span class="text-red-500">*</span></label>
                             <input type="number" step="0.01" id="stock_level" name="stock_level" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary transition duration-150" value="0.00">
                        </div>
                        <div>
                             <label for="unit" class="block text-sm font-medium text-gray-700 mb-1">Unit <span class="text-red-500">*</span></label>
                             <select id="unit" name="unit" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary transition duration-150">
                                 <option value="kg">kg</option>
                                 <option value="Liters">Liters</option>
                                 <option value="pcs">pcs</option>
                                 <option value="Box">Box</option>
                                 <option value="Pack">Pack</option>
                             </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                             <label for="cost_per_unit" class="block text-sm font-medium text-gray-700 mb-1">Cost Per Unit (₱) <span class="text-red-500">*</span></label>
                             <input type="number" step="0.01" id="cost_per_unit" name="cost_per_unit" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary transition duration-150" placeholder="e.g., 50.00">
                        </div>
                        <div>
                            <label for="low_stock_threshold" class="block text-sm font-medium text-gray-700 mb-1">Low Alert Limit <span class="text-red-500">*</span></label>
                             <input type="number" step="0.01" id="low_stock_threshold" name="low_stock_threshold" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary transition duration-150" value="5.00">
                             <p class="text-xs text-gray-500 mt-1">Alert when stock is below this.</p>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" onclick="closeAddItemModal()" class="px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-xl text-gray-700 bg-white hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-green-600 hover:bg-green-700 transition duration-150">
                        <i class="fa-solid fa-plus mr-1"></i> Add Item
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="toast-notification" class="bg-white rounded-lg shadow-xl p-4 flex items-start gap-3 transition duration-300">
        <div id="toast-icon-container" class="text-lg">
            </div>
        <div>
            <p id="toast-title" class="font-semibold text-gray-900">Notification</p>
            <p id="toast-message" class="text-sm text-gray-600">Message content.</p>
        </div>
    </div>
    
    <script src="inventory.js"></script> 
</body>
</html>