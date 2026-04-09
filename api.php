<?php
// This file receives updates from ESP8266 IR sensors
// No authentication needed for IoT devices

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$slotId = $_GET['slot_id'] ?? '';
$vehicleId = $_GET['vehicle_id'] ?? '';
$status = $_GET['status'] ?? '';

$slotsFile = 'slots.ini';

// Load current slots
if (file_exists($slotsFile)) {
    $slots = parse_ini_file($slotsFile, true);
} else {
    die(json_encode(['success' => false, 'message' => 'Slots file not found']));
}

if ($action === 'update_slot') {
    // Update a specific slot
    $key = "slot_$slotId";
    
    if (isset($slots[$key])) {
        $slots[$key]['status'] = $status;
        $slots[$key]['vehicle_id'] = $vehicleId;
        
        if ($status === 'occupied') {
            $slots[$key]['entry_time'] = date('Y-m-d H:i:s');
        } else {
            $slots[$key]['entry_time'] = '';
        }
        
        // Save updated slots
        saveSlots($slots);
        
        echo json_encode([
            'success' => true,
            'message' => "Slot $slotId updated to $status",
            'slot' => $slots[$key]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Slot not found']);
    }
} elseif ($action === 'get_slots') {
    // Return all slots as JSON
    echo json_encode([
        'success' => true,
        'slots' => $slots,
        'total' => count($slots),
        'occupied' => countOccupied($slots),
        'empty' => count($slots) - countOccupied($slots)
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function saveSlots($slots) {
    $content = '';
    foreach ($slots as $key => $slot) {
        $content .= "[$key]\n";
        foreach ($slot as $k => $v) {
            $content .= "$k = \"$v\"\n";
        }
        $content .= "\n";
    }
    file_put_contents('slots.ini', $content);
}

function countOccupied($slots) {
    $count = 0;
    foreach ($slots as $slot) {
        if ($slot['status'] === 'occupied') {
            $count++;
        }
    }
    return $count;
}
?>
