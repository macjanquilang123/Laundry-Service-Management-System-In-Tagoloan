<?php
// FILE: payments.php
// PURPOSE: Manage and display all payment transactions and outstanding balances.
// FIX: Changed all references of 'id' to 'order_id' to match the database schema.
// NEW FIX: Changed ORDER BY clause to use 'created_at ASC' for FIFO order.
// UPDATE: Implemented Profile/Admin Icon with Logout Dropdown from customers.php.
// NEW UPDATE: Added full pagination support.

require_once "auth.php"; 
// Assuming 'auth.php' defines check_authentication() and provides $pdo connection.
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

$isOrdersActive = true; 
$currentSubPage = 'payments'; 

// Default status filter
$statusFilter = $_GET['status'] ?? 'All'; // 'All', 'Paid', 'Pending', 'Partial'
$searchTerm = $_GET['search'] ?? '';

// Array to hold fetched payment data
$payments = [];
$totalPaid = 0.00;
$totalDue = 0.00;

// Pagination Variables
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1; 
$offset = ($page - 1) * $limit;
$total_payments = 0; // Will be set by COUNT query
$total_pages = 0;


// Variables to hold message from GET (after redirect)
$updateMessage = '';
$updateMessageType = '';

// ----------------------------------------------------
// HELPER FUNCTIONS (for Display and Pagination)
// ----------------------------------------------------

function formatCurrency($amount) {
    $num = (float)$amount;
    return '₱' . number_format($num, 2);
}

function getPaymentStatus($total, $paid) {
    $balance = (float)$total - (float)$paid;
    if ($balance <= 0.01) {
        return ['status' => 'Paid', 'class' => 'bg-green-100 text-green-700'];
    } elseif ((float)$paid > 0.01) {
        return ['status' => 'Partial', 'class' => 'bg-yellow-100 text-yellow-700'];
    } else {
        return ['status' => 'Pending', 'class' => 'bg-red-100 text-red-700'];
    }
}

function formatDueDate($dateTimeInput) {
    if (!$dateTimeInput) return '--';
    // Format: "Dec 5, 2025 at 02:00 PM"
    return date('M j, Y \a\t h:i A', strtotime($dateTimeInput));
}

// Function to generate pagination links (Updated for search and status filters)
function getPaginationUrl($page, $status_filter, $search_query) {
    $url = "payments.php?page=$page";
    if ($status_filter !== 'All') {
        $url .= "&status=" . urlencode($status_filter);
    }
    if (!empty($search_query)) {
        $url .= "&search=" . urlencode($search_query);
    }
    return $url;
}


// ----------------------------------------------------
// PAYMENT UPDATE LOGIC (Handle POST request for payment status change)
// ----------------------------------------------------

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'update_payment') {
    global $pdo;

    $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
    $newAmountPaid = filter_input(INPUT_POST, 'new_amount_paid', FILTER_VALIDATE_FLOAT);
    $newPaymentMethod = filter_input(INPUT_POST, 'new_payment_method', FILTER_SANITIZE_SPECIAL_CHARS);
    $currentTotal = filter_input(INPUT_POST, 'current_total', FILTER_VALIDATE_FLOAT);
    
    // Get current state for redirect
    $redirect_page = filter_input(INPUT_POST, 'current_page', FILTER_VALIDATE_INT) ?? 1;
    $redirect_status = filter_input(INPUT_POST, 'current_status', FILTER_SANITIZE_SPECIAL_CHARS) ?? 'All';
    $redirect_search = filter_input(INPUT_POST, 'current_search', FILTER_SANITIZE_SPECIAL_CHARS) ?? '';


    if ($orderId && $newAmountPaid !== false && $currentTotal !== false && $newPaymentMethod) {
        try {
            $finalAmountPaid = min($newAmountPaid, $currentTotal);
            $balance = $currentTotal - $finalAmountPaid;
            // Use 'Completed' status if paid in full, otherwise status is retained (usually done on orders.php, but here we enforce 'Completed' if paid)
            $newStatus = ($balance <= 0.01) ? 'Completed' : 'Ready for Pickup'; 
            
            // Note: This logic assumes 'Completed' means paid. A robust system might check the current status 
            // before setting to 'Completed', but for this request, we update status based on payment.

            $sql = "
                UPDATE laundry_orders 
                SET 
                    amount_paid_recorded = ?, 
                    payment_method = ?,
                    status = ?  
                WHERE order_id = ?
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([$finalAmountPaid, $newPaymentMethod, $newStatus, $orderId]);
            
            $updateMessage = "Payment for Order #{$orderId} updated successfully. Remaining Balance: " . formatCurrency($balance);
            $updateMessageType = 'success';

        } catch (PDOException $e) {
            $updateMessage = "Database Error: Failed to update payment. " . $e->getMessage();
            $updateMessageType = 'error';
        }
        // Redirect with message parameters for Toast Notification and preserve current state
        header("Location: payments.php?status={$redirect_status}&search={$redirect_search}&page={$redirect_page}&msg=" . urlencode($updateMessage) . "&type=" . urlencode($updateMessageType));
        exit;
    } else {
        $updateMessage = "Error: Invalid input for payment update.";
        $updateMessageType = 'error';
    }
}

