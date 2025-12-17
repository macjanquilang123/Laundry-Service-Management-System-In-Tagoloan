<?php
// FILE: customers.php

// Session Start at Security Check
require_once "auth.php"; 
check_authentication(); 

// I-set ang timezone para sa tamang oras (Asia/Manila)
date_default_timezone_set('Asia/Manila');

// ----------------------------------------------------
// PHP LOGIC FOR GREETING
// ----------------------------------------------------
$hour = (int)date('H'); 
if ($hour >= 5 && $hour <= 11) {
    $greeting = 'Good Morning';
} elseif ($hour >= 12 && $hour <= 16) {
    $greeting = 'Good Afternoon';
} else {
    $greeting = 'Good Evening';
}

// ----------------------------------------------------
// HANDLE FORM SUBMISSIONS (EDIT & DELETE)
// ----------------------------------------------------
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        // DELETE LOGIC
        try {
            $del_id = $_POST['customer_id'];
            $del_sql = "DELETE FROM customers WHERE id = ?";
            $del_stmt = $pdo->prepare($del_sql);
            if ($del_stmt->execute([$del_id])) {
                $message = "Customer deleted successfully!";
                $messageType = "success";
            }
        } catch (PDOException $e) {
            $message = "Error deleting customer: " . $e->getMessage();
            $messageType = "error";
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'edit') {
        // EDIT LOGIC
        try {
            $edit_id = $_POST['customer_id'];
            $edit_name = $_POST['name'];
            $edit_phone = $_POST['phone_number'];
            $edit_status = $_POST['status'];

            $upd_sql = "UPDATE customers SET name = ?, phone_number = ?, status = ? WHERE id = ?";
            $upd_stmt = $pdo->prepare($upd_sql);
            if ($upd_stmt->execute([$edit_name, $edit_phone, $edit_status, $edit_id])) {
                $message = "Customer updated successfully!";
                $messageType = "success";
            }
        } catch (PDOException $e) {
            $message = "Error updating customer: " . $e->getMessage();
            $messageType = "error";
        }
    }
}

// ----------------------------------------------------
// PHP LOGIC FOR FETCHING CUSTOMERS
// ----------------------------------------------------
$customers = [];
$total_customers = 0;
$limit = 5; // Customers per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1; 
$offset = ($page - 1) * $limit;
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_param = '%' . $search_query . '%';

try {
    if (!isset($pdo)) {
        throw new PDOException("PDO connection not available.");
    }
    
    // 1. Get Total Count
    $count_sql = "SELECT COUNT(*) FROM customers WHERE name LIKE ?";
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute([$search_param]);
    $total_customers = $count_stmt->fetchColumn();
    $total_pages = ceil($total_customers / $limit);

    if ($total_pages > 0 && $page > $total_pages) {
        $page = $total_pages;
        $offset = ($page - 1) * $limit;
    }

    // 2. Get Data
    $sql = "SELECT id, name, phone_number, total_orders, status FROM customers 
            WHERE name LIKE ? 
            ORDER BY id DESC 
            LIMIT ? OFFSET ?";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(1, $search_param, PDO::PARAM_STR);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->bindValue(3, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
    $customers = [];
    $total_customers = 0;
    $total_pages = 1;
}

