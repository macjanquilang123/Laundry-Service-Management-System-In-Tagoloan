<?php
// FILE: track_progress.php
// PURPOSE: Page to allow searching and tracking of a laundry order's status and updating status.
// UPDATED: Added Reset Button & New Statuses (Folding, Picked Up)

// Session Start at Security Check
require_once "auth.php"; 
check_authentication(); 

// I-include ang database connection
global $pdo; 
date_default_timezone_set('Asia/Manila');

// DYNAMIC USER DATA 
$userName = $_SESSION['user_name'] ?? 'Guest User';
$userRole = $_SESSION['user_role'] ?? 'View Only'; 
$nameParts = explode(' ', $userName);
$firstName = $nameParts[0];
$avatarName = urlencode($userName); 
$order_info = null;
$order_history = [];
$search_query_used = ''; 

// Logic para sa Time-based Greeting
$hour = (int)date('H'); 
if ($hour >= 5 && $hour <= 11) { 
    $greeting = 'Good Morning';
} elseif ($hour >= 12 && $hour <= 16) { 
    $greeting = 'Good Afternoon';
} else { 
    $greeting = 'Good Evening';
}

// Handle Status Update Submission 
$update_message = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id_update']) && isset($_POST['new_status']) && !empty($pdo)) {
    $orderIdToUpdate = $_POST['order_id_update'];
    $newStatus = $_POST['new_status'];
    $search_query_used = $_POST['search_query_used'] ?? ''; 

    try {
        $stmt_update = $pdo->prepare("UPDATE laundry_orders SET status = ?, updated_at = NOW() WHERE order_id = ?");
        $stmt_update->execute([$newStatus, $orderIdToUpdate]);

        $update_message = [
            'type' => 'success',
            'text' => "Status updated to '{$newStatus}' for Order #{$orderIdToUpdate}."
        ];

        // Rerun search logic below using $search_query_used to refresh data
        $_GET['order_id'] = $search_query_used; 

    } catch (PDOException $e) {
        error_log("Status Update Error: " . $e->getMessage());
        $update_message = [
            'type' => 'error',
            'text' => "Error updating status: " . $e->getMessage()
        ];
    }
}

// ---------------------------------------------------------
// NEW: Fetch Active Orders with PAGINATION
// ---------------------------------------------------------
$active_orders = [];
$total_pages = 1;
$current_page = 1;

