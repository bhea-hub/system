<?php
// Start session and check if user is logged in
session_start();
if (!isset($_SESSION['employee_no'])) {
    header("Location: Login.php");
    exit();
}

// Database configuration
$host = 'localhost';
$dbname = 'employee_managements';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Get employee data and benefits information
$employee_no = $_SESSION['employee_no'];
$employee = null;
$benefits_data = [
    'sss' => [],
    'philhealth' => [],
    'pagibig' => []
];

// Yazaki Torres company information
$company_info = [
    'name' => 'YAZAKI TORRES MANUFACTURING INC.',
    'address' => 'Yazaki Torres Manufacturing, Inc.',
    'contact' => 'Yazaki Torres Manufacturing Incorporated'
];

try {
    // Get employee basic info
    $stmt = $pdo->prepare("SELECT * FROM employees WHERE employee_no = ?");
    $stmt->execute([$employee_no]);
    $employee = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($employee) {
        // Get benefits data from payroll_records
        $stmt = $pdo->prepare("
            SELECT 
                week_period,
                sss,
                philhealth,
                pagibig,
                created_at
            FROM payroll_records 
            WHERE employee_no = ? 
            ORDER BY created_at DESC
        ");
        $stmt->execute([$employee_no]);
        $payroll_records = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Process benefits data
        foreach ($payroll_records as $record) {
            // Extract year and month from week_period
            preg_match('/(\d{4})[^\d]*(\d{1,2})/', $record['week_period'], $matches);
            $year = $matches[1] ?? date('Y');
            $month = $matches[2] ?? date('m');

            // SSS data
            if ($record['sss'] > 0) {
                $benefits_data['sss'][] = [
                    'date' => $record['week_period'],
                    'amount' => floatval($record['sss']),
                    'status' => 'Paid',
                    'year' => $year,
                    'month' => intval($month)
                ];
            }

            // PhilHealth data
            if ($record['philhealth'] > 0) {
                $benefits_data['philhealth'][] = [
                    'date' => $record['week_period'],
                    'amount' => floatval($record['philhealth']),
                    'status' => 'Paid',
                    'year' => $year,
                    'month' => intval($month)
                ];
            }

            // Pag-IBIG data
            if ($record['pagibig'] > 0) {
                $benefits_data['pagibig'][] = [
                    'date' => $record['week_period'],
                    'amount' => floatval($record['pagibig']),
                    'status' => 'Paid',
                    'year' => $year,
                    'month' => intval($month)
                ];
            }
        }

        // Get available years from benefits data
        $available_years = [];
        foreach ($benefits_data as $benefit_type => $records) {
            foreach ($records as $record) {
                if (!in_array($record['year'], $available_years)) {
                    $available_years[] = $record['year'];
                }
            }
        }
        rsort($available_years);
    }
} catch(PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}

// Format currency function
function formatCurrency($amount) {
    return '₱' . number_format($amount, 2);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Benefits Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #f0f4f8 0%, #d9e2ec 100%);
            color: #e6eef8;
            line-height: 1.6;
            overflow-x: hidden;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            box-sizing: border-box;
        }

        .container {
            width: 100%;
            max-width: 380px;
            min-height: 600px;
            height: auto;
            margin: 0 auto;
            padding: 36px 30px;
            background: linear-gradient(180deg, #07132a 0%, #0b2140 100%);
            position: relative;
            box-shadow: 0 20px 60px rgba(2, 6, 23, 0.6);
            border-radius: 22px;
            color: #e6eef8;
        }

        .header {
            text-align: center;
            margin-bottom: 0.85rem;
            padding-top: 0.1rem;
        }

        .header h1 {
            font-size: 1.375rem;
            font-weight: 700;
            color: rgba(255,255,255,0.95);
            margin-top: 10px;
            margin-bottom: 20px;
            padding: 20px;
        }

        .back-button {
            display: none;
        }

        .dashboard-grid {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            margin-bottom: 0.85rem;
        }

        .benefit-card {
            background: white;
            border-radius: 16px;
            padding: 0.75rem;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            width: 95%;
            margin: 0 auto;
        }

        .benefit-card:active {
            transform: scale(0.98);
        }

        .benefit-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
        }

        .benefit-card.sss {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            border-color: #3b82f6;
            margin-bottom: 10px;
        }

        .benefit-card.philhealth {
            background: linear-gradient(135deg, #fecaca 0%, #fca5a5 100%);
            border-color: #ef4444;
            margin-bottom: 10px;
        }

        .benefit-card.pagibig {
            background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);
            border-color: #22c55e;
            margin-bottom: 10px;
        }

        .card-icon {
            width: 31px;
            height: 31px;
            margin: 0 auto 0.5rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
            font-size: 18px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .sss .card-icon { color: #3b82f6; }
        .philhealth .card-icon { color: #ef4444; }
        .pagibig .card-icon { color: #22c55e; }

        .card-title {
            font-size: 1.375rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
            color: #1e293b;
        }

        .card-description {
            color: #64748b;
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .card-hint {
            color: #94a3b8;
            font-size: 0.75rem;
        }

        .history-section {
            display: none;
        }

        .history-section.active {
            display: block;
        }

        .filters {
            background: rgba(255,255,255,0.04);
            border-radius: 16px;
            padding: 0.5rem;
            margin-bottom: 0.5rem;
            box-shadow: inset 0 -6px 18px rgba(0,0,0,0.2);
            width: 95%;
            margin-left: auto;
            margin-right: auto;
        }

        .filter-row {
            display: flex;
            flex-direction: row;
            gap: 0.5rem;
            justify-content: space-between;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .filter-group label {
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 0.1rem;
            color: rgba(255,255,255,0.88);
        }

        .filter-group select {
            padding: 0.5rem 0.6rem;
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 12px;
            font-size: 0.95rem;
            background: rgba(255,255,255,0.03);
            color: rgba(255,255,255,0.92);
            font-weight: 600;
            width: 100%;
            -webkit-appearance: none;
            appearance: none;
        }

        /* Make dropdown option items readable on light popup backgrounds while keeping closed select text light */
        .filter-group select option {
            color: #07132a; /* dark navy text for options */
            background: #ffffff; /* white background for options */
        }

        .filter-group select:focus {
            outline: none;
            border-color: rgba(99,102,241,0.9);
            box-shadow: 0 8px 20px rgba(2,6,23,0.6);
        }

        .table-container {
            background: rgba(255,255,255,0.03);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 12px 36px rgba(2,6,23,0.45);
            margin-bottom: 0.5rem;
            width: 95%;
            margin-left: auto;
            margin-right: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.75rem;
        }

        .table th {
            background: transparent;
            padding: 0.5rem 0.6rem;
            text-align: left;
            font-weight: 700;
            font-size: 0.8rem;
            border-bottom: 1px solid rgba(255,255,255,0.04);
            color: rgba(255,255,255,0.82);
        }

        .table td {
            padding: 0.45rem 0.6rem;
            border-bottom: 1px solid rgba(255,255,255,0.03);
            font-size: 0.8rem;
            color: rgba(255,255,255,0.9);
        }

        .table tr:hover {
            background: rgba(255,255,255,0.02);
        }

        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .status-paid {
            background: #dcfce7;
            color: #166534;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }


        .no-data {
            text-align: center;
            padding: 2rem 1rem;
            color: #64748b;
            font-style: italic;
        }

        /* Mobile phone specific optimizations */
        @media (max-width: 480px) {
            .container {
                width: 100vw;
                max-width: 100vw;
                min-height: 100vh;
                height: 100vh;
                border-radius: 0;
                margin: 0;
                box-shadow: none;
                padding: 0.1rem 0.1rem 0.5rem 0.1rem;
            }

            .benefit-card,
            .filters,
            .table-container,
            .download-btn {
                width: 92%;
            }

            .filter-row {
                flex-direction: column;
                gap: 0.25rem;
            }
        }

        /* Prevent zoom on input focus */
        @media (max-width: 768px) {
            select {
                font-size: 16px;
            }
        }

        /* Back arrow button */
        .back-arrow-btn {
            position: absolute;
            top: 14px;
            left: 14px;
            z-index: 60;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(255,255,255,0.06);
            border-radius: 10px;
            transition: transform 0.15s, background 0.15s, color 0.15s;
            width: 44px;
            height: 44px;
            cursor: pointer;
            padding: 0;
            color: #e6eef9;
            box-shadow: 0 8px 20px rgba(2,6,23,0.25);
        }

        .back-arrow-btn:hover {
            transform: translateY(-2px);
            background: rgba(255,255,255,0.1);
            color: #ffffff;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Back Arrow -->
        <a href="Dashboard.php" id="back-arrow-link" class="back-arrow-btn">
            &#8592;
        </a>
        <!-- Dashboard Section -->
        <div id="dashboard" class="dashboard-section">
            <div class="header">
                <h1>Benefits Dashboard</h1>
            </div>

            <div class="dashboard-grid">
                <div class="benefit-card sss" onclick="showHistory('sss')">
                    <div class="card-icon">🛡️</div>
                    <div class="card-title">SSS</div>
                    <div class="card-description">Social Security System</div>
                    <div class="card-hint">Tap to view contribution history</div>
                </div>

                <div class="benefit-card philhealth" onclick="showHistory('philhealth')">
                    <div class="card-icon">❤️</div>
                    <div class="card-title">PhilHealth</div>
                    <div class="card-description">Philippine Health Insurance</div>
                    <div class="card-hint">Tap to view contribution history</div>
                </div>

                <div class="benefit-card pagibig" onclick="showHistory('pagibig')">
                    <div class="card-icon">🏠</div>
                    <div class="card-title">Pag-IBIG</div>
                    <div class="card-description">Home Development Mutual Fund</div>
                    <div class="card-hint">Tap to view contribution history</div>
                </div>
            </div>
        </div>

        <!-- History Section -->
        <div id="history" class="history-section">
            <div class="header">
                <h1 id="historyTitle">Contribution History</h1>
            </div>

            <div class="filters">
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="yearFilter">Year</label>
                        <select id="yearFilter" onchange="filterData()">
                            <option value="">All Years</option>
                            <?php if (isset($available_years)): ?>
                                <?php foreach ($available_years as $year): ?>
                                    <option value="<?php echo $year; ?>"><?php echo $year; ?></option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="2025">2025</option>
                                <option value="2024">2024</option>
                                <option value="2023">2023</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="monthFilter">Month</label>
                        <select id="monthFilter" onchange="filterData()">
                            <option value="">All Months</option>
                            <option value="1">January</option>
                            <option value="2">February</option>
                            <option value="3">March</option>
                            <option value="4">April</option>
                            <option value="5">May</option>
                            <option value="6">June</option>
                            <option value="7">July</option>
                            <option value="8">August</option>
                            <option value="9">September</option>
                            <option value="10">October</option>
                            <option value="11">November</option>
                            <option value="12">December</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <!-- Data will be populated by JavaScript -->
                    </tbody>
                </table>
    </div>

    <!-- Add jsPDF libraries -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>

    <script>
        // Convert PHP data to JavaScript
        const benefitsData = <?php echo json_encode($benefits_data); ?>;
        const companyInfo = <?php echo json_encode($company_info); ?>;
        let currentBenefit = '';
        let allData = [];
        let filteredData = [];

        // Format date for mobile
        function formatDate(dateString) {
            try {
                const date = new Date(dateString);
                if (isNaN(date.getTime())) {
                    return dateString;
                }
                return date.toLocaleDateString('en-US', {
                    month: 'short',
                    day: 'numeric',
                    year: '2-digit'
                });
            } catch (e) {
                return dateString;
            }
        }

        // Format currency with peso sign
        function formatCurrency(amount) {
            return '₱' + numberFormat(amount);
        }

        // Format number with commas and 2 decimal places
        function numberFormat(amount) {
            return amount.toLocaleString('en-PH', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        // Format currency for PDF (with proper peso sign)
        function formatCurrencyForPDF(amount) {
            return '₱' + numberFormat(amount);
        }

        // Show dashboard
        function showDashboard() {
            document.getElementById('dashboard').style.display = 'block';
            document.getElementById('history').classList.remove('active');
            
            const backArrow = document.getElementById('back-arrow-link');
            backArrow.setAttribute('href', 'Dashboard.php');
            backArrow.onclick = null;
        }

        // Show history for specific benefit
        function showHistory(benefitType) {
            currentBenefit = benefitType;
            
            const titles = {
                'sss': 'SSS Contribution History',
                'philhealth': 'PhilHealth Contribution History',
                'pagibig': 'Pag-IBIG Contribution History'
            };
            document.getElementById('historyTitle').textContent = titles[benefitType];

            document.getElementById('dashboard').style.display = 'none';
            document.getElementById('history').classList.add('active');
            
            const backArrow = document.getElementById('back-arrow-link');
            backArrow.removeAttribute('href');
            backArrow.onclick = function(e) {
                e.preventDefault();
                showDashboard();
            };

            allData = benefitsData[benefitType] || [];
            filterData();
        }

        // Filter data based on selected filters
        function filterData() {
            const year = document.getElementById('yearFilter').value;
            const month = document.getElementById('monthFilter').value;

            filteredData = [...allData];

            if (year) {
                filteredData = filteredData.filter(item => item.year == year);
            }

            if (month) {
                filteredData = filteredData.filter(item => item.month == parseInt(month));
            }

            filteredData.sort((a, b) => new Date(b.date) - new Date(a.date));
            displayData();
        }

        // Display data in table
        function displayData() {
            const tableBody = document.getElementById('tableBody');
            
            if (filteredData.length === 0) {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="3" class="no-data">
                            No contribution records found for selected filters
                        </td>
                    </tr>
                `;
                return;
            }

            tableBody.innerHTML = filteredData.map(item => `
                <tr>
                    <td>${formatDate(item.date)}</td>
                    <td>${formatCurrency(item.amount)}</td>
                    <td>
                        <span class="status-badge ${item.status === 'Paid' ? 'status-paid' : 'status-pending'}">
                            ${item.status}
                        </span>
                    </td>
                </tr>
            `).join('');
        }

        // Helper function to get month name
        function getMonthName(monthNumber) {
            const months = [
                'January', 'February', 'March', 'April', 'May', 'June',
                'July', 'August', 'September', 'October', 'November', 'December'
            ];
            return months[monthNumber - 1] || '';
        }

        // Initialize the app
        document.addEventListener('DOMContentLoaded', function() {
            showDashboard();
        });

        // Prevent zoom on double tap
        let lastTouchEnd = 0;
        document.addEventListener('touchend', function (event) {
            const now = (new Date()).getTime();
            if (now - lastTouchEnd <= 300) {
                event.preventDefault();
            }
            lastTouchEnd = now;
        }, false);
    </script>
</body>
</html>