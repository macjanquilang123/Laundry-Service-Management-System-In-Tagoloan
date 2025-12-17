<?php
// FILE: login.php 

// Include auth.php - starts session and db connection
require_once "auth.php"; 

// If logged in as Admin/Staff, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// If logged in as Customer, redirect to customer dashboard (optional check)
if (isset($_SESSION['customer_id'])) {
    header("Location: customer_dashboard.php");
    exit();
}

$error_message = '';
$has_error = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!empty($_POST['username']) && !empty($_POST['password'])) {
        $username = trim($_POST['username']);
        $password = $_POST['password'];

        // CHECK ADMIN/STAFF USER IN DATABASE
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (file_exists('auth.php')) { // Assuming 'auth.php' handles database connection ($pdo)
            if ($user) {
                // PASSWORD VERIFY
                if (password_verify($password, $user['password'])) {
                    // LOGIN SUCCESS
                    $_SESSION['user_id']   = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_role'] = $user['role'];
                    session_regenerate_id(true);
                    header("Location: dashboard.php");
                    exit();
                } else {
                    $error_message = "Wrong password.";
                    $has_error = true;
                }
            } else {
                $error_message = "User not found.";
                $has_error = true;
            }
        } else {
             // Fallback error if auth.php/pdo is not set up correctly for this example
            $error_message = "Database connection error (Missing auth.php or PDO).";
            $has_error = true;
        }
    } else {
        $error_message = "Please enter both username and password.";
        $has_error = true;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Thirdy's Laundry</title>
    
    <link rel="icon" type="image/png" href="images/washing_machine.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        
        /* Branding Colors */
        .bg-custom-blue { background-color: #3b82f6; } 
        .text-custom-gold { color: #FACC15; }
        
        /* Animations */
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }
        .animate-float { animation: float 4s ease-in-out infinite; }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        .shake-active { animation: shake 0.3s ease-in-out; } 
    </style>
</head>

<body class="bg-gradient-to-br from-slate-100 to-blue-100 h-screen flex items-center justify-center p-4">

    <div id="login-container" class="bg-white rounded-[30px] shadow-2xl overflow-hidden flex max-w-[1000px] w-full login-container <?php echo $has_error ? 'shake-active' : ''; ?>">
        
        <div class="hidden md:flex w-1/2 bg-custom-blue text-white flex-col items-center justify-center p-10 relative">
            <div class="mb-8 flex justify-center relative">
                <img src="images/labada.png" alt="labada Logo" class="w-full h-auto object-contain drop-shadow-2xl filter brightness-110 animate-float">
                <div class="absolute -bottom-4 w-32 h-4 bg-black opacity-20 rounded-[100%] blur-md animate-pulse"></div>
            </div>

            <div class="text-center z-10">
                <h2 class="text-xl font-medium tracking-wide text-custom-gold">Welcome to</h2>
                <h1 class="text-3xl font-bold mt-2 mb-4 leading-tight text-custom-gold">Thirdy's Laundry Service<br>Management System</h1>
                <p class="text-sm text-blue-100 opacity-80 px-8 leading-relaxed">
                    Quality laundry service you can trust. Track your laundry in real-time.
                </p>
            </div>
            
            </div>

        <div class="w-full md:w-1/2 p-12 flex flex-col justify-center bg-white relative overflow-y-hidden">
            
            <div class="text-center mb-8">
                <h2 class="text-2xl font-bold text-gray-800">Staff Login</h2>
                <p class="text-gray-500 text-sm mt-1">Access the management dashboard</p>
            </div>

            <div id="error-msg" class="mb-4 bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg text-sm text-center flex items-center justify-center gap-2 <?php echo empty($error_message) ? 'hidden' : ''; ?>">
                <span><?php echo $error_message; ?></span>
            </div>

            <form id="loginForm" class="space-y-5" method="POST" action="login.php">
                <div>
                    <label class="block text-gray-700 text-xs font-bold mb-2 ml-1">Username</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-gray-400">
                            <i class="fa-solid fa-user"></i>
                        </div>
                        <input type="text" id="usernameInput" name="username" class="w-full pl-10 pr-4 py-3 bg-slate-50 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-custom-gold transition-all border border-gray-200 focus:bg-white" placeholder="Username" required>
                    </div>
                </div>

                <div>
                    <label class="block text-gray-700 text-xs font-bold mb-2 ml-1">Password</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-gray-400">
                            <i class="fa-solid fa-lock"></i>
                        </div>
                        <input type="password" id="passwordInput" name="password" class="w-full pl-10 pr-10 py-3 bg-slate-50 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-custom-gold transition-all border border-gray-200 focus:bg-white" placeholder="Password" required>
                        <div class="absolute inset-y-0 right-0 pr-4 flex items-center cursor-pointer text-gray-400 hover:text-gray-600 transition" id="togglePasswordBtn">
                            <i class="fa-solid fa-eye"></i>
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-lg transition duration-300 shadow-md shadow-blue-500/30 flex items-center justify-center gap-2 text-sm">
                    <i class="fa-solid fa-right-to-bracket"></i> Login
                </button>
            </form>

            <div class="relative my-8">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t border-gray-200"></div>
                </div>
                <div class="relative flex justify-center text-sm">
                    <span class="px-4 bg-white text-gray-500 font-medium">Customer Area</span>
                </div>
            </div>

            <div class="bg-yellow-50 rounded-xl p-5 border border-yellow-100 text-center">
                <p class="text-sm text-gray-700 mb-4 font-medium">Are you a valued customer?</p>
                
                <div class="grid grid-cols-2 gap-3">
                    <a href="customer_login.php" class="flex flex-col items-center justify-center p-3 bg-white border border-gray-200 rounded-lg hover:border-blue-400 hover:shadow-md transition group col-span-2">
                        <i class="fa-solid fa-user-check text-blue-500 text-xl mb-1 group-hover:scale-110 transition-transform"></i>
                        <span class="text-xs font-bold text-gray-600">Login / Track</span>
                    </a>
                </div>
                
                <p class="text-[10px] text-gray-400 mt-3">
                    Login to view your complete laundry history.
                </p>
            </div>
            
            <div class="mt-8 text-center">
                <p class="text-[10px] text-gray-400">© 2025 Thirdy's Laundry Management System</p>
            </div>

        </div>
    </div>
    <script src="login.js"></script>

</body>
</html>