if (!isset($_GET['order_id']) && !empty($pdo)) {
    try {
        // 1. Setup Pagination Variables
        $limit = 10; 
        $current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
        if ($current_page < 1) $current_page = 1;
        $offset = ($current_page - 1) * $limit;

        // 2. Count Total Active Orders
        $stmt_count = $pdo->query("SELECT COUNT(*) FROM laundry_orders WHERE status NOT IN ('Completed', 'Picked Up', 'Cancelled')");
        $total_records = $stmt_count->fetchColumn();
        $total_pages = ceil($total_records / $limit);

        // 3. Fetch Orders for Current Page
        $stmt_list = $pdo->prepare("
            SELECT lo.*, COALESCE(c.name, lo.full_name) as customer_name
            FROM laundry_orders lo
            LEFT JOIN customers c ON lo.customer_id = c.id
            WHERE lo.status NOT IN ('Completed', 'Picked Up', 'Cancelled') 
            ORDER BY lo.created_at DESC
            LIMIT :limit OFFSET :offset
        ");
        
        $stmt_list->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt_list->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt_list->execute();
        
        $active_orders = $stmt_list->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        error_log("Error fetching active orders: " . $e->getMessage());
    }
}
// ---------------------------------------------------------


// Handle Order Search Logic (Single Order View)
if (isset($_GET['order_id']) && !empty($pdo)) {
    $search_query_used = trim($_GET['order_id']);

    try {
        // 1. Fetch Order Info
        $stmt_info = $pdo->prepare("
            SELECT 
                lo.*, 
                COALESCE(c.name, lo.full_name) as customer_name,
                COALESCE(c.phone_number, lo.contact) as phone_number,
                lo.due_date as expected_pickup_date 
            FROM laundry_orders lo
            LEFT JOIN customers c ON lo.customer_id = c.id 
            WHERE lo.order_id = ?
        ");
        $stmt_info->execute([$search_query_used]);
        $order_info = $stmt_info->fetch(PDO::FETCH_ASSOC);

        if ($order_info) {
            $order_info['service_type'] = html_entity_decode($order_info['service_type']);

            // Generate History
            $order_history = [
                ['status' => 'Order Created', 'updated_at' => $order_info['created_at']],
                ['status' => $order_info['status'], 'updated_at' => $order_info['updated_at']],
            ];
            
            // Deduplicate logic
             $unique_history = [];
            foreach ($order_history as $entry) {
                $key = $entry['status'] . $entry['updated_at'];
                $unique_history[$key] = $entry;
            }
            $order_history = array_values($unique_history);
            usort($order_history, fn($a, $b) => strtotime($a['updated_at']) - strtotime($b['updated_at']));
        }
    } catch (PDOException $e) {
        error_log("Order Search Error: " . $e->getMessage());
        $order_info = ['error' => 'Database error during search: ' . $e->getMessage()]; 
    }
}

$isOrdersActive = true; 
$currentSubPage = 'track_progress'; 

// UPDATED: Added 'Folding' and 'Picked Up'
$all_statuses = [
    'Received', 
    'Sorting', 
    'Washing', 
    'Drying', 
    'Ironing', 
    'Folding', // New
    'Ready for Pickup', 
    'Picked Up', // New
    'Completed', 
    'Cancelled'
];

// Helper for status colors
function getStatusVisuals($status) {
    switch (strtolower($status)) {
        case 'completed': return ['class' => 'bg-green-100 text-green-700 border-green-200'];
        case 'picked up': return ['class' => 'bg-blue-100 text-blue-700 border-blue-200']; // New
        case 'paid': return ['class' => 'bg-yellow-100 text-yellow-700 border-yellow-200'];
        case 'washing': return ['class' => 'bg-blue-100 text-blue-700 border-blue-200'];
        case 'drying': return ['class' => 'bg-orange-100 text-orange-700 border-orange-200'];
        case 'ironing': return ['class' => 'bg-purple-100 text-purple-700 border-purple-200'];
        case 'folding': return ['class' => 'bg-indigo-100 text-indigo-700 border-indigo-200']; // New
        case 'sorting': return ['class' => 'bg-teal-100 text-teal-700 border-teal-200'];
        case 'ready for pickup': return ['class' => 'bg-emerald-100 text-emerald-700 border-emerald-200'];
        case 'received': return ['class' => 'bg-gray-100 text-gray-700 border-gray-200'];
        case 'cancelled': return ['class' => 'bg-red-100 text-red-700 border-red-200'];
        default: return ['class' => 'bg-gray-100 text-gray-700 border-gray-200'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Progress - Thirdy's Labada Management</title>
    <link rel="icon" type="image/png" href="images/washing_machine.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        :root {
            --color-primary: #007BFF;
            --color-accent: #FFD700;
            --color-primary-light: #E6F0FF;
        }
        .bg-primary { background-color: var(--color-primary); }
        .text-primary { color: var(--color-primary); }
        .hover\:bg-primary-light:hover { background-color: var(--color-primary-light); }
        .text-accent { color: var(--color-accent); }
        .bg-yellow-accent { background-color: var(--color-accent); }
        .focus\:ring-primary:focus { --tw-ring-color: var(--color-primary); }
    </style>
</head>
<body class="bg-gray-100 text-slate-800 antialiased">

    <div class="flex h-screen overflow-hidden">
        <aside class="w-64 bg-primary text-white border-r border-gray-700 hidden md:flex flex-col justify-between shadow-xl shadow-blue-900/50">
            <div>
                <div class="h-20 flex items-center px-8 border-b border-blue-700">
                    <a href="dashboard.php" class="flex items-center gap-2 text-white hover:opacity-80 transition">
                        <div class="w-10 h-10 rounded-full bg-white text-primary flex items-center justify-center font-bold text-lg border-2 border-accent">TL</div>
                        <div><h1 class="font-black text-2xl tracking-tight leading-none text-accent">Thirdy's Labada</h1></div>
                    </a>
                </div>
                <nav class="mt-6 px-4 space-y-1">
                    <a href="dashboard.php" class="nav-link flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200 group"><i class="fa-solid fa-chart-pie w-5"></i> Dashboard</a>
                    <a href="customers.php" class="nav-link flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200 group"><i class="fa-solid fa-users w-5"></i> Customers</a>
                    <div class="relative">
                        <button id="ordersDropdownToggle" class="w-full flex items-center justify-between gap-3 px-4 py-3 bg-blue-700 text-white rounded-xl font-medium transition-all duration-200 group" aria-expanded="true">
                            <div class="flex items-center gap-3"><i class="fa-solid fa-basket-shopping w-5"></i> Laundry Services</div>
                            <i class="fa-solid fa-chevron-up text-xs transition-transform rotate-0"></i>
                        </button>
                        <div id="ordersDropdownMenu" class="pl-6 pt-1 space-y-1">
                            <a href="add_order.php" class="flex items-center gap-3 px-4 py-2 text-sm text-blue-100 hover:bg-blue-700 rounded-lg transition-all duration-200 group"><i class="fa-solid fa-plus text-xs w-5"></i> Add New Services</a>
                            <a href="orders.php" class="flex items-center gap-3 px-4 py-2 text-sm text-blue-100 hover:bg-blue-700 rounded-lg transition-all duration-200 group"><i class="fa-solid fa-list-ul text-xs w-5"></i> All Services</a>
                            <a href="track_progress.php" class="flex items-center gap-3 px-4 py-2 text-sm bg-white text-primary rounded-lg transition-all duration-200 group font-bold shadow-sm"><i class="fa-solid fa-hourglass-half text-xs w-5"></i> Track Progress</a>
                        </div>
                    </div>
                    <a href="payments.php" class="nav-link flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200 group"><i class="fa-solid fa-credit-card w-5"></i> Payments</a>
                    <a href="inventory.php" class="nav-link flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200 group"><i class="fa-solid fa-boxes-stacked w-5"></i> Inventory</a>
                    <a href="reports.php" class="nav-link flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200 group"><i class="fa-solid fa-chart-line w-5"></i> Reports</a>
                    <a href="settings.php" class="nav-link flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200 group"><i class="fa-solid fa-gear w-5"></i> Settings</a>
                </nav>
            </div>
            <div class="p-4 border-t border-blue-700"><p class="text-xs text-center text-blue-300">© 2025 Thirdy's Labada Management</p></div>
        </aside>

        <main class="flex-1 flex flex-col h-full overflow-hidden">
            <header class="h-20 bg-white border-b border-gray-200 flex items-center justify-between px-8 z-10 shadow-md">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800"><?php echo $greeting; ?>, <?php echo $firstName; ?>!</h2>
                    <p class="text-sm text-gray-500">Track and manage the progress of orders.</p>
                </div>
                <div class="flex items-center gap-6">
                    <button class="relative text-gray-400 hover:text-primary transition transform hover:scale-110">
                        <i class="fa-solid fa-bell text-xl"></i>
                        <span class="absolute -top-1 -right-1 w-2.5 h-2.5 bg-red-500 rounded-full border-2 border-white animate-pulse"></span>
                    </button>
                    <div class="relative pl-6 border-l border-gray-200">
                        <div id="profileToggle" class="flex items-center gap-3 cursor-pointer hover:opacity-80 transition">
                            <div class="text-right hidden sm:block">
                                <p class="text-sm font-bold text-gray-800"><?php echo htmlspecialchars($userName); ?></p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($userRole); ?></p>
                            </div>
                            <img src="https://ui-avatars.com/api/?name=<?php echo $avatarName; ?>&background=007BFF&color=fff" alt="Profile" class="w-10 h-10 rounded-full border-2 border-white shadow-sm">
                        </div>
                        <div id="profileDropdown" class="absolute right-0 mt-3 w-48 bg-white rounded-xl shadow-2xl border border-gray-100 z-20 opacity-0 invisible transition-all duration-200 transform translate-y-1 origin-top-right scale-95">
                            <div class="p-3 border-b border-gray-50">
                                <p class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($userName); ?></p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($userRole); ?></p>
                            </div>
                            <a href="settings.php" class="flex items-center gap-2 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 transition"><i class="fa-solid fa-user-gear w-4"></i> Profile Settings</a>
                            <div class="border-t border-gray-100"></div>
                            <a href="logout.php" class="flex items-center gap-2 px-3 py-2 text-sm text-red-500 hover:bg-red-50 transition rounded-b-xl font-medium"><i class="fa-solid fa-right-from-bracket w-4"></i> Logout</a>
                        </div>
                    </div>
                </div>
            </header>

            <div class="flex-1 overflow-y-auto p-8">
                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-3xl font-bold text-gray-800">Track Services Progress</h1>
                    
                    <?php if (isset($_GET['order_id'])): ?>
                        <a href="track_progress.php" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition font-medium">
                            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Active Orders
                        </a>
                    <?php endif; ?>
                </div>

                <div class="bg-white p-6 rounded-2xl shadow-lg border border-gray-50 w-full"> 
                    
                    <form method="GET" action="track_progress.php" class="flex gap-3 mb-8">
                        <input type="number" name="order_id" placeholder="Enter Order ID (Optional)" 
                               class="w-full pl-4 pr-10 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary transition-all text-lg font-medium" 
                               value="<?php echo htmlspecialchars($search_query_used); ?>">
                        <button type="submit" class="px-6 py-3 bg-primary text-white font-medium rounded-xl hover:opacity-90 transition shadow-lg shadow-blue-500/50">
                            <i class="fa-solid fa-magnifying-glass mr-2"></i> Search
                        </button>
                        
                        <?php if(!empty($search_query_used)): ?>
                            <a href="track_progress.php" class="px-6 py-3 bg-gray-500 text-white font-medium rounded-xl hover:bg-gray-600 transition shadow-lg flex items-center justify-center">
                                <i class="fa-solid fa-rotate-left mr-2"></i> Reset
                            </a>
                        <?php endif; ?>
                    </form>

                    <?php if ($update_message): ?>
                        <div class="p-4 mb-4 text-sm rounded-lg <?php echo $update_message['type'] === 'success' ? 'text-green-700 bg-green-100' : 'text-red-700 bg-red-100'; ?>" role="alert">
                            <i class="fa-solid <?php echo $update_message['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?> mr-2"></i> 
                            <?php echo htmlspecialchars($update_message['text']); ?>
                        </div>
                    <?php endif; ?>

                    <?php 
                        $trackingDataJson = $order_info ? json_encode($order_info) : 'null';
                        $historyDataJson = $order_history ? json_encode($order_history) : '[]';
                    ?>
                    <script>
                        const ORDER_TRACKING_DATA = <?php echo $trackingDataJson; ?>;
                        const ORDER_HISTORY_DATA = <?php echo $historyDataJson; ?>;
                    </script>

                    <?php if (!isset($_GET['order_id'])): ?>
                        <div id="activeOrdersList">
                            <div class="flex justify-between items-end mb-4 border-b pb-2">
                                <h2 class="text-xl font-bold text-gray-800 border-l-4 border-primary pl-3">Active Orders</h2>
                                <span class="text-xs text-gray-500">Page <?php echo $current_page; ?> of <?php echo $total_pages; ?></span>
                            </div>
                            
                            <?php if (empty($active_orders)): ?>
                                <div class="text-center p-10 bg-gray-50 rounded-lg">
                                    <i class="fa-solid fa-clipboard-check text-4xl text-gray-300 mb-3"></i>
                                    <p class="text-gray-500 font-medium">No active orders at the moment.</p>
                                </div>
                            <?php else: ?>
                                <div class="overflow-x-auto rounded-xl border border-gray-200">
                                    <table class="w-full text-left border-collapse">
                                        <thead class="bg-gray-100 text-gray-600 uppercase text-xs font-semibold">
                                            <tr>
                                                <th class="p-4">Order ID</th>
                                                <th class="p-4">Customer</th>
                                                <th class="p-4">Service</th>
                                                <th class="p-4">Status</th>
                                                <th class="p-4 text-center">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100">
                                            <?php foreach ($active_orders as $order): 
                                                $visuals = getStatusVisuals($order['status']);
                                            ?>
                                            <tr class="hover:bg-blue-50 transition group cursor-pointer" onclick="window.location='track_progress.php?order_id=<?php echo $order['order_id']; ?>'">
                                                <td class="p-4 font-bold text-primary">#<?php echo $order['order_id']; ?></td>
                                                <td class="p-4 font-medium text-gray-800"><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                                <td class="p-4 text-gray-600 text-sm"><?php echo htmlspecialchars(html_entity_decode($order['service_type'])); ?></td>
                                                <td class="p-4">
                                                    <span class="px-3 py-1 rounded-full text-xs font-semibold border <?php echo $visuals['class']; ?>">
                                                        <?php echo htmlspecialchars($order['status']); ?>
                                                    </span>
                                                </td>
                                                <td class="p-4 text-center">
                                                    <a href="track_progress.php?order_id=<?php echo $order['order_id']; ?>" 
                                                       class="inline-block px-4 py-2 bg-white border border-primary text-primary text-sm font-medium rounded-lg hover:bg-primary hover:text-white transition shadow-sm">
                                                       View/Update
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <?php if ($total_pages > 1): ?>
                                <div class="flex justify-center mt-6 gap-2">
                                    <a href="?page=<?php echo max(1, $current_page - 1); ?>" 
                                       class="px-4 py-2 border rounded-lg <?php echo $current_page <= 1 ? 'bg-gray-100 text-gray-400 pointer-events-none' : 'bg-white text-gray-600 hover:bg-gray-50'; ?>">
                                        <i class="fa-solid fa-chevron-left"></i> Prev
                                    </a>

                                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                        <a href="?page=<?php echo $i; ?>" 
                                           class="px-4 py-2 border rounded-lg <?php echo $i == $current_page ? 'bg-primary text-white border-primary' : 'bg-white text-gray-600 hover:bg-gray-50'; ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    <?php endfor; ?>

                                    <a href="?page=<?php echo min($total_pages, $current_page + 1); ?>" 
                                       class="px-4 py-2 border rounded-lg <?php echo $current_page >= $total_pages ? 'bg-gray-100 text-gray-400 pointer-events-none' : 'bg-white text-gray-600 hover:bg-gray-50'; ?>">
                                        Next <i class="fa-solid fa-chevron-right"></i>
                                    </a>
                                </div>
                                <?php endif; ?>

                            <?php endif; ?>
                        </div>
                        <div id="initialState" class="hidden"></div> 
                    
                    <?php else: ?>
                        <div id="initialState" class="hidden"></div>
                        
                        <div id="errorState" class="hidden text-center p-10 text-red-600 bg-red-50 rounded-lg">
                            <i class="fa-solid fa-circle-exclamation text-xl mb-3"></i>
                            <p class="font-semibold" id="errorMessage">Order ID not found.</p>
                        </div>

                        <div id="trackingResultContainer" class="<?php echo $order_info ? '' : 'hidden'; ?>">
                            <div class="space-y-4 border-b pb-4 mb-6">
                                <h2 class="text-xl font-bold text-gray-800">Order #<span id="orderIdDisplay"></span></h2>
                                <div class="grid grid-cols-2 gap-4 text-sm">
                                    <p class="text-gray-500">Customer Name:</p><p class="font-semibold" id="customerNameDisplay"></p>
                                    <p class="text-gray-500">Phone Number:</p><p id="phoneNumberDisplay"></p>
                                    <p class="text-gray-500">Service/Weight:</p><p id="serviceWeightDisplay"></p>
                                    <p class="text-gray-500">Total Amount:</p><p class="font-bold text-primary">₱<span id="totalAmountDisplay"></span></p>
                                    <p class="text-gray-500">Expected Pickup:</p><p id="dueDateDisplay"></p>
                                    <p class="text-gray-500">Current Status:</p>
                                    <p class="font-bold text-lg text-primary"><span id="currentStatusDisplay"></span></p>
                                </div>
                            </div>

                            <h3 class="text-lg font-semibold text-gray-800 mb-6">Order Status</h3>
                            <div id="statusBarContainer" class="relative"></div>
                            
                            <?php if (in_array($userRole, ['Admin', 'Manager', 'Staff'])): ?>
                                <form method="POST" action="track_progress.php" class="mt-8 pt-4 border-t border-gray-200">
                                    <input type="hidden" name="order_id_update" id="orderIdUpdateInput">
                                    <input type="hidden" name="search_query_used" value="<?php echo htmlspecialchars($search_query_used); ?>">
                                    <h3 class="text-lg font-semibold text-primary mb-3">Update Services Status</h3>
                                    <div class="flex gap-3">
                                        <select name="new_status" id="new_status" required class="flex-1 px-4 py-3 border border-gray-300 rounded-xl focus:ring-primary focus:border-primary transition-all text-sm">
                                            <option value="">-- Select New Status --</option>
                                            <?php foreach ($all_statuses as $status): ?>
                                                <option value="<?php echo $status; ?>"><?php echo $status; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" id="updateStatusButton" class="px-6 py-3 bg-green-600 text-white font-medium rounded-xl hover:bg-green-700 transition">
                                            <i class="fa-solid fa-arrow-right-arrow-left mr-2"></i> Update Status
                                        </button>
                                    </div>
                                </form>
                            <?php endif; ?>

                            <h3 class="text-lg font-semibold text-gray-800 mt-8 mb-4">Activity Timeline</h3>
                            <div id="timelineBody" class="relative pl-6"></div>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            function setupProfileDropdown() {
                const profileToggle = document.getElementById('profileToggle');
                const profileDropdown = document.getElementById('profileDropdown');
                if (profileToggle && profileDropdown) {
                    profileToggle.addEventListener('click', () => {
                        const isHidden = profileDropdown.classList.toggle('opacity-0');
                        profileDropdown.classList.toggle('invisible');
                        profileDropdown.classList.toggle('scale-95');
                        profileDropdown.classList.toggle('scale-100');
                        profileToggle.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
                    });
                    document.addEventListener('click', (event) => {
                        if (!profileToggle.contains(event.target) && !profileDropdown.contains(event.target)) {
                            profileDropdown.classList.add('opacity-0', 'invisible', 'scale-95');
                            profileDropdown.classList.remove('scale-100');
                            profileToggle.setAttribute('aria-expanded', 'false');
                        }
                    });
                }
            }
            function setupOrdersDropdown() {
                const ordersToggle = document.getElementById('ordersDropdownToggle');
                const ordersMenu = document.getElementById('ordersDropdownMenu');
                if (ordersToggle && ordersMenu) {
                    ordersMenu.classList.remove('hidden'); 
                    ordersToggle.querySelector('.fa-chevron-up').classList.remove('rotate-180'); 
                    ordersToggle.setAttribute('aria-expanded', 'true');
                    ordersToggle.addEventListener('click', () => {
                        ordersMenu.classList.toggle('hidden');
                        const icon = ordersToggle.querySelector('.fa-chevron-up');
                        icon.classList.toggle('rotate-180');
                        const isExpanded = ordersToggle.getAttribute('aria-expanded') === 'true';
                        ordersToggle.setAttribute('aria-expanded', !isExpanded);
                    });
                }
            }
            setupProfileDropdown(); 
            setupOrdersDropdown();  
        });
    </script>
    <script src="track_progress.js"></script>
</body>
</html>