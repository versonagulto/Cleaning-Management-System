<?php
require 'db.php';

$tomorrow = (new DateTime('tomorrow'))->format('Y-m-d');

// Select visits scheduled for tomorrow, pending status, and notification not sent yet (or NULL)
$sql = "
    SELECT 
        cv.id AS visit_id,
        cv.visit_date, 
        cb.id AS contract_id,
        cust.name AS customer_name, 
        cust.email AS customer_email,
        s.name AS service_name
    FROM contract_visits cv
    JOIN contract_bookings cb ON cv.contract_id = cb.id
    JOIN customers cust ON cb.customer_id = cust.id
    JOIN services s ON cb.service_id = s.id
    WHERE cv.visit_date = ? 
      AND cv.status = 'pending' 
      AND (cv.notification_sent IS NULL OR cv.notification_sent = 0)
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$tomorrow]);
$visits = $stmt->fetchAll();

if (!$visits) {
    exit("No reminders to send for {$tomorrow}\n");
}

$headers = "MIME-Version: 1.0\r\n"
         . "Content-type: text/html; charset=UTF-8\r\n"
         . "From: no-reply@yourdomain.com\r\n";

foreach ($visits as $visit) {
    // 1) Notify Customer
    $toCustomer = $visit['customer_email'];
    $subjectCustomer = "Reminder: Upcoming Cleaning Visit on {$visit['visit_date']}";
    $messageCustomer = "
    <html>
    <head><title>Cleaning Visit Reminder</title></head>
    <body>
      <p>Dear {$visit['customer_name']},</p>
      <p>Your cleaning service (<strong>{$visit['service_name']}</strong>) is scheduled for <strong>{$visit['visit_date']}</strong>.</p>
      <p>Please ensure someone is available at the location during this time.</p>
      <p>Thank you for choosing our service!</p>
      <p><em>Your Company Name</em></p>
    </body>
    </html>";

    mail($toCustomer, $subjectCustomer, $messageCustomer, $headers);

    // 2) Notify Assigned Staff
    $stmtStaff = $pdo->prepare("
        SELECT st.email, st.name 
        FROM staff st 
        JOIN staff_schedule ss ON st.id = ss.staff_id
        WHERE ss.booking_id = ?
    ");
    $stmtStaff->execute([$visit['contract_id']]);
    $staffList = $stmtStaff->fetchAll();

    foreach ($staffList as $staff) {
        $toStaff = $staff['email'];
        $subjectStaff = "Reminder: Assigned Cleaning Visit on {$visit['visit_date']}";
        $messageStaff = "
        <html>
        <head><title>Cleaning Visit Reminder</title></head>
        <body>
          <p>Dear {$staff['name']},</p>
          <p>You are assigned to a cleaning service (<strong>{$visit['service_name']}</strong>) scheduled for <strong>{$visit['visit_date']}</strong>.</p>
          <p>Please prepare accordingly.</p>
          <p>Thank you!</p>
        </body>
        </html>";

        mail($toStaff, $subjectStaff, $messageStaff, $headers);
    }

    // Mark notification as sent for this visit
    $update = $pdo->prepare("UPDATE contract_visits SET notification_sent = 1 WHERE id = ?");
    $update->execute([$visit['visit_id']]);
}

echo "Reminders sent for {$tomorrow}\n";