// ----------------------------------------------------
// DATABASE FETCHING LOGIC (With Pagination and FIFO)
// ----------------------------------------------------

if (isset($pdo)) {
    try {
        $params_where = [];
        $where_clauses = " WHERE 1=1";

        // 1. Status Filter (Build WHERE clause based on logic)
        if ($statusFilter === 'Paid') {
            $where_clauses .= " AND total_amount > 0 AND amount_paid_recorded >= total_amount";
        } elseif ($statusFilter === 'Pending') {
            $where_clauses .= " AND total_amount > 0 AND (amount_paid_recorded <= 0.01 OR amount_paid_recorded IS NULL)"; 
        } elseif ($statusFilter === 'Partial') {
             $where_clauses .= " AND (amount_paid_recorded > 0.01 AND amount_paid_recorded < total_amount)"; 
        }
        
        // 2. Search Term Filter 
        if ($searchTerm) {
            $where_clauses .= " AND (CAST(order_id AS CHAR) LIKE ? OR contact LIKE ? OR full_name LIKE ?)";
            $searchParam = "%{$searchTerm}%";
            $params_where[] = $searchParam;
            $params_where[] = $searchParam;
            $params_where[] = $searchParam;
        }
        
        // --- COUNT TOTAL RECORDS ---
        $count_sql = "SELECT COUNT(order_id) FROM laundry_orders" . $where_clauses;
        $count_stmt = $pdo->prepare($count_sql);
        $count_stmt->execute($params_where);
        $total_payments = $count_stmt->fetchColumn();
        $total_pages = ceil($total_payments / $limit);

        // Adjust page if needed after counting
        if ($page > $total_pages && $total_pages > 0) {
            $page = $total_pages;
            $offset = ($page - 1) * $limit;
        }

        // --- FETCH PAGINATED RECORDS ---
        $sql = "
            SELECT 
                order_id, full_name, contact, total_amount, payment_method, amount_paid_recorded, due_date, created_at
            FROM 
                laundry_orders
            " . $where_clauses . "
            ORDER BY created_at ASC -- FIFO Order
            LIMIT ? OFFSET ?
        ";
        
        // Combine WHERE params with LIMIT/OFFSET params
        $params_fetch = array_merge($params_where, [$limit, $offset]);

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params_fetch);
        $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Recalculate Totals for Summary (based only on the filtered list, not the whole table)
        $totalPaid = 0.00;
        $totalDue = 0.00;
        foreach ($payments as $payment) {
            $totalPaid += (float)$payment['amount_paid_recorded'];
            $balance = (float)$payment['total_amount'] - (float)$payment['amount_paid_recorded'];
            if ($balance > 0.01) {
                $totalDue += $balance;
            }
        }
        
    } catch (PDOException $e) {
        $errorMessage = "Database Error: Failed to fetch payments. " . $e->getMessage();
    }
} else {
    $errorMessage = "System Error: Database connection object (\$pdo) is not available.";
}

// Get message from GET parameters for JS Toast
if (isset($_GET['msg']) && isset($_GET['type'])) {
    $updateMessage = filter_input(INPUT_GET, 'msg', FILTER_SANITIZE_SPECIAL_CHARS);
    $updateMessageType = filter_input(INPUT_GET, 'type', FILTER_SANITIZE_SPECIAL_CHARS);
}

