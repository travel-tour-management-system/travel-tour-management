<!-- Sidebar CSS -->
<style>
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

.sidebar h2,
.sidebar .logo {
    text-align: center;
    font-size: 22px;
    margin-bottom: 20px;
    font-weight: bold;
}

.sidebar a {
    display: block;
    padding: 12px 20px;
    text-decoration: none;
    color: #ddd;
    font-size: 15px;
    transition: 0.3s;
}

.sidebar a:hover,
.sidebar a.active {
    background: #495057;
    color: #fff;
}
</style>

<!-- Sidebar HTML -->
<aside class="sidebar" aria-label="Main navigation">
    <div class="logo">HR Dashboard </div>
    <a href="#" class="active">Dashboard</a>
    <a href="client.php">Clients</a>
    <a href="employee_management.php">Employees</a>
    <a href="reports.php">Reports</a>
    <a href="attendance.php">Attendance</a>
    
    <a href="logout.php">Logout</a>
</aside>
