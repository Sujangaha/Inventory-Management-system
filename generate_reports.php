<?php
require_once './includes/config.php';
require_once './includes/db.php';
require_once './includes/functions.php';
// require_once './includes/admin_header.php';

$conn = connectDB();
session_start();
// if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
//     header('Location: /auth/login.php');
//     exit();
// }


// Function to get report data
function getReportData($conn, $reportType, $startDate, $endDate) {
    switch ($reportType) {
        case 'maintenance':
            $sql = "SELECT r.id, p.name as product_name, 
                          r.last_replacement_date, r.next_replacement_date, 
                          DATEDIFF(r.next_replacement_date, CURDATE()) as days_remaining,
                          r.status, r.notes
                   FROM replacement_schedule r
                   JOIN products p ON r.product_id = p.id
                   WHERE r.next_replacement_date BETWEEN ? AND ?
                   ORDER BY r.next_replacement_date ASC";
            break;
        case 'damaged':
            $sql = "SELECT d.id, p.name as product_name, d.quantity, 
                          d.damage_type, d.damage_date, d.status,
                          d.description, u.username as reported_by
                   FROM damaged_items d
                   JOIN products p ON d.product_id = p.id
                   JOIN users u ON d.reported_by = u.id
                   WHERE d.damage_date BETWEEN ? AND ?
                   ORDER BY d.damage_date DESC";
            break;
        case 'inventory':
            $sql = "SELECT p.id, p.name, p.quantity, 
                          CASE 
                            WHEN p.quantity <= 10 THEN 'Low Stock'
                            WHEN p.quantity = 0 THEN 'Out of Stock'
                            ELSE 'In Stock'
                          END as stock_status,
                          c.name as category
                   FROM products p 
                   LEFT JOIN categories c ON p.category_id = c.id 
                   ORDER BY p.quantity ASC";
            break;
        default:
            return array();
    }

    $stmt = $conn->prepare($sql);
    
    if ($reportType !== 'inventory') {
        $stmt->bind_param("ss", $startDate, $endDate);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Get report parameters
$reportType = isset($_GET['type']) ? $_GET['type'] : 'maintenance';
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d', strtotime('+30 days'));

// Get report data
$reportData = getReportData($conn, $reportType, $startDate, $endDate);

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ucfirst($reportType); ?> Report</title>
    <style>
       body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f0f0f0;
        }
        h1, h2 {
            color: #2c3e50;
            text-align: center;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            background-color: #fff;
            box-shadow: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        th {
            background-color: #3498db;
            color: #fff;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .report-info {
            margin-bottom: 20px;
            background-color: #fff;
            padding: 15px;
            border-radius: 5px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
        }
        .report-info p {
            margin: 5px 0;
        }
        .no-print {
            background-color: #fff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
            margin-bottom: 20px;
        }
        form {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: center;
        }
        label {
            font-weight: bold;
            margin-right: 5px;
        }
        select, input[type="date"] {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        a{
            text-decoration:none;
            color:white;
        }
        button {
            background-color: #3498db;
            color: #fff;
            border: none;
            padding: 10px 15px;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        button:hover {
            background-color: #2980b9;
        }
        @media print {
            body {
                max-width: none;
                background-color: #fff;
            }
            .no-print {
                display: none;
            }
            table {
                box-shadow: none;
            }
            .report-info {
                box-shadow: none;
            }
        }
        /* Add specific styles for status badges */
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.9em;
            font-weight: bold;
        }
        .overdue { background: #ff4444; color: white; }
        .upcoming { background: #ffbb33; color: black; }
        .completed { background: #00C851; color: white; }
        .low-stock { background: #ffbb33; color: black; }
        .out-stock { background: #ff4444; color: white; }
        .in-stock { background: #00C851; color: white; }
    </style>
</head>
<body>
    <div class="no-print">
    <button type="submit" > <a href = "./admin/dashboard.php">Back to Home</a></button>
        <h2>Generate Report</h2>
        <form action="" method="get">
            <label for="type">Report Type:</label>
            <select name="type" id="type">
                <option value="maintenance" <?php echo $reportType === 'maintenance' ? 'selected' : ''; ?>>Maintenance Schedule</option>
                <option value="damaged" <?php echo $reportType === 'damaged' ? 'selected' : ''; ?>>Damaged Items</option>
                <option value="inventory" <?php echo $reportType === 'inventory' ? 'selected' : ''; ?>>Inventory Status</option>
            </select>
            
            <?php if ($reportType !== 'inventory'): ?>
                <label for="start_date">Start Date:</label>
                <input type="date" name="start_date" id="start_date" value="<?php echo $startDate; ?>">
                
                <label for="end_date">End Date:</label>
                <input type="date" name="end_date" id="end_date" value="<?php echo $endDate; ?>">
            <?php endif; ?>
            
            <button type="submit">Generate Report</button>
        </form>
        <button onclick="window.print()">Print Report</button>
    </div>

    <h1><?php echo ucfirst($reportType); ?> Report</h1>
    
    <div class="report-info">
        <p><strong>Report Type:</strong> <?php echo ucfirst($reportType); ?></p>
        <?php if ($reportType !== 'inventory'): ?>
            <p><strong>Date Range:</strong> <?php echo $startDate; ?> to <?php echo $endDate; ?></p>
        <?php endif; ?>
        <p><strong>Generated on:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <?php
                if (!empty($reportData)) {
                    foreach (array_keys($reportData[0]) as $header) {
                        echo "<th>" . ucwords(str_replace('_', ' ', $header)) . "</th>";
                    }
                }
                ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reportData as $row): ?>
                <tr>
                    <?php foreach ($row as $key => $value): ?>
                        <td>
                            <?php
                            if ($key === 'status' || $key === 'stock_status') {
                                $class = strtolower(str_replace(' ', '-', $value));
                                echo "<span class='status-badge {$class}'>" . htmlspecialchars($value) . "</span>";
                            } else {
                                echo htmlspecialchars($value);
                            }
                            ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>