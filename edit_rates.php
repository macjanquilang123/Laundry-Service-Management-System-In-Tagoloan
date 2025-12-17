<?php
// FILE: edit_rates.php
require_once "auth.php"; 
check_authentication(); 

// Assume $pdo is available for database connection from auth.php
// Kung walang $pdo sa auth.php, kailangan itong i-define dito.
// Halimbawa:
/*
$host = 'localhost';
$db   = 'your_db_name'; // Palitan ng database name mo
$user = 'your_db_user'; // Palitan ng database user mo
$pass = 'your_db_pass'; // Palitan ng database password mo
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];
try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     throw new \PDOException($e->getMessage(), (int)$e->getCode());
}
*/

date_default_timezone_set('Asia/Manila');

// Kunin ang user details
$userName = $_SESSION['user_name'] ?? 'Admin';
$userRole = $_SESSION['user_role'] ?? 'Administrator';
$avatarName = urlencode($userName);

$success_message = '';
$error_message = '';

// ------------------------------------------------------------------
// PHP LOGIC FOR HANDLING RATES (Update Existing & Add New)
// ------------------------------------------------------------------

// Mock function to simulate fetching rates from the database
function fetch_rates($pdo = null) {
    // Kung mayroon kang aktwal na database, palitan ito ng PDO code.
    // Halimbawa: $stmt = $pdo->query("SELECT * FROM rates ORDER BY id"); return $stmt->fetchAll();
    
    // Mock data for demonstration
    return [
        ['id' => 1, 'service' => 'Wash-Dry-Fold (Per Kg)', 'price' => 35.00, 'unit' => 'PHP/kg'],
        ['id' => 2, 'service' => 'Dry Cleaning (Standard)', 'price' => 150.00, 'unit' => 'PHP/pc'],
        ['id' => 3, 'service' => 'Comforter (Queen)', 'price' => 300.00, 'unit' => 'PHP/pc'],
    ];
}

// Function to handle database update (mock or real)
function handle_rates_update($pdo) {
    global $success_message, $error_message;

    if (isset($_POST['action']) && $_POST['action'] == 'update_rates') {
        if (!empty($_POST['rates'])) {
            // Dito ilalagay ang logic para i-update ang existing rates sa database.
            // Kailangan ng loop at PDO UPDATE statement.
            // For now, magpapakita lang ng success message.
            $success_message = "All existing rates have been updated successfully (Mock Update).";
        }
    } elseif (isset($_POST['action']) && $_POST['action'] == 'add_rate') {
        $new_service = trim($_POST['new_service'] ?? '');
        $new_price = trim($_POST['new_price'] ?? '');
        $new_unit = trim($_POST['new_unit'] ?? '');

        if (empty($new_service) || !is_numeric($new_price) || empty($new_unit)) {
            $error_message = "Please fill in all fields correctly for the new service.";
        } else {
            $new_price_float = floatval($new_price);
            
            // Dito ilalagay ang actual PDO INSERT statement sa iyong 'rates' table.
            // Halimbawa:
            /*
            try {
                $sql = "INSERT INTO rates (service, price, unit) VALUES (?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$new_service, $new_price_float, $new_unit]);
                $success_message = "New service '{$new_service}' added successfully!";
            } catch (\PDOException $e) {
                $error_message = "Database Error: Could not add new rate. " . $e->getMessage();
            }
            */

            // Para sa Mock Data:
            $success_message = "New service '{$new_service}' with price {$new_price_float} ({$new_unit}) added successfully (Mock Insert).";
        }
    }
}

// Tawagin ang handler
handle_rates_update(isset($pdo) ? $pdo : null);

