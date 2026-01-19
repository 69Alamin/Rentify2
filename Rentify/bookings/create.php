<?php
session_start();
require_once '../db_conn.php';

include '../includes/header.php';
include '../includes/navbar.php';

// NO LOGIN REQUIRED - Guests can configure bookings
// Get parameters
$property_id = isset($_GET['property_id']) ? (int)$_GET['property_id'] : 0;
$room_type_id = isset($_GET['room_type_id']) ? (int)$_GET['room_type_id'] : 0;

if ($property_id <= 0 || $room_type_id <= 0) {
    header('Location: /Rentify/index.php');
    exit();
}

// Fetch property and room details using prepared statements
$query = "
    SELECT p.name as property_name, p.address,
           rt.name as room_name, rt.base_price_per_hour, rt.capacity
    FROM properties p
    JOIN room_types rt ON rt.property_id = p.id
    WHERE p.id = ? AND rt.id = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'ii', $property_id, $room_type_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) === 0) {
    header('Location: /Rentify/index.php');
    exit();
}

$booking_data = mysqli_fetch_assoc($result);

// Store booking details in session for after login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $check_in = $_POST['check_in_time'] ?? '';
    $check_out = $_POST['check_out_time'] ?? '';
    $guests = (int)($_POST['guests'] ?? 1);
    $vehicle_needed = isset($_POST['vehicle_needed']);
    $vehicle_type = $_POST['vehicle_type'] ?? '';
    
    // Validate times
    if (empty($check_in) || empty($check_out)) {
        $error = 'Please select check-in and check-out times';
    } else {
        $start = strtotime($check_in);
        $end = strtotime($check_out);
        $hours = ($end - $start) / 3600;
        
        if ($hours < 2) {
            $error = 'Minimum booking is 2 hours';
        } elseif ($hours > 24) {
            $error = 'Maximum booking is 24 hours';
        } else {
            // Calculate pricing
            $room_price = $hours * $booking_data['base_price_per_hour'];
            $vehicle_price = 0;
            
            if ($vehicle_needed) {
                $vehicle_price = $vehicle_type === 'car' ? 200 : 100;
            }
            
            $total_price = $room_price + $vehicle_price;
            
            // Store in session - Available for both guests and logged-in users
            $_SESSION['pending_booking'] = [
                'property_id' => $property_id,
                'room_type_id' => $room_type_id,
                'check_in_time' => $check_in,
                'check_out_time' => $check_out,
                'total_hours' => $hours,
                'guests' => $guests,
                'vehicle_needed' => $vehicle_needed,
                'vehicle_type' => $vehicle_type,
                'vehicle_price' => $vehicle_price,
                'room_price' => $room_price,
                'total_price' => $total_price
            ];
            
            // Check if user is logged in
            if (isset($_SESSION['user_id'])) {
                // Already logged in - go straight to confirmation
                header('Location: /Rentify/bookings/confirm.php');
                exit();
            } else {
                // Not logged in - redirect to login with return URL
                // The login page will redirect back to confirm.php after successful login
                header('Location: /Rentify/auth/login.php?return=bookings');
                exit();
            }
        }
    }
}

?>

