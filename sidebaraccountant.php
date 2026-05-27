<!-- Sidebar CSS -->
<style>
/* Sidebar */
.sidebar {
    width: 250px;
    height: 100vh;
    background: #343a40;
    padding-top: 20px;
    position: fixed;
    left: 0;
    top: 0;
    color: white;
}

.sidebar a {
    display:block;
    padding:12px 20px;
    text-decoration:none;
    color:#ddd;
    transition:.3s;
}

.sidebar a:hover, .sidebar a.active {
    background:#495057;
    color:white;
}

.logo {
    padding: 0 20px 30px;
    font-size: 22px;
    font-weight: bold;
    text-align: center;
    border-bottom: 1px solid rgba(255,255,255,0.2);
}

.nav-menu {
    margin-top: 30px;
}

.nav-item {
    padding: 15px 25px;
    transition: 0.3s;
    border-left: 3px solid transparent;
}

.nav-item:hover,
.nav-item.active {
    background: rgba(255,255,255,0.1);
    border-left-color: #3498db;
}

.nav-item a {
    text-decoration: none;
    color: white;
    display: block;
}
</style>

<!-- Sidebar -->
