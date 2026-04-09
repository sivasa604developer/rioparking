<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: index.php');
    exit;
}

// Load parking slots from INI file
$slotsFile = 'slots.ini';
$slots = [];

if (file_exists($slotsFile)) {
    $slots = parse_ini_file($slotsFile, true);
} else {
    // Create default slots if file doesn't exist
    $defaultSlots = [];
    for ($i = 1; $i <= 10; $i++) {
        $defaultSlots["slot_$i"] = [
            'number' => $i,
            'status' => 'empty',
            'vehicle_id' => '',
            'entry_time' => '',
            'price_per_hour' => 50
        ];
    }
    $slots = $defaultSlots;
    saveSlots($slots);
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

// Get statistics
$totalSlots = count($slots);
$occupiedSlots = 0;
$emptySlots = 0;

foreach ($slots as $slot) {
    if ($slot['status'] === 'occupied') {
        $occupiedSlots++;
    } else {
        $emptySlots++;
    }
}

$occupancyPercent = $totalSlots > 0 ? round(($occupiedSlots / $totalSlots) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Parking - Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            color: #333;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .header-info {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid white;
            padding: 8px 16px;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            font-size: 14px;
        }
        
        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            text-align: center;
        }
        
        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 5px;
        }
        
        .stat-percent {
            font-size: 12px;
            color: #999;
        }
        
        .slots-section h2 {
            margin-bottom: 20px;
            color: #333;
            font-size: 20px;
        }
        
        .slots-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .slot-card {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }
        
        .slot-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .slot-card.occupied {
            background: #fff3cd;
            border-color: #ffc107;
        }
        
        .slot-card.empty {
            background: #d4edda;
            border-color: #28a745;
        }
        
        .slot-number {
            font-size: 24px;
            font-weight: bold;
            color: #333;
            margin-bottom: 8px;
        }
        
        .slot-status {
            font-size: 12px;
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 1px;
            padding: 6px 10px;
            border-radius: 4px;
            display: inline-block;
        }
        
        .slot-card.occupied .slot-status {
            background: #ffc107;
            color: #333;
        }
        
        .slot-card.empty .slot-status {
            background: #28a745;
            color: white;
        }
        
        .refresh-info {
            text-align: center;
            color: #999;
            font-size: 12px;
            padding: 10px;
            margin-top: 20px;
            border-top: 1px solid #e0e0e0;
        }
        
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .slots-grid {
                grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>🅿️ Smart Parking Dashboard</h1>
            <div class="header-info">
                <div class="user-info">
                    👤 <?php echo htmlspecialchars($_SESSION['username']); ?>
                </div>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Slots</h3>
                <div class="stat-number"><?php echo $totalSlots; ?></div>
            </div>
            
            <div class="stat-card">
                <h3>Occupied</h3>
                <div class="stat-number"><?php echo $occupiedSlots; ?></div>
            </div>
            
            <div class="stat-card">
                <h3>Available</h3>
                <div class="stat-number"><?php echo $emptySlots; ?></div>
            </div>
            
            <div class="stat-card">
                <h3>Occupancy Rate</h3>
                <div class="stat-number"><?php echo $occupancyPercent; ?>%</div>
            </div>
        </div>
        
        <!-- Parking Slots -->
        <div class="slots-section">
            <h2>Parking Slots Status</h2>
            <div class="slots-grid">
                <?php foreach ($slots as $key => $slot): ?>
                    <div class="slot-card <?php echo $slot['status']; ?>" title="Slot <?php echo $slot['number']; ?>">
                        <div class="slot-number">
                            <?php echo $slot['number']; ?>
                        </div>
                        <div class="slot-status">
                            <?php echo ucfirst($slot['status']); ?>
                        </div>
                        <?php if ($slot['status'] === 'occupied' && !empty($slot['vehicle_id'])): ?>
                            <div style="font-size: 11px; margin-top: 8px; color: #666;">
                                🚗 <?php echo htmlspecialchars($slot['vehicle_id']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="refresh-info">
            ⟳ Auto-refreshing every 3 seconds
        </div>
    </div>
    
    <script>
        // Auto-refresh the page every 3 seconds
        setTimeout(() => {
            location.reload();
        }, 3000);
    </script>
</body>
</html>
