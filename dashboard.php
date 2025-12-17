<?php
// FILE: dashboard.php
// FULLY UPDATED: Added "Folding" and "Picked Up" to Status Flow
// CONNECTED: Real Database Data for Charts

require_once "auth.php"; 
check_authentication(); 

// Timezone
date_default_timezone_set('Asia/Manila');

// User Data
$userName = $_SESSION['user_name'] ?? 'Guest User';
$userRole = $_SESSION['user_role'] ?? 'View Only';
$nameParts = explode(' ', $userName);
$firstName = $nameParts[0];
$avatarName = urlencode($userName);

// Greeting Logic
$hour = (int)date('H'); 
$greeting = ($hour >= 5 && $hour <= 11) ? 'Good Morning' : (($hour >= 12 && $hour <= 16) ? 'Good Afternoon' : 'Good Evening');

// --- DATABASE FETCHING ---
global $pdo; 

// Initialize Defaults
$total_customers = 0;
$active_orders = 0;
$completed_today = 0;
$todays_income = 0.00;

// Status Counts (Updated with Folding and Picked Up)
$status_counts = [
    'Received' => 0,
    'Sorting' => 0,
    'Washing' => 0,
    'Drying' => 0,
    'Ironing' => 0,
    'Folding' => 0, // NEW
    'Ready for Pickup' => 0,
    'Picked Up' => 0 // NEW (Replaces Completed in display)
];

$weekly_orders_data = [];
$service_analytics_labels = [];
$service_analytics_data = [];

if (isset($pdo)) {
    try {
        // 1. Total Customers
        $stmt_cust = $pdo->query("SELECT COUNT(*) FROM customers");
        $total_customers = $stmt_cust->fetchColumn();

        // 2. Status Counts
        // Note: Ensure you ran the ALTER TABLE command to add 'Folding' and 'Picked Up' to ENUM
        $stmt_status = $pdo->query("SELECT status, COUNT(*) as count FROM laundry_orders WHERE status != 'Cancelled' GROUP BY status");
        $all_counts = $stmt_status->fetchAll(PDO::FETCH_KEY_PAIR);

        // Map database statuses to UI buckets
        $status_counts['Received'] = ($all_counts['Pending'] ?? 0) + ($all_counts['Received'] ?? 0);
        $status_counts['Sorting'] = $all_counts['Sorting'] ?? 0;
        $status_counts['Washing'] = ($all_counts['In Progress'] ?? 0) + ($all_counts['Washing'] ?? 0); 
        $status_counts['Drying'] = $all_counts['Drying'] ?? 0;
        $status_counts['Ironing'] = $all_counts['Ironing'] ?? 0;
        $status_counts['Folding'] = $all_counts['Folding'] ?? 0; // Requires DB update
        $status_counts['Ready for Pickup'] = $all_counts['Ready for Pickup'] ?? 0;
        
        // Combine 'Picked Up' and old 'Completed' status for the final step
        $status_counts['Picked Up'] = ($all_counts['Picked Up'] ?? 0) + ($all_counts['Completed'] ?? 0);
        
        // Active Orders Calculation (Excluding Picked Up/Completed/Cancelled)
        // Sum of first 7 stages
        $active_orders = 
            $status_counts['Received'] + 
            $status_counts['Sorting'] + 
            $status_counts['Washing'] + 
            $status_counts['Drying'] + 
            $status_counts['Ironing'] + 
            $status_counts['Folding'] + 
            $status_counts['Ready for Pickup'];

        // 3. Completed/Picked Up Today & Income
        $today_start = date('Y-m-d 00:00:00');
        $today_end = date('Y-m-d 23:59:59');

        // Check for both 'Completed' and 'Picked Up' status for today's metrics
        $stmt_comp = $pdo->prepare("SELECT COUNT(*) FROM laundry_orders WHERE status IN ('Completed', 'Picked Up') AND created_at BETWEEN ? AND ?");
        $stmt_comp->execute([$today_start, $today_end]);
        $completed_today = $stmt_comp->fetchColumn();

        $income_status = ['Completed', 'Picked Up', 'Paid']; 
        $income_placeholders = str_repeat('?,', count($income_status) - 1) . '?';
        $stmt_income = $pdo->prepare("SELECT SUM(total_amount) FROM laundry_orders WHERE status IN ($income_placeholders) AND created_at BETWEEN ? AND ?");
        $stmt_income->execute(array_merge($income_status, [$today_start, $today_end]));
        $todays_income = $stmt_income->fetchColumn() ?: 0.00;

        // 4. Weekly Orders (Bar Chart)
        $dayOfWeek = date('w'); 
        $startOfWeek = date('Y-m-d 00:00:00', strtotime('-'.($dayOfWeek == 0 ? 6 : $dayOfWeek - 1).' days')); 
        $endOfWeek = date('Y-m-d 23:59:59', strtotime('+'.(7 - ($dayOfWeek == 0 ? 7 : $dayOfWeek)).' days')); 

        $stmt_weekly = $pdo->prepare("SELECT CAST(created_at AS DATE) AS order_date, COUNT(*) as total_orders FROM laundry_orders WHERE created_at BETWEEN ? AND ? GROUP BY order_date");
        $stmt_weekly->execute([$startOfWeek, $endOfWeek]);
        $weekly_db_data = $stmt_weekly->fetchAll(PDO::FETCH_KEY_PAIR);

        for ($i = 0; $i < 7; $i++) {
            $date = date('Y-m-d', strtotime("this week monday +$i days"));
            $weekly_orders_data[] = $weekly_db_data[$date] ?? 0; 
        }

        // 5. SERVICE ANALYTICS (Doughnut Chart)
        $stmt_analytics = $pdo->prepare("SELECT service_type, COUNT(*) as total FROM laundry_orders WHERE status != 'Cancelled' GROUP BY service_type ORDER BY total DESC LIMIT 6");
        $stmt_analytics->execute();
        $analytics_results = $stmt_analytics->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($analytics_results)) {
            foreach ($analytics_results as $row) {
                $clean_name = html_entity_decode($row['service_type'], ENT_QUOTES | ENT_HTML5);
                $service_analytics_labels[] = empty($clean_name) ? 'Unknown Service' : $clean_name; 
                $service_analytics_data[] = (int)$row['total'];
            }
        } 

    } catch (PDOException $e) {
        error_log("Dashboard Error: " . $e->getMessage());
    }
}

