<?php
session_start();
require 'db.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$error = '';
$msg = '';
$id = intval($_GET['id'] ?? 0);
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// Fetch staff for dropdown
$staffList = $pdo->query("SELECT id, name FROM staff ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $staff_id = intval($_POST['staff_id']);
    $schedule_date = $_POST['schedule_date'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $edit_id = intval($_POST['id'] ?? 0);

    // Validate
    if ($staff_id <= 0 || !$schedule_date || !$start_time || !$end_time) {
        $error = "All fields are required.";
    } elseif ($end_time <= $start_time) {
        $error = "End time must be after start time.";
    }

    if (!$error) {
        $overlapQuery = "SELECT COUNT(*) FROM staff_schedule WHERE staff_id = ? AND schedule_date = ? 
            AND NOT (end_time <= ? OR start_time >= ?)";
        $params = [$staff_id, $schedule_date, $start_time, $end_time];
        if ($edit_id > 0) {
            $overlapQuery .= " AND id != ?";
            $params[] = $edit_id;
        }
        $stmtOverlap = $pdo->prepare($overlapQuery);
        $stmtOverlap->execute($params);
        $overlapCount = $stmtOverlap->fetchColumn();

        if ($overlapCount > 0) {
            $error = "This staff member already has an overlapping schedule on the selected date/time.";
        }
    }

    if ($error) {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['error' => $error]);
            exit();
        }
    } else {
        if ($edit_id > 0) {
            $stmt = $pdo->prepare("UPDATE staff_schedule SET staff_id = ?, schedule_date = ?, start_time = ?, end_time = ? WHERE id = ?");
            $stmt->execute([$staff_id, $schedule_date, $start_time, $end_time, $edit_id]);
            $msg = "Schedule updated successfully.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO staff_schedule (staff_id, schedule_date, start_time, end_time) VALUES (?, ?, ?, ?)");
            $stmt->execute([$staff_id, $schedule_date, $start_time, $end_time]);
            $msg = "Schedule added successfully.";
        }

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => $msg]);
            exit();
        }
        header("Location: staff_schedule.php?msg=" . urlencode($msg));
        exit();
    }
}

// Handle delete schedule
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    if ($delete_id > 0) {
        $pdo->prepare("DELETE FROM staff_schedule WHERE id = ?")->execute([$delete_id]);
        header("Location: staff_schedule.php?msg=Schedule deleted");
        exit();
    }
}

// Fetch schedules with staff name
$schedules = $pdo->query("
    SELECT ss.*, st.name AS staff_name 
    FROM staff_schedule ss
    JOIN staff st ON ss.staff_id = st.id
    ORDER BY ss.schedule_date DESC, ss.start_time ASC
")->fetchAll();

// Fetch schedule for edit if any
$editSchedule = null;
if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM staff_schedule WHERE id = ?");
    $stmt->execute([$id]);
    $editSchedule = $stmt->fetch();
}

