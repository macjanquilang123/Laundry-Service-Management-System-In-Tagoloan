<?php
// FILE: reports.php
require_once "auth.php";
check_authentication();

date_default_timezone_set('Asia/Manila');

// --- Pagination Setup ---
const ORDERS_PER_PAGE = 20;
$current_page = isset($_GET['page']) && is_numeric($_GET['page']) && $_GET['page'] > 0 ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * ORDERS_PER_PAGE;
$total_orders_for_pagination = 0; // Total count of orders in the range (including cancelled, for total pages)
$total_pages = 1;
// --- End Pagination Setup ---

// 1. Calculate pre-set dates and Get Date Filters
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$last_7_days_start = date('Y-m-d', strtotime('-6 days')); // Last 7 days including today
$this_month_start = date('Y-m-01');
$this_month_end = date('Y-m-t');
$last_month_start = date('Y-m-01', strtotime('last month'));
$last_month_end = date('Y-m-t', strtotime('last month'));

$period = isset($_GET['period']) ? $_GET['period'] : '';

if ($period == 'daily') {
    $start_date = $today;
    $end_date = $today;
} else if ($period == 'yesterday') {
    $start_date = $yesterday;
    $end_date = $yesterday;
} else if ($period == 'weekly') {
    $start_date = $last_7_days_start;
    $end_date = $today;
} else if ($period == 'monthly') {
    $start_date = $this_month_start;
    $end_date = $this_month_end;
} else if ($period == 'last_month') {
    $start_date = $last_month_start;
    $end_date = $last_month_end;
} else {
    // Default or Custom Date Range
    $start_date = isset($_GET['start_date']) ? $_GET['start_date'] : $this_month_start;
    $end_date = isset($_GET['end_date']) ? $_GET['end_date'] : $this_month_end;
    // Clear period for custom range display
    $period = '';
}

// Ensure start_date and end_date are URL-safe for pagination links
$url_start_date = urlencode($start_date);
$url_end_date = urlencode($end_date);
$url_period = urlencode($period);

// 2. Prepare Variables & Database Queries
$total_sales = 0;
$total_collected = 0;
$total_orders = 0;
$completed_orders = 0;
$pending_orders = 0;
$report_data = [];
$error_message = null; // Initialize error message

