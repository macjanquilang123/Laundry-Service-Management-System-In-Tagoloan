<?php
// FILE: settings.php
require_once "auth.php";
check_authentication(); 

// ** NOTE: Assuming $pdo is available for database connection from auth.php **

date_default_timezone_set('Asia/Manila');

// Kunin ang user details
$userId = $_SESSION['user_id'] ?? null;
$current_username = $_SESSION['username'] ?? '';
$current_name = $_SESSION['user_name'] ?? 'Admin';
$userRole = $_SESSION['user_role'] ?? 'Administrator';

$success_message = '';
$error_message = '';
$modal_to_open = ''; // Para malaman kung anong modal ang bubuksan after submit

// ------------------------------------------------------------------
// 1. PHP LOGIC FOR ACCOUNT UPDATE (Manage Account Modal Submission)
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_account' && $userId) {
    $modal_to_open = 'account';
    
    $new_username = trim($_POST['username'] ?? '');
    $new_name = trim($_POST['name'] ?? ''); 
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // A. Input Validation
    if (empty($new_name) || empty($new_username)) {
        $error_message = "Display Name and Username are required.";
    } elseif ($new_password !== $confirm_password) {
        $error_message = "New password and confirmation do not match.";
    } else {
        // B. Prepare the SQL statement for updating
        $sql = "UPDATE users SET name = ?, username = ?";
        $params = [$new_name, $new_username];

        // C. Check if password needs to be updated
        if (!empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $sql .= ", password = ?";
            $params[] = $hashed_password;
        }

        $sql .= " WHERE id = ?";
        $params[] = $userId;

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            if ($stmt->rowCount() > 0 || (isset($params[2]) && count($params) === 3)) {
                // Update Session variables
                $_SESSION['user_name'] = $new_name;
                $_SESSION['username'] = $new_username;
                $success_message = "Account details updated successfully!";
            } else {
                $error_message = "No changes were made or the user was not found.";
            }

        } catch (PDOException $e) {
            if ($e->getCode() == '23000') { 
                $error_message = "Error: That username/email is already taken.";
            } else {
                $error_message = "Database error: " . $e->getMessage();
            }
        }
    }
}


// ------------------------------------------------------------------
// 2. PHP LOGIC FOR RATES MANAGEMENT (Add New Rate & Update Existing Rates)
// ------------------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    
    if ($_POST['action'] == 'add_rate') {
        $modal_to_open = 'rates';
        $new_service = trim($_POST['new_service'] ?? '');
        $new_price = trim($_POST['new_price'] ?? '');
        $new_unit = trim($_POST['new_unit'] ?? '');

        if (empty($new_service) || !is_numeric($new_price) || empty($new_unit) || $new_price < 0) {
            $error_message = "Please fill in all fields correctly (Service Name, Price, Unit) for the new service.";
        } else {
             try {
                // Check if the service already exists
                $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM service_rates WHERE service_name = ?");
                $stmt_check->execute([$new_service]);
                if ($stmt_check->fetchColumn() > 0) {
                     throw new Exception("The service '{$new_service}' already exists. Please update it instead.");
                }

                // Insert new rate
                $sql = "INSERT INTO service_rates (service_name, price, unit) VALUES (?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$new_service, floatval($new_price), $new_unit]);
                
                $success_message = "New service '{$new_service}' added successfully!";

            } catch (Exception $e) {
                $error_message = "Error adding new rate: " . $e->getMessage();
            }
        }

    } elseif ($_POST['action'] == 'update_rates') {
        $modal_to_open = 'rates';
        
        $posted_rates = $_POST['rates'] ?? [];
        
        if (empty($posted_rates)) {
             $error_message = "No rates submitted.";
        } else {
            try {
                $pdo->beginTransaction();
                
                // Gamitin ang UPDATE statement para baguhin ang presyo ng existing services
                $sql = "UPDATE service_rates SET price = ? WHERE service_name = ?";
                $stmt = $pdo->prepare($sql);
                
                foreach ($posted_rates as $rate) {
                    $service = trim($rate['service']);
                    $price = floatval($rate['price']);
                    
                    if ($price < 0) {
                         throw new Exception("Price for {$service} cannot be negative.");
                    }
                    
                    $stmt->execute([$price, $service]);
                }
                
                $pdo->commit();
                $success_message = "Service rates updated successfully!";

            } catch (Exception $e) {
                $pdo->rollBack();
                $error_message = "Error updating rates: " . $e->getMessage();
            }
        }
    }
}


// ------------------------------------------------------------------
// 3. DATA RE-FETCH (Para updated ang display)
// ------------------------------------------------------------------
// 3a. Re-fetch user details
$stmt_user = $pdo->prepare("SELECT username, name, role FROM users WHERE id = ?");
$stmt_user->execute([$userId]);
$user_data = $stmt_user->fetch(PDO::FETCH_ASSOC);