$msg = $_GET['msg'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Staff Schedule Management</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body class="bg-gray-900 text-gray-100 font-sans">

<!-- Sidebar -->
<div class="fixed top-0 left-0 h-full w-56 bg-blue-900 p-6 flex flex-col shadow-lg">
  <h2 class="text-center text-2xl font-bold mb-8 text-yellow-400 uppercase tracking-wider drop-shadow-lg">Cleaning Co.</h2>
  <nav class="flex flex-col space-y-2">
    <a href="index.php" class="px-4 py-2 rounded hover:bg-blue-800 transition-colors">Dashboard</a>
    <a href="staff.php" class="px-4 py-2 rounded hover:bg-blue-800 transition-colors">Staff</a>
    <a href="staff_schedule.php" class="px-4 py-2 rounded bg-blue-800 font-semibold transition-colors">Staff Schedule</a>
    <a href="staff_reports.php" class="px-4 py-2 rounded hover:bg-blue-800 transition-colors">Reports</a>
  </nav>
</div>

<!-- Content -->
<div class="ml-60 p-8 space-y-8">

  <!-- Form Card -->
  <div class="bg-gray-800 rounded-xl shadow-lg p-6">
    <h2 class="text-xl font-bold mb-6 text-yellow-400 uppercase tracking-wide drop-shadow-md"><?= $editSchedule ? 'Edit Schedule' : 'Add New Schedule' ?></h2>

    <div id="formMessage" aria-live="polite"></div>

    <form id="scheduleForm" method="POST" class="space-y-4">
      <input type="hidden" name="id" value="<?= $editSchedule['id'] ?? '' ?>">

      <div>
        <label class="block mb-1 font-semibold">Staff *</label>
        <select name="staff_id" required class="w-full bg-gray-700 text-gray-100 rounded-lg px-3 py-2 focus:ring-2 focus:ring-yellow-400 focus:outline-none">
          <option value="">Select Staff</option>
          <?php foreach ($staffList as $staff): ?>
            <option value="<?= $staff['id'] ?>" <?= (isset($editSchedule['staff_id']) && $editSchedule['staff_id'] == $staff['id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($staff['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="block mb-1 font-semibold">Schedule Date *</label>
        <input type="date" name="schedule_date" required value="<?= htmlspecialchars($editSchedule['schedule_date'] ?? '') ?>" class="w-full bg-gray-700 text-gray-100 rounded-lg px-3 py-2 focus:ring-2 focus:ring-yellow-400 focus:outline-none">
      </div>

      <div>
        <label class="block mb-1 font-semibold">Start Time *</label>
        <input type="time" name="start_time" required value="<?= htmlspecialchars($editSchedule['start_time'] ?? '') ?>" class="w-full bg-gray-700 text-gray-100 rounded-lg px-3 py-2 focus:ring-2 focus:ring-yellow-400 focus:outline-none">
      </div>

      <div>
        <label class="block mb-1 font-semibold">End Time *</label>
        <input type="time" name="end_time" required value="<?= htmlspecialchars($editSchedule['end_time'] ?? '') ?>" class="w-full bg-gray-700 text-gray-100 rounded-lg px-3 py-2 focus:ring-2 focus:ring-yellow-400 focus:outline-none">
      </div>

      <div class="flex space-x-3 mt-4">
        <button type="submit" class="bg-yellow-400 hover:bg-yellow-500 text-gray-900 font-bold px-6 py-2 rounded-lg shadow-md transition-all"><?= $editSchedule ? 'Update' : 'Add' ?> Schedule</button>
        <?php if ($editSchedule): ?>
          <a href="staff_schedule.php" class="bg-gray-600 hover:bg-gray-700 px-6 py-2 rounded-lg font-bold transition-colors">Cancel</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <!-- Schedules Table -->
  <div class="bg-gray-800 rounded-xl shadow-lg p-6">
    <h2 class="text-xl font-bold mb-4 text-yellow-400 uppercase tracking-wide drop-shadow-md">All Schedules</h2>

    <?php if ($msg): ?>
      <div class="bg-blue-600 text-white rounded-lg px-4 py-2 mb-4"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <?php if (empty($schedules)): ?>
      <p>No schedules found.</p>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-700">
          <thead class="bg-blue-900">
            <tr>
              <th class="px-4 py-2 text-left text-sm font-semibold text-yellow-400 uppercase">Staff</th>
              <th class="px-4 py-2 text-left text-sm font-semibold text-yellow-400 uppercase">Date</th>
              <th class="px-4 py-2 text-left text-sm font-semibold text-yellow-400 uppercase">Start</th>
              <th class="px-4 py-2 text-left text-sm font-semibold text-yellow-400 uppercase">End</th>
              <th class="px-4 py-2 text-left text-sm font-semibold text-yellow-400 uppercase">Duration</th>
              <th class="px-4 py-2 text-left text-sm font-semibold text-yellow-400 uppercase">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-700">
            <?php foreach ($schedules as $schedule):
              $start = new DateTime($schedule['start_time']);
              $end = new DateTime($schedule['end_time']);
              $hours = $start->diff($end)->h + ($start->diff($end)->i/60);
            ?>
            <tr class="bg-gray-700 hover:bg-yellow-400 hover:text-gray-900 transition-colors rounded-lg">
              <td class="px-4 py-2"><?= htmlspecialchars($schedule['staff_name']) ?></td>
              <td class="px-4 py-2"><?= htmlspecialchars($schedule['schedule_date']) ?></td>
              <td class="px-4 py-2"><?= htmlspecialchars($schedule['start_time']) ?></td>
              <td class="px-4 py-2"><?= htmlspecialchars($schedule['end_time']) ?></td>
              <td class="px-4 py-2"><?= round($hours, 2) ?></td>
              <td class="px-4 py-2 space-x-2">
                <a href="staff_schedule.php?id=<?= $schedule['id'] ?>" class="bg-blue-600 hover:bg-blue-500 text-white px-2 py-1 rounded shadow-sm text-sm">Edit</a>
                <a href="staff_schedule.php?delete_id=<?= $schedule['id'] ?>" class="bg-red-600 hover:bg-red-500 text-white px-2 py-1 rounded shadow-sm text-sm" onclick="return confirm('Delete this schedule?');">Delete</a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

</div>

<script>
$(function(){
  $('#scheduleForm').on('submit', function(e){
    e.preventDefault();
    $('#formMessage').removeClass().text('');
    $.ajax({
      url: 'staff_schedule.php',
      method: 'POST',
      data: $(this).serialize(),
      dataType: 'json',
      success: function(response) {
        if (response.error) {
          $('#formMessage').addClass('bg-red-600 text-white p-3 rounded-lg').text(response.error);
        } else if (response.success) {
          window.location.href = 'staff_schedule.php?msg=' + encodeURIComponent(response.message);
        }
      },
      error: function() {
        $('#formMessage').addClass('bg-red-600 text-white p-3 rounded-lg').text('An unexpected error occurred.');
      }
    });
  });
});
</script>

</body>
</html>