try {
    // Assuming $pdo is available via auth.php
    if (!isset($pdo)) {
        // Simple mock object if running outside full application, but error if not available
        throw new PDOException("PDO connection not available.");
    }
    
    $start_datetime = $start_date . " 00:00:00";
    $end_datetime = $end_date . " 23:59:59";

    // Summary (Excludes Cancelled)
    $stmt = $pdo->prepare("SELECT 
        COUNT(order_id) as total_count,
        SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed_count,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_count,
        SUM(total_amount) as total_revenue,
        SUM(amount_paid_recorded) as total_cash
        FROM laundry_orders 
        WHERE created_at BETWEEN ? AND ? AND status != 'Cancelled'");
    $stmt->execute([$start_datetime, $end_datetime]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);

    $total_orders = $summary['total_count'] ?? 0;
    $completed_orders = $summary['completed_count'] ?? 0;
    $pending_orders = $summary['pending_count'] ?? 0;
    $total_sales = $summary['total_revenue'] ?? 0;
    $total_collected = $summary['total_cash'] ?? 0;

    // --- Pagination: Get Total Orders (including Cancelled) for Page Count ---
    $stmt = $pdo->prepare("SELECT COUNT(order_id) as full_count FROM laundry_orders WHERE created_at BETWEEN ? AND ?");
    $stmt->execute([$start_datetime, $end_datetime]);
    $total_orders_for_pagination = $stmt->fetchColumn();
    $total_pages = ceil($total_orders_for_pagination / ORDERS_PER_PAGE);
    if ($current_page > $total_pages) $current_page = $total_pages;
    if ($current_page < 1) $current_page = 1;
    $offset = ($current_page - 1) * ORDERS_PER_PAGE;
    if ($offset < 0) $offset = 0;
    // --- End Pagination Calculation ---


    // List (FIFO/Oldest First) - with Pagination
    $stmt = $pdo->prepare("SELECT * FROM laundry_orders 
        WHERE created_at BETWEEN ? AND ? 
        ORDER BY created_at ASC 
        LIMIT ? OFFSET ?"); // ASC for Oldest First (FIFO)
    $stmt->bindValue(1, $start_datetime);
    $stmt->bindValue(2, $end_datetime);
    $stmt->bindValue(3, ORDERS_PER_PAGE, PDO::PARAM_INT);
    $stmt->bindValue(4, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = "Database Error: " . $e->getMessage();
}

$userName = $_SESSION['user_name'] ?? 'Admin';
$userRole = $_SESSION['user_role'] ?? 'Administrator';
$nameParts = explode(' ', $userName);
$firstName = $nameParts[0];
$avatarName = urlencode($userName);

// Helper function for building pagination URL
function build_pagination_url($page, $period, $start_date, $end_date) {
    $query = "reports.php?page=" . $page;
    if ($period) {
        $query .= "&period=" . $period;
    } else {
        $query .= "&start_date=" . $start_date . "&end_date=" . $end_date;
    }
    return $query;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales & Reports - Thirdy's Labada</title>
    <link rel="icon" type="image/png" href="images/washing_machine.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        /* Paggamit ng Yellow/Gold accent color */
        :root { --color-primary: #007BFF; --color-accent: #FFD700; /* Yellow/Gold */ }
        .bg-primary { background-color: var(--color-primary); }
        .text-primary { color: var(--color-primary); }
        .text-accent { color: var(--color-accent); }
    </style>
</head>
<body class="bg-gray-100 text-slate-800 antialiased">

<div class="flex h-screen overflow-hidden">
    
    <aside class="w-64 bg-primary text-white border-r border-gray-700 hidden md:flex flex-col justify-between shadow-xl">
        <div>
            <div class="h-20 flex items-center px-8 border-b border-blue-700">
                <div class="flex items-center gap-2 text-white">
                    <div class="w-10 h-10 rounded-full bg-white text-primary flex items-center justify-center font-bold text-lg border-2 border-accent">TL</div>
                    <div><h1 class="font-black text-2xl tracking-tight leading-none text-accent">Thirdy's Labada</h1></div>
                </div>
            </div>
            <nav class="mt-6 px-4 space-y-1">
                <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition"><i class="fa-solid fa-chart-pie w-5"></i> Dashboard</a>
                <a href="customers.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition"><i class="fa-solid fa-users w-5"></i> Customers</a>
                
                <div class="relative">
                    <button id="laundryDropdownToggle" class="flex items-center justify-between w-full gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition" aria-expanded="false" aria-controls="laundryDropdownMenu">
                        <span class="flex items-center gap-3"><i class="fa-solid fa-basket-shopping w-5"></i> Laundry Services</span>
                        <i class="fa-solid fa-chevron-down text-xs ml-auto transition-transform duration-200" id="laundryChevron"></i>
                    </button>
                    <div id="laundryDropdownMenu" class="pl-6 pt-1 space-y-1 hidden">
                        <a href="orders.php" class="flex items-center gap-3 px-4 py-2 text-blue-200 hover:bg-blue-700 rounded-lg text-sm transition">
                            <i class="fa-solid fa-list-ul w-4"></i> Orders
                        </a>
                        <a href="settings.php#rates" class="flex items-center gap-3 px-4 py-2 text-blue-200 hover:bg-blue-700 rounded-lg text-sm transition" onclick="localStorage.setItem('openRatesModal', 'true');">
                            <i class="fa-solid fa-tags w-4"></i> Service Rates
                        </a>
                    </div>
                </div>
                <a href="payments.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition"><i class="fa-solid fa-credit-card w-5"></i> Payments</a>
                <a href="inventory.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition"><i class="fa-solid fa-boxes-stacked w-5"></i> Inventory</a>
                <a href="reports.php" class="flex items-center gap-3 px-4 py-3 bg-blue-800 text-white rounded-xl font-medium shadow-inner transition"><i class="fa-solid fa-chart-line w-5"></i> Reports</a>
                <a href="settings.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition"><i class="fa-solid fa-gear w-5"></i> Settings</a>
            </nav>
        </div>
        <div class="p-4 border-t border-blue-700"><p class="text-xs text-center text-blue-300">© 2025 Thirdy's Labada Management</p></div>
    </aside>

    <main class="flex-1 flex flex-col h-full overflow-hidden">
        <header class="h-20 bg-white border-b border-gray-200 flex items-center justify-between px-8 shadow-sm">
            <h2 class="text-2xl font-bold text-gray-800">Sales & Reports</h2>
            <div class="flex items-center gap-3">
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

        <div class="flex-1 overflow-y-auto p-8">

            <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200 mb-6">
                
                <div class="flex flex-wrap gap-3 mb-4 border-b pb-4">
                    <span class="text-sm font-semibold text-gray-600 mr-2">Quick Filters:</span>
                    <a href="reports.php?period=daily" class="px-3 py-1 text-xs rounded-full font-medium <?php echo $period == 'daily' ? 'bg-primary text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">Today</a>
                    <a href="reports.php?period=yesterday" class="px-3 py-1 text-xs rounded-full font-medium <?php echo $period == 'yesterday' ? 'bg-primary text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">Yesterday</a>
                    <a href="reports.php?period=weekly" class="px-3 py-1 text-xs rounded-full font-medium <?php echo $period == 'weekly' ? 'bg-primary text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">Last 7 Days</a>
                    <a href="reports.php?period=monthly" class="px-3 py-1 text-xs rounded-full font-medium <?php echo $period == 'monthly' ? 'bg-primary text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">This Month</a>
                    <a href="reports.php?period=last_month" class="px-3 py-1 text-xs rounded-full font-medium <?php echo $period == 'last_month' ? 'bg-primary text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">Last Month</a>
                </div>

                <div class="flex flex-wrap gap-4 justify-between items-center">
                    <form method="GET" action="reports.php" class="flex items-center gap-3 flex-wrap">
                        <div class="flex items-center gap-2">
                            <label class="text-sm font-semibold text-gray-600">Custom Range From:</label>
                            <input type="date" name="start_date" value="<?php echo $start_date; ?>" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        </div>
                        <div class="flex items-center gap-2">
                            <label class="text-sm font-semibold text-gray-600">To:</label>
                            <input type="date" name="end_date" value="<?php echo $end_date; ?>" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        </div>
                        <button type="submit" class="bg-primary text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-600 transition shadow-sm">
                            <i class="fa-solid fa-filter mr-2"></i> Filter Custom
                        </button>
                    </form>

                    <a href="export_report.php?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" target="_blank" class="btn btn-primary">
                        <i class="fas fa-file-pdf"></i> Export PDF
                    </a>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Total Sales Value</p>
                        <p class="text-2xl font-black text-gray-800 mt-1">₱<?php echo number_format($total_sales, 2); ?></p>
                    </div>
                    <div class="w-12 h-12 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-xl">
                        <i class="fa-solid fa-sack-dollar"></i>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-2xl shadow-sm border border-yellow-100 flex items-center justify-between relative overflow-hidden">
                    <div class="absolute right-0 top-0 h-full w-1 bg-yellow-500"></div>
                    <div>
                        <p class="text-xs font-bold text-yellow-600 uppercase tracking-wider">Cash Collected</p>
                        <p class="text-2xl font-black text-yellow-700 mt-1">₱<?php echo number_format($total_collected, 2); ?></p>
                    </div>
                    <div class="w-12 h-12 rounded-full bg-yellow-50 text-yellow-600 flex items-center justify-center text-xl">
                        <i class="fa-solid fa-wallet"></i>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Total Orders (Active)</p>
                        <p class="text-2xl font-black text-gray-800 mt-1"><?php echo number_format($total_orders); ?></p>
                    </div>
                    <div class="w-12 h-12 rounded-full bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl">
                        <i class="fa-solid fa-basket-shopping"></i>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Order Status</p>
                    <div class="flex items-center justify-between text-sm">
                        <span class="flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-green-500"></span> Completed: <b><?php echo $completed_orders; ?></b></span>
                        <span class="flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-yellow-500"></span> Pending: <b><?php echo $pending_orders; ?></b></span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-1.5 mt-3">
                        <?php $percent = $total_orders > 0 ? ($completed_orders / $total_orders) * 100 : 0; ?>
                        <div class="bg-green-500 h-1.5 rounded-full" style="width: <?php echo $percent; ?>%"></div>
                    </div>
                </div>
            </div>

            <?php if ($error_message): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl relative mb-4" role="alert">
                    <strong class="font-bold">Error!</strong>
                    <span class="block sm:inline"><?php echo htmlspecialchars($error_message); ?></span>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50">
                    <h3 class="font-bold text-gray-800">Transaction History 
                        <span class="text-base text-primary ml-2">(<?php echo date('M d, Y', strtotime($start_date)); ?> - <?php echo date('M d, Y', strtotime($end_date)); ?>)</span>
                    </h3>
                    <span class="text-xs text-gray-500 italic">Sorted by Date (Oldest first / FIFO)</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600">
                        <thead class="bg-gray-100 text-xs uppercase font-semibold text-gray-500">
                            <tr>
                                <th class="px-6 py-3">Order ID</th>
                                <th class="px-6 py-3">Date</th>
                                <th class="px-6 py-3">Customer</th>
                                <th class="px-6 py-3">Service</th>
                                <th class="px-6 py-3">Status</th>
                                <th class="px-6 py-3 text-right">Total (₱)</th>
                                <th class="px-6 py-3 text-right">Paid (₱)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (count($report_data) > 0): ?>
                                <?php foreach ($report_data as $row): ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-3 font-mono font-bold text-primary">#<?php echo $row['order_id']; ?></td>
                                    <td class="px-6 py-3"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                    <td class="px-6 py-3 font-medium text-gray-800"><?php echo htmlspecialchars($row['full_name']); ?></td>
                                    <td class="px-6 py-3"><?php echo htmlspecialchars($row['service_type']); ?></td>
                                    <td class="px-6 py-3">
                                        <?php 
                                            $s = strtolower($row['status']);
                                            $class = ($s == 'completed' || $s == 'paid') ? 'text-green-600 bg-green-50 border-green-200' : 
                                                     (($s == 'cancelled') ? 'text-gray-500 bg-gray-100 border-gray-200' : 'text-orange-600 bg-orange-50 border-orange-200');
                                        ?>
                                        <span class="px-2 py-1 rounded text-xs font-bold border <?php echo $class; ?>">
                                            <?php echo htmlspecialchars($row['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-3 text-right font-bold">₱<?php echo number_format($row['total_amount'], 2); ?></td>
                                    <td class="px-6 py-3 text-right text-green-600 font-medium">₱<?php echo number_format($row['amount_paid_recorded'], 2); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-8 text-center text-gray-400">
                                        <i class="fa-solid fa-folder-open text-3xl mb-2"></i>
                                        <p>No records found for this date range.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                        <tfoot class="bg-gray-50 font-bold text-gray-800">
                            <tr>
                                <td colspan="5" class="px-6 py-3 text-right uppercase text-xs tracking-wider">Totals (Active Orders)</td>
                                <td class="px-6 py-3 text-right">₱<?php echo number_format($total_sales, 2); ?></td>
                                <td class="px-6 py-3 text-right text-green-700">₱<?php echo number_format($total_collected, 2); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="px-6 py-3 bg-white border-t border-gray-100 flex justify-between items-center">
                    <p class="text-sm text-gray-600">
                        Showing <?php echo number_format($offset + 1); ?> to <?php echo number_format($offset + count($report_data)); ?> of <?php echo number_format($total_orders_for_pagination); ?> entries.
                    </p>
                    <div class="flex items-center gap-2">
                        <?php if ($current_page > 1): ?>
                            <a href="<?php echo build_pagination_url($current_page - 1, $url_period, $url_start_date, $url_end_date); ?>" class="px-3 py-1 text-sm bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">Previous</a>
                        <?php else: ?>
                            <span class="px-3 py-1 text-sm bg-gray-100 text-gray-400 rounded-lg cursor-not-allowed">Previous</span>
                        <?php endif; ?>

                        <span class="px-3 py-1 text-sm bg-primary text-white rounded-lg font-bold"><?php echo $current_page; ?> / <?php echo $total_pages; ?></span>

                        <?php if ($current_page < $total_pages): ?>
                            <a href="<?php echo build_pagination_url($current_page + 1, $url_period, $url_start_date, $url_end_date); ?>" class="px-3 py-1 text-sm bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">Next</a>
                        <?php else: ?>
                            <span class="px-3 py-1 text-sm bg-gray-100 text-gray-400 rounded-lg cursor-not-allowed">Next</span>
                        <?php endif; ?>
                    </div>
                </div>
                </div>

        </div>
    </main>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // --- Sidebar Dropdown Logic ---
        const laundryToggle = document.getElementById('laundryDropdownToggle');
        const laundryMenu = document.getElementById('laundryDropdownMenu');
        const laundryChevron = document.getElementById('laundryChevron');

        if (laundryToggle) {
            laundryToggle.addEventListener('click', () => {
                const isExpanded = laundryToggle.getAttribute('aria-expanded') === 'true';
                laundryToggle.setAttribute('aria-expanded', !isExpanded);
                
                if (isExpanded) {
                    laundryMenu.classList.add('hidden');
                    laundryChevron.classList.remove('rotate-180');
                } else {
                    laundryMenu.classList.remove('hidden');
                    laundryChevron.classList.add('rotate-180');
                }
            });
            
            // Optional: Keep dropdown open if the current page is 'orders.php' (since reports.php is not an item inside the dropdown)
            const currentPath = window.location.pathname.split('/').pop();
            if (currentPath === 'orders.php' || window.location.hash === '#rates') {
                 laundryMenu.classList.remove('hidden');
                 laundryChevron.classList.add('rotate-180');
                 laundryToggle.setAttribute('aria-expanded', 'true');
            }
        }
        
        // --- Admin Dropdown Logic (Existing) ---
        const profileToggle = document.getElementById('profileToggle');
        const profileDropdown = document.getElementById('profileDropdown');

        if (profileToggle && profileDropdown) {
            profileToggle.addEventListener('click', function () {
                const isExpanded = profileToggle.getAttribute('aria-expanded') === 'true';
                
                if (isExpanded) {
                    // Close dropdown
                    profileDropdown.classList.add('opacity-0', 'invisible', 'scale-95', 'translate-y-1');
                    profileDropdown.classList.remove('opacity-100', 'visible', 'scale-100', 'translate-y-0');
                    profileToggle.setAttribute('aria-expanded', 'false');
                } else {
                    // Open dropdown
                    profileDropdown.classList.remove('opacity-0', 'invisible', 'scale-95', 'translate-y-1');
                    profileDropdown.classList.add('opacity-100', 'visible', 'scale-100', 'translate-y-0');
                    profileToggle.setAttribute('aria-expanded', 'true');
                    profileDropdown.focus(); // Focus the dropdown for keyboard accessibility
                }
            });

            // Close dropdown if user clicks outside
            document.addEventListener('click', function (event) {
                if (!profileToggle.contains(event.target) && !profileDropdown.contains(event.target)) {
                    profileDropdown.classList.add('opacity-0', 'invisible', 'scale-95', 'translate-y-1');
                    profileDropdown.classList.remove('opacity-100', 'visible', 'scale-100', 'translate-y-0');
                    profileToggle.setAttribute('aria-expanded', 'false');
                }
            });

            // Close dropdown on Escape key
            profileDropdown.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    profileDropdown.classList.add('opacity-0', 'invisible', 'scale-95', 'translate-y-1');
                    profileDropdown.classList.remove('opacity-100', 'visible', 'scale-100', 'translate-y-0');
                    profileToggle.setAttribute('aria-expanded', 'false');
                    profileToggle.focus();
                }
            });
        }
    });
</script>

</body>
</html>