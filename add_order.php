<?php
// FILE: add_order.php
// UPDATED: 11-Digit Contact Validation, Auto-Password Generation, Receipt Logic

require_once "auth.php"; 
check_authentication(); 

date_default_timezone_set('Asia/Manila');

// 1. FETCH DATA
$inventoryItems = [];
$serviceRates = [];
$customersList = [];

if (isset($pdo)) {
    try {
        $inventoryItems = $pdo->query("SELECT * FROM inventory ORDER BY item_name ASC")->fetchAll(PDO::FETCH_ASSOC);
        $serviceRates = $pdo->query("SELECT service_name, price, unit FROM service_rates ORDER BY service_name ASC")->fetchAll(PDO::FETCH_ASSOC);
        // Fallback service rates
        if (empty($serviceRates)) {
            $serviceRates = [
                ['service_name' => 'Wash & Fold', 'price' => 150.00, 'unit' => 'kg'],
                ['service_name' => 'Wash & Iron', 'price' => 160.00, 'unit' => 'kg'],
                ['service_name' => 'Dry Cleaning', 'price' => 111.00, 'unit' => 'pc'],
            ];
        }
        $customersList = $pdo->query("SELECT name, phone_number, address FROM customers ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { }
}

// VARIABLES
$message = '';
$messageType = ''; 
$showReceiptModal = false;
$orderDataJson = '{}';
$default_date = date('Y-m-d');
$default_time = date('H:i');
$userName = $_SESSION['user_name'] ?? 'Staff';

$addonDefinitions = [
    'addon_express' => ['name' => 'Express Service', 'price' => 50.00],
    'addon_fragrance' => ['name' => 'Premium Fragrance', 'price' => 30.00],
];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // INPUTS
    $full_name = filter_input(INPUT_POST, 'full_name', FILTER_SANITIZE_SPECIAL_CHARS); 
    $contact = filter_input(INPUT_POST, 'contact', FILTER_SANITIZE_SPECIAL_CHARS); 
    $address = filter_input(INPUT_POST, 'address', FILTER_SANITIZE_SPECIAL_CHARS); 
    $service_type = filter_input(INPUT_POST, 'service_type', FILTER_SANITIZE_SPECIAL_CHARS);
    $weight = filter_input(INPUT_POST, 'weight', FILTER_VALIDATE_FLOAT); 
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT); 
    $cloth_type = filter_input(INPUT_POST, 'cloth_type', FILTER_SANITIZE_SPECIAL_CHARS); 
    $total_amount = filter_input(INPUT_POST, 'total_amount', FILTER_VALIDATE_FLOAT); 
    $base_price = filter_input(INPUT_POST, 'base_price', FILTER_VALIDATE_FLOAT);
    $due_date = filter_input(INPUT_POST, 'due_date', FILTER_SANITIZE_SPECIAL_CHARS);
    $due_time = filter_input(INPUT_POST, 'due_time', FILTER_SANITIZE_SPECIAL_CHARS);
    $notes = filter_input(INPUT_POST, 'notes', FILTER_SANITIZE_SPECIAL_CHARS);
    $payment_method = filter_input(INPUT_POST, 'payment_method', FILTER_SANITIZE_SPECIAL_CHARS);
    $amount_paid_input = filter_input(INPUT_POST, 'amount_paid', FILTER_VALIDATE_FLOAT); 
    $laundry_item_id = filter_input(INPUT_POST, 'laundry_item_id', FILTER_VALIDATE_INT);
    $laundry_item_qty = filter_input(INPUT_POST, 'laundry_item_qty', FILTER_VALIDATE_FLOAT);

    $amount_paid = ($payment_method === 'NotYetPaid') ? 0.00 : ($amount_paid_input ?: 0.00);
    $full_due_date = ($due_date && $due_time) ? $due_date . ' ' . $due_time : null;

    $due_date_formatted = 'Not Specified';
    if ($full_due_date) {
        try {
            $dateTimeObj = new DateTime($full_due_date);
            $due_date_formatted = $dateTimeObj->format('F j, Y, h:i A'); 
        } catch (Exception $e) {}
    }

    $addons_details = []; 
    foreach ($addonDefinitions as $key => $def) {
         if (isset($_POST['submit_' . $key]) && $_POST['submit_' . $key] === '1') {
            $addons_details[$def['name']] = $def['price'];
         }
    }

    $products_details = [];
    if ($laundry_item_id && $laundry_item_qty > 0) {
        foreach($inventoryItems as $item) {
            if ($item['item_id'] == $laundry_item_id) {
                $cost = $item['cost_per_unit'] * $laundry_item_qty;
                $products_details[$item['item_name'] . " (Qty: $laundry_item_qty)"] = $cost;
                break;
            }
        }
    }

    // VALIDATION
    if (!$full_name || !$contact || !$service_type) {
        $message = "Error: Please fill in all required fields.";
        $messageType = 'error';
    } elseif ($total_amount <= 0) {
        $message = "Error: Total amount must be valid.";
        $messageType = 'error';
    } else {
        if (isset($pdo)) {
            try {
                $pdo->beginTransaction();
                
                // ===============================================
                // CUSTOMER & PASSWORD LOGIC
                // ===============================================
                $cust_stmt = $pdo->prepare("SELECT id, password FROM customers WHERE phone_number = ?");
                $cust_stmt->execute([$contact]);
                $customer = $cust_stmt->fetch();
                
                $final_customer_id = null; 
                $generated_password = null; 

                if ($customer) {
                    // EXISTING CUSTOMER
                    $final_customer_id = $customer['id'];

                    if (empty($customer['password'])) {
                        // IF NO PASSWORD (OLD USER), GENERATE ONE
                        $plain_password = substr(str_shuffle("0123456789"), 0, 6);
                        $hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);
                        $pdo->prepare("UPDATE customers SET name = ?, address = ?, total_orders = total_orders + 1, password = ? WHERE id = ?")
                            ->execute([$full_name, $address, $hashed_password, $final_customer_id]);
                        $generated_password = $plain_password; 
                    } else {
                        // HAS PASSWORD - DO NOT CHANGE, DO NOT SHOW
                        $pdo->prepare("UPDATE customers SET name = ?, address = ?, total_orders = total_orders + 1 WHERE id = ?")
                            ->execute([$full_name, $address, $final_customer_id]);
                    }
                } else {
                    // NEW CUSTOMER
                    $plain_password = substr(str_shuffle("0123456789"), 0, 6);
                    $hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);
                    $pdo->prepare("INSERT INTO customers (name, phone_number, address, total_orders, status, password) VALUES (?, ?, ?, 1, 'Active', ?)")
                        ->execute([$full_name, $contact, $address, $hashed_password]);
                    $final_customer_id = $pdo->lastInsertId();
                    $generated_password = $plain_password;
                }

                // ===============================================
                // ORDER INSERTION
                // ===============================================
                $product_note = (!empty($products_details)) ? implode(", ", array_keys($products_details)) : "None";
                $full_notes = "Cloth: $cloth_type. Product: $product_note. Notes: $notes";
                $primary_unit = $weight > 0 ? $weight : $quantity;
                
                $sql = "INSERT INTO laundry_orders (customer_id, full_name, contact, address, service_type, weight_kg, total_amount, due_date, notes, created_by, payment_method, amount_paid_recorded) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$final_customer_id, $full_name, $contact, $address, $service_type, $primary_unit, $total_amount, $full_due_date, $full_notes, $userName, $payment_method, $amount_paid]);
                $order_id = $pdo->lastInsertId();

                // INVENTORY DEDUCTION
                if ($laundry_item_id && $laundry_item_qty > 0) {
                    $pdo->prepare("UPDATE inventory SET stock_level = stock_level - ? WHERE item_id = ?")->execute([$laundry_item_qty, $laundry_item_id]);
                }

                $pdo->commit();

                // RECEIPT DATA
                $orderData = [
                    'id' => $order_id,
                    'customer' => $full_name,
                    'contact' => $contact,
                    'service' => $service_type,
                    'base_price' => $base_price,
                    'addons_details' => $addons_details, 
                    'products_details' => $products_details, 
                    'total_amount' => $total_amount,
                    'created_at' => date('F j, Y, h:i A'), 
                    'due_date' => $due_date_formatted, 
                    'amount_paid' => $amount_paid,
                    'account_password' => $generated_password 
                ];
                $orderDataJson = json_encode($orderData);
                $showReceiptModal = true;
                $message = "Success: Order #{$order_id} placed. Stock updated.";
                $messageType = 'success';
            } catch (Exception $e) {
                $pdo->rollBack();
                $message = "Database Error: " . $e->getMessage();
                $messageType = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Services - Thirdy's Labada</title>
    <link rel="icon" type="image/png" href="images/washing_machine.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        .bg-primary { background-color: #007BFF; }
        .text-primary { color: #007BFF; }
        .modal {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background-color: rgba(0, 0, 0, 0.75); display: none; 
            z-index: 50; justify-content: center; align-items: center;
        }
        .modal-content {
            width: 420px; max-width: 90%; max-height: 90vh;
            overflow-y: auto; margin: 2rem auto; position: relative;
        }
        @media print {
            body > *:not(.modal) { display: none !important; }
            .modal { display: flex !important; position: absolute; top: 0; left: 0; background: none; width: 100%; height: auto; }
            .modal-content { max-width: 100%; box-shadow: none; margin: 0; border: none; }
            .print-hidden { display: none !important; }
        }
        .step-content { display: none; }
        .step-content.active { display: block; }
    </style>
</head>
<body class="bg-gray-100 text-slate-800 antialiased">
    <div class="flex h-screen overflow-hidden">
        
        <aside class="w-64 bg-primary text-white border-r border-gray-700 hidden md:flex flex-col justify-between shadow-xl shadow-blue-900/50">
            <div>
                <div class="h-20 flex items-center px-6 border-b border-blue-50">
                    <a href="dashboard.php" class="flex items-center gap-3 text-white hover:opacity-80 transition">
                        <div class="w-10 h-10 rounded-full bg-white text-primary flex items-center justify-center font-bold text-lg border-2 border-yellow-400">TL</div>
                        <div><h1 class="font-bold text-xl tracking-tight leading-none text-yellow-400">Thirdy's <br>Labada</h1></div>
                    </a>
                </div>
                <nav class="mt-6 px-4 space-y-2">
                    <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl transition-all"><i class="fa-solid fa-chart-pie w-5 text-center"></i> Dashboard</a>
                    <a href="customers.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl transition-all"><i class="fa-solid fa-users w-5 text-center"></i> Customers</a>
                    
                    <div class="relative">
                        <button id="ordersDropdownToggle" class="w-full flex items-center justify-between gap-3 px-4 py-3 bg-blue-600 text-white rounded-xl font-medium shadow-inner">
                            <div class="flex items-center gap-3"><i class="fa-solid fa-basket-shopping w-5 text-center"></i> Laundry Services</div>
                            <i id="ordersIcon" class="fa-solid fa-chevron-up text-xs transition-transform"></i>
                        </button>
                        <div id="ordersDropdownMenu" class="pl-4 pt-2 space-y-1 block">
                            <a href="add_order.php" class="flex items-center gap-3 px-4 py-2 text-sm bg-white text-primary rounded-lg font-bold shadow-sm"><i class="fa-solid fa-plus text-xs w-5 text-center"></i> Add New Services</a>
                            <a href="orders.php" class="flex items-center gap-3 px-4 py-2 text-sm text-blue-100 hover:bg-blue-700 rounded-lg transition-all"><i class="fa-solid fa-list-ul text-xs w-5 text-center"></i> All Services</a>
                            <a href="track_progress.php" class="flex items-center gap-3 px-4 py-2 text-sm text-blue-100 hover:bg-blue-700 rounded-lg transition-all"><i class="fa-solid fa-hourglass-half text-xs w-5 text-center"></i> Track Progress</a>
                        </div>
                    </div>

                    <a href="payments.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl transition-all"><i class="fa-solid fa-credit-card w-5 text-center"></i> Payments</a>
                    <a href="inventory.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl transition-all"><i class="fa-solid fa-boxes-stacked w-5 text-center"></i> Inventory</a>
                    <a href="reports.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl transition-all"><i class="fa-solid fa-chart-line w-5 text-center"></i> Reports</a>
                    <a href="settings.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl transition-all"><i class="fa-solid fa-gear w-5 text-center"></i> Settings</a>
                </nav>
            </div>
            <div class="p-4 border-t border-blue-500"><p class="text-xs text-blue-200 text-center">© 2025 Thirdy's Labada</p></div>
        </aside>

        <main class="flex-1 flex flex-col h-full overflow-hidden relative">
            <header class="h-20 bg-white border-b border-gray-200 flex items-center justify-between px-8 z-10 shadow-md">
                <div><h2 class="text-2xl font-bold text-gray-800">Add New Services</h2><p class="text-sm text-gray-500">Register transaction and update inventory.</p></div>
            </header>
            
            <div class="flex-1 overflow-y-auto"> 
                <div class="px-8 py-8"> 
                    <?php if ($message): ?>
                        <div class="p-4 mb-4 text-sm rounded-lg <?php echo $messageType === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                            <?php echo $message; ?>
                        </div>
                    <?php endif; ?>

                    <div class="bg-white p-8 rounded-2xl shadow-xl border border-gray-50">
                        <div class="flex justify-between items-center mb-10 relative w-full lg:w-2/3 mx-auto">
                            <div class="absolute inset-x-5 h-0.5 bg-gray-200 top-4"></div>
                            <div class="flex flex-col items-center z-10"><div id="step-1-ind" class="step-indicator w-9 h-9 flex items-center justify-center rounded-full border-2 border-primary bg-primary text-white font-bold text-sm">1</div><span class="text-xs mt-2 font-medium text-primary">Customer</span></div>
                            <div class="flex flex-col items-center z-10"><div id="step-2-ind" class="step-indicator w-9 h-9 flex items-center justify-center rounded-full border-2 border-gray-300 bg-white text-gray-500 font-bold text-sm">2</div><span class="text-xs mt-2 font-medium text-gray-500">Laundry</span></div>
                            <div class="flex flex-col items-center z-10"><div id="step-3-ind" class="step-indicator w-9 h-9 flex items-center justify-center rounded-full border-2 border-gray-300 bg-white text-gray-500 font-bold text-sm">3</div><span class="text-xs mt-2 font-medium text-gray-500">Payment</span></div>
                        </div>

                        <form method="POST" action="add_order.php" id="multi-step-form">
                            <div class="step-content active" id="step-1">
                                <h3 class="font-bold text-2xl text-gray-800 mb-6 border-b pb-3">1. Customer Details</h3>
                                <div class="space-y-6">
                                    <div class="relative">
                                        <label class="block text-sm font-medium mb-1">Full Name *</label>
                                        <input type="text" id="full_name" name="full_name" required autocomplete="off" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary focus:outline-none" placeholder="Type to search existing customer...">
                                        <div id="customer-suggestions" class="absolute z-50 w-full bg-white border border-gray-200 rounded-b-xl shadow-xl hidden max-h-60 overflow-y-auto mt-1"></div>
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium mb-1">Contact Number *</label>
                                        <input type="tel" id="contact" name="contact" required 
                                               maxlength="11" 
                                               placeholder="09xxxxxxxxx"
                                               class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary focus:outline-none"
                                               oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11)">
                                    </div>

                                    <div><label class="block text-sm font-medium mb-1">Address</label><textarea id="address" name="address" rows="1" class="w-full px-4 py-2 border rounded-lg"></textarea></div>
                                </div>
                                <div class="mt-8 flex justify-end"><button type="button" class="btn-next px-6 py-3 rounded-xl text-white bg-primary">Next <i class="fa-solid fa-arrow-right ml-2"></i></button></div>
                            </div>

                            <div class="step-content" id="step-2">
                                <h3 class="font-bold text-2xl text-gray-800 mb-6 border-b pb-3">2. Laundry Details</h3>
                                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                                    <div class="lg:col-span-2 space-y-6">
                                        <div><label class="block text-sm font-medium mb-1">Service Type *</label>
                                            <select id="service_type" name="service_type" required class="w-full px-4 py-2 border rounded-lg">
                                                <option value="">Select a service</option>
                                                <?php foreach($serviceRates as $rate): ?>
                                                <option value="<?= htmlspecialchars($rate['service_name']) ?>" data-price="<?= number_format($rate['price'], 2, '.', '') ?>" data-unit="<?= htmlspecialchars($rate['unit']) ?>">
                                                    <?= htmlspecialchars($rate['service_name']) ?> - ₱<?= number_format($rate['price'], 2) ?>/<?= htmlspecialchars($rate['unit']) ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="grid grid-cols-2 gap-6">
                                            <div><label class="block text-sm font-medium mb-1">Weight (kg) *</label><input type="number" step="0.1" id="weight" name="weight" required class="w-full px-4 py-2 border rounded-lg"></div>
                                            <div><label class="block text-sm font-medium mb-1">Quantity (pcs) *</label><input type="number" step="1" id="quantity" name="quantity" required class="w-full px-4 py-2 border rounded-lg"></div>
                                        </div>
                                        <div class="bg-blue-50 p-5 rounded-xl border border-blue-100">
                                            <h5 class="font-bold text-gray-800 mb-3"><i class="fa-solid fa-bottle-droplet text-primary mr-2"></i>Laundry Product (Optional)</h5>
                                            <div class="grid grid-cols-3 gap-4">
                                                <div class="col-span-2">
                                                    <label class="block text-xs font-semibold text-gray-500 mb-1">Select Item</label>
                                                    <select id="laundry_item_id" name="laundry_item_id" class="w-full px-4 py-2 border rounded-lg bg-white">
                                                        <option value="" selected>-- Select from Inventory --</option>
                                                        <?php foreach($inventoryItems as $item): 
                                                            $stock = floatval($item['stock_level']); $disabled = $stock <= 0 ? 'disabled' : '';
                                                        ?>
                                                            <option value="<?= $item['item_id'] ?>" data-price="<?= $item['cost_per_unit'] ?>" data-name="<?= $item['item_name'] ?>" <?= $disabled ?>><?= $item['item_name'] ?> (<?= $stock ?> left) - ₱<?= number_format($item['cost_per_unit'], 2) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div><label class="block text-xs font-semibold text-gray-500 mb-1">Qty Used</label><input type="number" id="laundry_item_qty" name="laundry_item_qty" value="1" min="1" class="w-full px-4 py-2 border rounded-lg text-center"></div>
                                            </div>
                                        </div>
                                        <div>
                                            <h5 class="font-medium text-gray-700 mb-2 border-t pt-4">Other Add-ons</h5>
                                            <div class="space-y-2 p-3 bg-gray-50 rounded-lg border">
                                                <?php foreach($addonDefinitions as $key => $def): ?>
                                                    <label class="flex items-center text-sm"><input type="checkbox" name="submit_<?= $key ?>" value="1" data-price="<?= $def['price'] ?>" class="addon-checkbox mr-2"><?= $def['name'] ?> (+₱<?= $def['price'] ?>)</label>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                        <div class="grid grid-cols-2 gap-6">
                                            <div><label class="block text-sm font-medium mb-1">Due Date</label><input type="date" id="due_date" name="due_date" required class="w-full px-4 py-2 border rounded-lg" value="<?= $default_date ?>"></div>
                                            <div><label class="block text-sm font-medium mb-1">Expected Pickup Time</label><input type="time" id="due_time" name="due_time" required class="w-full px-4 py-2 border rounded-lg" value="<?= $default_time ?>"></div>
                                        </div>
                                        <div><label class="block text-sm font-medium mb-1">Notes</label><textarea name="notes" rows="2" class="w-full px-4 py-2 border rounded-lg"></textarea></div>
                                        <div><label class="block text-sm font-medium mb-1">Cloth Type</label><input type="text" name="cloth_type" class="w-full px-4 py-2 border rounded-lg"></div>
                                        
                                        <input type="hidden" id="base_price_hidden" name="base_price" value="0.00">
                                        <input type="hidden" id="total_amount_hidden" name="total_amount" value="0.00">

                                        <div class="mt-8 flex justify-end gap-3"><button type="button" class="btn-back px-6 py-3 border rounded-xl bg-white">Back</button><button type="button" class="btn-next px-6 py-3 rounded-xl text-white bg-primary">Next</button></div>
                                    </div>
                                    <div class="lg:col-span-1 bg-gray-50 p-6 rounded-2xl shadow-inner border h-fit">
                                        <h4 class="text-xl font-bold text-center mb-4">Summary</h4>
                                        <div class="space-y-4 pt-4 border-t">
                                            <div class="flex justify-between text-sm"><span class="text-gray-500">Service</span><span class="font-medium" id="summary-service">--</span></div>
                                            <div class="flex justify-between text-sm"><span class="text-gray-500">Base Price</span><span class="font-medium" id="summary-base-price">₱0.00</span></div>
                                            <div class="border-t pt-2 mt-2">
                                                <p class="text-xs font-bold text-gray-400 uppercase">Product & Add-ons</p>
                                                <div id="summary-product-row" class="flex justify-between text-sm text-blue-600 mt-1"><span id="summary-product-name">None</span><span id="summary-product-price">₱0.00</span></div>
                                                <div id="summary-addons-list" class="mt-1"></div>
                                            </div>
                                            <div class="flex justify-between pt-2 border-t mt-2"><span class="text-lg font-bold">Total</span><span class="text-lg font-bold text-primary" id="summary-total-price">₱0.00</span></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="step-content" id="step-3">
                                <h3 class="font-bold text-2xl text-gray-800 mb-6 border-b pb-3">3. Review & Payment</h3>
                                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                                    <div class="lg:col-span-2 space-y-6">
                                        <div class="space-y-4 p-6 border rounded-2xl bg-gray-50 shadow-inner">
                                            <div class="flex justify-between border-b pb-2"><span class="font-bold">Customer</span> <span id="review-customer">--</span></div>
                                            <div class="flex justify-between border-b pb-2"><span class="font-bold">Service</span> <span id="review-service">--</span></div>
                                            <div class="flex justify-between text-xl font-bold text-blue-700"><span>TOTAL AMOUNT</span> <span id="review-total">₱0.00</span></div>
                                        </div>
                                        <div class="p-6 border rounded-2xl bg-white shadow-md space-y-4">
                                            <div><label class="block text-sm font-medium mb-1">Payment Method *</label><select id="payment_method" name="payment_method" required class="w-full px-4 py-2 border rounded-lg"><option value="Cash">Cash</option><option value="GCash">GCash</option><option value="NotYetPaid">Pay Later</option></select></div>
                                            <div><label class="block text-sm font-medium mb-1">Amount Paid *</label><input type="number" step="0.01" id="amount_paid" name="amount_paid" class="w-full px-4 py-2 border rounded-lg"></div>
                                        </div>
                                        <div class="mt-8 flex justify-end gap-3"><button type="button" class="btn-back px-6 py-3 border rounded-xl bg-white">Back</button><button type="submit" id="place-order-btn" class="px-6 py-3 rounded-xl text-white bg-primary font-bold shadow-lg"><i class="fa-solid fa-check mr-2"></i> Place Order</button></div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <div id="receiptModal" class="modal justify-center items-center">
        <div class="modal-content bg-white rounded-lg shadow-2xl p-6 border border-gray-200">
            <div id="receipt-content">
                <div class="text-center pb-4 border-b border-dashed border-gray-300">
                    <h2 class="text-xl font-bold text-gray-800">THIRDY'S LABADA SERVICE RECEIPT</h2>
                    <p class="text-xs text-gray-500">Thank you for your transaction!</p>
                </div>
                <div class="py-4 space-y-2 text-sm">
                    <div class="flex justify-between font-bold text-base"><p>Order ID:</p> <p class="text-primary" id="receipt-order-id">#--</p></div>
                    <div class="flex justify-between"><p class="text-gray-600">Date Created:</p> <p class="font-medium" id="receipt-date-created">--</p></div>
                    <div class="flex justify-between"><p class="text-gray-600">Due Date:</p> <p class="font-medium" id="receipt-due-date">--</p></div>
                </div>
                <div class="py-4 border-t border-b border-dashed border-gray-300 space-y-2 text-sm">
                    <p class="font-semibold text-gray-700 border-b pb-1 mb-1">Customer Details</p>
                    <div class="flex justify-between"><p class="text-gray-600">Name:</p> <p class="font-medium" id="receipt-customer-name">--</p></div>
                </div>
                <div class="pt-4 space-y-2 border-b border-dashed border-gray-300 pb-4">
                    <p class="font-semibold text-gray-700 border-b pb-1 mb-1">Charges</p>
                    <div class="flex justify-between text-sm"><p>Base Charge:</p> <p class="font-medium" id="receipt-base-price">₱0.00</p></div>
                    <div id="receipt-addons-list"></div>
                    <div class="flex justify-between font-bold text-lg pt-2 border-t border-gray-300 mt-2"><p>TOTAL ORDER AMOUNT:</p> <p class="text-blue-700" id="receipt-total-amount">₱0.00</p></div>
                </div>
                <div class="pt-4 space-y-2 text-sm">
                    <div class="flex justify-between text-sm"><p>Amount Paid:</p> <p class="font-medium" id="receipt-amount-paid">₱0.00</p></div>
                    <div class="flex justify-between font-bold text-lg pt-2 border-t border-gray-300 mt-2"><p>BALANCE DUE:</p> <p class="text-red-500" id="receipt-balance">₱0.00</p></div>
                </div>
                <div id="receipt-account-info-container"></div>
            </div>
            <div class="mt-6 flex justify-between print-hidden">
                <button type="button" onclick="document.getElementById('receiptModal').style.display='none'" class="inline-flex justify-center items-center px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-xl text-gray-700 bg-white hover:bg-gray-50 transition duration-150">Close</button>
                <button type="button" onclick="window.print()" class="inline-flex justify-center items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-green-600 hover:bg-green-700 transition duration-150"><i class="fa-solid fa-print mr-2"></i> Print Receipt</button>
            </div>
        </div>
    </div>
    
    <script>
        const SHOW_MODAL = <?php echo json_encode($showReceiptModal); ?>;
        const ORDER_DATA = <?php echo $orderDataJson; ?>;
        const CUSTOMERS_DB = <?php echo json_encode($customersList); ?>; 
    </script>
    <script src="add_order.js?v=<?php echo time(); ?>"></script>
</body>
</html>