// Pass data to JS
$js_weekly_orders = json_encode($weekly_orders_data);
$js_service_labels = json_encode($service_analytics_labels);
$js_service_data = json_encode($service_analytics_data);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Thirdy's Labada</title>
    <link rel="icon" type="image/png" href="images/washing_machine.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        :root { --color-primary: #1D9BF0; --color-primary-dark: #1A8AD7; --color-accent: #FFD700; --color-primary-light: #E8F7FF; }
        .bg-primary { background-color: var(--color-primary); }
        .text-primary { color: var(--color-primary); }
        .border-primary { border-color: var(--color-primary); }
        .bg-accent-light { background-color: #FFFBE6; } 
        .text-accent { color: var(--color-accent); }
        .border-accent { border-color: var(--color-accent); }
        
        /* Status Colors */
        .bg-teal-100 { background-color: #ccfbf1; } .text-teal-600 { color: #0d9488; }
        .bg-fuchsia-100 { background-color: #fce7f3; } .text-fuchsia-600 { color: #c026d3; }
        .bg-indigo-100 { background-color: #e0e7ff; } .text-indigo-600 { color: #4f46e5; } /* New for Folding */
        .bg-blue-300\/20 { background-color: rgba(147, 197, 253, 0.2); } .text-blue-500 { color: #3b82f6; }
    </style>
</head>
<body class="bg-gray-100 text-slate-800 antialiased">
    <div class="flex h-screen overflow-hidden">
        <aside class="w-64 bg-primary text-white border-r border-gray-700 hidden md:flex flex-col justify-between shadow-xl">
            <div>
                <div class="h-20 flex items-center px-8 border-b border-primary-dark"> 
                    <a href="dashboard.php" class="flex items-center gap-2 text-white hover:opacity-80 transition">
                        <div class="w-10 h-10 rounded-full bg-white text-primary flex items-center justify-center font-bold text-lg border-2 border-accent">TL</div>
                        <div><h1 class="font-black text-2xl tracking-tight leading-none text-accent">Thirdy's Labada</h1></div>
                    </a>
                </div>
                <nav class="mt-6 px-4 space-y-1">
                    <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 bg-white text-primary rounded-xl font-bold shadow-md"><i class="fa-solid fa-chart-pie w-5"></i> Dashboard</a>
                    <a href="customers.php" class="flex items-center gap-3 px-4 py-3 text-primary-light hover:bg-primary-dark rounded-xl font-medium transition"><i class="fa-solid fa-users w-5"></i> Customers</a>
                    <div class="relative">
                        <button id="ordersDropdownToggle" class="w-full flex items-center justify-between gap-3 px-4 py-3 text-primary-light hover:bg-primary-dark rounded-xl font-medium transition"><div class="flex items-center gap-3"><i class="fa-solid fa-basket-shopping w-5"></i> Laundry Services</div><i class="fa-solid fa-chevron-up text-xs transition-transform rotate-180"></i></button>
                        <div id="ordersDropdownMenu" class="pl-6 pt-1 space-y-1 hidden">
                            <a href="add_order.php" class="flex items-center gap-3 px-4 py-2 text-sm text-primary-light hover:bg-primary-dark rounded-lg transition"><i class="fa-solid fa-plus text-xs w-5"></i> Add New Services</a>
                            <a href="orders.php" class="flex items-center gap-3 px-4 py-2 text-sm text-primary-light hover:bg-primary-dark rounded-lg transition"><i class="fa-solid fa-list-ul text-xs w-5"></i> All Services</a>
                            <a href="track_progress.php" class="flex items-center gap-3 px-4 py-2 text-sm text-primary-light hover:bg-primary-dark rounded-lg transition"><i class="fa-solid fa-hourglass-half text-xs w-5"></i> Track Progress</a>
                        </div>
                    </div>
                    <a href="payments.php" class="flex items-center gap-3 px-4 py-3 text-primary-light hover:bg-primary-dark rounded-xl font-medium transition"><i class="fa-solid fa-credit-card w-5"></i> Payments</a>
                    <a href="inventory.php" class="flex items-center gap-3 px-4 py-3 text-primary-light hover:bg-primary-dark rounded-xl font-medium transition"><i class="fa-solid fa-boxes-stacked w-5"></i> Inventory</a>
                    <a href="reports.php" class="flex items-center gap-3 px-4 py-3 text-primary-light hover:bg-primary-dark rounded-xl font-medium transition"><i class="fa-solid fa-chart-line w-5"></i> Reports</a>
                    <a href="settings.php" class="flex items-center gap-3 px-4 py-3 text-primary-light hover:bg-primary-dark rounded-xl font-medium transition"><i class="fa-solid fa-gear w-5"></i> Settings</a>
                </nav>
            </div>
            <div class="p-4 border-t border-primary-dark"><p class="text-xs text-center text-blue-300">© 2025 Thirdy's Labada Management</p></div>
        </aside>

        <main class="flex-1 flex flex-col h-full overflow-hidden relative">
            <header class="h-20 bg-white border-b border-gray-200 flex items-center justify-between px-8 z-10 shadow-md">
                <div><h2 class="text-2xl font-bold text-gray-800"><?php echo $greeting; ?>, <?php echo $firstName; ?>!</h2><p class="text-sm text-gray-500">Here's what's happening today.</p></div>
                <div class="flex items-center gap-6">
                    <button class="relative text-gray-400 hover:text-primary transition transform hover:scale-110"><i class="fa-solid fa-bell text-xl"></i><span class="absolute -top-1 -right-1 w-2.5 h-2.5 bg-red-500 rounded-full border-2 border-white animate-pulse"></span></button>
                    <div class="relative pl-6 border-l border-gray-200">
                        <div id="profileToggle" class="flex items-center gap-3 cursor-pointer hover:opacity-80 transition">
                            <div class="text-right hidden sm:block"><p class="text-sm font-bold text-gray-800"><?php echo htmlspecialchars($userName); ?></p><p class="text-xs text-gray-500"><?php echo htmlspecialchars($userRole); ?></p></div>
                            <img src="https://ui-avatars.com/api/?name=<?php echo $avatarName; ?>&background=1D9BF0&color=fff" class="w-10 h-10 rounded-full border-2 border-white shadow-sm">
                        </div>
                        <div id="profileDropdown" class="absolute right-0 mt-3 w-48 bg-white rounded-xl shadow-2xl border border-gray-100 z-20 opacity-0 invisible transition-all scale-95 origin-top-right">
                            <div class="p-3 border-b border-gray-50"><p class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($userName); ?></p></div>
                            <a href="settings.php" class="flex items-center gap-2 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 transition"><i class="fa-solid fa-user-gear w-4"></i> Profile Settings</a>
                            <div class="border-t border-gray-100"></div>
                            <a href="logout.php" class="flex items-center gap-2 px-3 py-2 text-sm text-red-500 hover:bg-red-50 transition rounded-b-xl font-medium"><i class="fa-solid fa-right-from-bracket w-4"></i> Logout</a>
                        </div>
                    </div>
                </div>
            </header>

            <div class="flex-1 overflow-y-auto p-8">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="bg-white p-6 rounded-2xl shadow-lg border border-gray-50 hover:shadow-xl hover:-translate-y-1 transition cursor-pointer">
                        <div class="flex justify-between items-start"><div><p class="text-sm font-medium text-gray-500 mb-1">Active Orders</p><h3 class="text-3xl font-bold text-gray-800"><?php echo number_format($active_orders); ?></h3></div><div class="w-10 h-10 rounded-lg bg-orange-50 flex items-center justify-center text-orange-500"><i class="fa-solid fa-clock"></i></div></div>
                        <p class="text-xs font-semibold text-gray-500 mt-4"><i class="fa-solid fa-info-circle"></i> In Progress, Ready, or Pending</p>
                    </div>
                    <div class="bg-white p-6 rounded-2xl shadow-lg border border-gray-50 hover:shadow-xl hover:-translate-y-1 transition cursor-pointer">
                        <div class="flex justify-between items-start"><div><p class="text-sm font-medium text-gray-500 mb-1">Picked Up Today</p><h3 class="text-3xl font-bold text-gray-800"><?php echo number_format($completed_today); ?></h3></div><div class="w-10 h-10 rounded-lg bg-green-50 flex items-center justify-center text-green-500"><i class="fa-solid fa-check-circle"></i></div></div>
                        <p class="text-xs font-semibold text-gray-500 mt-4"><i class="fa-solid fa-calendar-day"></i> Orders picked up today</p>
                    </div>
                    <div class="bg-white p-6 rounded-2xl shadow-lg border-2 border-primary hover:shadow-xl hover:-translate-y-1 transition cursor-pointer">
                        <div class="flex justify-between items-start"><div><p class="text-sm font-medium text-gray-500 mb-1">Total Customers</p><h3 class="text-3xl font-bold text-gray-800"><?php echo number_format($total_customers); ?></h3></div><div class="w-10 h-10 rounded-lg bg-primary/10 flex items-center justify-center text-primary"><i class="fa-solid fa-user-group"></i></div></div>
                        <p class="text-xs font-semibold text-primary mt-4"><i class="fa-solid fa-database"></i> Total unique registered customers</p>
                    </div>
                    <div class="bg-white p-6 rounded-2xl shadow-lg border-2 border-accent hover:shadow-xl hover:-translate-y-1 transition cursor-pointer">
                        <div class="flex justify-between items-start"><div><p class="text-sm font-medium text-gray-500 mb-1">Today's Income</p><h3 class="text-3xl font-bold text-gray-800">₱<?php echo number_format($todays_income, 2); ?></h3></div><div class="w-10 h-10 rounded-lg bg-accent-light flex items-center justify-center text-accent"><i class="fa-solid fa-peso-sign"></i></div></div>
                        <p class="text-xs font-semibold text-accent mt-4"><i class="fa-solid fa-arrow-up"></i> Sales from completed orders</p>
                    </div>
                </div>

                <div class="bg-white p-8 rounded-2xl shadow-lg border border-gray-50 mb-8">
                    <h3 class="font-bold text-lg text-gray-800 mb-8">Real-time Laundry Status</h3>
                    
                    <div class="relative px-4 overflow-x-auto pb-4">
                        <div class="hidden md:block absolute top-1/2 left-0 w-full h-1 bg-gray-200 -translate-y-1/2 z-0"></div>

                        <div class="relative z-10 grid grid-cols-4 md:grid-cols-8 gap-4 text-center min-w-[800px] md:min-w-0">
                            
                            <div class="flex flex-col items-center group cursor-pointer">
                                <div class="w-14 h-14 rounded-full bg-primary/10 text-primary flex items-center justify-center text-xl mb-3 shadow-md group-hover:scale-110 transition border-4 border-white z-10 bg-white"><i class="fa-solid fa-basket-shopping"></i></div>
                                <h4 class="font-semibold text-sm text-gray-700">Received</h4><span class="text-xl font-bold text-primary mt-1"><?php echo number_format($status_counts['Received']); ?></span>
                            </div>

                            <div class="flex flex-col items-center group cursor-pointer">
                                <div class="w-14 h-14 rounded-full bg-teal-100 text-teal-600 flex items-center justify-center text-xl mb-3 shadow-md group-hover:scale-110 transition border-4 border-white z-10 bg-white"><i class="fa-solid fa-list-check"></i></div>
                                <h4 class="font-semibold text-sm text-gray-700">Sorting</h4><span class="text-xl font-bold text-teal-600 mt-1"><?php echo number_format($status_counts['Sorting']); ?></span>
                            </div>

                            <div class="flex flex-col items-center group cursor-pointer">
                                <div class="w-14 h-14 rounded-full bg-accent-light text-accent flex items-center justify-center text-xl mb-3 shadow-md group-hover:scale-110 transition border-4 border-white z-10 bg-white"><i class="fa-solid fa-soap"></i></div>
                                <h4 class="font-semibold text-sm text-gray-700">Washing</h4><span class="text-xl font-bold text-accent mt-1"><?php echo number_format($status_counts['Washing']); ?></span>
                            </div>

                            <div class="flex flex-col items-center group cursor-pointer">
                                <div class="w-14 h-14 rounded-full bg-orange-100 text-orange-500 flex items-center justify-center text-xl mb-3 shadow-md group-hover:scale-110 transition border-4 border-white z-10 bg-white"><i class="fa-solid fa-wind"></i></div>
                                <h4 class="font-semibold text-sm text-gray-700">Drying</h4><span class="text-xl font-bold text-orange-500 mt-1"><?php echo number_format($status_counts['Drying']); ?></span>
                            </div>

                            <div class="flex flex-col items-center group cursor-pointer">
                                <div class="w-14 h-14 rounded-full bg-fuchsia-100 text-fuchsia-600 flex items-center justify-center text-xl mb-3 shadow-md group-hover:scale-110 transition border-4 border-white z-10 bg-white"><i class="fa-solid fa-shirt"></i></div>
                                <h4 class="font-semibold text-sm text-gray-700">Ironing</h4><span class="text-xl font-bold text-fuchsia-600 mt-1"><?php echo number_format($status_counts['Ironing']); ?></span>
                            </div>
                            
                            <div class="flex flex-col items-center group cursor-pointer">
                                <div class="w-14 h-14 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center text-xl mb-3 shadow-md group-hover:scale-110 transition border-4 border-white z-10 bg-white"><i class="fa-solid fa-layer-group"></i></div>
                                <h4 class="font-semibold text-sm text-gray-700">Folding</h4><span class="text-xl font-bold text-indigo-600 mt-1"><?php echo number_format($status_counts['Folding']); ?></span>
                            </div>

                            <div class="flex flex-col items-center group cursor-pointer">
                                <div class="w-14 h-14 rounded-full bg-green-100 text-green-600 flex items-center justify-center text-xl mb-3 shadow-md group-hover:scale-110 transition border-4 border-white z-10 bg-white"><i class="fa-solid fa-person-walking-luggage"></i></div>
                                <h4 class="font-semibold text-sm text-gray-700">Ready</h4><span class="text-xl font-bold text-green-600 mt-1"><?php echo number_format($status_counts['Ready for Pickup']); ?></span>
                            </div>

                            <div class="flex flex-col items-center group cursor-pointer">
                                <div class="w-14 h-14 rounded-full bg-blue-300/20 text-blue-500 flex items-center justify-center text-xl mb-3 shadow-md group-hover:scale-110 transition border-4 border-white z-10 bg-white"><i class="fa-solid fa-check-to-slot"></i></div>
                                <h4 class="font-semibold text-sm text-gray-700">Picked Up</h4><span class="text-xl font-bold text-blue-500 mt-1"><?php echo number_format($status_counts['Picked Up']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <div class="bg-white p-6 rounded-2xl shadow-lg border border-gray-50 flex flex-col">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="font-bold text-lg text-gray-800">Weekly Orders</h3>
                            <button class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-ellipsis"></i></button>
                        </div>
                        <div class="flex-1 relative w-full h-64"><canvas id="weeklyOrdersChart"></canvas></div>
                    </div>
                    <div class="bg-white p-6 rounded-2xl shadow-lg border border-gray-50 flex flex-col">
                        <div class="flex justify-between items-center mb-6">
                            <div><h3 class="font-bold text-lg text-gray-800">Popular Services</h3><p class="text-xs text-gray-500">Distribution based on all time orders</p></div>
                            <div class="text-xs text-primary font-semibold bg-primary/10 px-3 py-1 rounded-full">Top Categories</div>
                        </div>
                        <div class="flex-1 relative w-full h-64 flex justify-center"><canvas id="serviceTypeChart"></canvas></div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        const WEEKLY_ORDERS_DATA = <?php echo $js_weekly_orders; ?>;
        const SERVICE_LABELS = <?php echo $js_service_labels; ?>;
        const SERVICE_DATA = <?php echo $js_service_data; ?>;
    </script>
    <script src="dashboard.js"></script> 
</body>
</html>