<?php
require_once 'config.php';

// Redirect if already logged in
if (isAdminLoggedIn()) {
    redirect('admin_dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ONECINEHUB - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="admin.css">
    <link rel="stylesheet" href="notifications.css">
</head>
<body class="flex items-center justify-center min-h-screen">
    <div class="glass-card p-8 max-w-md w-full mx-4">
        <h2 class="text-3xl font-black mb-4 text-center gradient-text">Admin Login</h2>
        
        <?php if (isset($_SESSION['admin_error'])): ?>
            <div class="bg-red-500/20 border border-red-500 text-red-300 px-4 py-3 rounded mb-4">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <?= htmlspecialchars($_SESSION['admin_error']) ?>
            </div>
            <?php unset($_SESSION['admin_error']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['admin_success'])): ?>
            <div class="bg-green-500/20 border border-green-500 text-green-300 px-4 py-3 rounded mb-4">
                <i class="fas fa-check-circle mr-2"></i>
                <?= htmlspecialchars($_SESSION['admin_success']) ?>
            </div>
            <?php unset($_SESSION['admin_success']); ?>
        <?php endif; ?>
        
        <form action="auth.php" method="POST" id="admin-login-form">
            <input type="hidden" name="action" value="admin_login">
            <input type="hidden" name="csrf_token" value="<?php echo csrfGetToken(); ?>">
            <div class="mb-4">
                <label class="block text-sm font-semibold mb-2 text-gray-300">
                    <i class="fas fa-envelope mr-2 text-red-400"></i>Email
                </label>
                <input type="email" name="email" required class="w-full" placeholder="admin@example.com">
            </div>
            <div class="mb-6">
                <label class="block text-sm font-semibold mb-2 text-gray-300">
                    <i class="fas fa-lock mr-2 text-red-400"></i>Password
                </label>
                <input type="password" name="password" required class="w-full" placeholder="Enter your password">
            </div>
            <button type="submit" class="action-btn w-full py-3">
                <i class="fas fa-sign-in-alt mr-2"></i>Login
            </button>
        </form>
    </div>

    <script src="notifications.js"></script>
    <script>
        document.getElementById('admin-login-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const form = e.target;
            const formData = new FormData(form);
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Logging in...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch('auth.php', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    if (typeof ToastNotification !== 'undefined') {
                        ToastNotification.success('Login successful! Redirecting...');
                    } else {
                        notifications.success('Login successful! Redirecting...');
                    }
                    setTimeout(() => {
                        window.location.href = data.redirect || 'admin_dashboard.php';
                    }, 1500);
                } else {
                    if (data.errors) {
                        data.errors.forEach(error => {
                            if (typeof ToastNotification !== 'undefined') {
                                ToastNotification.error(error);
                            } else {
                                notifications.error(error);
                            }
                        });
                    } else {
                        if (typeof ToastNotification !== 'undefined') {
                            ToastNotification.error(data.message || 'Login failed. Please try again.');
                        } else {
                            notifications.error(data.message || 'Login failed. Please try again.');
                        }
                    }
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }
            } catch (error) {
                console.error('Login error:', error);
                if (typeof ToastNotification !== 'undefined') {
                    ToastNotification.error('Network error. Please check your connection.');
                } else {
                    notifications.error('Network error. Please check your connection.');
                }
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });
    </script>
</body>
</html>
