<?php
require 'db.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch applicant data
$stmt = $pdo->prepare("SELECT * FROM applicants WHERE id = ?");
$stmt->execute([$id]);
$applicant = $stmt->fetch();

if (!$applicant) {
    die("Applicant not found.");
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_status = $_POST['status'];
    $new_notes = $_POST['notes'];

    $update_stmt = $pdo->prepare("UPDATE applicants SET status = ?, notes = ?, updated_at = NOW() WHERE id = ?");
    if ($update_stmt->execute([$new_status, $new_notes, $id])) {
        $message = "Applicant updated successfully!";
        // Refresh data after update
        $stmt->execute([$id]);
        $applicant = $stmt->fetch();
    } else {
        $message = "Failed to update applicant.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Applicant</title>
    <style>
        label { display: block; margin-top: 10px; }
        textarea { width: 300px; height: 100px; }
        select, input, textarea { padding: 5px; }
    </style>
</head>
<body>
    <h2>Applicant Details</h2>
    <?php if ($message) echo "<p><strong>$message</strong></p>"; ?>

    <p><strong>Name:</strong> <?= htmlspecialchars($applicant['name']) ?></p>
    <p><strong>Email:</strong> <?= htmlspecialchars($applicant['email']) ?></p>
    <p><strong>Phone:</strong> <?= htmlspecialchars($applicant['phone']) ?></p>
    <p><strong>Position:</strong> <?= htmlspecialchars($applicant['position']) ?></p>
    <p><strong>CV:</strong>
        <?php if ($applicant['cv_file']): ?>
            <a href="<?= htmlspecialchars($applicant['cv_file']) ?>" target="_blank">View CV</a>
        <?php else: ?>
            No file
        <?php endif; ?>
    </p>
    <p><strong>Created At:</strong> <?= htmlspecialchars($applicant['created_at']) ?></p>
    <p><strong>Updated At:</strong> <?= htmlspecialchars($applicant['updated_at']) ?></p>

    <h3>Edit Status & Notes</h3>
    <form method="post">
        <label>Status:</label>
        <select name="status" required>
            <?php
            $statuses = ['Applied', 'Shortlisted', 'Interviewed', 'Hired', 'Rejected'];
            foreach ($statuses as $status) {
                $selected = ($applicant['status'] == $status) ? "selected" : "";
                echo "<option value=\"$status\" $selected>$status</option>";
            }
            ?>
        </select>

        <label>Notes:</label>
        <textarea name="notes"><?= htmlspecialchars($applicant['notes']) ?></textarea>

        <br><br>
        <button type="submit">Update</button>
    </form>

    <p><a href="applicant.php">Back to list</a></p>
</body>
</html>