<style>
    .booking-hero {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 2rem 20px;
        text-align: center;
    }
    
    .booking-container {
        max-width: 900px;
        margin: 3rem auto;
        padding: 0 20px;
    }
    
    .booking-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        overflow: hidden;
    }
    
    .booking-header {
        background: #f8f9fa;
        padding: 2rem;
        border-bottom: 1px solid #e0e0e0;
    }
    
    .booking-header h2 {
        color: #2c3e50;
        margin-bottom: 0.5rem;
    }
    
    .booking-header p {
        color: #666;
        margin: 0.3rem 0;
    }

    .guest-info {
        background: #e3f2fd;
        border-left: 4px solid #1976d2;
        padding: 1rem;
        margin-bottom: 1.5rem;
        border-radius: 4px;
    }

    .guest-info p {
        margin: 0;
        color: #1976d2;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .booking-form {
        padding: 2rem;
    }
    
    .form-section {
        margin-bottom: 2rem;
    }
    
    .form-section h3 {
        color: #2c3e50;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
    }
    
    .form-group {
        margin-bottom: 1.5rem;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        color: #2c3e50;
        font-weight: 500;
    }
    
    .form-group input,
    .form-group select {
        width: 100%;
        padding: 0.8rem;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 1rem;
    }
    
    .form-group input:focus,
    .form-group select:focus {
        outline: none;
        border-color: #667eea;
    }
    
    .checkbox-group {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 1rem;
        background: #f8f9fa;
        border-radius: 6px;
        cursor: pointer;
    }
    
    .checkbox-group input[type="checkbox"] {
        width: auto;
        cursor: pointer;
    }
    
    .checkbox-group label {
        margin: 0;
        cursor: pointer;
    }
    
    .vehicle-options {
        display: none;
        margin-top: 1rem;
        padding: 1rem;
        background: #fff3e0;
        border-radius: 6px;
    }
    
    .vehicle-options.active {
        display: block;
    }
    
    .price-summary {
        background: #f8f9fa;
        padding: 2rem;
        border-radius: 8px;
        margin-top: 2rem;
    }
    
    .price-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 1rem;
        color: #666;
    }
    
    .price-row.total {
        border-top: 2px solid #ddd;
        padding-top: 1rem;
        margin-top: 1rem;
        font-size: 1.3rem;
        font-weight: bold;
        color: #2c3e50;
    }
    
    .price-row.total .amount {
        color: #ff6b35;
    }
    
    .btn-submit {
        width: 100%;
        background: #ff6b35;
        color: white;
        padding: 1.2rem;
        border: none;
        border-radius: 8px;
        font-size: 1.1rem;
        font-weight: 600;
        cursor: pointer;
        margin-top: 1.5rem;
        transition: all 0.3s;
    }
    
    .btn-submit:hover {
        background: #ff8555;
        transform: translateY(-2px);
    }
    
    .info-box {
        background: #e3f2fd;
        border-left: 4px solid #1976d2;
        padding: 1rem;
        border-radius: 4px;
        margin-top: 1.5rem;
    }
    
    .info-box p {
        margin: 0;
        color: #1976d2;
    }
    
    .alert {
        padding: 1rem;
        border-radius: 6px;
        margin-bottom: 1rem;
    }
    
    .alert-error {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }
    
    @media (max-width: 768px) {
        .form-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="booking-hero">
    <h1><i class="fas fa-calendar-check"></i> Complete Your Booking</h1>
    <p>Just a few details and you're all set!</p>
</div>

<div class="booking-container">
    <div class="booking-card">
        <div class="booking-header">
            <h2><?php echo htmlspecialchars($booking_data['property_name']); ?></h2>
            <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($booking_data['address']); ?></p>
            <p><i class="fas fa-door-open"></i> <?php echo htmlspecialchars($booking_data['room_name']); ?></p>
            <p><strong>৳<?php echo number_format($booking_data['base_price_per_hour'], 0); ?></strong> per hour</p>
        </div>
        
        <form method="POST" class="booking-form" id="bookingForm">
            <?php if (!isset($_SESSION['user_id'])): ?>
                <div class="guest-info">
                    <p>
                        <i class="fas fa-user-circle"></i>
                        <strong>Browsing as guest.</strong> Configure your booking below, and we'll ask you to login or create an account before final confirmation.
                    </p>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <!-- Booking Details -->
            <div class="form-section">
                <h3><i class="fas fa-clock"></i> Booking Time</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="check_in_time">Check-in Time *</label>
                        <input type="datetime-local" 
                               id="check_in_time" 
                               name="check_in_time" 
                               required
                               min="<?php echo date('Y-m-d\TH:i'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="check_out_time">Check-out Time *</label>
                        <input type="datetime-local" 
                               id="check_out_time" 
                               name="check_out_time" 
                               required
                               min="<?php echo date('Y-m-d\TH:i'); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="guests">Number of Guests (Max: <?php echo $booking_data['capacity']; ?>)</label>
                    <select id="guests" name="guests" required>
                        <?php for ($i = 1; $i <= $booking_data['capacity']; $i++): ?>
                            <option value="<?php echo $i; ?>"><?php echo $i; ?> Guest<?php echo $i > 1 ? 's' : ''; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            
            <!-- Vehicle Service -->
            <div class="form-section">
                <h3><i class="fas fa-car"></i> Transportation (Optional)</h3>
                
                <div class="checkbox-group" onclick="toggleVehicle()">
                    <input type="checkbox" id="vehicle_needed" name="vehicle_needed">
                    <label for="vehicle_needed">
                        <strong>I need pick-up service</strong><br>
                        <small>We'll arrange a vehicle to pick you up and drop you at the property</small>
                    </label>
                </div>
                
                <div class="vehicle-options" id="vehicleOptions">
                    <div class="form-group">
                        <label for="vehicle_type">Select Vehicle Type</label>
                        <select id="vehicle_type" name="vehicle_type">
                            <option value="motorbike">Motorbike - ৳100</option>
                            <option value="car">Car / Sedan - ৳200</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Price Summary -->
            <div class="price-summary">
                <h3 style="margin-bottom: 1rem;">Price Summary</h3>
                <div class="price-row">
                    <span>Room Rate</span>
                    <span id="roomRate">৳0</span>
                </div>
                <div class="price-row">
                    <span>Duration</span>
                    <span id="duration">0 hours</span>
                </div>
                <div class="price-row" id="vehicleRow" style="display: none;">
                    <span>Vehicle Service</span>
                    <span id="vehicleRate">৳0</span>
                </div>
                <div class="price-row total">
                    <span>Total Amount</span>
                    <span class="amount" id="totalAmount">৳0</span>
                </div>
            </div>
            
            <div class="info-box">
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <p><i class="fas fa-info-circle"></i> You'll be asked to login or create an account before final confirmation</p>
                <?php else: ?>
                    <p><i class="fas fa-info-circle"></i> Click continue to review and confirm your booking</p>
                <?php endif; ?>
            </div>
            
            <button type="submit" class="btn-submit">
                <i class="fas fa-arrow-right"></i> Continue to Checkout
            </button>
        </form>
    </div>
</div>

<script>
    const basePrice = <?php echo $booking_data['base_price_per_hour']; ?>;
    const checkInInput = document.getElementById('check_in_time');
    const checkOutInput = document.getElementById('check_out_time');
    const vehicleCheckbox = document.getElementById('vehicle_needed');
    const vehicleTypeSelect = document.getElementById('vehicle_type');
    
    function toggleVehicle() {
        vehicleCheckbox.checked = !vehicleCheckbox.checked;
        const options = document.getElementById('vehicleOptions');
        options.classList.toggle('active', vehicleCheckbox.checked);
        calculatePrice();
    }
    
    function calculatePrice() {
        const checkIn = new Date(checkInInput.value);
        const checkOut = new Date(checkOutInput.value);
        
        if (checkIn && checkOut && checkOut > checkIn) {
            const hours = (checkOut - checkIn) / (1000 * 60 * 60);
            const roomTotal = hours * basePrice;
            
            document.getElementById('duration').textContent = hours.toFixed(1) + ' hours';
            document.getElementById('roomRate').textContent = '৳' + roomTotal.toFixed(0);
            
            let vehiclePrice = 0;
            const vehicleRow = document.getElementById('vehicleRow');
            
            if (vehicleCheckbox.checked) {
                vehiclePrice = vehicleTypeSelect.value === 'car' ? 200 : 100;
                vehicleRow.style.display = 'flex';
                document.getElementById('vehicleRate').textContent = '৳' + vehiclePrice;
            } else {
                vehicleRow.style.display = 'none';
            }
            
            const total = roomTotal + vehiclePrice;
            document.getElementById('totalAmount').textContent = '৳' + total.toFixed(0);
        }
    }
    
    checkInInput.addEventListener('change', calculatePrice);
    checkOutInput.addEventListener('change', calculatePrice);
    vehicleCheckbox.addEventListener('change', calculatePrice);
    vehicleTypeSelect.addEventListener('change', calculatePrice);
    
    // Set minimum check-out time when check-in changes
    checkInInput.addEventListener('change', function() {
        const checkIn = new Date(this.value);
        checkIn.setHours(checkIn.getHours() + 2); // Minimum 2 hours
        checkOutInput.min = checkIn.toISOString().slice(0, 16);
    });
</script>

<?php include '../includes/footer.php'; ?>