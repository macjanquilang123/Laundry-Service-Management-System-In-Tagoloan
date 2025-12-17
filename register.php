<?php
require_once "auth.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $name = $_POST['name'];
    $role = $_POST['role'];
    
    $stmt = $pdo->prepare("INSERT INTO users (username, password, name, role) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$username, $password, $name, $role])) {
        echo "User created successfully! You can now login.";
    } else {
        echo "Error creating user.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create User</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="p-8">
    <div class="max-w-md mx-auto">
        <h2 class="text-2xl font-bold mb-4">Create New User</h2>
        <form method="POST" class="space-y-4">
            <input type="text" name="username" placeholder="Username" required class="w-full p-2 border rounded">
            <input type="password" name="password" placeholder="Password" required class="w-full p-2 border rounded">
            <input type="text" name="name" placeholder="Full Name" required class="w-full p-2 border rounded">
            <input type="text" name="role" placeholder="Role" value="Admin" class="w-full p-2 border rounded">
            <button type="submit" class="w-full bg-blue-500 text-white p-2 rounded">Create User</button>
        </form>
    </div>
</body>
</html>