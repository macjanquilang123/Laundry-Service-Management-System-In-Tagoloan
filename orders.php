<?php
// FILE: orders.php
// UPDATED: Added Reset Button & Auto-Search Capability
// FIX: Applied html_entity_decode to fix "Wash &#38; Fold" display issue

require_once "auth.php"; 
check_authentication(); 
date_default_timezone_set('Asia/Manila');

// ----------------------------------------------------
// 1. HANDLE EDIT ORDER SUBMISSION (MODAL LOGIC)
// ----------------------------------------------------
$updateMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_order') {
    $edit_id = $_POST['order_id'];
    $edit_name = $_POST['full_name'];
    $edit_contact = $_POST['contact'];
    $edit_amount = $_POST['total_amount'];
    $edit_status = $_POST['status'];

    try {
        $update_sql = "UPDATE laundry_orders 
                       SET full_name = ?, contact = ?, total_amount = ?, status = ? 
                       WHERE order_id = ?";
        $update_stmt = $pdo->prepare($update_sql);
        $update_stmt->execute([$edit_name, $edit_contact, $edit_amount, $edit_status, $edit_id]);
        $updateMessage = "Order #$edit_id has been successfully updated!";
    } catch (PDOException $e) {
        $updateMessage = "Error updating order: " . $e->getMessage();
    }
}

// ----------------------------------------------------
// DYNAMIC USER DATA
// ----------------------------------------------------
$userName = $_SESSION['user_name'] ?? 'Guest User';
$userRole = $_SESSION['user_role'] ?? 'View Only';
$nameParts = explode(' ', $userName);
$firstName = $nameParts[0];
$avatarName = urlencode($userName);

$hour = (int)date('H'); 
$greeting = ($hour >= 5 && $hour <= 11) ? 'Good Morning' : (($hour >= 12 && $hour <= 16) ? 'Good Afternoon' : 'Good Evening');

// ----------------------------------------------------
// DATABASE FETCHING LOGIC
// ----------------------------------------------------
$orders = [];
$fetchError = false;
$databaseErrorMessage = ''; 
$total_orders = 0;
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1; 
$offset = ($page - 1) * $limit;
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_param = '%' . $search_query . '%';

function getStatusClass($status) {
    switch (strtolower($status)) {
        case 'completed': return 'bg-green-100 text-green-800 border-green-300';
        case 'picked up': return 'bg-blue-100 text-blue-800 border-blue-300'; // Added Picked Up
        case 'paid': return 'bg-yellow-100 text-yellow-800 border-yellow-300';
        case 'washing':
        case 'drying':
        case 'folding': 
        case 'ironing': return 'bg-orange-100 text-orange-800 border-orange-300';
        case 'pending':
        case 'received': 
        case 'sorting': return 'bg-blue-50 text-blue-600 border-blue-200';
        case 'cancelled': return 'bg-gray-100 text-gray-500 border-gray-300';
        case 'ready for pickup': return 'bg-purple-100 text-purple-800 border-purple-300';
        default: return 'bg-gray-100 text-gray-600 border-gray-300';
    }
}