// ----------------------------------------------------
// UI/HTML START
// ----------------------------------------------------
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - Laundry Service Management System</title>
    
    <link rel="icon" type="image/png" href="images/washing_machine.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        
        /* Custom Colors */
        :root {
            --color-primary: #007BFF;   /* Bright Blue - Sidebar BG, Active states*/
            --color-accent: #FFD700;    /* Bright Yellow - Logo text, Highlights*/
            --color-primary-light: #E6F0FF; /* Lighter shade of primary for hover*/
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

        /* Toast Notification Styles (Swift Notify) - CENTER POSITION */
        #toast-notification {
            position: fixed;
            top: 50%;     
            left: 50%;    
            z-index: 100;
            opacity: 0;
            transform: translate(-50%, -150%); /* Start position (hidden) */
            transition: opacity 0.3s ease-in-out, transform 0.3s ease-in-out;
            max-width: 350px;
            pointer-events: none; 
        }
        #toast-notification.show {
            opacity: 1;
            transform: translate(-50%, -50%); /* End position (true center) */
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
                        <button id="ordersDropdownToggle" class="w-full flex items-center justify-between gap-3 px-4 py-3 bg-blue-700 text-white rounded-xl font-medium transition-all duration-200 group" aria-expanded="true">
                            <div class="flex items-center gap-3">
                                <i class="fa-solid fa-basket-shopping w-5"></i>
                                Laundry Services
                            </div>
                            <i class="fa-solid fa-chevron-up text-xs transition-transform rotate-0"></i>
                        </button>
                        
                        <div id="ordersDropdownMenu" class="pl-6 pt-1 space-y-1 block">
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
                    <a href="payments.php" class="flex items-center gap-3 px-4 py-3 bg-white text-primary rounded-xl font-semibold transition-all duration-200 group">
                        <i class="fa-solid fa-credit-card w-5"></i> Payments
                    </a>
                    <a href="inventory.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200 group">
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
                    <h2 class="text-2xl font-bold text-gray-800">Payment Transactions</h2>
                    <p class="text-sm text-gray-500">View balances and manage payments for all laundry services.</p>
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

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    
                    <div class="bg-white p-6 rounded-xl shadow-lg border-l-4 border-primary">
                        <p class="text-sm font-medium text-gray-500">Orders Listed</p>
                        <p class="text-3xl font-bold text-gray-800 mt-1"><?php echo number_format($total_payments); ?></p>
                    </div>

                    <div class="bg-white p-6 rounded-xl shadow-lg border-l-4 border-green-500">
                        <p class="text-sm font-medium text-gray-500">Total Amount Paid (Visible Page)</p>
                        <p class="text-3xl font-bold text-green-600 mt-1"><?php echo formatCurrency($totalPaid); ?></p>
                    </div>

                    <div class="bg-white p-6 rounded-xl shadow-lg border-l-4 border-red-500">
                        <p class="text-sm font-medium text-gray-500">Total Balance Due (Visible Page)</p>
                        <p class="text-3xl font-bold text-red-600 mt-1"><?php echo formatCurrency($totalDue); ?></p>
                    </div>

                </div>

                <div class="bg-white p-6 rounded-xl shadow-lg mb-8">
                    <form method="GET" action="payments.php" class="flex flex-col md:flex-row gap-4 items-center">
                        
                        <div class="flex-1 w-full">
                            <label for="search" class="sr-only">Search</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                    <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
                                </div>
                                <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($searchTerm); ?>" placeholder="Search by Order ID, Name, or Contact" class="w-full px-4 py-2 pl-10 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary transition duration-150">
                            </div>
                        </div>

                        <div>
                            <label for="status-filter" class="sr-only">Status</label>
                            <select id="status-filter" name="status" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary transition duration-150">
                                <option value="All" <?php echo $statusFilter === 'All' ? 'selected' : ''; ?>>All Statuses</option>
                                <option value="Pending" <?php echo $statusFilter === 'Pending' ? 'selected' : ''; ?>>Pending Only</option>
                                <option value="Partial" <?php echo $statusFilter === 'Partial' ? 'selected' : ''; ?>>Partial Only</option>
                                <option value="Paid" <?php echo $statusFilter === 'Paid' ? 'selected' : ''; ?>>Paid Only</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="w-full md:w-auto px-4 py-2 bg-primary text-white rounded-lg hover:bg-blue-700 transition duration-150">
                            <i class="fa-solid fa-filter mr-1"></i> Filter
                        </button>
                    </form>
                </div>

                <div class="bg-white p-6 rounded-xl shadow-lg overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Due Date</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Paid</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Balance</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (empty($payments)): ?>
                                <tr>
                                    <td colspan="8" class="px-6 py-4 text-center text-sm text-gray-500">
                                        No payments found matching the criteria.
                                    </td>
                                </tr>
                            <?php endif; ?>

                            <?php foreach ($payments as $order): 
                                $orderId = $order['order_id'];
                                $total = (float)$order['total_amount'];
                                $paid = (float)$order['amount_paid_recorded'];
                                $status = getPaymentStatus($total, $paid);
                                $balance = $total - $paid;
                            ?>
                                <tr data-order-id="<?php echo $orderId; ?>" 
                                    data-total="<?php echo number_format($total, 2, '.', ''); ?>" 
                                    data-paid="<?php echo number_format($paid, 2, '.', ''); ?>" 
                                    data-method="<?php echo htmlspecialchars($order['payment_method']); ?>">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-primary">#<?php echo $orderId; ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($order['full_name']); ?></div>
                                        <div class="text-xs text-gray-500"><?php echo htmlspecialchars($order['contact']); ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo formatDueDate($order['due_date']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium"><?php echo formatCurrency($total); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-green-600 font-medium"><?php echo formatCurrency($paid); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-bold <?php echo $balance > 0.01 ? 'text-red-500' : 'text-gray-700'; ?>">
                                        <?php echo formatCurrency($balance); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                                        <span class="px-3 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status['class']; ?>">
                                            <?php echo $status['status']; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium text-center">
                                        <?php if ($status['status'] !== 'Paid'): ?>
                                            <button onclick="openPaymentModal(this)" class="text-primary hover:text-blue-700 transition duration-150 p-1 rounded-full hover:bg-blue-50">
                                                <i class="fa-solid fa-money-bill-transfer mr-1"></i> Record Payment
                                            </button>
                                        <?php else: ?>
                                            <span class="text-gray-400">Paid</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="mt-6 flex justify-between items-center text-sm text-gray-600">
                    <div>Showing **<?php echo number_format($offset + 1); ?>** to **<?php echo number_format($offset + count($payments)); ?>** of **<?php echo number_format($total_payments); ?>** total payments</div>
                    
                    <?php if ($total_pages > 1): ?>
                       <nav class="flex items-center space-x-1" aria-label="Pagination">
                           
                           <a href="<?php echo $page > 1 ? getPaginationUrl($page - 1, $statusFilter, $searchTerm) : '#'; ?>" 
                              class="p-2 border border-gray-300 rounded-lg text-gray-500 hover:bg-gray-100 <?php echo $page <= 1 ? 'pointer-events-none opacity-50' : ''; ?>">
                               <i class="fa-solid fa-chevron-left text-xs"></i>
                           </a>

                           <?php 
                           // Logic for dynamic page number buttons
                           $start_page = max(1, $page - 2);
                           $end_page = min($total_pages, $page + 2);

                           // Adjust start/end to ensure 5 buttons if possible
                           if ($end_page - $start_page < 4) {
                               if ($start_page > 1) {
                                   $start_page = max(1, $end_page - 4);
                               } elseif ($end_page < $total_pages) {
                                   $end_page = min($total_pages, $start_page + 4);
                               }
                           }
                           
                           // Show first page link and ellipsis if needed
                           if ($start_page > 1) {
                               echo '<a href="' . getPaginationUrl(1, $statusFilter, $searchTerm) . '" class="px-3 py-1 border border-gray-300 rounded-lg hover:bg-gray-100">1</a>';
                               if ($start_page > 2) {
                                   echo '<span class="px-3 py-1">...</span>';
                               }
                           }

                           // Render main page links
                           for ($i = $start_page; $i <= $end_page; $i++): 
                           ?>
                               <a href="<?php echo getPaginationUrl($i, $statusFilter, $searchTerm); ?>" 
                                  class="px-3 py-1 border rounded-lg font-semibold transition 
                                  <?php echo $i === $page ? 'bg-primary text-white border-primary' : 'border-gray-300 hover:bg-gray-100 text-gray-700'; ?>">
                                   <?php echo $i; ?>
                               </a>
                           <?php endfor; ?>

                           <?php 
                           // Show ellipsis and last page link if needed
                           if ($end_page < $total_pages) {
                               if ($end_page < $total_pages - 1) {
                                   echo '<span class="px-3 py-1">...</span>';
                               }
                               echo '<a href="' . getPaginationUrl($total_pages, $statusFilter, $searchTerm) . '" class="px-3 py-1 border border-gray-300 rounded-lg hover:bg-gray-100">' . $total_pages . '</a>';
                           }
                           ?>

                           <a href="<?php echo $page < $total_pages ? getPaginationUrl($page + 1, $statusFilter, $searchTerm) : '#'; ?>" 
                              class="p-2 border border-gray-300 rounded-lg text-gray-500 hover:bg-gray-100 <?php echo $page >= $total_pages ? 'pointer-events-none opacity-50' : ''; ?>">
                               <i class="fa-solid fa-chevron-right text-xs"></i>
                           </a>
                       </nav>
                   <?php endif; ?>
               </div>

            </div>
        </main>
    </div>
    
    <div id="paymentModal" class="modal">
        <div class="modal-content bg-white rounded-lg shadow-2xl p-6 w-full max-w-md">
            <h3 class="text-xl font-bold text-gray-800 border-b pb-3 mb-4">Record/Update Payment</h3>
            <form id="updatePaymentForm" method="POST" action="payments.php">
                <input type="hidden" name="action" value="update_payment">
                <input type="hidden" id="modal-order-id" name="order_id">
                <input type="hidden" id="modal-current-total" name="current_total">
                <input type="hidden" id="modal-current-page" name="current_page" value="<?php echo $page; ?>">
                <input type="hidden" id="modal-current-status" name="current_status" value="<?php echo htmlspecialchars($statusFilter); ?>">
                <input type="hidden" id="modal-current-search" name="current_search" value="<?php echo htmlspecialchars($searchTerm); ?>">

                <div class="space-y-4">
                    <div class="p-3 bg-primary-light border border-primary/20 rounded-lg">
                        <p class="text-sm font-semibold text-gray-700">Order ID: <span class="font-bold text-primary" id="modal-display-order-id"></span></p>
                        <p class="text-sm font-semibold text-gray-700">Total Due: <span class="font-bold text-red-600" id="modal-display-total"></span></p>
                        <p class="text-sm font-semibold text-gray-700">Current Paid: <span class="font-bold text-green-600" id="modal-display-paid"></span></p>
                        <p class="text-lg font-bold text-gray-800 pt-1 border-t mt-2">Remaining Balance: <span class="text-red-600" id="modal-display-balance"></span></p>
                    </div>

                    <div>
                        <label for="new_amount_paid" class="block text-sm font-medium text-gray-700 mb-1">New Total Amount Paid <span class="text-red-500">*</span></label>
                        <input type="number" step="0.01" id="new_amount_paid" name="new_amount_paid" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary transition duration-150" placeholder="Enter full or partial payment">
                    </div>

                    <div>
                        <label for="new_payment_method" class="block text-sm font-medium text-gray-700 mb-1">Payment Method <span class="text-red-500">*</span></label>
                        <select id="new_payment_method" name="new_payment_method" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-primary focus:border-primary transition duration-150">
                            <option value="">Select method</option>
                            <option value="Cash">Cash</option>
                            <option value="GCash">GCash</option>
                            <option value="BankTransfer">Bank Transfer</option>
                            <option value="Card">Card</option>
                            <option value="Unspecified">Unspecified/Other</option>
                        </select>
                    </div>

                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" onclick="closePaymentModal()" class="px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-xl text-gray-700 bg-white hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-green-600 hover:bg-green-700 transition duration-150">
                        <i class="fa-solid fa-check-circle mr-1"></i> Save Payment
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
    
    <script src="payments.js"></script> 
</body>
</html>