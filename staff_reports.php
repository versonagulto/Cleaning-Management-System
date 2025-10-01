<?php
session_start();
require 'db.php';  // Your PDO connection

// Fetch all staff for dropdown
$stmt = $pdo->query("SELECT id, name FROM staff ORDER BY name ASC");
$staffList = $stmt->fetchAll(PDO::FETCH_ASSOC);

$selectedStaffId = isset($_GET['staff_id']) ? (int)$_GET['staff_id'] : 0;

// Prepare variables for totals and bookings/visits
$totalHours = 0;
$totalAmount = 0;
$bookings = [];
$contractVisits = [];

if ($selectedStaffId > 0) {
    // Calculate totals for regular bookings
    $stmt = $pdo->prepare("
        SELECT 
          SUM(TIMESTAMPDIFF(MINUTE, start_time, end_time))/60 AS total_hours,
          SUM((TIMESTAMPDIFF(MINUTE, start_time, end_time))/60 * s.price) AS total_amount
        FROM bookings b
        JOIN services s ON b.service_id = s.id
        WHERE b.assigned_staff_id = :staff_id
    ");
    $stmt->execute(['staff_id' => $selectedStaffId]);
    $regularTotals = $stmt->fetch(PDO::FETCH_ASSOC);

    // Calculate totals for contract visits
    $stmt = $pdo->prepare("
        SELECT 
          SUM(TIMESTAMPDIFF(MINUTE, cv.start_time, cv.end_time))/60 AS total_hours,
          SUM((TIMESTAMPDIFF(MINUTE, cv.start_time, cv.end_time))/60 * cb.rate_per_hour) AS total_amount
        FROM contract_visits cv
        JOIN contract_bookings cb ON cv.contract_id = cb.id
        JOIN contract_staff cs ON cb.id = cs.contract_id
        WHERE cs.staff_id = :staff_id
    ");
    $stmt->execute(['staff_id' => $selectedStaffId]);
    $contractTotals = $stmt->fetch(PDO::FETCH_ASSOC);

    // Sum totals safely
    $totalHours = (float)($regularTotals['total_hours'] ?? 0) + (float)($contractTotals['total_hours'] ?? 0);
    $totalAmount = (float)($regularTotals['total_amount'] ?? 0) + (float)($contractTotals['total_amount'] ?? 0);

    // Fetch regular bookings assigned to staff
    $stmt = $pdo->prepare("
        SELECT b.*, c.name AS customer_name, s.name AS service_name, s.price AS service_price
        FROM bookings b
        JOIN customers c ON b.customer_id = c.id
        JOIN services s ON b.service_id = s.id
        WHERE b.assigned_staff_id = :staff_id
        ORDER BY b.booking_date DESC, b.start_time DESC
    ");
    $stmt->execute(['staff_id' => $selectedStaffId]);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch contract visits assigned to staff via contract_staff
    $stmt = $pdo->prepare("
        SELECT cv.*, cb.rate_per_hour, c.name AS customer_name, s.name AS service_name
        FROM contract_visits cv
        JOIN contract_bookings cb ON cv.contract_id = cb.id
        JOIN customers c ON cb.customer_id = c.id
        JOIN services s ON cb.service_id = s.id
        JOIN contract_staff cs ON cb.id = cs.contract_id
        WHERE cs.staff_id = :staff_id
        ORDER BY cv.visit_date DESC
    ");
    $stmt->execute(['staff_id' => $selectedStaffId]);
    $contractVisits = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Staff Work Report</title>
<style>
    /* Reset & base */
    *, *::before, *::after {
        box-sizing: border-box;
    }
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        max-width: 960px;
        margin: 2rem auto;
        padding: 0 1rem;
        background: #fff;
        color: #222;
        line-height: 1.6;
    }
    h1, h2 {
        color: #2c3e50;
        margin-bottom: 1rem;
        font-weight: 700;
    }
    h1 {
        font-size: 2rem;
        border-bottom: 3px solid #4a90e2;
        padding-bottom: 0.5rem;
        margin-bottom: 1rem;
    }

    /* Back button style */
    .btn-back {
        display: inline-block;
        margin-bottom: 1.5rem;
        padding: 0.5rem 1rem;
        background: #4a90e2;
        color: #fff;
        text-decoration: none;
        border-radius: 6px;
        font-weight: 600;
        transition: background-color 0.3s ease;
    }
    .btn-back:hover {
        background-color: #357ABD;
    }

    form {
        margin-bottom: 2rem;
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    label {
        font-weight: 600;
        font-size: 1rem;
        color: #444;
    }
    select {
        flex-grow: 1;
        padding: 0.5rem 0.75rem;
        font-size: 1rem;
        border-radius: 6px;
        border: 1px solid #ccc;
        transition: border-color 0.25s ease;
    }
    select:hover, select:focus {
        border-color: #4a90e2;
        outline: none;
        box-shadow: 0 0 6px rgba(74,144,226,0.4);
    }

    .btn-print {
        background-color: #4a90e2;
        color: #fff;
        border: none;
        padding: 0.6rem 1.2rem;
        border-radius: 6px;
        font-weight: 600;
        font-size: 1rem;
        cursor: pointer;
        float: right;
        margin-bottom: 1rem;
        transition: background-color 0.3s ease;
    }
    .btn-print:hover {
        background-color: #357ABD;
    }

    .summary {
        background: #f0f4f8;
        border-left: 6px solid #4a90e2;
        padding: 1rem 1.5rem;
        border-radius: 8px;
        margin-bottom: 2rem;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    }
    .summary h2 {
        margin-top: 0;
        margin-bottom: 0.75rem;
        font-weight: 700;
        font-size: 1.4rem;
        color: #1a2935;
    }
    .summary p {
        margin: 0.3rem 0;
        font-size: 1.1rem;
    }
    .summary p strong {
        color: #333;
    }

    table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0 8px;
        margin-bottom: 2rem;
        font-size: 0.95rem;
        box-shadow: 0 2px 6px rgba(0,0,0,0.08);
    }
    thead tr {
        background-color: #4a90e2;
        color: #fff;
        font-weight: 600;
        text-align: left;
        border-radius: 6px;
    }
    thead tr th {
        padding: 12px 15px;
    }
    tbody tr {
        background-color: #f9fbfd;
        transition: background-color 0.25s ease;
        box-shadow: 0 1px 2px rgba(0,0,0,0.04);
        cursor: default;
        border-radius: 6px;
        border: 1px solid #e1e8f0;
    }
    tbody tr:hover {
        background-color: #e6f0fa;
    }
    tbody tr td {
        padding: 12px 15px;
        vertical-align: middle;
        border: none;
        color: #444;
    }

    /* Contract visits table header highlight */
    table.contract-visits thead tr {
        background-color: #f9d342; /* golden yellow */
        color: #1a1a1a;
    }
    table.contract-visits tbody tr {
        background-color: #fffbe6;
    }
    table.contract-visits tbody tr:hover {
        background-color: #fff3c4;
    }

    /* Status styling */
    td.status {
        font-weight: 600;
        text-transform: capitalize;
        color: #555;
    }
    td.status.completed {
        color: #28a745;
    }
    td.status.pending {
        color: #ffc107;
    }
    td.status.cancelled, td.status.rejected {
        color: #dc3545;
    }

    /* Responsive */
    @media (max-width: 700px) {
        body {
            padding: 0 0.5rem;
        }
        form {
            flex-direction: column;
            align-items: stretch;
            gap: 0.75rem;
        }
        select {
            width: 100%;
        }
        .btn-print {
            width: 100%;
            float: none;
        }
        table, thead, tbody, th, td, tr {
            display: block;
        }
        thead tr {
            display: none;
        }
        tbody tr {
            margin-bottom: 1.25rem;
            border-radius: 8px;
            padding: 1rem;
            background-color: #f9fbfd;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        }
        tbody tr:hover {
            background-color: #e6f0fa;
        }
        tbody tr td {
            padding: 0.5rem 0;
            border: none;
            position: relative;
            padding-left: 50%;
            text-align: left;
        }
        tbody tr td::before {
            position: absolute;
            top: 50%;
            left: 15px;
            width: 45%;
            white-space: nowrap;
            font-weight: 700;
            transform: translateY(-50%);
            color: #2c3e50;
        }
        /* Label each TD */
        tbody tr td:nth-of-type(1)::before { content: "Booking Date"; }
        tbody tr td:nth-of-type(2)::before { content: "Customer"; }
        tbody tr td:nth-of-type(3)::before { content: "Service"; }
        tbody tr td:nth-of-type(4)::before { content: "Start Time"; }
        tbody tr td:nth-of-type(5)::before { content: "End Time"; }
        tbody tr td:nth-of-type(6)::before { content: "Price/hour"; }
        tbody tr td:nth-of-type(7)::before { content: "Duration (hrs)"; }
        tbody tr td:nth-of-type(8)::before { content: "Amount"; }
        tbody tr td:nth-of-type(9)::before { content: "Status"; }
    }

    /* Print Styles */
    @media print {
        body {
            max-width: 100%;
            margin: 0;
            padding: 1rem 2rem;
            color: #000;
            font-size: 11pt;
            background: none;
            box-shadow: none;
        }
        .btn-print, form, select, .btn-back {
            display: none;
        }
        table {
            box-shadow: none;
            border: 1px solid #000;
            margin-bottom: 2rem;
            font-size: 10pt;
        }
        thead tr {
            background-color: #4a90e2 !important;
            color: #fff !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        table.contract-visits thead tr {
            background-color: #f9d342 !important;
            color: #1a1a1a !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        th, td {
            border: 1px solid #000;
            padding: 6px 10px;
        }
        .summary {
            border: none;
            font-size: 12pt;
            margin-bottom: 2rem;
        }
        .print-footer {
            margin-top: 4rem;
            width: 100%;
            display: flex;
            justify-content: space-between;
            font-weight: 600;
            color: #000;
        }
        .print-footer div {
            width: 22%;
            text-align: center;
            padding-top: 10px;
            border-top: 1.5px solid #000;
            font-size: 13pt;
        }
    }

    /* Footer print area */
    .print-footer {
        display: flex;
        justify-content: space-between;
        font-weight: 600;
        color: #444;
        margin-top: 40px;
        user-select: none;
    }
    .print-footer div {
        width: 23%;
        text-align: center;
        border-top: 1.5px solid #ccc;
        padding-top: 8px;
        font-size: 1rem;
    }
</style>
<script>
    function printReport() {
        window.print();
    }
</script>
</head>
<body>

<h1>Staff Work Report</h1>

<!-- Back to Staff List button -->
<a href="staff.php" class="btn-back" aria-label="Back to Staff List">
    &larr; Back to Staff List
</a>

<form method="GET" action="">
    <label for="staff_id">Select Staff:</label>
    <select name="staff_id" id="staff_id" onchange="this.form.submit()">
        <option value="0">-- Select Staff --</option>
        <?php foreach ($staffList as $staff): ?>
            <option value="<?= $staff['id'] ?>" <?= ($staff['id'] == $selectedStaffId) ? 'selected' : '' ?>>
                <?= htmlspecialchars($staff['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</form>

<?php if ($selectedStaffId > 0): ?>
    <button class="btn-print" onclick="printReport()">Print Report</button>

    <section class="summary" aria-label="Staff Summary">
        <h2>Summary for Staff: 
            <?= htmlspecialchars($staffList[array_search($selectedStaffId, array_column($staffList, 'id'))]['name'] ?? 'Unknown') ?>
        </h2>
        <p><strong>Total Hours Worked:</strong> <?= number_format($totalHours, 2) ?> hours</p>
        <p><strong>Total Amount Earned:</strong> AED <?= number_format($totalAmount, 2) ?></p>
    </section>

    <section aria-labelledby="regular-bookings-title">
    <h2 id="regular-bookings-title">Regular Bookings</h2>
    <?php if (count($bookings) > 0): ?>
        <table role="table" aria-describedby="regular-bookings-desc">
            <thead>
                <tr>
                    <th scope="col">Booking Date</th>
                    <th scope="col">Customer</th>
                    <th scope="col">Service</th>
                    <th scope="col">Start Time</th>
                    <th scope="col">End Time</th>
                    <th scope="col">Price/hour</th>
                    <th scope="col">Duration (hrs)</th>
                    <th scope="col">Amount</th>
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $b): 
                    $durationMins = (strtotime($b['end_time']) - strtotime($b['start_time'])) / 60;
                    $durationHours = $durationMins / 60;
                    $amount = $durationHours * $b['service_price'];

                    // Normalize status class
                    $statusClass = strtolower(str_replace(' ', '-', $b['status']));
                ?>
                    <tr>
                        <td><?= htmlspecialchars($b['booking_date']) ?></td>
                        <td><?= htmlspecialchars($b['customer_name']) ?></td>
                        <td><?= htmlspecialchars($b['service_name']) ?></td>
                        <td><?= htmlspecialchars($b['start_time']) ?></td>
                        <td><?= htmlspecialchars($b['end_time']) ?></td>
                        <td>AED <?= number_format($b['service_price'], 2) ?></td>
                        <td><?= number_format($durationHours, 2) ?></td>
                        <td>AED <?= number_format($amount, 2) ?></td>
                        <td class="status <?= $statusClass ?>"><?= htmlspecialchars($b['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No regular bookings assigned.</p>
    <?php endif; ?>
    </section>

    <section aria-labelledby="contract-visits-title">
    <h2 id="contract-visits-title">Contract Visits</h2>
    <?php if (count($contractVisits) > 0): ?>
        <table class="contract-visits" role="table" aria-describedby="contract-visits-desc">
            <thead>
                <tr>
                    <th scope="col">Visit Date</th>
                    <th scope="col">Customer</th>
                    <th scope="col">Service</th>
                    <th scope="col">Start Time</th>
                    <th scope="col">End Time</th>
                    <th scope="col">Rate/hour</th>
                    <th scope="col">Duration (hrs)</th>
                    <th scope="col">Amount</th>
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($contractVisits as $cv): 
                    $durationMins = (strtotime($cv['end_time']) - strtotime($cv['start_time'])) / 60;
                    $durationHours = $durationMins / 60;
                    $amount = $durationHours * $cv['rate_per_hour'];

                    // Normalize status class
                    $statusClass = strtolower(str_replace(' ', '-', $cv['status']));
                ?>
                    <tr>
                        <td><?= htmlspecialchars($cv['visit_date']) ?></td>
                        <td><?= htmlspecialchars($cv['customer_name']) ?></td>
                        <td><?= htmlspecialchars($cv['service_name']) ?></td>
                        <td><?= htmlspecialchars($cv['start_time']) ?></td>
                        <td><?= htmlspecialchars($cv['end_time']) ?></td>
                        <td>AED <?= number_format($cv['rate_per_hour'], 2) ?></td>
                        <td><?= number_format($durationHours, 2) ?></td>
                        <td>AED <?= number_format($amount, 2) ?></td>
                        <td class="status <?= $statusClass ?>"><?= htmlspecialchars($cv['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No contract visits assigned.</p>
    <?php endif; ?>
    </section>

    <footer class="print-footer" aria-label="Print Footer Signatures">
        <div>Prepared by</div>
        <div>Checked by</div>
        <div>Reviewed by</div>
        <div>Approved by</div>
    </footer>

<?php else: ?>
    <p>Please select a staff member to see the report.</p>
<?php endif; ?>

</body>
</html>
