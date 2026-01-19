<header class="navbar">
    <div class="nav-brand"><a href="/Rentify/home.php">Rentify</a></div>
    <nav>
        <a href="/Rentify/properties/list.php">Browse Spaces</a>
        
        <?php if (!empty($_SESSION['user_id'])): ?>
            <a href="/Rentify/bookings/my_bookings.php">My Bookings</a>
            
            <?php if ($_SESSION['user_type'] === 'vendor'): ?>
    <a href="/Rentify/vendor/dashboard.php" style="color: #ffeb3b; font-weight: bold;">Vendor Dashboard</a>
    <a href="/Rentify/properties/list.php?mine=1">My Properties</a>
    <a href="/Rentify/vendor/manage_rooms.php">Manage Rooms</a>
<?php endif; ?>

            <?php if ($_SESSION['user_type'] === 'driver'): ?>
                <a href="/Rentify/rides/my_rides.php">My Rides</a>
            <?php endif; ?>

            <?php if ($_SESSION['user_type'] === 'admin'): ?>
                <a href="/Rentify/admin/dashboard.php" style="font-weight: bold; color: #ffeb3b;">Admin Panel</a>
            <?php endif; ?>

            <span class="nav-user">| <?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <a href="/Rentify/auth/logout.php">Logout</a>
        <?php else: ?>
            <a href="/Rentify/auth/login.php">Login</a>
            <a href="/Rentify/auth/register.php">Sign up</a>
        <?php endif; ?>
    </nav>
</header>