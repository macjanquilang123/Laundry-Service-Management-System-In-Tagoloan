<?php
// FILE: customer_register.php
require_once "auth.php"; 
global $pdo;

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $pass = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    // Basic Validation
    if ($pass !== $confirm) {
        $message = "Passwords do not match.";
    } else {
        // Check kung existing na ang phone number
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE phone_number = ?");
        $stmt->execute([$phone]);
        $existingUser = $stmt->fetch();

        $hashed_password = password_hash($pass, PASSWORD_DEFAULT);

        if ($existingUser) {
            // SCENARIO 1: Existing Customer (Wala pang password) -> Update lang
            if (empty($existingUser['password'])) {
                $update = $pdo->prepare("UPDATE customers SET password = ?, name = ? WHERE id = ?");
                $update->execute([$hashed_password, $name, $existingUser['id']]);
                $message = "Account activated! You can now login.";
            } else {
                $message = "This phone number is already registered. Please login.";
            }
        } else {
            // SCENARIO 2: New Customer -> Insert new record
            $insert = $pdo->prepare("INSERT INTO customers (name, phone_number, password) VALUES (?, ?, ?)");
            if($insert->execute([$name, $phone, $hashed_password])) {
                $message = "Registration successful! You can now login.";
            } else {
                $message = "Error registering. Try again.";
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
    <title>Customer Signup - Thirdy's Labada</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-blue-50 h-screen flex items-center justify-center">
    <div class="bg-white p-8 rounded-xl shadow-lg w-full max-w-md border border-gray-200">
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold text-blue-600">Create Account</h1>
            <p class="text-gray-500 text-sm">Sign up to track your laundry history.</p>
        </div>

        <?php if($message): ?>
            <div class="bg-blue-100 text-blue-700 p-3 rounded mb-4 text-sm text-center">
                <?php echo $message; ?>
                <?php if(strpos($message, 'successful') !== false || strpos($message, 'activated') !== false): ?>
                    <a href="customer_login.php" class="underline font-bold ml-1">Login here.</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Full Name</label>
                <input type="text" name="name" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Phone Number</label>
                <input type="text" name="phone" required placeholder="09123456789" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                <p class="text-xs text-gray-400 mt-1">Use the number you use for laundry orders.</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Password</label>
                <input type="password" name="password" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
             <div>
                <label class="block text-sm font-medium text-gray-700">Confirm Password</label>
                <input type="password" name="confirm_password" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-lg font-bold hover:bg-blue-700 transition">Sign Up</button>
        </form>
        <p class="text-center text-sm text-gray-600 mt-4">
            Already have an account? <a href="customer_login.php" class="text-blue-600 font-bold hover:underline">Login</a>
        </p>
    </div>
</body>
</html>