try {
    if (isset($pdo)) {
        $count_sql = "SELECT COUNT(order_id) FROM laundry_orders WHERE order_id LIKE ? OR full_name LIKE ?";
        $count_stmt = $pdo->prepare($count_sql);
        $count_stmt->execute([$search_param, $search_param]);
        $total_orders = $count_stmt->fetchColumn();
        $total_pages = ceil($total_orders / $limit);
        
        if ($page > $total_pages && $total_pages > 0) {
            $page = $total_pages;
            $offset = ($page - 1) * $limit;
        }

        $sql = "SELECT * FROM laundry_orders
                WHERE order_id LIKE ? OR full_name LIKE ?
                ORDER BY created_at DESC 
                LIMIT ? OFFSET ?";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(1, $search_param, PDO::PARAM_STR);
        $stmt->bindValue(2, $search_param, PDO::PARAM_STR);
        $stmt->bindValue(3, $limit, PDO::PARAM_INT);
        $stmt->bindValue(4, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    $fetchError = true;
    $databaseErrorMessage = $e->getMessage();
}

function getPaginationUrl($page, $search_query) {
    $url = "orders.php?page=$page";
    if (!empty($search_query)) {
        $url .= "&search=" . urlencode($search_query);
    }
    return $url;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Orders - Thirdy's Labada Management</title>
    <link rel="icon" type="image/png" href="images/washing_machine.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        :root { --color-primary: #007BFF; --color-accent: #FFD700; }
        .bg-primary { background-color: var(--color-primary); }
        .text-primary { color: var(--color-primary); }
        .text-accent { color: var(--color-accent); }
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
                    <a href="dashboard.php" class="nav-link flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200"><i class="fa-solid fa-chart-pie w-5"></i> Dashboard</a>
                    <a href="customers.php" class="nav-link flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200"><i class="fa-solid fa-users w-5"></i> Customers</a>
                    <div class="relative">
                        <button id="ordersDropdownToggle" class="w-full flex items-center justify-between gap-3 px-4 py-3 bg-blue-700 text-white rounded-xl font-medium transition-all duration-200">
                            <div class="flex items-center gap-3"><i class="fa-solid fa-basket-shopping w-5"></i> Laundry Services</div>
                            <i class="fa-solid fa-chevron-up text-xs transition-transform rotate-0"></i>
                        </button>
                        <div id="ordersDropdownMenu" class="pl-6 pt-1 space-y-1">
                            <a href="add_order.php" class="flex items-center gap-3 px-4 py-2 text-sm text-blue-100 hover:bg-blue-700 rounded-lg transition-all duration-200"><i class="fa-solid fa-plus text-xs w-5"></i> Add New Service</a>
                            <a href="orders.php" class="flex items-center gap-3 px-4 py-2 text-sm bg-white text-primary rounded-lg transition-all duration-200 font-bold shadow-sm"><i class="fa-solid fa-list-ul text-xs w-5"></i> All Services</a>
                            <a href="track_progress.php" class="flex items-center gap-3 px-4 py-2 text-sm text-blue-100 hover:bg-blue-700 rounded-lg transition-all duration-200"><i class="fa-solid fa-hourglass-half text-xs w-5"></i> Track Progress</a>
                        </div>
                    </div>
                    <a href="payments.php" class="nav-link flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200"><i class="fa-solid fa-credit-card w-5"></i> Payments</a>
                    <a href="inventory.php" class="nav-link flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200"><i class="fa-solid fa-boxes-stacked w-5"></i> Inventory</a>
                    <a href="reports.php" class="nav-link flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200"><i class="fa-solid fa-chart-line w-5"></i> Reports</a>
                    <a href="settings.php" class="nav-link flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200"><i class="fa-solid fa-gear w-5"></i> Settings</a>
                </nav>
            </div>
            <div class="p-4 border-t border-blue-700"><p class="text-xs text-center text-blue-300">© 2025 Thirdy's Labada Management</p></div>
        </aside>

        <main class="flex-1 flex flex-col h-full overflow-hidden">
            
            <header class="h-20 bg-white border-b border-gray-200 flex items-center justify-between px-8 z-10 shadow-md">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800"><?php echo $greeting; ?>, <?php echo $firstName; ?>!</h2>
                    <p class="text-sm text-gray-500">View and manage all active and archived laundry services.</p>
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
                            <img src="https://ui-avatars.com/api/?name=<?php echo $avatarName; ?>&background=007BFF&color=fff" alt="Profile" class="w-10 h-10 rounded-full border-2 border-white shadow-sm cursor-pointer hover:shadow-md transition hover:scale-105">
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
                
                <h1 class="text-3xl font-bold mb-6 text-gray-800">All Laundry Services</h1>

                <?php if ($updateMessage): ?>
                    <div class="mb-4 p-4 rounded-xl bg-green-50 border border-green-200 text-green-700 flex items-center gap-3 shadow-sm animate-pulse">
                        <i class="fa-solid fa-circle-check text-xl"></i>
                        <span><?php echo htmlspecialchars($updateMessage); ?></span>
                    </div>
                <?php endif; ?>

                <div class="flex justify-between items-center mb-6">
                    <form method="GET" action="orders.php" id="searchForm" class="flex gap-2 items-center">
                        <div class="relative">
                            <input type="text" id="searchInput" name="search" placeholder="Search Order ID or Name..." 
                                   class="w-80 pl-10 pr-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary transition-all text-sm"
                                   value="<?php echo htmlspecialchars($search_query); ?>" autocomplete="off">
                            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 text-sm"></i>
                        </div>
                        
                        <?php if(!empty($search_query)): ?>
                            <a href="orders.php" class="px-4 py-3 bg-gray-500 text-white text-sm font-medium rounded-xl hover:bg-gray-600 transition shadow-sm flex items-center">
                                <i class="fa-solid fa-rotate-left mr-2"></i> Reset
                            </a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="bg-white p-6 rounded-2xl shadow-lg border border-gray-50 flex-1 overflow-hidden">
                    
                    <?php if ($fetchError): ?>
                        <div class="text-center p-10 text-red-600 bg-red-50 rounded-lg">
                            <i class="fa-solid fa-triangle-exclamation text-xl mb-3"></i>
                            <p class="font-semibold">Error connecting to the database.</p>
                            <p class="text-xs"><?php echo htmlspecialchars($databaseErrorMessage); ?></p>
                        </div>
                    <?php elseif (empty($orders) && empty($search_query)): ?>
                        <div class="text-center p-10 text-gray-500">
                            <i class="fa-solid fa-box-open text-4xl mb-3"></i>
                            <p class="font-semibold">No orders found yet.</p>
                        </div>
                    <?php elseif (empty($orders) && !empty($search_query)): ?>
                        <div class="text-center p-10 text-gray-500">
                            <p>No orders found matching "<?php echo htmlspecialchars($search_query); ?>".</p>
                        </div>
                    <?php else: ?>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead>
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Order ID</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Customer</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Service & Weight</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Amount</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <?php foreach ($orders as $order): 
                                        $balance = $order['total_amount'] - $order['amount_paid_recorded'];
                                    ?>
                                        <tr class="hover:bg-gray-50 transition">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-primary">
                                                #<?php echo htmlspecialchars($order['order_id']); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($order['full_name']); ?></div>
                                                <div class="text-xs text-gray-500"><?php echo htmlspecialchars($order['contact']); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                                <div class="font-semibold text-xs text-gray-800"><?php echo htmlspecialchars(html_entity_decode($order['service_type'])); ?></div>
                                                <div class="text-xs text-gray-500"><?php echo number_format($order['weight_kg'], 2); ?> kg</div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-800">
                                                ₱<?php echo number_format($order['total_amount'], 2); ?>
                                                <?php if($balance > 0): ?>
                                                    <div class="text-xs text-red-500 font-normal">Bal: ₱<?php echo number_format($balance, 2); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full border <?php echo getStatusClass($order['status']); ?>">
                                                    <?php echo htmlspecialchars($order['status']); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-center"> 
                                                <button onclick="openEditModal(
                                                    '<?php echo $order['order_id']; ?>', 
                                                    '<?php echo htmlspecialchars($order['full_name'], ENT_QUOTES); ?>', 
                                                    '<?php echo htmlspecialchars($order['contact'], ENT_QUOTES); ?>', 
                                                    '<?php echo $order['total_amount']; ?>', 
                                                    '<?php echo $order['status']; ?>'
                                                )" class="text-primary hover:opacity-75 mx-2 transition" title="Edit">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </button>

                                                <button onclick="openViewModal(this)"
                                                    data-id="<?php echo $order['order_id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($order['full_name'], ENT_QUOTES); ?>"
                                                    data-contact="<?php echo htmlspecialchars($order['contact'], ENT_QUOTES); ?>"
                                                    data-address="<?php echo htmlspecialchars($order['address'] ?? 'N/A', ENT_QUOTES); ?>"
                                                    data-service="<?php echo htmlspecialchars(html_entity_decode($order['service_type'] ?? 'N/A'), ENT_QUOTES); ?>"
                                                    data-weight="<?php echo htmlspecialchars($order['weight_kg'] ?? 0, ENT_QUOTES); ?>"
                                                    data-amount="<?php echo $order['total_amount']; ?>"
                                                    data-paid="<?php echo $order['amount_paid_recorded']; ?>"
                                                    data-method="<?php echo htmlspecialchars($order['payment_method'] ?? 'N/A', ENT_QUOTES); ?>"
                                                    data-status="<?php echo $order['status']; ?>"
                                                    data-created="<?php echo date('M d, Y h:i A', strtotime($order['created_at'])); ?>"
                                                    data-due="<?php echo date('M d, Y h:i A', strtotime($order['due_date'])); ?>"
                                                    data-notes="<?php echo htmlspecialchars($order['notes'] ?? 'None', ENT_QUOTES); ?>"
                                                    class="text-accent hover:opacity-75 mx-2 transition" title="View Details">
                                                    <i class="fa-solid fa-eye"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-6 flex justify-between items-center text-sm text-gray-600">
                             <div>Showing **<?php echo number_format($offset + 1); ?>** to **<?php echo number_format($offset + count($orders)); ?>** of **<?php echo number_format($total_orders); ?>** total orders</div>
                             
                             <?php if ($total_pages > 1): ?>
                                <nav class="flex items-center space-x-1" aria-label="Pagination">
                                    
                                    <a href="<?php echo $page > 1 ? getPaginationUrl($page - 1, $search_query) : '#'; ?>" 
                                       class="p-2 border border-gray-300 rounded-lg text-gray-500 hover:bg-gray-100 <?php echo $page <= 1 ? 'pointer-events-none opacity-50' : ''; ?>">
                                        <i class="fa-solid fa-chevron-left text-xs"></i>
                                    </a>

                                    <?php 
                                    $start_page = max(1, $page - 2);
                                    $end_page = min($total_pages, $page + 2);

                                    if ($end_page - $start_page < 4) {
                                        if ($start_page > 1) {
                                            $start_page = max(1, $end_page - 4);
                                        } elseif ($end_page < $total_pages) {
                                            $end_page = min($total_pages, $start_page + 4);
                                        }
                                    }
                                    
                                    if ($start_page > 1) {
                                        echo '<a href="' . getPaginationUrl(1, $search_query) . '" class="px-3 py-1 border border-gray-300 rounded-lg hover:bg-gray-100">1</a>';
                                        if ($start_page > 2) {
                                            echo '<span class="px-3 py-1">...</span>';
                                        }
                                    }

                                    for ($i = $start_page; $i <= $end_page; $i++): 
                                    ?>
                                        <a href="<?php echo getPaginationUrl($i, $search_query); ?>" 
                                           class="px-3 py-1 border rounded-lg font-semibold transition 
                                           <?php echo $i === $page ? 'bg-primary text-white border-primary' : 'border-gray-300 hover:bg-gray-100 text-gray-700'; ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    <?php endfor; ?>

                                    <?php 
                                    if ($end_page < $total_pages) {
                                        if ($end_page < $total_pages - 1) {
                                            echo '<span class="px-3 py-1">...</span>';
                                        }
                                        echo '<a href="' . getPaginationUrl($total_pages, $search_query) . '" class="px-3 py-1 border border-gray-300 rounded-lg hover:bg-gray-100">' . $total_pages . '</a>';
                                    }
                                    ?>

                                    <a href="<?php echo $page < $total_pages ? getPaginationUrl($page + 1, $search_query) : '#'; ?>" 
                                       class="p-2 border border-gray-300 rounded-lg text-gray-500 hover:bg-gray-100 <?php echo $page >= $total_pages ? 'pointer-events-none opacity-50' : ''; ?>">
                                        <i class="fa-solid fa-chevron-right text-xs"></i>
                                    </a>
                                </nav>
                            <?php endif; ?>
                        </div>

                    <?php endif; ?>

                </div>
            </div>
        </main>
    </div>

    <div id="editOrderModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-gray-900 bg-opacity-50 transition-opacity backdrop-blur-sm"></div>
        <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <div class="pointer-events-auto relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg border border-gray-100">
                    <div class="bg-primary px-4 py-3 sm:px-6 flex justify-between items-center">
                        <h3 class="text-lg font-bold leading-6 text-white" id="modal-title"><i class="fa-solid fa-pen-to-square mr-2"></i> Edit Order</h3>
                        <button type="button" onclick="closeEditModal()" class="text-blue-200 hover:text-white transition"><i class="fa-solid fa-xmark text-xl"></i></button>
                    </div>
                    <form method="POST" action="orders.php?page=<?php echo $page; ?>&search=<?php echo htmlspecialchars($search_query); ?>">
                        <div class="px-4 py-5 sm:p-6 space-y-4">
                            <input type="hidden" name="action" value="edit_order">
                            <input type="hidden" id="modal_order_id" name="order_id">
                            <div class="text-center mb-4"><span class="bg-blue-50 text-blue-700 py-1 px-3 rounded-full text-xs font-bold uppercase tracking-wide">Editing Order #<span id="display_order_id"></span></span></div>
                            <div><label class="block text-sm font-medium text-gray-700">Customer Name</label><input type="text" name="full_name" id="modal_full_name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 focus:border-primary focus:ring-primary sm:text-sm"></div>
                            <div><label class="block text-sm font-medium text-gray-700">Contact Number</label><input type="text" name="contact" id="modal_contact" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 focus:border-primary focus:ring-primary sm:text-sm"></div>
                            <div class="grid grid-cols-2 gap-4">
                                <div><label class="block text-sm font-medium text-gray-700">Total Amount</label><input type="number" name="total_amount" id="modal_total_amount" step="0.01" required class="block w-full rounded-md border-gray-300 border p-2 focus:border-primary focus:ring-primary sm:text-sm"></div>
                                <div><label class="block text-sm font-medium text-gray-700">Status</label>
                                    <select id="modal_status" name="status" class="mt-1 block w-full rounded-md border-gray-300 border p-2 shadow-sm focus:border-primary focus:ring-primary sm:text-sm">
                                        <option value="Pending">Pending</option><option value="Received">Received</option><option value="Sorting">Sorting</option><option value="Washing">Washing</option><option value="Drying">Drying</option><option value="Folding">Folding</option><option value="Ironing">Ironing</option><option value="Ready for Pickup">Ready for Pickup</option><option value="Picked Up">Picked Up</option><option value="Completed">Completed</option><option value="Cancelled">Cancelled</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6 border-t border-gray-100">
                            <button type="submit" class="inline-flex w-full justify-center rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-600 sm:ml-3 sm:w-auto transition">Save Changes</button>
                            <button type="button" onclick="closeEditModal()" class="mt-3 inline-flex w-full justify-center rounded-lg bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto transition">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div id="viewOrderModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-gray-900 bg-opacity-50 transition-opacity backdrop-blur-sm"></div>
        <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-2xl border border-gray-100">
                    <div class="bg-gray-800 px-6 py-4 flex justify-between items-center border-b border-gray-700">
                        <div>
                            <h3 class="text-xl font-bold text-white"><i class="fa-solid fa-receipt mr-2 text-accent"></i> Order Details</h3>
                            <p class="text-xs text-gray-400 mt-1">Order ID: <span id="view_order_id" class="text-white font-mono"></span></p>
                        </div>
                        <button type="button" onclick="closeViewModal()" class="text-gray-400 hover:text-white transition"><i class="fa-solid fa-xmark text-2xl"></i></button>
                    </div>

                    <div class="px-8 py-6 space-y-6">
                        <div class="flex justify-between items-start">
                            <div class="text-left">
                                <span id="view_status" class="inline-block px-4 py-1 rounded-full text-sm font-bold uppercase tracking-wide bg-gray-100 text-gray-600 border">Loading...</span>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-gray-500 uppercase font-bold">Due Date</p>
                                <p class="text-red-600 font-bold" id="view_due_date"></p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 border-t border-gray-100 pt-6">
                            <div>
                                <h4 class="text-sm font-bold text-primary uppercase tracking-wider mb-3 border-b pb-1">Customer Info</h4>
                                <div class="space-y-2">
                                    <div><p class="text-xs text-gray-500">Name</p><p class="font-medium text-gray-900" id="view_customer_name"></p></div>
                                    <div><p class="text-xs text-gray-500">Contact</p><p class="font-medium text-gray-900" id="view_contact"></p></div>
                                    <div><p class="text-xs text-gray-500">Address</p><p class="font-medium text-gray-900 text-sm" id="view_address"></p></div>
                                </div>
                            </div>

                            <div>
                                <h4 class="text-sm font-bold text-primary uppercase tracking-wider mb-3 border-b pb-1">Payment Details</h4>
                                <div class="space-y-2">
                                    <div class="flex justify-between">
                                        <p class="text-xs text-gray-500">Total Amount</p>
                                        <p class="font-bold text-gray-900 text-lg" id="view_amount"></p>
                                    </div>
                                    <div class="flex justify-between">
                                        <p class="text-xs text-gray-500">Amount Paid</p>
                                        <p class="font-medium text-green-600" id="view_paid"></p>
                                    </div>
                                    <div class="flex justify-between pt-1 border-t border-dashed">
                                        <p class="text-xs text-gray-500 font-bold">Balance</p>
                                        <p class="font-bold text-red-500" id="view_balance"></p>
                                    </div>
                                    <div class="mt-2"><p class="text-xs text-gray-500">Payment Method</p><p class="font-medium text-gray-800 text-sm" id="view_method"></p></div>
                                </div>
                            </div>
                        </div>

                        <div class="bg-gray-50 p-4 rounded-xl border border-gray-100">
                            <h4 class="text-sm font-bold text-gray-700 mb-2">Service Details</h4>
                            <div class="grid grid-cols-3 gap-4 text-sm">
                                <div><p class="text-xs text-gray-500">Service Type</p><p class="font-semibold" id="view_service"></p></div>
                                <div><p class="text-xs text-gray-500">Weight</p><p class="font-semibold" id="view_weight"></p></div>
                                <div><p class="text-xs text-gray-500">Date Created</p><p class="font-semibold" id="view_created"></p></div>
                            </div>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500 uppercase font-bold mb-1">Order Notes / Add-ons</p>
                            <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-100 text-sm text-gray-700 italic" id="view_notes">
                                No notes provided.
                            </div>
                        </div>
                    </div>

                    <div class="bg-gray-50 px-6 py-4 flex justify-end border-t border-gray-200">
                        <button type="button" onclick="closeViewModal()" class="inline-flex justify-center rounded-lg bg-white px-5 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 transition">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="orders.js"></script> 
</body>
</html>