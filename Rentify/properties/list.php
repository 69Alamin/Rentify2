<?php
session_start();
require_once '../db_conn.php';

$mine = isset($_GET['mine']) && $_GET['mine'] == 1 && !empty($_SESSION['user_id']) &&
        $_SESSION['user_type'] === 'vendor';

if ($mine) {
    $vendor_id = (int) $_SESSION['user_id'];
    $sql = "SELECT * FROM properties WHERE vendor_id = $vendor_id ORDER BY id DESC";
} else {
    $sql = "SELECT * FROM properties WHERE is_verified = 1 ORDER BY id DESC";
}
$result = mysqli_query($conn, $sql);

include '../includes/header.php';
include '../includes/navbar.php';
?>
<main class="page">
    <h2><?php echo $mine ? 'My properties' : 'All spaces'; ?></h2>
    <div class="cards-grid">
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
            <?php while ($p = mysqli_fetch_assoc($result)): ?>
                <article class="card">
                    <h3><?php echo htmlspecialchars($p['name']); ?></h3>
                    <p><?php echo htmlspecialchars($p['property_type']); ?></p>
                    <p><?php echo htmlspecialchars($p['address']); ?></p>
                    <a href="/Rentify/properties/view.php?id=<?php echo (int) $p['id']; ?>" class="btn-secondary">
                        View & book
                    </a>
                </article>
            <?php endwhile; ?>
        <?php else: ?>
            <p>No properties found.</p>
        <?php endif; ?>
    </div>
</main>
<?php include '../includes/footer.php'; ?>
