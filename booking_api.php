<?php
// booking_api.php - Place in C:\xampp\htdocs\PARKING\
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

$bookingsFile = 'bookings.ini';
$slotsFile    = 'slots.ini';

if ($action === 'confirm_booking') {
    $name      = $input['name']      ?? '';
    $phone     = $input['phone']     ?? '';
    $vehicle   = $input['vehicle']   ?? '';
    $slot      = $input['slot']      ?? '';
    $hours     = $input['hours']     ?? 1;
    $amount    = $input['amount']    ?? 0;
    $paymentId = $input['paymentId'] ?? '';

    // Generate ticket ID
    $ticketId = 'TKT-' . strtoupper(substr(md5(uniqid()), 0, 6));

    // Save booking
    $bookings = [];
    if (file_exists($bookingsFile)) {
        $bookings = parse_ini_file($bookingsFile, true);
    }

    $bookings[$ticketId] = [
        'ticket_id'  => $ticketId,
        'slot'       => $slot,
        'name'       => $name,
        'phone'      => $phone,
        'vehicle'    => $vehicle,
        'hours'      => $hours,
        'amount'     => $amount,
        'payment_id' => $paymentId,
        'booked_at'  => date('Y-m-d H:i:s'),
        'status'     => 'confirmed'
    ];

    // Write bookings.ini
    $content = '';
    foreach ($bookings as $key => $booking) {
        $content .= "[$key]\n";
        foreach ($booking as $k => $v) {
            $content .= "$k = \"$v\"\n";
        }
        $content .= "\n";
    }
    file_put_contents($bookingsFile, $content);

    // Update slot status
    if (file_exists($slotsFile)) {
        $slots = parse_ini_file($slotsFile, true);
        $slotKey = "slot_$slot";
        if (isset($slots[$slotKey])) {
            $slots[$slotKey]['status']     = 'occupied';
            $slots[$slotKey]['vehicle_id'] = $vehicle;
            $slots[$slotKey]['entry_time'] = date('Y-m-d H:i:s');

            $slotContent = '';
            foreach ($slots as $k => $s) {
                $slotContent .= "[$k]\n";
                foreach ($s as $sk => $sv) {
                    $slotContent .= "$sk = \"$sv\"\n";
                }
                $slotContent .= "\n";
            }
            file_put_contents($slotsFile, $slotContent);
        }
    }

    echo json_encode([
        'success'   => true,
        'ticket_id' => $ticketId,
        'message'   => 'Booking confirmed'
    ]);

} elseif ($action === 'get_bookings') {
    $bookings = [];
    if (file_exists($bookingsFile)) {
        $bookings = parse_ini_file($bookingsFile, true);
    }
    echo json_encode(['success' => true, 'bookings' => $bookings]);

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>
