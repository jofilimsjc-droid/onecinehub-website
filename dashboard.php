<?php
require_once 'config.php';
requireLogin();

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$currentUser = $stmt->fetch();

// Get user's favorites
$stmt = $pdo->prepare("
    SELECT m.* FROM movies m 
    JOIN favorites f ON m.id = f.movie_id 
    WHERE f.user_id = ? AND m.status = 'nowShowing'
");
$stmt->execute([$_SESSION['user_id']]);
$favoriteMovies = $stmt->fetchAll();

// Get user's booking history
$stmt = $pdo->prepare("
    SELECT b.*, m.title as movie_title, m.poster as movie_poster 
    FROM bookings b 
    JOIN movies m ON b.movie_id = m.id 
    WHERE b.user_id = ? 
    ORDER BY b.booking_date DESC
");
$stmt->execute([$_SESSION['user_id']]);
$bookingHistory = $stmt->fetchAll();

// Get user's notifications
$stmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
");
$stmt->execute([$_SESSION['user_id']]);
$notifications = $stmt->fetchAll();

$unreadCount = count(array_filter($notifications, fn($n) => !$n['is_read']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ONECINEHUB - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <link rel="stylesheet" href="client.css">
</head>
<body>
    <div id="client-dashboard">
        <header class="dashboard-header sticky top-0 z-50">
            <div class="container mx-auto px-6 lg:px-10 flex items-center justify-between h-20">
                <div class="flex items-center gap-12">
                    <h1 class="text-2xl md:text-3xl font-black gradient-text tracking-wider">ONECINEHUB</h1>
                    <nav class="hidden md:flex items-center gap-10 text-sm font-bold dashboard-nav">
                        <a data-view="home" class="text-gray-400 cursor-pointer">HOME</a>
                        <a data-view="booking" class="active cursor-pointer">MOVIES</a>
                        <a data-view="history" class="text-gray-400 cursor-pointer">HISTORY</a>
                        <a data-view="favorites" class="text-gray-400 cursor-pointer">FAVORITES</a>
                    </nav>
                </div>
                <div class="flex items-center gap-6">
                    <button id="notification-bell" class="text-gray-400 text-2xl hover:text-red-500 relative transition-colors">
                        <i class="fas fa-bell"></i>
                        <span id="notification-badge" class="notification-badge" style="display: <?= $unreadCount > 0 ? 'flex' : 'none' ?>"><?= $unreadCount ?></span>
                    </button>
                    <div class="relative" id="user-profile">
                        <button class="flex items-center gap-3 hover:text-white transition-colors cursor-pointer" id="profile-toggle">
                            <div class="w-10 h-10 bg-gradient-to-br from-red-500 to-red-700 rounded-full flex items-center justify-center font-black text-lg"><?= strtoupper(substr($currentUser['username'], 0, 1)) ?></div>
                            <span class="hidden sm:block text-sm font-bold"><?= htmlspecialchars($currentUser['username']) ?></span>
                            <i class="fas fa-chevron-down text-xs"></i>
                        </button>
                        <div id="profile-dropdown" class="hidden absolute right-0 mt-2 w-48 bg-medium-bg border border-white/10 rounded-lg shadow-lg py-2 z-50">
                            <form action="auth.php" method="POST" style="display: inline; width: 100%;">
                                <input type="hidden" name="action" value="logout">
                                <button type="submit" class="w-full text-left px-4 py-2 text-sm text-gray-300 hover:bg-white/10 transition-colors flex items-center gap-2">
                                    <i class="fas fa-sign-out-alt text-red-500"></i>
                                    Logout
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main id="dashboard-main-content" class="container mx-auto px-6 lg:px-10 py-10 content-enter min-h-screen">
            <!-- Content will be loaded here -->
        </main>
    </div>

    <!-- Notifications Panel -->
    <div id="notifications-panel" class="hidden fixed top-20 right-6 glass-card w-80 sm:w-96 z-50 p-5 shadow-2xl">
        <h3 class="font-black text-lg mb-4">Notifications</h3>
        <ul id="notifications-list" class="space-y-3 max-h-96 overflow-y-auto">
            <?php if (!empty($notifications)): ?>
                <?php foreach ($notifications as $index => $notification): ?>
                    <li class="text-sm pb-3 <?= $index !== count($notifications) - 1 ? 'border-b border-white/10' : '' ?>">
                        <p class="font-bold mb-1"><?= htmlspecialchars($notification['message']) ?></p>
                        <p class="text-xs text-gray-400"><?= date('M j, Y g:i A', strtotime($notification['created_at'])) ?></p>
                    </li>
                <?php endforeach; ?>
            <?php else: ?>
                <li class="text-gray-400 text-sm text-center py-4">No new notifications.</li>
            <?php endif; ?>
        </ul>
    </div>

    <script>
        const currentUser = <?= json_encode($currentUser) ?>;
        const favoriteMovies = <?= json_encode($favoriteMovies) ?>;
        const bookingHistory = <?= json_encode($bookingHistory) ?>;
        const notifications = <?= json_encode($notifications) ?>;
        
        let currentView = 'booking';
        
        // Initialize dashboard
        document.addEventListener('DOMContentLoaded', function() {
            renderPage('booking');
            setupEventListeners();
        });
        
        function setupEventListeners() {
            // Navigation
            document.querySelectorAll('.dashboard-nav a').forEach(link => {
                link.addEventListener('click', (e) => {
                    e.preventDefault();
                    renderPage(e.target.dataset.view);
                });
            });
            
            // Profile dropdown
            document.getElementById('profile-toggle').addEventListener('click', (e) => {
                e.stopPropagation();
                document.getElementById('profile-dropdown').classList.toggle('hidden');
            });
            
            document.addEventListener('click', (e) => {
                const dropdown = document.getElementById('profile-dropdown');
                const toggle = document.getElementById('profile-toggle');
                if (!toggle.contains(e.target) && !dropdown.contains(e.target)) {
                    dropdown.classList.add('hidden');
                }
            });
            
            // Notifications
            document.getElementById('notification-bell').addEventListener('click', toggleNotifications);
            
            document.addEventListener('click', (e) => {
                const panel = document.getElementById('notifications-panel');
                const bell = document.getElementById('notification-bell');
                if (panel && bell && !panel.contains(e.target) && !bell.contains(e.target)) {
                    panel.classList.add('hidden');
                }
            });
        }
        
        function renderPage(view) {
            currentView = view;
            
            // Update navigation
            document.querySelectorAll('.dashboard-nav a').forEach(link => {
                link.classList.remove('active');
                link.classList.add('text-gray-400');
                if (link.dataset.view === view) {
                    link.classList.add('active');
                    link.classList.remove('text-gray-400');
                }
            });
            
            const mainContent = document.getElementById('dashboard-main-content');
            
            switch (view) {
                case 'home':
                    mainContent.innerHTML = renderHomeView();
                    break;
                case 'booking':
                    renderBookingView();
                    break;
                case 'favorites':
                    mainContent.innerHTML = renderFavoritesView();
                    break;
                case 'history':
                    mainContent.innerHTML = renderHistoryView();
                    break;
            }
        }
        
        function renderHomeView() {
            return `
                <div class="text-center max-w-3xl mx-auto py-20">
                    <h2 class="text-5xl font-black mb-6 gradient-text">Welcome to ONECINEHUB!</h2>
                    <p class="text-xl text-gray-300 mb-10">Your one-stop destination for an unparalleled cinematic experience.</p>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="glass-card p-8 text-center">
                            <i class="fas fa-film text-5xl text-red-500 mb-4"></i>
                            <h3 class="font-bold text-xl mb-2">Latest Movies</h3>
                            <p class="text-gray-400">Watch blockbusters first</p>
                        </div>
                        <div class="glass-card p-8 text-center">
                            <i class="fas fa-couch text-5xl text-red-500 mb-4"></i>
                            <h3 class="font-bold text-xl mb-2">Premium Seats</h3>
                            <p class="text-gray-400">Comfort redefined</p>
                        </div>
                        <div class="glass-card p-8 text-center">
                            <i class="fas fa-ticket-alt text-5xl text-red-500 mb-4"></i>
                            <h3 class="font-bold text-xl mb-2">Easy Booking</h3>
                            <p class="text-gray-400">Book in seconds</p>
                        </div>
                    </div>
                </div>
            `;
        }
        
        async function renderBookingView() {
            try {
                const response = await fetch('api.php?action=get_movies');
                const movies = await response.json();
                
                const nowShowing = movies.filter(m => m.status === 'nowShowing');
                const comingSoon = movies.filter(m => m.status === 'comingSoon');
                
                const mainContent = document.getElementById('dashboard-main-content');
                mainContent.innerHTML = `
                    <div class="flex flex-col md:flex-row justify-between items-center mb-10">
                        <h2 class="text-4xl font-black gradient-text mb-6 md:mb-0">Browse Movies</h2>
                        <nav class="flex items-center gap-8 text-lg font-black dashboard-sub-nav">
                            <button id="db-now-showing-btn" class="active text-white">NOW SHOWING</button>
                            <button id="db-coming-soon-btn" class="text-gray-500">COMING SOON</button>
                        </nav>
                    </div>
                    
                    <section id="db-now-showing-content">
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-6">
                            ${nowShowing.length > 0 ? nowShowing.map(createMovieCard).join('') : '<div class="col-span-full text-center text-gray-400 py-12"><i class="fas fa-film text-6xl mb-4"></i><p>No movies currently showing</p></div>'}
                        </div>
                    </section>
                    
                    <section id="db-coming-soon-content" class="hidden">
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-6">
                            ${comingSoon.length > 0 ? comingSoon.map(createComingSoonCard).join('') : '<div class="col-span-full text-center text-gray-400 py-12"><i class="fas fa-calendar text-6xl mb-4"></i><p>No upcoming movies</p></div>'}
                        </div>
                    </section>
                `;
                
                // Add event listeners for tab switching
                document.getElementById('db-now-showing-btn').addEventListener('click', () => {
                    document.getElementById('db-now-showing-btn').classList.add('active', 'text-white');
                    document.getElementById('db-now-showing-btn').classList.remove('text-gray-500');
                    document.getElementById('db-coming-soon-btn').classList.remove('active', 'text-white');
                    document.getElementById('db-coming-soon-btn').classList.add('text-gray-500');
                    document.getElementById('db-now-showing-content').classList.remove('hidden');
                    document.getElementById('db-coming-soon-content').classList.add('hidden');
                });
                
                document.getElementById('db-coming-soon-btn').addEventListener('click', () => {
                    document.getElementById('db-coming-soon-btn').classList.add('active', 'text-white');
                    document.getElementById('db-coming-soon-btn').classList.remove('text-gray-500');
                    document.getElementById('db-now-showing-btn').classList.remove('active', 'text-white');
                    document.getElementById('db-now-showing-btn').classList.add('text-gray-500');
                    document.getElementById('db-coming-soon-content').classList.remove('hidden');
                    document.getElementById('db-now-showing-content').classList.add('hidden');
                });
                
            } catch (error) {
                console.error('Error loading movies:', error);
            }
        }
        
        function createMovieCard(movie) {
            const userFavorites = favoriteMovies.map(f => f.id);
            const isFavorited = userFavorites.includes(movie.id);
            
            return `
                <div class="client-movie-card cursor-pointer" data-movie-id="${movie.id}" onclick="viewMovieDetails(${movie.id})">
                    <img src="${movie.poster}" alt="${movie.title}" class="w-full h-auto aspect-[2/3] object-cover">
                    <div class="overlay">
                        <h4 class="font-black text-xl mb-3">${movie.title}</h4>
                        <p class="text-sm text-gray-300 mb-4">${movie.genre} • ${movie.duration}</p>
                        <div class="flex justify-between items-center w-full gap-3">
                            <button class="buy-ticket-btn action-btn !text-xs !py-1 !px-3" onclick="event.stopPropagation(); startBooking(${movie.id})">
                                <i class="fas fa-ticket-alt mr-2"></i> Buy Ticket
                            </button>
                            <i class="fas fa-heart fav-icon ${isFavorited ? 'favorited' : ''} !text-2xl" onclick="event.stopPropagation(); toggleFavorite(${movie.id}, this)"></i>
                        </div>
                    </div>
                </div>
            `;
        }
        
        function createComingSoonCard(movie) {
            return `
                <div class="client-movie-card">
                    <img src="${movie.poster}" alt="${movie.title}" class="w-full h-auto aspect-[2/3] object-cover">
                    <div class="absolute top-3 right-3">
                        <span class="status-badge badge-coming-soon">Coming Soon</span>
                    </div>
                    <div class="absolute bottom-3 left-3 bg-black/80 backdrop-blur-sm px-3 py-2 rounded-lg">
                        <p class="text-xs font-bold">${movie.release_date ? new Date(movie.release_date).toLocaleDateString() : 'TBA'}</p>
                    </div>
                </div>
            `;
        }
        
        function renderFavoritesView() {
            if (favoriteMovies.length === 0) {
                return `
                    <div class="text-center py-20">
                        <i class="fas fa-heart text-6xl text-gray-600 mb-6"></i>
                        <h2 class="text-4xl font-black mb-4">My Favorites</h2>
                        <p class="text-xl text-gray-400">Use the <i class="fas fa-heart text-red-500"></i> icon on movies to add them to your favorites.</p>
                    </div>
                `;
            }
            
            const cards = favoriteMovies.map(createMovieCard).join('');
            
            return `
                <h2 class="text-4xl font-black mb-8 gradient-text">My Favorites</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-6">${cards}</div>
            `;
        }
        
        function renderHistoryView() {
            if (bookingHistory.length === 0) {
                return `
                    <div class="text-center py-20">
                        <i class="fas fa-history text-6xl text-gray-600 mb-6"></i>
                        <h2 class="text-4xl font-black mb-4">My Booking History</h2>
                        <p class="text-xl text-gray-400">You haven't booked any tickets yet.</p>
                    </div>
                `;
            }
            
            const items = bookingHistory.map(item => `
                <div class="glass-card p-6 flex flex-col sm:flex-row items-start sm:items-center gap-6 hover:border-red-500/30 transition-all">
                    <img src="${item.movie_poster}" class="w-24 h-36 object-cover rounded-lg shadow-lg" alt="${item.movie_title}">
                    <div class="flex-grow">
                        <h3 class="font-black text-2xl mb-2">${item.movie_title}</h3>
                        <div class="space-y-1 text-gray-300">
                            <p><i class="fas fa-map-marker-alt w-5 text-red-500"></i> ${item.branch}</p>
                            <p><i class="fas fa-calendar w-5 text-red-500"></i> ${new Date(item.date).toLocaleDateString()}</p>
                            <p><i class="fas fa-clock w-5 text-red-500"></i> ${item.time}</p>
                            <p><i class="fas fa-chair w-5 text-red-500"></i> Seats: ${JSON.parse(item.seats).join(', ')}</p>
                        </div>
                        <p class="text-xs text-gray-500 mt-3 font-mono">Booking ID: ${item.tx_number}</p>
                    </div>
                    <button onclick="downloadTicket('${item.tx_number}')" class="action-btn flex items-center gap-2 whitespace-nowrap">
                        <i class="fas fa-download"></i> Download
                    </button>
                </div>
            `).join('');
            
            return `
                <h2 class="text-4xl font-black mb-8 gradient-text">My Booking History</h2>
                <div class="space-y-6">${items}</div>
            `;
        }
        
        function toggleNotifications() {
            const panel = document.getElementById('notifications-panel');
            panel.classList.toggle('hidden');
            
            if (!panel.classList.contains('hidden')) {
                // Mark notifications as read
                fetch('api.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'mark_notifications_read'
                    })
                });
                
                // Update badge
                document.getElementById('notification-badge').style.display = 'none';
            }
        }
        
        async function toggleFavorite(movieId, iconElement) {
            try {
                const response = await fetch('api.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'toggle_favorite',
                        movie_id: movieId
                    })
                });
                
                const result = await response.json();
                if (result.success) {
                    iconElement.classList.toggle('favorited');
                    if (result.favorited) {
                        // Add to favorites array
                        const movieResponse = await fetch(`api.php?action=get_movie&id=${movieId}`);
                        const movie = await movieResponse.json();
                        favoriteMovies.push(movie);
                    } else {
                        // Remove from favorites array
                        const index = favoriteMovies.findIndex(m => m.id == movieId);
                        if (index > -1) {
                            favoriteMovies.splice(index, 1);
                        }
                    }
                    
                    // Refresh favorites view if currently viewing
                    if (currentView === 'favorites') {
                        renderPage('favorites');
                    }
                }
            } catch (error) {
                console.error('Error toggling favorite:', error);
            }
        }
        
        function viewMovieDetails(movieId) {
            window.location.href = `movie_details.php?id=${movieId}`;
        }
        
        function startBooking(movieId) {
            window.location.href = `booking.php?movie_id=${movieId}`;
        }
        
        function downloadTicket(txNumber) {
            const booking = bookingHistory.find(b => b.tx_number === txNumber);
            if (!booking) return;
            
            // Generate PDF ticket using jsPDF
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(26);
            doc.setTextColor(229, 9, 20);
            doc.text('ONECINEHUB E-TICKET', 105, 20, null, null, 'center');
            
            doc.setFont('helvetica', 'normal');
            doc.setFontSize(10);
            doc.setTextColor(100);
            doc.text(`Booking ID: ${txNumber}`, 105, 28, null, null, 'center');
            
            doc.setLineWidth(0.5);
            doc.setDrawColor(229, 9, 20);
            doc.line(20, 35, 190, 35);
            
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(18);
            doc.setTextColor(0);
            doc.text(booking.movie_title, 20, 50);
            
            doc.setFont('helvetica', 'normal');
            doc.setFontSize(12);
            doc.setTextColor(60);
            doc.text(`Cinema: ${booking.branch}`, 20, 65);
            doc.text(`Date: ${new Date(booking.date).toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}`, 20, 75);
            doc.text(`Showtime: ${booking.time}`, 20, 85);
            doc.text(`Seats: ${JSON.parse(booking.seats).join(', ')}`, 20, 95);
            doc.text(`Total Price: PHP ${parseFloat(booking.total_price).toFixed(2)}`, 20, 105);
            
            doc.setLineWidth(0.3);
            doc.setDrawColor(200);
            doc.line(20, 115, 190, 115);
            
            doc.setFont('helvetica', 'italic');
            doc.setFontSize(9);
            doc.setTextColor(120);
            doc.text('Present this ticket at the cinema entrance', 105, 125, null, null, 'center');
            doc.text('Thank you for choosing ONECINEHUB!', 105, 132, null, null, 'center');
            
            doc.save(`ONECINEHUB-Ticket-${txNumber}.pdf`);
        }
    </script>
</body>
</html>