<?php
// FILE: customer_dashboard.php
// UPDATED: Added 'Folding' and 'Picked Up' statuses. Fixed "Wash & Fold" display.

require_once "auth.php";
global $pdo;

// Security Check: Pang customer lang
if (!isset($_SESSION['customer_id'])) {
    header("Location: customer_login.php");
    exit;
}

$customer_id = $_SESSION['customer_id'];
$customer_name = $_SESSION['customer_name'];

// Fetch Orders of this specific customer
$stmt = $pdo->prepare("SELECT * FROM laundry_orders WHERE customer_id = ? ORDER BY created_at DESC");
$stmt->execute([$customer_id]);
$my_orders = $stmt->fetchAll();

// Function para sa color ng status (Updated with Folding & Picked Up)
function getStatusColor($status) {
    switch ($status) {
        case 'Picked Up': // Added
        case 'Completed': 
        case 'Ready for Pickup': 
            return 'bg-green-100 text-green-700';
        case 'Pending': 
        case 'Received':
        case 'Sorting':
        case 'Washing':
        case 'Drying':
        case 'Ironing':
        case 'Folding': // Added
            return 'bg-blue-100 text-blue-700';
        case 'Cancelled': 
            return 'bg-red-100 text-red-600';
        default: 
            return 'bg-gray-100 text-gray-600';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Thirdy's Labada</title>
    <link rel="icon" type="image/png" href="images/washing_machine.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">

    <header class="bg-white shadow-md">
        <div class="container mx-auto px-4 py-4 flex justify-between items-center">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold text-lg border-2 border-yellow-400">TL</div>
                <h1 class="text-xl font-black text-gray-800">My <span class="text-blue-600">Dashboard</span></h1>
            </div>
            <nav class="flex items-center gap-4">
                <p class="text-sm text-gray-600 hidden sm:block">Welcome, <span class="font-bold"><?php echo htmlspecialchars($customer_name); ?></span></p>
                <a href="customer_logout.php" class="text-sm font-semibold text-red-600 hover:text-red-700 bg-red-50 px-3 py-1.5 rounded-lg transition-colors border border-red-200">
                    <i class="fa-solid fa-right-from-bracket mr-1"></i> Logout
                </a>
            </nav>
        </div>
    </header>

    <div class="container mx-auto px-4 py-8">
        <h2 class="text-2xl font-bold text-gray-800 mb-6 border-b pb-2">My Recent Laundry Orders</h2>

        <?php if (empty($my_orders)): ?>
            <div class="bg-white p-6 rounded-xl shadow-lg text-center border border-gray-200">
                <i class="fa-solid fa-box-open text-6xl text-gray-300 mb-4"></i>
                <p class="text-lg font-semibold text-gray-600">No Orders Found</p>
                <p class="text-sm text-gray-500 mt-2">Wala ka pang order sa system. Pakiusap, makipag-ugnayan sa staff para sa bagong transaction.</p>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($my_orders as $order): 
                    // Use a more descriptive status if available, or fallback to default
                    $service_type = $order['service_type'] ?? 'General Laundry';
                ?>
                    <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-100 hover:shadow-xl transition duration-300">
                        <div class="flex justify-between items-start mb-4 border-b pb-3">
                            <div>
                                <p class="text-xs font-bold text-gray-500 uppercase">Order #<?php echo $order['order_id']; ?></p>
                                <h3 class="text-xl font-bold text-gray-800 mt-1"><?php echo htmlspecialchars(html_entity_decode($service_type)); ?> <span class="text-base font-normal text-gray-500">(<?php echo $order['weight_kg']; ?> kg)</span></h3>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-bold <?php echo getStatusColor($order['status']); ?>">
                                <?php echo $order['status']; ?>
                            </span>
                        </div>

                        <div class="flex justify-between items-end">
                            <div class="text-sm text-gray-500">
                                <p><i class="fa-regular fa-calendar mr-2"></i> Date Placed: <?php echo date('M d, Y', strtotime($order['created_at'])); ?></p>
                                <p class="mt-1 font-semibold"><i class="fa-solid fa-peso-sign mr-2"></i> Total Amount: <?php echo number_format($order['total_amount'], 2); ?></p>
                            </div>
                            
                            <a href="customer_track.php?order_id=<?php echo $order['order_id']; ?>" 
                               class="bg-blue-50 text-blue-600 hover:bg-blue-100 px-4 py-2 rounded-lg text-sm font-semibold transition">
                                Track Details <i class="fa-solid fa-chevron-right ml-1"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php endif; ?>
    </div>

</body>
</html>