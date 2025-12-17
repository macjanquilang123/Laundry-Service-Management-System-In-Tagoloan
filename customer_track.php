<?php
// FILE: customer_track.php
// PURPOSE: Hybrid tracking page (Works for Logged-in Customers & Public Guests)
// UPDATED: Added 'Folding' and 'Picked Up' to timeline. Fixed "Wash & Fold" display.

require_once "auth.php"; 
global $pdo; 
date_default_timezone_set('Asia/Manila');

$order_info = null;
$order_history = [];
$error_message = '';

// *** STATUS DEFINITIONS (Timeline Sequence) ***
// NOTE: Must match the Database status values exactly for the highlight logic to work
$status_steps = [
    'Received' => ['icon' => 'fa-inbox'],
    'Sorting' => ['icon' => 'fa-list-check'],
    'Washing' => ['icon' => 'fa-soap'],
    'Drying' => ['icon' => 'fa-wind'],
    'Ironing' => ['icon' => 'fa-shirt'],
    'Folding' => ['icon' => 'fa-layer-group'], // Added: Folding
    'Ready for Pickup' => ['icon' => 'fa-hand-holding-box'],
    'Picked Up' => ['icon' => 'fa-check-circle'], // Added/Renamed: Picked Up
];

// Kuhanin ang Order ID sa URL
$search_id = isset($_GET['order_id']) ? trim($_GET['order_id']) : '';
$search_phone = isset($_GET['phone_number']) ? trim($_GET['phone_number']) : '';