// Kunin ang rates (kasama ang anumang bagong rates, kung ang data ay totoong na-update)
$rates = fetch_rates(isset($pdo) ? $pdo : null);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Rates - Thirdy's Labada</title>
    <link rel="icon" type="image/png" href="images/washing_machine.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3B82F6', // Blue-500
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gray-100">

    <?php // Include the sidebar/header navigation here ?>

    <div class="flex h-screen">
        <?php // Kasama ang iyong sidebar code dito ?>

        <main class="flex-1 p-6 sm:p-10">
            <div class="max-w-4xl mx-auto">
                <header class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-800">🧺 Edit Service Rates</h1>
                    <p class="text-gray-600">Update the laundry service prices and add new services.</p>
                </header>
                
                <?php if ($success_message): ?>
                    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6" role="alert">
                        <p class="font-bold">Success!</p>
                        <p><?php echo htmlspecialchars($success_message); ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($error_message): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
                        <p class="font-bold">Error!</p>
                        <p><?php echo htmlspecialchars($error_message); ?></p>
                    </div>
                <?php endif; ?>

                <div class="bg-white shadow overflow-hidden sm:rounded-lg p-6 mb-8 border border-primary/20">
                    <h2 class="text-xl font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fa-solid fa-plus-circle text-primary mr-2"></i> Add New Service Rate
                    </h2>
                    <form action="edit_rates.php" method="POST">
                        <input type="hidden" name="action" value="add_rate">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label for="new_service" class="block text-sm font-medium text-gray-700">Service Name</label>
                                <input type="text" name="new_service" id="new_service" required
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2 text-sm focus:border-primary focus:ring-primary"
                                       placeholder="e.g., King Comforter">
                            </div>
                            <div>
                                <label for="new_price" class="block text-sm font-medium text-gray-700">Price (PHP)</label>
                                <input type="number" step="0.01" min="0" name="new_price" id="new_price" required
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2 text-sm text-right focus:border-primary focus:ring-primary"
                                       placeholder="0.00">
                            </div>
                            <div>
                                <label for="new_unit" class="block text-sm font-medium text-gray-700">Unit</label>
                                <input type="text" name="new_unit" id="new_unit" required
                                       class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2 text-sm focus:border-primary focus:ring-primary"
                                       placeholder="e.g., PHP/pc or PHP/kg">
                            </div>
                        </div>
                        <div class="mt-4 flex justify-end">
                            <button type="submit" class="bg-primary text-white py-2 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium hover:bg-blue-600 transition">
                                <i class="fa-solid fa-upload mr-2"></i> Add Rate
                            </button>
                        </div>
                    </form>
                </div>
                
                <div class="bg-white shadow overflow-hidden sm:rounded-lg p-6">
                    <h2 class="text-xl font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fa-solid fa-list-check text-primary mr-2"></i> Existing Service Rates
                    </h2>
                    <form action="edit_rates.php" method="POST">
                        <input type="hidden" name="action" value="update_rates">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Service
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Price (PHP)
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Unit
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($rates as $index => $rate): ?>
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            <?php echo htmlspecialchars($rate['service']); ?>
                                            <input type="hidden" name="rates[<?php echo $index; ?>][id]" value="<?php echo htmlspecialchars($rate['id']); ?>">
                                            <input type="hidden" name="rates[<?php echo $index; ?>][service]" value="<?php echo htmlspecialchars($rate['service']); ?>">
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex justify-end">
                                                <span class="mr-1 text-sm text-gray-500">₱</span>
                                                <input type="number" step="0.01" min="0" 
                                                       name="rates[<?php echo $index; ?>][price]" 
                                                       value="<?php echo number_format($rate['price'], 2, '.', ''); ?>" 
                                                       class="w-24 border border-gray-300 rounded-md shadow-sm p-1.5 text-right focus:border-primary focus:ring-primary text-sm">
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?php echo htmlspecialchars($rate['unit']); ?>
                                            <input type="hidden" name="rates[<?php echo $index; ?>][unit]" value="<?php echo htmlspecialchars($rate['unit']); ?>">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
                        <div class="pt-6 border-t mt-6">
                            <button type="submit" class="bg-primary text-white py-2.5 px-6 border border-transparent rounded-xl shadow-sm text-sm font-medium hover:bg-blue-600 transition">
                                <i class="fa-solid fa-floppy-disk mr-2"></i> Save All Rates
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    
    <script> /* ... script content ... */ </script>
</body>
</html>