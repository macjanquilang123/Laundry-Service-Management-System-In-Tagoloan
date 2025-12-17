<?php
// FILE: customer_login.php
require_once "auth.php"; // Connect to DB only
global $pdo;

if (isset($_SESSION['customer_id'])) {
    header("Location: customer_dashboard.php");
    exit;
}

$error = '';
$phone = ''; // Initialize $phone for form value

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];

    // Linisin ang phone number (alisin ang non-numeric characters)
    $clean_phone = preg_replace('/[^0-9]/', '', $phone);

    $stmt = $pdo->prepare("SELECT * FROM customers WHERE phone_number = ?");
    $stmt->execute([$clean_phone]); // Gamitin ang cleaned number
    $user = $stmt->fetch();

    if ($user && !empty($user['password']) && password_verify($password, $user['password'])) {
        // Set Customer Session
        $_SESSION['customer_id'] = $user['id'];
        $_SESSION['customer_name'] = $user['name'];
        header("Location: customer_dashboard.php");
        exit;
    } else {
        $error = "Invalid phone number or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login - Thirdy's Labada</title>
    <link rel="icon" type="image/png" href="images/washing_machine.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen p-4">
    
    <div class="flex w-full max-w-4xl bg-white rounded-2xl shadow-2xl overflow-hidden min-h-[500px]">
        
        <div class="w-1/2 bg-[#0081C9] text-white p-10 flex flex-col justify-center items-center text-center">
            <h1 class="text-4xl font-extrabold mb-3">Welcome to</h1>
            <h2 class="text-2xl font-semibold mb-6">Thirdy's Labada Customer Portal</h2>
            <p class="text-gray-200">View your current order status and track your complete laundry history in real-time.</p>
        </div>

        <div class="w-1/2 p-12 flex flex-col justify-center">
            
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-gray-800">Customer Login</h1>
                <p class="text-gray-500 text-sm mt-1">Access your customer dashboard</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-100 p-3 mb-4 rounded-lg text-red-700 text-sm border border-red-200">
                    <i class="fa-solid fa-circle-exclamation mr-1"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                    <div class="relative">
                        <i class="fa-solid fa-phone absolute left-3 top-3 text-gray-400"></i>
                        <input type="text" name="phone" required 
                               class="w-full pl-10 pr-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none bg-gray-50" 
                               value="<?php echo htmlspecialchars($phone); ?>" 
                               placeholder="e.g., 09xxxxxxxxx">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <div class="relative">
                        <i class="fa-solid fa-lock absolute left-3 top-3 text-gray-400"></i>
                        <span class="absolute right-3 top-3 text-gray-400 cursor-pointer hover:text-blue-600" id="togglePassword">
                            <i class="fa-solid fa-eye"></i>
                        </span>
                        <input type="password" name="password" id="password_input" required 
                               class="w-full pl-10 pr-10 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none bg-gray-50">
                    </div>
                </div>

                <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg font-bold text-lg hover:bg-blue-700 transition shadow-md">
                    <i class="fa-solid fa-right-to-bracket mr-2"></i> Login
                </button>
            </form>

            <div class="mt-8 pt-4 border-t text-center">
                <p class="text-gray-500 mb-3">Not a staff member?</p>
                <a href="login.php" class="text-sm bg-gray-200 text-gray-700 px-4 py-2 rounded-full hover:bg-gray-300 font-medium transition duration-150 border border-gray-300">
                    <i class="fa-solid fa-user-gear mr-1"></i> Go to Staff Login
                </a>
            </div>
        </div>
    </div>

    <script>
        // Password visibility toggle script (similar to standard login pages)
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password_input');
        
        togglePassword.addEventListener('click', function (e) {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            // Toggle the eye icon
            this.querySelector('i').classList.toggle('fa-eye');
            this.querySelector('i').classList.toggle('fa-eye-slash');
        });
    </script>

</body>
</html>