if ($user_data) {
    $current_username = $user_data['username'];
    $current_name = $user_data['name'];
    $userRole = $user_data['role'];
    // Update session just in case it was stale
    $_SESSION['username'] = $current_username;
    $_SESSION['user_name'] = $current_name;
}

$userName = $current_name;
$avatarName = urlencode($userName);


// 3b. Fetch Rates Data (Real data from database)
$rates = [];
if (isset($pdo)) {
    try {
        $stmt_rates = $pdo->query("SELECT id, service_name, price, unit FROM service_rates ORDER BY service_name ASC");
        $rates = $stmt_rates->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Only show this error if another error is not already shown
        if (empty($error_message)) {
            $error_message = "Failed to load service rates. Please check the database connection. " . $e->getMessage();
        }
    }
}
// ------------------------------------------------------------------
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Thirdy's Labada</title>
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

        /* Modal Overrides */
        .modal {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background-color: rgba(0, 0, 0, 0.75); display: none; 
            z-index: 50; justify-content: center; align-items: center;
        }
        .modal-content {
            width: 500px; max-width: 90%; max-height: 90vh;
            overflow-y: auto; margin: 2rem auto; position: relative;
        }
        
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
                <a href="reports.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition"><i class="fa-solid fa-chart-line w-5"></i> Reports</a>
                <a href="settings.php" class="flex items-center gap-3 px-4 py-3 bg-blue-800 text-white rounded-xl font-medium shadow-inner transition"><i class="fa-solid fa-gear w-5"></i> Settings</a>
            </nav>
        </div>
        <div class="p-4 border-t border-blue-700"><p class="text-xs text-center text-blue-300">© 2025 Thirdy's Labada Management</p></div>
    </aside>

    <main class="flex-1 flex flex-col h-full overflow-hidden">
        <header class="h-20 bg-white border-b border-gray-200 flex items-center justify-between px-8 shadow-sm">
            <h2 class="text-2xl font-bold text-gray-800">Settings</h2>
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
            <div class="max-w-4xl mx-auto">
                
                <?php if ($success_message): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-xl relative mb-4" role="alert">
                        <strong class="font-bold">Success!</strong>
                        <span class="block sm:inline"><?php echo htmlspecialchars($success_message); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($error_message): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl relative mb-4" role="alert">
                        <strong class="font-bold">Error!</strong>
                        <span class="block sm:inline"><?php echo htmlspecialchars($error_message); ?></span>
                    </div>
                <?php endif; ?>
                
                <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-100">
                    <h3 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">System Configuration</h3>

                    <p class="text-gray-600 mb-6">This is where you can manage user profiles, change service rates, or configure system preferences.</p>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="p-4 bg-gray-50 border rounded-lg">
                            <h4 class="font-semibold text-accent mb-2">User Profile & Security</h4>
                            <p class="text-sm text-gray-700">Change your password and update your personal information.</p>
                            <button id="openManageAccountModal" class="mt-3 inline-block text-sm text-primary hover:underline font-medium">Manage Account <i class="fa-solid fa-arrow-right ml-1"></i></button>
                        </div>

                        <div class="p-4 bg-gray-50 border rounded-lg">
                            <h4 class="font-semibold text-accent mb-2">Service Rates</h4>
                            <p class="text-sm text-gray-700">Set and update prices for Wash/Dry/Fold and other services.</p>
                            <button id="openEditRatesModal" class="mt-3 inline-block text-sm text-primary hover:underline font-medium">Edit Rates <i class="fa-solid fa-arrow-right ml-1"></i></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<div id="manageAccountModal" class="fixed inset-0 bg-gray-900 bg-opacity-75 flex items-center justify-center z-50 transition-opacity duration-300 opacity-0 invisible" aria-modal="true" role="dialog">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 transform transition-transform duration-300 scale-95">
        
        <div class="px-6 py-4 border-b flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800">Manage Account</h3>
            <button id="closeManageAccountModal" class="text-gray-400 hover:text-gray-600 transition">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>

        <form action="settings.php" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="action" value="update_account">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="modal_name" class="block text-sm font-medium text-gray-700">Display Name (Name)</label>
                    <input type="text" id="modal_name" name="name" value="<?php echo htmlspecialchars($current_name); ?>" required class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2.5 text-sm focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label for="modal_username" class="block text-sm font-medium text-gray-700">Username/Email (Login)</label>
                    <input type="text" id="modal_username" name="username" value="<?php echo htmlspecialchars($current_username); ?>" required class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2.5 text-sm focus:border-primary focus:ring-primary">
                </div>
            </div>
            
            <div>
                <label for="modal_role" class="block text-sm font-medium text-gray-700">Role</label>
                <input type="text" id="modal_role" name="role" value="<?php echo htmlspecialchars($userRole); ?>" disabled class="mt-1 block w-full bg-gray-100 border border-gray-300 rounded-md shadow-sm p-2.5 text-sm">
            </div>
            
            <div class="pt-4 border-t mt-4">
                <h4 class="text-base font-semibold text-gray-800 mb-3">Change Password (Optional)</h4>
                <div>
                    <label for="modal_new_password" class="block text-sm font-medium text-gray-700">New Password</label>
                    <input type="password" id="modal_new_password" name="new_password" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2.5 text-sm focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label for="modal_confirm_password" class="block text-sm font-medium text-gray-700 mt-3">Confirm New Password</label>
                    <input type="password" id="modal_confirm_password" name="confirm_password" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2.5 text-sm focus:border-primary focus:ring-primary">
                </div>
            </div>

            <div class="pt-4 flex justify-end gap-3">
                <button type="button" class="close-modal-btn bg-gray-200 text-gray-700 py-2 px-4 rounded-lg text-sm font-medium hover:bg-gray-300 transition">
                    Cancel
                </button>
                <button type="submit" class="bg-primary text-white py-2 px-4 rounded-lg text-sm font-medium hover:bg-blue-600 transition shadow-md shadow-primary/30">
                    <i class="fa-solid fa-floppy-disk mr-2"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<div id="editRatesModal" class="fixed inset-0 bg-gray-900 bg-opacity-75 flex items-center justify-center z-50 transition-opacity duration-300 opacity-0 invisible" aria-modal="true" role="dialog">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-4xl mx-4 transform transition-transform duration-300 scale-95">
        
        <div class="px-6 py-4 border-b flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800">Edit Service Rates</h3>
            <button id="closeEditRatesModal" class="text-gray-400 hover:text-gray-600 transition">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>

        <div class="p-6">
            
            <div class="mb-6 p-4 bg-gray-50 border border-gray-200 rounded-lg">
                <h4 class="text-base font-semibold text-gray-800 mb-3 flex items-center">
                    <i class="fa-solid fa-plus-circle text-primary mr-2"></i> Add New Service Rate
                </h4>
                <form action="settings.php" method="POST">
                    <input type="hidden" name="action" value="add_rate">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                        <div class="md:col-span-2">
                            <label for="new_service" class="block text-sm font-medium text-gray-700">Service Name</label>
                            <input type="text" name="new_service" id="new_service" required
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2.5 text-sm focus:border-primary focus:ring-primary"
                                   placeholder="e.g., Comforter (King)">
                        </div>
                        <div>
                            <label for="new_price" class="block text-sm font-medium text-gray-700">Price (PHP)</label>
                            <input type="number" step="0.01" min="0" name="new_price" id="new_price" required
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2.5 text-sm text-right focus:border-primary focus:ring-primary"
                                   placeholder="0.00">
                        </div>
                        <div>
                            <label for="new_unit" class="block text-sm font-medium text-gray-700">Unit</label>
                            <input type="text" name="new_unit" id="new_unit" required
                                   class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2.5 text-sm focus:border-primary focus:ring-primary"
                                   placeholder="e.g., PHP/pc">
                        </div>
                        <div class="md:col-span-4 lg:col-span-1 md:col-start-4 lg:col-start-4">
                            <button type="submit" class="w-full bg-accent text-gray-800 py-2.5 px-4 rounded-lg shadow-sm text-sm font-medium hover:bg-yellow-400 transition">
                                <i class="fa-solid fa-upload mr-2"></i> Add Rate
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            <form action="settings.php" method="POST">
                <input type="hidden" name="action" value="update_rates">

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Service</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Price</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Unit</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100">
                            <?php if (count($rates) > 0): ?>
                                <?php foreach ($rates as $index => $rate): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            <?php echo htmlspecialchars($rate['service_name']); ?>
                                            <input type="hidden" name="rates[<?php echo $index; ?>][service]" value="<?php echo htmlspecialchars($rate['service_name']); ?>">
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right">
                                            <div class="flex items-center justify-end">
                                                <span class="text-gray-500 mr-1">₱</span>
                                                <input type="number" step="0.01" name="rates[<?php echo $index; ?>][price]" value="<?php echo number_format($rate['price'], 2, '.', ''); ?>" 
                                                       class="w-24 border border-gray-300 rounded-md shadow-sm p-1.5 text-right focus:border-primary focus:ring-primary text-sm">
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?php echo htmlspecialchars($rate['unit']); ?>
                                            <input type="hidden" name="rates[<?php echo $index; ?>][unit]" value="<?php echo htmlspecialchars($rate['unit']); ?>">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="px-6 py-4 text-center text-gray-500">No service rates found. Please add a new service above.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="pt-6 border-t mt-6 flex justify-end gap-3">
                    <button type="button" class="close-modal-btn bg-gray-200 text-gray-700 py-2.5 px-6 rounded-xl text-sm font-medium hover:bg-gray-300 transition">
                        Cancel
                    </button>
                    <button type="submit" class="bg-primary text-white py-2.5 px-6 rounded-xl text-sm font-medium hover:bg-blue-600 transition shadow-md shadow-primary/30">
                        <i class="fa-solid fa-floppy-disk mr-2"></i> Save All Rates
                    </button>
                </div>
            </form>
        </div>
    </div>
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
        }
        
        // --- Modal Opening Logic (Updated to handle sidebar click) ---
        const accountModal = document.getElementById('manageAccountModal');
        const openAccountBtn = document.getElementById('openManageAccountModal');
        const ratesModal = document.getElementById('editRatesModal');
        const openRatesBtn = document.getElementById('openEditRatesModal');
        const closeModalBtns = document.querySelectorAll('.close-modal-btn'); 

        const showModal = (modalElement) => {
            modalElement.classList.remove('opacity-0', 'invisible');
            modalElement.classList.add('opacity-100', 'visible');
            modalElement.querySelector('.bg-white').classList.remove('scale-95');
            modalElement.querySelector('.bg-white').classList.add('scale-100');
            // Pinigilan ang profile dropdown kung bukas ito
            const profileDropdown = document.getElementById('profileDropdown');
            if (profileDropdown && profileDropdown.classList.contains('visible')) {
                 toggleProfileDropdown(false);
            }
        };

        const hideModal = (modalElement) => {
            modalElement.classList.add('opacity-0', 'invisible');
            modalElement.classList.remove('opacity-100', 'visible');
            modalElement.querySelector('.bg-white').classList.add('scale-95');
            modalElement.querySelector('.bg-white').classList.remove('scale-100');
        };

        // Event listeners for opening (Settings Card)
        if (openAccountBtn) openAccountBtn.addEventListener('click', () => showModal(accountModal));
        if (openRatesBtn) openRatesBtn.addEventListener('click', () => showModal(ratesModal));

        // Event listeners for closing (X button and Cancel buttons)
        document.getElementById('closeManageAccountModal').addEventListener('click', () => hideModal(accountModal));
        document.getElementById('closeEditRatesModal').addEventListener('click', () => hideModal(ratesModal));
        
        closeModalBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                if (accountModal.classList.contains('visible')) hideModal(accountModal);
                if (ratesModal.classList.contains('visible')) hideModal(ratesModal);
            });
        });

        // Close modal when clicking outside (on the overlay)
        document.addEventListener('click', function(e) {
            if (e.target === accountModal) hideModal(accountModal);
            if (e.target === ratesModal) hideModal(ratesModal);
        });

        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                if (accountModal.classList.contains('visible')) hideModal(accountModal);
                if (ratesModal.classList.contains('visible')) hideModal(ratesModal);
            }
        });
        
        // Auto-open modal after form submission (PHP logic)
        const modalToOpen = "<?php echo $modal_to_open; ?>";
        if (modalToOpen === 'account') {
            showModal(accountModal);
        } else if (modalToOpen === 'rates') {
            showModal(ratesModal);
        }
        
        // Auto-open modal after sidebar click (using localStorage)
        if (localStorage.getItem('openRatesModal') === 'true') {
            showModal(ratesModal);
            localStorage.removeItem('openRatesModal');
        }


        // --- Admin Dropdown Logic (Existing) ---
        const profileToggle = document.getElementById('profileToggle');
        const profileDropdown = document.getElementById('profileDropdown');

        const toggleProfileDropdown = (show) => {
            const isExpanded = profileToggle.getAttribute('aria-expanded') === 'true';
            const newState = show !== undefined ? show : !isExpanded;
            
            if (newState) {
                profileDropdown.classList.remove('opacity-0', 'invisible', 'scale-95', 'translate-y-1');
                profileDropdown.classList.add('opacity-100', 'visible', 'scale-100', 'translate-y-0');
                profileToggle.setAttribute('aria-expanded', 'true');
                profileDropdown.focus();
            } else {
                profileDropdown.classList.add('opacity-0', 'invisible', 'scale-95', 'translate-y-1');
                profileDropdown.classList.remove('opacity-100', 'visible', 'scale-100', 'translate-y-0');
                profileToggle.setAttribute('aria-expanded', 'false');
            }
        };

        if (profileToggle && profileDropdown) {
            profileToggle.addEventListener('click', () => toggleProfileDropdown());
            document.addEventListener('click', function (event) {
                if (!profileToggle.contains(event.target) && !profileDropdown.contains(event.target)) {
                    toggleProfileDropdown(false);
                }
            });
        }
    });
</script>

</body>
</html>