// User Session Data
$userName = $_SESSION['user_name'] ?? 'Admin';
$userRole = $_SESSION['user_role'] ?? 'Manager';
$nameParts = explode(' ', $userName);
$firstName = $nameParts[0];
$avatarName = urlencode($userName);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers - Thirdy's Labada Management</title>
    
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
                    <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200"><i class="fa-solid fa-chart-pie w-5"></i> Dashboard</a>
                    <a href="customers.php" class="flex items-center gap-3 px-4 py-3 bg-white text-primary rounded-xl font-bold transition-all duration-200 shadow-md"><i class="fa-solid fa-users w-5"></i> Customers</a>
                    
                    <div class="relative">
                        <button id="ordersDropdownToggle" class="w-full flex items-center justify-between gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200" aria-expanded="false">
                            <div class="flex items-center gap-3"><i class="fa-solid fa-basket-shopping w-5"></i> Laundry Services</div>
                            <i class="fa-solid fa-chevron-up text-xs transition-transform rotate-180"></i>
                        </button>
                        <div id="ordersDropdownMenu" class="pl-6 pt-1 space-y-1 hidden">
                            <a href="add_order.php" class="flex items-center gap-3 px-4 py-2 text-sm text-blue-100 hover:bg-blue-700 rounded-lg transition-all duration-200"><i class="fa-solid fa-plus text-xs w-5"></i> Add New Services</a>
                            <a href="orders.php" class="flex items-center gap-3 px-4 py-2 text-sm text-blue-100 hover:bg-blue-700 rounded-lg transition-all duration-200"><i class="fa-solid fa-list-ul text-xs w-5"></i> All Services</a>
                            <a href="track_progress.php" class="flex items-center gap-3 px-4 py-2 text-sm text-blue-100 hover:bg-blue-700 rounded-lg transition-all duration-200"><i class="fa-solid fa-hourglass-half text-xs w-5"></i> Track Progress</a>
                        </div>
                    </div>
                    
                    <a href="payments.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200"><i class="fa-solid fa-credit-card w-5"></i> Payments</a>
                    <a href="inventory.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200"><i class="fa-solid fa-boxes-stacked w-5"></i> Inventory</a>
                    <a href="reports.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200"><i class="fa-solid fa-chart-line w-5"></i> Reports</a>
                    <a href="settings.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition-all duration-200"><i class="fa-solid fa-gear w-5"></i> Settings</a>
                </nav>
            </div>
            <div class="p-4 border-t border-blue-700">
                <p class="text-xs text-center text-blue-300">© 2025 Thirdy's Labada Management System</p>
            </div>
        </aside>

        <main class="flex-1 flex flex-col h-full overflow-hidden">
            
            <header class="h-20 bg-white border-b border-gray-200 flex items-center justify-between px-8 z-10 shadow-md">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800"><?php echo $greeting; ?>, <?php echo $firstName; ?>!</h2>
                    <p class="text-sm text-gray-500">Manage your valuable customers here.</p>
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
                
                <?php if ($message): ?>
                    <div class="mb-6 px-4 py-3 rounded-xl <?php echo $messageType === 'success' ? 'bg-green-100 text-green-700 border border-green-200' : 'bg-red-100 text-red-700 border border-red-200'; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="flex justify-between items-center mb-6">
                    <form method="GET" action="customers.php" class="relative">
                        <input type="text" name="search" placeholder="Search customers..." 
                               class="w-80 pl-10 pr-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary transition-all text-sm"
                               value="<?php echo htmlspecialchars($search_query); ?>">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 text-sm"></i>
                    </form>
                    
                    <a href="add_order.php" class="flex items-center gap-2 px-4 py-3 bg-primary text-white font-medium rounded-xl hover:opacity-90 transition shadow-lg shadow-blue-500/50">
                        <i class="fa-solid fa-plus text-sm"></i> Add New Services
                    </a>
                </div>

                <div class="bg-white p-6 rounded-2xl shadow-lg border border-gray-50 flex-1 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Customer Name</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Contact Number</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Orders</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php if (count($customers) > 0): ?>
                                    <?php foreach ($customers as $customer): 
                                        $is_active = $customer['status'] === 'Active';
                                        $avatar = urlencode($customer['name']);
                                    ?>
                                        <tr class="hover:bg-gray-50 transition">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <img class="h-10 w-10 rounded-full mr-4" 
                                                         src="https://ui-avatars.com/api/?name=<?php echo $avatar; ?>&background=<?php echo $is_active ? '10b981' : 'ef4444'; ?>&color=fff" 
                                                         alt="<?php echo htmlspecialchars($customer['name']); ?>">
                                                    <div>
                                                        <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($customer['name']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                                <?php echo htmlspecialchars($customer['phone_number']); ?>
                                            </td>
                                            
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold">
                                                <span class="px-3 py-1 bg-primary/10 text-primary rounded-full text-xs font-bold">
                                                    <?php echo number_format($customer['total_orders']); ?>
                                                </span>
                                            </td>
                                            
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                             <?php echo $is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                                    <?php echo htmlspecialchars($customer['status']); ?>
                                                </span>
                                            </td>
                                            
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                                <button 
                                                    onclick="openViewModal('<?php echo htmlspecialchars(addslashes($customer['name'])); ?>', '<?php echo htmlspecialchars(addslashes($customer['phone_number'])); ?>', '<?php echo $customer['total_orders']; ?>', '<?php echo $customer['status']; ?>')"
                                                    title="View Customer" 
                                                    class="text-primary hover:opacity-75 transition transform hover:scale-110 p-1">
                                                    <i class="fa-solid fa-eye text-base"></i>
                                                </button>
                                                
                                                <button 
                                                    onclick="openEditModal(<?php echo $customer['id']; ?>, '<?php echo htmlspecialchars(addslashes($customer['name'])); ?>', '<?php echo htmlspecialchars(addslashes($customer['phone_number'])); ?>', '<?php echo $customer['status']; ?>')"
                                                    title="Edit Customer" 
                                                    class="text-accent hover:opacity-75 transition transform hover:scale-110 p-1">
                                                    <i class="fa-solid fa-pen-to-square text-base"></i>
                                                </button>
                                                
                                                <button 
                                                    onclick="confirmDelete(<?php echo $customer['id']; ?>, '<?php echo htmlspecialchars(addslashes($customer['name'])); ?>')"
                                                    title="Delete Customer" 
                                                    class="text-red-500 hover:text-red-700 transition transform hover:scale-110 p-1">
                                                    <i class="fa-solid fa-trash-can text-base"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-10 text-center text-gray-500 text-lg">
                                            No customers found. 
                                            <?php if (!empty($search_query)): ?>
                                                Try searching for a different name.
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-6 flex justify-between items-center text-sm text-gray-600">
                    <div>Showing <?php echo min($limit, count($customers)); ?> of <?php echo number_format($total_customers); ?> customers</div>
                    <div class="flex items-center space-x-1">
                        <a href="customers.php?page=<?php echo max(1, $page - 1) . (!empty($search_query) ? '&search=' . urlencode($search_query) : ''); ?>" 
                           class="px-3 py-1 border rounded-lg hover:bg-gray-200 <?php echo $page <= 1 ? 'pointer-events-none opacity-50' : ''; ?>">
                            <i class="fa-solid fa-chevron-left text-xs"></i>
                        </a>

                        <?php 
                        $start = max(1, $page - 1);
                        $end = min($total_pages, $page + 1);
                        if ($start > 1) echo '<a href="customers.php?page=1" class="px-3 py-1 border rounded-lg hover:bg-gray-200">1</a>';
                        if ($start > 2) echo '<span class="px-2">...</span>';

                        for ($i = $start; $i <= $end; $i++): 
                            $isActive = ($i == $page) ? 'bg-primary text-white' : 'border hover:bg-gray-200';
                        ?>
                            <a href="customers.php?page=<?php echo $i . (!empty($search_query) ? '&search=' . urlencode($search_query) : ''); ?>" 
                               class="px-3 py-1 rounded-lg <?php echo $isActive; ?>"><?php echo $i; ?></a>
                        <?php endfor; 
                        
                        if ($end < $total_pages) {
                            if ($end < $total_pages - 1) echo '<span class="px-2">...</span>';
                            echo '<a href="customers.php?page=' . $total_pages . '" class="px-3 py-1 border rounded-lg hover:bg-gray-200">' . $total_pages . '</a>';
                        }
                        ?>

                        <a href="customers.php?page=<?php echo min($total_pages, $page + 1) . (!empty($search_query) ? '&search=' . urlencode($search_query) : ''); ?>" 
                           class="px-3 py-1 border rounded-lg hover:bg-gray-200 <?php echo $page >= $total_pages ? 'pointer-events-none opacity-50' : ''; ?>">
                            <i class="fa-solid fa-chevron-right text-xs"></i>
                        </a>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <div id="editModal" class="fixed inset-0 bg-gray-900 bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 overflow-hidden transform transition-all">
            <div class="bg-primary px-6 py-4 flex justify-between items-center">
                <h3 class="text-white font-bold text-lg">Edit Customer</h3>
                <button onclick="closeModal('editModal')" class="text-white hover:text-gray-200">
                    <i class="fa-solid fa-xmark text-xl"></i>
                </button>
            </div>
            <form method="POST" action="customers.php" class="p-6 space-y-4">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="customer_id" id="edit_id">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                    <input type="text" name="name" id="edit_name" required 
                           class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary focus:outline-none">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                    <input type="text" name="phone_number" id="edit_phone" required 
                           class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary focus:outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" id="edit_status" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary focus:outline-none">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>

                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" onclick="closeModal('editModal')" class="px-4 py-2 text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg transition">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-primary text-white rounded-lg hover:opacity-90 transition shadow-md">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <form id="deleteForm" method="POST" action="customers.php" class="hidden">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="customer_id" id="delete_id">
    </form>

    <div id="viewModal" class="fixed inset-0 bg-gray-900 bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm mx-4 p-6 text-center">
            <div class="w-20 h-20 bg-primary/10 rounded-full flex items-center justify-center mx-auto mb-4 text-primary text-3xl">
                <i class="fa-solid fa-user"></i>
            </div>
            <h3 id="view_name" class="text-xl font-bold text-gray-800 mb-1">Customer Name</h3>
            <p id="view_phone" class="text-gray-500 text-sm mb-4">09123456789</p>
            
            <div class="grid grid-cols-2 gap-4 text-left bg-gray-50 p-4 rounded-lg">
                <div>
                    <span class="text-xs text-gray-400 uppercase font-bold">Total Orders</span>
                    <p id="view_orders" class="font-semibold text-gray-800 text-lg">0</p>
                </div>
                <div>
                    <span class="text-xs text-gray-400 uppercase font-bold">Status</span>
                    <p id="view_status" class="font-semibold text-green-600">Active</p>
                </div>
            </div>
            
            <button onclick="closeModal('viewModal')" class="mt-6 w-full py-2 bg-gray-800 text-white rounded-lg hover:bg-gray-700 transition">Close</button>
        </div>
    </div>

    <script src="customers.js"></script> 
</body>
</html>