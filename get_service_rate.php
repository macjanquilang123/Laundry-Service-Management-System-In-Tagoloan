<?php
// get_service_rate.php
header('Content-Type: application/json');

// *** REPLACE THIS WITH YOUR ACTUAL DATABASE CONNECTION DETAILS ***
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "laundry_db";

// Connect to the database
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => "Connection failed: " . $conn->connect_error]);
    exit();
}

$service_id = $_POST['service_id'] ?? '';

if (empty($service_id) || !is_numeric($service_id)) {
    echo json_encode(['success' => false, 'message' => 'Invalid Service ID.']);
    exit();
}

// Prepare statement to fetch rate and unit based on Service ID
// Assuming you have a 'services' table with columns: id, rate, unit (e.g., 'kg' or 'pcs')
$stmt = $conn->prepare("SELECT rate, unit FROM services WHERE id = ?");
$stmt->bind_param("i", $service_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo json_encode([
        'success' => true,
        'rate' => $row['rate'],
        'unit' => $row['unit']
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Service not found.']);
}

$stmt->close();
$conn->close();
?>