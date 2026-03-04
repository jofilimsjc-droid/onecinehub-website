<?php
require_once 'config.php';
requireAdminLogin();

// Handle AJAX requests
if (isset($_GET['action'])) {
    handleAjaxRequest();
    exit();
}

function handleAjaxRequest() {
    global $pdo;
    $action = $_GET['action'];
    
    switch ($action) {
        case 'get_stats':
            $stats = getStats();
            jsonResponse($stats);
            break;
        case 'get_movies':
            $movies = getMovies();
            jsonResponse($movies);
            break;
        case 'get_cinemas':
            $cinemas = getCinemas();
            jsonResponse($cinemas);
            break;
        case 'get_schedules':
            $schedules = getSchedules();
            jsonResponse($schedules);
            break;
        case 'get_users':
            $users = getUsers();
            jsonResponse($users);
            break;
        case 'get_trailers':
            $trailers = getTrailers();
            jsonResponse($trailers);
            break;
        case 'get_analytics':
            $analytics = getAnalytics();
            jsonResponse($analytics);
            break;
    }
}

function getStats() {
    global $pdo;
    
    $stmt = $pdo->query("SELECT COUNT(*) as total, 
                        SUM(CASE WHEN status = 'nowShowing' THEN 1 ELSE 0 END) as now_showing,
                        SUM(CASE WHEN status = 'comingSoon' THEN 1 ELSE 0 END) as coming_soon
                        FROM movies");
    $movieStats = $stmt->fetch();
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM cinemas");
    $cinemaStats = $stmt->fetch();
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    $userStats = $stmt->fetch();
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM schedules");
    $scheduleStats = $stmt->fetch();
    
    return [
        'movies' => $movieStats,
        'cinemas' => $cinemaStats['total'],
        'users' => $userStats['total'],
        'schedules' => $scheduleStats['total']
    ];
}

function getMovies() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM movies ORDER BY created_at DESC");
    return $stmt->fetchAll();
}

function getCinemas() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM cinemas ORDER BY created_at DESC");
    return $stmt->fetchAll();
}

function getSchedules() {
    global $pdo;
    $stmt = $pdo->query("
        SELECT s.*, m.title as movie_title, c.name as cinema_name 
        FROM schedules s 
        JOIN movies m ON s.movie_id = m.id 
        JOIN cinemas c ON s.cinema_id = c.id 
        ORDER BY s.date DESC, s.created_at DESC
    ");
    return $stmt->fetchAll();
}

function getUsers() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM users ORDER BY registration_date DESC");
    return $stmt->fetchAll();
}

function getTrailers() {
    global $pdo;
    $stmt = $pdo->query("
        SELECT t.*, m.title as movie_title, m.status as movie_status 
        FROM trailers t 
        JOIN movies m ON t.movie_id = m.id 
        ORDER BY t.created_at DESC
    ");
    return $stmt->fetchAll();
}

function getAnalytics() {
    global $pdo;
    
    $stmt = $pdo->query("
        SELECT COUNT(*) as total_transactions, 
               COALESCE(SUM(total_price), 0) as total_revenue 
        FROM bookings
    ");
    $revenue = $stmt->fetch();
    
    $stmt = $pdo->query("
        SELECT m.title, COUNT(b.id) as booking_count, SUM(b.total_price) as revenue
        FROM bookings b 
        JOIN movies m ON b.movie_id = m.id 
        GROUP BY m.id, m.title 
        ORDER BY booking_count DESC 
        LIMIT 5
    ");
    $popularMovies = $stmt->fetchAll();
    
    $stmt = $pdo->query("
        SELECT b.*, m.title as movie_title 
        FROM bookings b 
        JOIN movies m ON b.movie_id = m.id 
        ORDER BY b.booking_date DESC 
        LIMIT 10
    ");
    $recentTransactions = $stmt->fetchAll();
    
    return [
        'revenue' => $revenue,
        'popular_movies' => $popularMovies,
        'recent_transactions' => $recentTransactions
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ONECINEHUB - Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <!-- Header -->
    <header class="fixed top-0 left-0 right-0 z-50 bg-transparent backdrop-blur-md border-b border-white/10">
        <div class="flex items-center justify-between px-6 py-4 ml-0 md:ml-64">
            <h1 class="text-2xl font-black gradient-text">ONECINEHUB Admin</h1>
            <form action="auth.php" method="POST" style="display: inline;">
                <input type="hidden" name="action" value="admin_logout">
                <button type="submit" class="action-btn px-6 py-2">
                    <i class="fas fa-sign-out-alt mr-2"></i> Logout
                </button>
            </form>
        </div>
    </header>

    <!-- Sidebar -->
    <nav class="sidebar">
        <div class="p-6">
            <h2 class="text-xl font-bold mb-6 gradient-text">Navigation</h2>
            <a data-section="dashboard" class="nav-link active">
                <i class="fas fa-home"></i> Dashboard
            </a>
            <a data-section="movies" class="nav-link">
                <i class="fas fa-film"></i> Movies Management
            </a>
            <a data-section="schedules" class="nav-link">
                <i class="fas fa-calendar-alt"></i> Movie Schedules Management
            </a>
            <a data-section="cinemas" class="nav-link">
                <i class="fas fa-building"></i> Cinemas Management
            </a>
            <a data-section="users" class="nav-link">
                <i class="fas fa-users"></i> Users Management
            </a>
            <a data-section="analytics" class="nav-link">
                <i class="fas fa-chart-bar"></i> Analytics Dashboard
            </a>
            <a data-section="trailers" class="nav-link">
                <i class="fas fa-video"></i> Trailer Management
            </a>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="ml-0 md:ml-64 pt-20 p-8 min-h-screen">
        <div id="content-area" class="max-w-7xl mx-auto">
            <!-- Content will be loaded here -->
        </div>
    </main>

    <!-- Include all modals and forms -->
    <?php include 'admin_modals.php'; ?>

    <script src="admin_dashboard.js"></script>
</body>
</html>