<?php
require_once 'config.php';

// Get movies and trailers for guest view
$stmt = $pdo->query("SELECT * FROM movies WHERE status = 'nowShowing' ORDER BY created_at DESC");
$nowShowingMovies = $stmt->fetchAll();

$stmt = $pdo->query("SELECT * FROM movies WHERE status = 'comingSoon' ORDER BY release_date ASC");
$comingSoonMovies = $stmt->fetchAll();

$stmt = $pdo->query("
    SELECT t.*, m.title as movie_title, m.genre, m.duration, m.rating, m.synopsis, m.status as movie_status
    FROM trailers t
    JOIN movies m ON t.movie_id = m.id
    WHERE m.status = 'nowShowing'
    ORDER BY t.created_at DESC
");
$trailers = $stmt->fetchAll();

// Check if user is logged in
$currentUser = null;
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $currentUser = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ONECINEHUB - Your Ultimate Cinema Destination</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="notifications.js"></script>
    <link rel="stylesheet" href="client.css">
    <link rel="stylesheet" href="notifications.css">
</head>
<body>
    <?php if (!$currentUser): ?>
    <!-- Guest View -->
    <div id="guest-view">
        <header class="fixed top-0 left-0 right-0 z-50 bg-transparent transition-all duration-300" id="main-header">
            <div class="container mx-auto px-6 md:px-10 py-5 flex justify-between items-center">
                <h1 class="text-3xl md:text-4xl font-black gradient-text tracking-wider">ONECINEHUB</h1>
                <div class="flex gap-3">
                    <button onclick="openModal('loginModal')" class="text-white font-bold py-2.5 px-6 rounded-lg border-2 border-white/30 hover:bg-white hover:text-black transition-all duration-300">
                        <i class="fas fa-sign-in-alt mr-2"></i>Sign In
                    </button>
                    <button onclick="openModal('registerModal')" class="action-btn">
                        <i class="fas fa-user-plus mr-2"></i>Create Account
                    </button>
                </div>
            </div>
        </header>

        <main>
            <section id="hero-section" class="hero-section min-h-screen flex items-center relative">
                <div class="hero-overlay absolute inset-0"></div>
                <!-- Background Trailer Container -->
                <div id="trailer-background" class="absolute inset-0 w-full h-full">
                    <?php if (!empty($trailers)): ?>
                        <?php foreach ($trailers as $index => $trailer): ?>
                            <iframe
                                id="trailer-bg-<?= $index ?>"
                                class="absolute inset-0 w-full h-full opacity-0 transition-opacity duration-1000"
                                src="<?= htmlspecialchars($trailer['url']) ?>?autoplay=1&mute=1&loop=1&playlist=<?= htmlspecialchars(str_replace('https://www.youtube.com/embed/', '', $trailer['url'])) ?>&controls=0&modestbranding=1&rel=0&showinfo=0&iv_load_policy=3"
                                frameborder="0"
                                allow="autoplay; encrypted-media"
                                allowfullscreen
                                style="pointer-events: none;">
                            </iframe>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="container mx-auto px-6 md:px-10 relative z-10">
                    <div id="hero-content" class="max-w-2xl">
                        <?php if (!empty($trailers)): ?>
                            <h2 id="hero-title" class="text-5xl md:text-7xl font-black mb-6 leading-tight gradient-text transition-all duration-1000"></h2>
                            <p id="hero-details" class="text-xl md:text-2xl text-gray-300 mb-4 max-w-lg transition-all duration-1000"></p>
                            <p id="hero-synopsis" class="text-lg text-gray-400 mb-8 max-w-lg line-clamp-3 transition-all duration-1000"></p>
                            <div class="flex flex-col sm:flex-row gap-4">
                                <button id="watch-trailer-btn" onclick="openTrailerModal('')" class="action-btn px-8 py-4 text-lg transition-all duration-1000">
                                    <i class="fas fa-play mr-2"></i> Watch Trailer
                                </button>
                                <button onclick="openModal('loginModal')" class="bg-transparent border-2 border-white/30 text-white px-8 py-4 rounded-lg hover:bg-white/10 transition-all">
                                    <i class="fas fa-ticket-alt mr-2"></i> Browse Movies
                                </button>
                            </div>
                        <?php else: ?>
                            <h2 class="text-5xl md:text-7xl font-black mb-6 leading-tight gradient-text">Welcome to ONECINEHUB</h2>
                            <p class="text-xl md:text-2xl text-gray-300 mb-8 max-w-lg">Discover amazing movies and book your tickets today!</p>
                            <button onclick="openModal('loginModal')" class="action-btn px-8 py-4 text-lg">
                                <i class="fas fa-sign-in-alt mr-2"></i> Sign In to Book
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <section class="bg-gradient-to-b from-black/70 to-black py-20">
                <div class="container mx-auto px-6 md:px-10">
                    <div class="flex justify-center space-x-12 mb-16">
                        <button id="showNowShowing" class="tab active text-3xl font-black">NOW SHOWING</button>
                        <button id="showComingSoon" class="tab text-3xl font-black text-gray-500">COMING SOON</button>
                    </div>

                    <section id="now-showing-content-guest">
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-6">
                            <?php if (!empty($nowShowingMovies)): ?>
                                <?php foreach ($nowShowingMovies as $movie): ?>
                                    <div class="movie-card" data-movie-id="<?= $movie['id'] ?>">
                                        <img src="<?= htmlspecialchars($movie['poster']) ?>" alt="<?= htmlspecialchars($movie['title']) ?>" class="w-full h-auto aspect-[2/3] object-cover">
                                        <div class="overlay">
                                            <h4 class="font-black text-xl mb-3"><?= htmlspecialchars($movie['title']) ?></h4>
                                            <p class="text-sm text-gray-300 mb-4"><?= htmlspecialchars($movie['genre']) ?> • <?= htmlspecialchars($movie['duration']) ?></p>
                                            <div class="flex justify-between items-center w-full gap-3">
                                                <button class="buy-ticket-btn action-btn !text-xs !py-1 !px-3" onclick="handleGuestBuyTicket(<?= $movie['id'] ?>)">
                                                    <i class="fas fa-ticket-alt mr-2"></i> Buy Ticket
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="col-span-full text-center text-gray-400 py-12">
                                    <i class="fas fa-film text-6xl mb-4"></i>
                                    <p>No movies currently showing</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>

                    <section id="coming-soon-content-guest" class="hidden">
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-6">
                            <?php if (!empty($comingSoonMovies)): ?>
                                <?php foreach ($comingSoonMovies as $movie): ?>
                                    <div class="movie-card">
                                        <img src="<?= htmlspecialchars($movie['poster']) ?>" alt="<?= htmlspecialchars($movie['title']) ?>" class="w-full h-auto aspect-[2/3] object-cover">
                                        <div class="absolute top-3 right-3">
                                            <span class="status-badge badge-coming-soon">Coming Soon</span>
                                        </div>
                                        <div class="absolute bottom-3 left-3 bg-black/80 backdrop-blur-sm px-3 py-2 rounded-lg">
                                            <p class="text-xs font-bold"><?= $movie['release_date'] ? date('M j, Y', strtotime($movie['release_date'])) : 'TBA' ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="col-span-full text-center text-gray-400 py-12">
                                    <i class="fas fa-calendar text-6xl mb-4"></i>
                                    <p>No upcoming movies</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>
                </div>
            </section>
        </main>
    </div>
    <?php else: ?>
    <!-- Dashboard View -->
    <div id="client-dashboard">
        <script>window.location.href = 'dashboard.php';</script>
    </div>
    <?php endif; ?>

    <!-- Login Modal -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <button class="close-button" onclick="closeModal('loginModal')">&times;</button>
            <h2 class="text-3xl font-black mb-2 text-center gradient-text">Welcome Back</h2>
            <p class="text-center text-gray-400 mb-8">Sign in to continue your journey</p>
            <form id="login-form" onsubmit="handleFormSubmit(event, 'login-form', 'auth.php')">
                <input type="hidden" name="action" value="login">
                <div class="mb-5">
                    <label class="block text-sm font-semibold mb-2 text-gray-300">
                        <i class="fas fa-user mr-2 text-red-400"></i>Email or Username
                    </label>
                    <input 
                        name="emailOrUsername" 
                        class="w-full rounded-lg py-3 px-4" 
                        type="text" 
                        placeholder="Enter your email or username"
                        required
                        minlength="3"
                        autocomplete="username"
                    >
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-semibold mb-2 text-gray-300">
                        <i class="fas fa-lock mr-2 text-red-400"></i>Password
                    </label>
                    <input 
                        name="password" 
                        class="w-full rounded-lg py-3 px-4" 
                        type="password" 
                        placeholder="Enter your password"
                        required
                        minlength="8"
                        autocomplete="current-password"
                    >
                </div>
                <div class="flex items-center justify-between mb-6">
                    <label class="flex items-center gap-2 text-sm text-gray-400">
                        <input type="checkbox" name="remember" class="w-4 h-4 accent-red-500">
                        <span>Remember me</span>
                    </label>
                    <a href="#" class="text-sm text-red-500 hover:underline">Forgot password?</a>
                </div>
                <button type="submit" class="action-btn w-full py-3 text-base">
                    <i class="fas fa-sign-in-alt mr-2"></i>Sign In
                </button>
            </form>
            <p class="text-center text-gray-400 mt-6">
                New to ONECINEHUB? 
                <a href="#" onclick="switchModal('loginModal', 'registerModal')" class="text-red-500 font-bold hover:underline">Create an account</a>
            </p>
        </div>
    </div>

    <!-- Register Modal -->
    <div id="registerModal" class="modal">
        <div class="modal-content">
            <button class="close-button" onclick="closeModal('registerModal')">&times;</button>
            <h2 class="text-3xl font-black mb-2 text-center gradient-text">Join Us</h2>
            <p class="text-center text-gray-400 mb-8">Create your account today</p>
            <form id="register-form" onsubmit="handleFormSubmit(event, 'register-form', 'auth.php')">
                <input type="hidden" name="action" value="register">
                <div class="mb-4">
                    <label class="block text-sm font-semibold mb-2 text-gray-300">
                        <i class="fas fa-user mr-2 text-red-400"></i>Username
                    </label>
                    <input 
                        name="username" 
                        class="w-full rounded-lg py-3 px-4" 
                        type="text" 
                        placeholder="Choose a username (3-50 characters)"
                        required
                        minlength="3"
                        maxlength="50"
                        pattern="[a-zA-Z0-9_]+"
                        title="Username can only contain letters, numbers, and underscores"
                        autocomplete="username"
                    >
                    <small class="text-gray-500 text-xs mt-1 block">
                        <i class="fas fa-info-circle mr-1"></i>
                        Letters, numbers, and underscores only
                    </small>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-semibold mb-2 text-gray-300">
                        <i class="fas fa-envelope mr-2 text-red-400"></i>Email
                    </label>
                    <input 
                        name="email" 
                        class="w-full rounded-lg py-3 px-4" 
                        type="email" 
                        placeholder="example@gmail.com"
                        required
                        pattern="[a-zA-Z0-9._%+-]+@gmail\.com$"
                        title="Only Gmail addresses are allowed"
                        autocomplete="email"
                    >
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-semibold mb-2 text-gray-300">
                        <i class="fas fa-lock mr-2 text-red-400"></i>Password
                    </label>
                    <input 
                        name="password" 
                        class="w-full rounded-lg py-3 px-4" 
                        type="password" 
                        placeholder="Create a password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                    >
                    <div class="text-xs text-gray-500 mt-1">
                        <div class="flex items-center gap-4 flex-wrap">
                            <span class="flex items-center gap-1">
                                <i class="fas fa-check-circle text-gray-600"></i> 8+ characters
                            </span>
                            <span class="flex items-center gap-1">
                                <i class="fas fa-check-circle text-gray-600"></i> Uppercase
                            </span>
                            <span class="flex items-center gap-1">
                                <i class="fas fa-check-circle text-gray-600"></i> Lowercase
                            </span>
                            <span class="flex items-center gap-1">
                                <i class="fas fa-check-circle text-gray-600"></i> Number
                            </span>
                        </div>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-semibold mb-2 text-gray-300">
                        <i class="fas fa-lock mr-2 text-red-400"></i>Confirm Password
                    </label>
                    <input 
                        name="confirm_password" 
                        class="w-full rounded-lg py-3 px-4" 
                        type="password" 
                        placeholder="Confirm your password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                    >
                </div>
                <div class="mb-4">
                    <label class="flex items-center gap-2 text-sm text-gray-400">
                        <input type="checkbox" required class="w-4 h-4 accent-red-500">
                        <span>I agree to the <a href="#" class="text-red-500 hover:underline">Terms of Service</a> and <a href="#" class="text-red-500 hover:underline">Privacy Policy</a></span>
                    </label>
                </div>
                <button type="submit" class="action-btn w-full py-3 text-base">
                    <i class="fas fa-user-plus mr-2"></i>Create Account
                </button>
            </form>
            <p class="text-center text-gray-400 mt-6">
                Already have an account? 
                <a href="#" onclick="switchModal('registerModal', 'loginModal')" class="text-red-500 font-bold hover:underline">Sign in here</a>
            </p>
        </div>
    </div>

    <!-- Trailer Modal -->
    <div id="trailerModal" class="modal">
        <div class="modal-content" style="max-width: 800px;">
            <button class="close-button" onclick="closeModal('trailerModal')">&times;</button>
            <h2 class="text-3xl font-black mb-4 text-center gradient-text">Watch Trailer</h2>
            <div class="trailer-container">
                <iframe id="trailer-iframe" src="" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
            </div>
        </div>
    </div>

    <script src="notifications.js"></script>
    <script>
        // Trailer rotation data
        const trailers = <?php echo json_encode($trailers); ?>;
        let currentTrailerIndex = 0;
        let trailerInterval;

        // Initialize trailer rotation
        function initTrailerRotation() {
            if (trailers.length === 0) return;

            // Show first trailer immediately
            showTrailer(0);

            // Start rotation every 7 seconds
            trailerInterval = setInterval(() => {
                currentTrailerIndex = (currentTrailerIndex + 1) % trailers.length;
                showTrailer(currentTrailerIndex);
            }, 7000);
        }

        function showTrailer(index) {
            const trailer = trailers[index];

            // Hide all trailer iframes
            document.querySelectorAll('[id^="trailer-bg-"]').forEach(iframe => {
                iframe.style.opacity = '0';
            });

            // Show current trailer
            const currentIframe = document.getElementById(`trailer-bg-${index}`);
            if (currentIframe) {
                currentIframe.style.opacity = '1';
            }

            // Update hero content with fade effect
            const titleElement = document.getElementById('hero-title');
            const detailsElement = document.getElementById('hero-details');
            const synopsisElement = document.getElementById('hero-synopsis');
            const watchBtn = document.getElementById('watch-trailer-btn');

            if (titleElement && detailsElement && synopsisElement && watchBtn) {
                // Add fade out effect
                [titleElement, detailsElement, synopsisElement, watchBtn].forEach(el => {
                    el.style.opacity = '0';
                });

                setTimeout(() => {
                    // Update content
                    titleElement.textContent = trailer.movie_title;
                    detailsElement.textContent = `${trailer.genre} • ${trailer.duration} • ${trailer.rating}`;
                    synopsisElement.textContent = trailer.synopsis;
                    watchBtn.onclick = () => openTrailerModal(trailer.url);

                    // Fade in
                    [titleElement, detailsElement, synopsisElement, watchBtn].forEach(el => {
                        el.style.opacity = '1';
                    });
                }, 500);
            }
        }

        // Tab switching
        document.getElementById('showNowShowing').addEventListener('click', () => {
            document.getElementById('showNowShowing').classList.add('active');
            document.getElementById('showComingSoon').classList.remove('active');
            document.getElementById('now-showing-content-guest').classList.remove('hidden');
            document.getElementById('coming-soon-content-guest').classList.add('hidden');
        });

        document.getElementById('showComingSoon').addEventListener('click', () => {
            document.getElementById('showComingSoon').classList.add('active');
            document.getElementById('showNowShowing').classList.remove('active');
            document.getElementById('coming-soon-content-guest').classList.remove('hidden');
            document.getElementById('now-showing-content-guest').classList.add('hidden');
        });

        function handleGuestBuyTicket(movieId) {
            openModal('loginModal');
            localStorage.setItem('intendedAction', 'buyTicket');
            localStorage.setItem('intendedMovieId', movieId);
        }

        function openTrailerModal(trailerUrl) {
            if (!trailerUrl) {
                notifications.warning('Trailer not available');
                return;
            }
            document.getElementById('trailer-iframe').src = trailerUrl;
            openModal('trailerModal');
        }

        // Close modals when clicking outside
        window.onclick = (e) => {
            const modals = ['loginModal', 'registerModal', 'trailerModal'];
            modals.forEach((id) => {
                const modal = document.getElementById(id);
                if (e.target == modal) {
                    closeModal(id);
                }
            });
        };

        // Get CSRF token from PHP session
        const csrfToken = '<?php echo csrfGetToken(); ?>';

        // Modal functions
        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) modal.style.display = 'block';
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) modal.style.display = 'none';
            if (modalId === 'trailerModal') {
                document.getElementById('trailer-iframe').src = '';
            }
        }

        function switchModal(fromModal, toModal) {
            closeModal(fromModal);
            setTimeout(() => openModal(toModal), 200);
        }

        // AJAX Form submission handler
        async function handleFormSubmit(event, formId, actionUrl) {
            event.preventDefault();
            
            const form = document.getElementById(formId);
            const formData = new FormData(form);
            formData.append('csrf_token', csrfToken);
            
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing...';
            
            try {
                const response = await fetch(actionUrl, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    if (typeof ToastNotification !== 'undefined') {
                        ToastNotification.success(result.message);
                    } else {
                        alert(result.message);
                    }
                    
                    if (result.redirect) {
                        if (formId === 'login-form') {
                            closeModal('loginModal');
                            setTimeout(() => window.location.href = result.redirect, 500);
                        } else if (formId === 'register-form') {
                            closeModal('registerModal');
                            const email = form.querySelector('[name="email"]').value;
                            document.querySelector('#loginModal [name="emailOrUsername"]').value = email;
                            openModal('loginModal');
                        } else {
                            window.location.href = result.redirect;
                        }
                    } else {
                        form.reset();
                    }
                } else {
                    if (typeof ToastNotification !== 'undefined') {
                        ToastNotification.error(result.message);
                    } else {
                        alert(result.message);
                    }
                }
            } catch (error) {
                console.error('Form submission error:', error);
                if (typeof ToastNotification !== 'undefined') {
                    ToastNotification.error('An error occurred. Please try again.');
                } else {
                    alert('An error occurred. Please try again.');
                }
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
            }
        }

        // Initialize trailer rotation when page loads
        document.addEventListener('DOMContentLoaded', initTrailerRotation);
    </script>
</body>
</html>