if ($search_id) {
    try {
        // 1. FETCH ORDER DETAILS
        $stmt = $pdo->prepare("
            SELECT 
                lo.*, 
                COALESCE(c.name, lo.full_name) as customer_name,
                COALESCE(c.phone_number, lo.contact) as stored_phone, 
                lo.due_date as expected_pickup_date
            FROM laundry_orders lo
            LEFT JOIN customers c ON lo.customer_id = c.id
            WHERE lo.order_id = ?
        ");
        $stmt->execute([$search_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result) {
            $is_verified = false;

            // 2. VERIFICATION LOGIC
            
            // SCENARIO A: LOGGED IN USER (Check ownership)
            if (isset($_SESSION['customer_id'])) {
                if ($result['customer_id'] == $_SESSION['customer_id']) {
                    $is_verified = true; // Match! Order niya ito.
                } else {
                    $error_message = "You are not authorized to view this order.";
                }
            } 
            // SCENARIO B: PUBLIC GUEST (Check Phone Number)
            else {
                // Linisin ang number format
                $input_clean = preg_replace('/[^0-9]/', '', $search_phone);
                $db_phone_clean = preg_replace('/[^0-9]/', '', $result['stored_phone']);

                if (!empty($input_clean) && ($input_clean === $db_phone_clean || str_ends_with($db_phone_clean, $input_clean))) {
                    $is_verified = true; // Match ang phone number!
                } else {
                    // Kung walang phone number na binigay or mali
                    if(empty($search_phone)) {
                        $error_message = "Security Verification Required. Please enter Order ID and Phone Number.";
                    } else {
                        $error_message = "The Mobile Number provided does not match our records.";
                    }
                }
            }

            // 3. SHOW DATA IF VERIFIED
            if ($is_verified) {
                $order_info = $result;
                
                // Simple History Simulation
                $order_history = [
                    ['status' => 'Order Created', 'updated_at' => $order_info['created_at']],
                    ['status' => $order_info['status'], 'updated_at' => $order_info['updated_at']],
                ];
            }

        } else {
            $error_message = "Order #{$search_id} not found.";
        }

    } catch (PDOException $e) {
        $error_message = "System error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Order #<?php echo htmlspecialchars($search_id); ?> - Thirdy's Labada</title>
    <link rel="icon" type="image/png" href="images/washing_machine.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }

        /* Custom Styles for Status Bar */
        .status-step {
            position: relative;
            flex-grow: 1;
            text-align: center;
            min-width: 80px; /* Reduced width slightly to fit more steps */
        }
        .status-step::after {
            content: '';
            position: absolute;
            top: 25px;
            left: 50%;
            right: -50%;
            height: 2px;
            background-color: #e5e7eb;
            z-index: 10;
        }
        .status-step:last-child::after {
            display: none;
        }
        .status-step .icon-circle {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background-color: #e5e7eb;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin: 0 auto 10px;
            position: relative;
            z-index: 20;
            transition: all 0.3s ease;
        }
        .status-step.completed .icon-circle {
            background-color: #10b981;
        }
        .status-step.active .icon-circle {
            background-color: #2563eb;
            box-shadow: 0 0 0 5px #bfdbfe;
        }
        .status-step.completed::after,
        .status-step.active::after {
            background-color: #10b981;
        }
        /* Mobile adjustment for many steps */
        @media (max-width: 768px) {
            .status-step { min-width: 60px; }
            .status-step .icon-circle { width: 40px; height: 40px; font-size: 1rem; top: 5px; }
            .status-step::after { top: 25px; }
        }
    </style>
</head>
<body class="bg-blue-50 min-h-screen flex flex-col">

    <header class="bg-blue-600 shadow-lg py-4">
        <div class="container mx-auto px-4 flex justify-between items-center">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-white text-blue-600 flex items-center justify-center font-bold text-lg border-2 border-yellow-400">TL</div>
                <h1 class="font-black text-xl text-white">Thirdy's <span class="text-yellow-400">Labada</span></h1>
            </div>
            
            <?php if(isset($_SESSION['customer_id'])): ?>
                <a href="customer_dashboard.php" class="text-white text-sm font-medium hover:underline"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Dashboard</a>
            <?php else: ?>
                <a href="login.php" class="text-blue-100 hover:text-white text-sm">Staff Login</a>
            <?php endif; ?>
        </div>
    </header>

    <main class="flex-grow container mx-auto px-4 py-8 md:py-12 max-w-4xl">
        
        <?php if ($error_message): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-6 rounded-lg shadow-md mb-6 text-center">
                <i class="fa-solid fa-circle-exclamation text-3xl mb-2 block"></i>
                <p class="font-bold text-lg">Unable to Track Order</p>
                <p><?php echo $error_message; ?></p>
                <div class="mt-4">
                    <a href="customer_dashboard.php" class="text-red-600 font-bold hover:underline">Go Back</a>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($order_info): ?>
        <div class="bg-white rounded-3xl shadow-xl overflow-hidden border border-blue-100">
            
            <div class="bg-blue-600 p-6 text-white relative overflow-hidden">
                <div class="absolute top-0 right-0 -mr-10 -mt-10 w-40 h-40 bg-white opacity-10 rounded-full"></div>
                
                <div class="flex justify-between items-start relative z-10">
                    <div>
                        <p class="text-blue-200 text-xs font-bold uppercase tracking-wider mb-1">Order Reference</p>
                        <h1 class="text-4xl font-bold">#<?php echo $order_info['order_id']; ?></h1>
                    </div>
                    <div class="text-right">
                        <div class="inline-block px-4 py-1 rounded-full bg-white/20 backdrop-blur-sm border border-white/30">
                            <p class="text-sm font-bold text-white"><?php echo $order_info['status']; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-8">
                <div id="statusBarContainer" class="mb-10 flex justify-between items-start overflow-x-auto pb-4">
                    </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div class="p-4 bg-gray-50 rounded-xl">
                        <p class="text-xs text-gray-400 font-bold uppercase mb-1">Service Type & Weight</p>
                        <p class="font-semibold text-gray-800 text-lg"><?php echo htmlspecialchars(html_entity_decode($order_info['service_type'])); ?></p>
                        <p class="text-base text-gray-500"><?php echo $order_info['weight_kg']; ?> kg</p>
                    </div>
                    
                    <div class="p-4 bg-gray-50 rounded-xl">
                        <p class="text-xs text-gray-400 font-bold uppercase mb-1">Amount Due</p>
                        <p class="font-bold text-blue-600 text-3xl">₱<?php echo number_format($order_info['total_amount'], 2); ?></p>
                        
                        <?php 
                            // PAYMENT LOGIC
                            $pay_status_text = 'UNPAID';
                            $pay_status_color = 'text-red-500'; // Default: Red

                            // 1. Check kung bayad na (Total Paid >= Amount Due)
                            if ($order_info['amount_paid_recorded'] >= $order_info['total_amount'] && $order_info['total_amount'] > 0) {
                                $pay_status_text = 'PAID';
                                $pay_status_color = 'text-green-500';
                            } 
                            // 2. Check kung Pay Later (Base sa Database value na 'NotYetPaid')
                            elseif ($order_info['payment_method'] == 'NotYetPaid') {
                                $pay_status_text = 'PAY LATER';
                                $pay_status_color = 'text-orange-500';
                            }
                        ?>

                        <p class="text-sm <?php echo $pay_status_color; ?> font-bold uppercase">
                            <?php echo $pay_status_text; ?>
                        </p>
                    </div>
                    </div>

                <div class="border-t border-gray-100 pt-6">
                    <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-list-check text-blue-500"></i> Activity Timeline
                    </h3>
                    <div id="timelineBody" class="pl-4 border-l-2 border-blue-100 space-y-6">
                        </div>
                </div>
            </div>
        </div>
        
        <script>
            const TRACKING_DATA = <?php echo json_encode($order_info); ?>;
            const HISTORY_DATA = <?php echo json_encode($order_history); ?>;
            const STATUS_STEPS = <?php echo json_encode(array_keys($status_steps)); ?>;
            const STATUS_ICONS = <?php echo json_encode(array_column($status_steps, 'icon')); ?>;
        </script>
        <script src="customer_track.js"></script>
        <?php endif; ?>

    </main>
</body>
</html>