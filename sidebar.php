<?php
// sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<style>
/* Sidebar and Layout CSS */
:root {
    --sidebar-width: 260px;
    --sidebar-color: #122477;
    --accent: #3e4ce5;
}

.sidebar {
    position: fixed;
    top: 0;
    left: 0; /* Keeps sidebar on the left */
    width: var(--sidebar-width);
    height: 100vh;
    background: linear-gradient(180deg, #122477 0%, #5c6bdf 100%);
    color: white;
    padding: 20px;
    display: flex;
    flex-direction: column;
    justify-content: flex-start; /* Aligns content to the top */
    transition: all 0.3s ease;
    z-index: 1000;
    box-shadow: 2px 0 10px rgba(0,0,0,0.1);
}

.brand {
    font-size: 20px;
    font-weight: bold;
    margin-bottom: 15px; /* Reduced gap to bring buttons up */
    padding: 15px 0;
    border-bottom: 1px solid rgba(255,255,255,0.1);
    display: flex;
    align-items: center;
    gap: 10px;
}

.brand-icon {
    font-size: 24px;
}

.nav-section {
    /* flex: 1 removed to stop the navigation from stretching to the bottom */
    display: flex;
    flex-direction: column;
    gap: 8px;
    animation: fadeInUp 0.5s ease-out;
}

.nav-item {
    color: white;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 15px;
    border-radius: 8px;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.nav-item:hover, .nav-item.active {
    background: rgba(255,255,255,0.15);
    transform: translateX(4px);
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.nav-icon {
    font-size: 18px;
    width: 20px;
    text-align: center;
    flex-shrink: 0;
}

.nav-text {
    font-weight: 500;
    font-size: 14px;
}

/* Sidebar States */
.sidebar.minimized {
    width: 80px;
}

.sidebar.minimized .brand-text,
.sidebar.minimized .nav-text {
    display: none;
}

.sidebar.minimized .brand {
    justify-content: center;
}

.sidebar.minimized .nav-item {
    justify-content: center;
    padding: 12px 0;
}

/* Animations */
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Mobile Toggle */
.menu-toggle {
    display: none;
    padding: 10px;
    background: #122477;
    color: white;
    border: none;
    cursor: pointer;
    width: 100%;
}

@media (max-width: 768px) {
    .menu-toggle { display: block; }
    .sidebar { left: -260px; }
    .sidebar.show { left: 0; }
}
</style>

<button class="menu-toggle" onclick="toggleSidebar()">☰ Menu</button>

<nav class="sidebar" id="sidebar" aria-label="Student Track navigation">
    <div class="brand">
        <span class="brand-icon">📚</span>
        <span class="brand-text">Student Track</span>
    </div>

    <div class="nav-section">
        <a href="dashboard.php" class="nav-item <?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
            <span class="nav-icon">🏠</span>
            <span class="nav-text">Dashboard</span>
        </a>
        <a href="register.php" class="nav-item <?= $current_page == 'register.php' ? 'active' : '' ?>">
            <span class="nav-icon">➕</span>
            <span class="nav-text">Register</span>
        </a>
        <a href="studentlist.php" class="nav-item <?= $current_page == 'studentlist.php' ? 'active' : '' ?>">
            <span class="nav-icon">👥</span>
            <span class="nav-text">Student List</span>
        </a>
        <a href="profile.php" class="nav-item <?= $current_page == 'profile.php' ? 'active' : '' ?>">
            <span class="nav-icon">👤</span>
            <span class="nav-text">Profile</span>
        </a>
        <a href="settings.php" class="nav-item <?= $current_page == 'settings.php' ? 'active' : '' ?>">
            <span class="nav-icon">⚙️</span>
            <span class="nav-text">Settings</span>
        </a>
    </div>
</nav>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('show');
    }

    function toggleMinimize() {
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.querySelector('.main-content');

        sidebar.classList.toggle('minimized');

        if (mainContent) {
            if (sidebar.classList.contains('minimized')) {
                mainContent.style.marginLeft = '80px'; /* Changed to marginLeft */
                mainContent.style.width = 'calc(100% - 80px)';
            } else {
                mainContent.style.marginLeft = 'var(--sidebar-width)'; /* Changed to marginLeft */
                mainContent.style.width = 'calc(100% - var(--sidebar-width))';
            }
        }
    }

    function handleResize() {
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.querySelector('.main-content');

        if (window.innerWidth <= 768) {
            sidebar.classList.add('minimized');
            if (mainContent) {
                mainContent.style.marginLeft = '0';
                mainContent.style.width = '100%';
            }
        } else {
            sidebar.classList.remove('minimized');
            if (mainContent) {
                mainContent.style.marginLeft = 'var(--sidebar-width)';
                mainContent.style.width = 'calc(100% - var(--sidebar-width))';
            }
        }
    }

    window.addEventListener('load', handleResize);
    window.addEventListener('resize', handleResize);
</script>
