<?php
session_start();
require_once __DIR__ . "/db.php";

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, password FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            header("Location: index.php");
            exit;
        } else {
            $error = "Invalid password";
        }
    } else {
        $error = "User not found";
    }
}
?>

<!-- Tailwind CDN for this page -->
<script src="https://cdn.tailwindcss.com"></script>

<!-- Full Screen Background -->
<div class="fixed inset-0">
    <img src="assets/images/left-bg.png" class="w-full h-full object-cover" alt="Background Image">
</div>

<!-- Login Card -->
<div class="relative z-10 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-lg w-full max-w-md p-8">
        <h2 class="text-2xl font-semibold text-gray-900 mb-2">Login</h2>
        <p class="text-gray-500 mb-6 text-sm">Please select your account</p>

        <?php if ($error): ?>
            <div class="mb-4 text-red-600 text-sm"><?= $error ?></div>
        <?php endif; ?>

        <div class="border rounded-lg p-3 flex items-center justify-between mb-4 hover:bg-gray-50 cursor-pointer">
            <div class="flex items-center">
                <img src="user-avatar.png" class="w-10 h-10 rounded-full mr-3">
                <span class="text-gray-700">Welcome back, <strong>Hamid</strong></span>
            </div>
            <span class="text-red-600 text-sm cursor-pointer">Remove</span>
        </div>

        <form method="POST">
            <input type="text" name="username" placeholder="Username or Email" required
                   class="w-full border border-gray-300 rounded-lg p-3 mb-4 focus:outline-none focus:ring-2 focus:ring-blue-400">
            <input type="password" name="password" placeholder="Password" required
                   class="w-full border border-gray-300 rounded-lg p-3 mb-4 focus:outline-none focus:ring-2 focus:ring-blue-400">
            <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 mb-4">
                Login
            </button>
        </form>

        <hr class="my-4">
        <p class="text-gray-400 text-sm text-center">
            Don’t have an account? 
            <a href="signup.php" class="text-blue-600 underline">Sign up</a>
        </p>
    </div>
</div>