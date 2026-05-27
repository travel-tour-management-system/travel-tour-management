<!-- Sidebar -->
<style>
    /* ===== Sidebar Core ===== */
    .sidebar {
        width: 260px;
        background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%);
        color: white;
        padding: 20px 0;
        position: fixed;
        top: 0;
        left: 0;
        height: 100vh;
        overflow-y: auto;
        z-index: 1000;
        transition: transform 0.3s ease;
    }

    .sidebar.hidden {
        transform: translateX(-100%);
    }

    /* ===== Sidebar Header ===== */
    .logo {
        padding: 0 20px 30px;
        font-size: 24px;
        font-weight: bold;
        text-align: center;
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }

    .logo-icon {
        font-size: 36px;
        margin-bottom: 10px;
    }

    /* ===== Navigation ===== */
    .nav-menu {
        margin-top: 30px;
    }

    .nav-item {
        padding: 15px 25px;
        cursor: pointer;
        transition: all 0.3s;
        border-left: 3px solid transparent;
        display: flex;
        align-items: center;
        gap: 12px;
        color: white;
        text-decoration: none;
    }

    .nav-item:hover {
        background: rgba(255,255,255,0.1);
    }

    .nav-item.active {
        background: rgba(255,255,255,0.15);
        border-left-color: #1500ffff;
        color: #1500ffff;
    }

    .nav-icon {
        font-size: 20px;
        width: 24px;
    }

    /* ===== Mobile Toggle Button ===== */
    .sidebar-toggle {
        position: fixed;
        top: 15px;
        left: 15px;
        background: #007bffff;
        color: white;
        border: none;
        padding: 10px 14px;
        border-radius: 6px;
        font-size: 18px;
        cursor: pointer;
        z-index: 1100;
        display: none;
    }

    /* ===== Responsive ===== */
    @media (max-width: 768px) {
        .sidebar {
            transform: translateX(-100%);
        }

        .sidebar.show {
            transform: translateX(0);
        }

        .sidebar-toggle {
            display: block;
        }

        body.sidebar-open {
            overflow: hidden;
        }

        .main-content {
            margin-left: 0 !important;
        }
    }
</style>

<!-- Mobile Toggle Button -->
<button class="sidebar-toggle" id="sidebarToggle">☰</button>

<!-- Sidebar Menu -->
<aside class="sidebar" id="sidebar">
    <div class="logo">
        <div class="logo-icon">✈️</div>
        <span>TourManager</span>
    </div>
    <nav class="nav-menu">
        <a href="dashboard_admin.php" class="nav-item">
            <span class="nav-icon">📊</span>
            <span>Dashboard</span>
        </a>
        <a href="tour.php" class="nav-item">
            <span class="nav-icon">🗺️</span>
            <span>Tours</span>
        </a>
        <a href="bookings_list.php" class="nav-item">
            <span class="nav-icon">📅</span>
            <span>Bookings</span>
        </a>
        <a href="client.php" class="nav-item">
            <span class="nav-icon">👥</span>
            <span>Clients</span>
        </a>
        <a href="payments_list.php" class="nav-item">
            <span class="nav-icon">💰</span>
            <span>Payments</span>
        </a>
        <a href="reports.php" class="nav-item">
            <span class="nav-icon">📈</span>
            <span>Reports</span>
        </a>
    </nav>
</aside>

<!-- Sidebar Script -->
<script>
document.addEventListener("DOMContentLoaded", () => {
    // Highlight active page
    const currentPage = window.location.pathname.split("/").pop();
    document.querySelectorAll(".nav-item").forEach(link => {
        if (link.getAttribute("href") === currentPage) {
            link.classList.add("active");
        }
    });

    // Mobile sidebar toggle
    const sidebar = document.getElementById("sidebar");
    const toggleBtn = document.getElementById("sidebarToggle");

    toggleBtn.addEventListener("click", () => {
        sidebar.classList.toggle("show");
        document.body.classList.toggle("sidebar-open");
    });
});
</script>