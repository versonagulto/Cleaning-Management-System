<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'db.php';

$errors = [];
$success = "";

// Default values
$name = $dob = $gender = $nationality = $civil_status = "";
$email = $mobile = $phone = $address = $emergency_name = $emergency_number = $emergency_relation = "";
$department = $designation = "";
$status = "Active";
$join_date = date('Y-m-d');

// Auto-generate Employee Code
$prefix = "ATCBMLLC2022-";
$stmt = $pdo->query("SELECT emp_code FROM employees WHERE emp_code LIKE '{$prefix}%' ORDER BY id DESC LIMIT 1");
$last = $stmt->fetchColumn();

$num = $last ? (int)substr($last, strlen($prefix)) + 1 : 1;
$emp_code = $prefix . str_pad($num, 4, '0', STR_PAD_LEFT);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $nationality = trim($_POST['nationality'] ?? '');
    $civil_status = $_POST['civil_status'] ?? '';
    $email = trim($_POST['email'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $emergency_name = trim($_POST['emergency_name'] ?? '');
    $emergency_number = trim($_POST['emergency_number'] ?? '');
    $emergency_relation = trim($_POST['emergency_relation'] ?? '');
    $join_date = trim($_POST['join_date'] ?? '');
    $status = $_POST['status'] ?? 'Active';
    $department = trim($_POST['department'] ?? '');
    $designation = trim($_POST['designation'] ?? '');

    // Validations
    if ($name === '') $errors[] = "Full name is required.";
    if ($dob === '') $errors[] = "Date of birth is required.";
    if (!in_array($gender, ['Male', 'Female', 'Other'])) $errors[] = "Invalid gender.";
    if ($join_date === '') $errors[] = "Join date is required.";
    if ($department === '') $errors[] = "Department is required.";
    if ($designation === '') $errors[] = "Designation is required.";

    $photo_filename = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['photo'];
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        if (!in_array($file['type'], $allowed_types)) {
            $errors[] = "Profile photo must be JPG, PNG, or GIF.";
        } else {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $photo_filename = uniqid('emp_') . '.' . $ext;
            $upload_dir = __DIR__ . '/uploads/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            $upload_path = $upload_dir . $photo_filename;
            if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
                $errors[] = "Failed to save uploaded photo.";
            }
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO employees 
            (emp_code, name, photo, dob, gender, nationality, civil_status, email, mobile, phone, address, emergency_name, emergency_number, emergency_relation, join_date, status, department, designation) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $emp_code, $name, $photo_filename, $dob, $gender, $nationality, $civil_status, $email, $mobile, $phone, 
            $address, $emergency_name, $emergency_number, $emergency_relation, $join_date, $status, $department, $designation
        ]);

        $success = "Employee added successfully! Employee Code: {$emp_code}";

        // Reset form
        $name = $dob = $gender = $nationality = $civil_status = "";
        $email = $mobile = $phone = $address = $emergency_name = $emergency_number = $emergency_relation = "";
        $department = $designation = "";
        $status = "Active";
        $join_date = date('Y-m-d');
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Employee | HRM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
    body {
        background-color: #f5f7fa;
        font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
    }

    .card {
        max-width: 960px;
        margin: 40px auto;
        border-radius: 1rem;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
        background-color: #ffffff;
        padding: 30px;
    }

    .card-header {
        background: linear-gradient(90deg, #3a86ff, #007bff);
        color: #fff;
        font-size: 1.6rem;
        padding: 20px;
        font-weight: 600;
        text-align: center;
        border-top-left-radius: 1rem;
        border-top-right-radius: 1rem;
    }

    .section-title {
        margin-top: 40px;
        font-weight: 600;
        color: #3a86ff;
        font-size: 1.2rem;
        border-bottom: 2px solid #e0e0e0;
        padding-bottom: 6px;
    }

    label {
        font-weight: 500;
        color: #333;
    }

    .form-control, .form-select {
        border-radius: 0.5rem;
        padding: 10px 14px;
    }

    .btn-primary {
        background-color: #3a86ff;
        border-color: #3a86ff;
        border-radius: 0.5rem;
        font-weight: 500;
        padding: 10px 20px;
    }

    .btn-primary:hover {
        background-color: #2f70e3;
        border-color: #2f70e3;
    }

    .btn-outline-secondary {
        border-radius: 0.5rem;
        font-weight: 500;
    }

    .img-preview {
        width: 120px;
        height: 120px;
        object-fit: cover;
        border-radius: 50%;
        border: 3px solid #3a86ff;
        display: block;
        margin: 0 auto 10px;
    }

    .alert {
        border-radius: 0.75rem;
    }

    .text-end {
        margin-top: 15px;
    }

    .form-section {
        margin-bottom: 30px;
    }

    .btn:focus {
        box-shadow: none !important;
    }
</style>

</head>
<body>

<div class="text-end pe-4 pt-2">
    <a href="employees.php" class="btn btn-outline-secondary btn-sm">
        ← Back to Employee List
    </a>
</div>

    <div class="card-body p-4">
        <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
        <?php elseif ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <!-- Personal Info -->
            <h5 class="section-title">Personal Information</h5>
            <div class="row g-3">
                <div class="col-md-6">
                    <label>Full Name *</label>
                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($name) ?>" required>
                </div>
                <div class="col-md-6">
                    <label>Employee Code</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($emp_code) ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label>Date of Birth *</label>
                    <input type="date" name="dob" class="form-control" value="<?= htmlspecialchars($dob) ?>" required>
                </div>
                <div class="col-md-6">
                    <label>Gender *</label>
                    <select name="gender" class="form-select" required>
                        <option value="">Select</option>
                        <option value="Male" <?= $gender == 'Male' ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= $gender == 'Female' ? 'selected' : '' ?>>Female</option>
                        <option value="Other" <?= $gender == 'Other' ? 'selected' : '' ?>>Other</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label>Nationality</label>
                    <input type="text" name="nationality" class="form-control" value="<?= htmlspecialchars($nationality) ?>">
                </div>
                <div class="col-md-6">
                    <label>Civil Status</label>
                    <select name="civil_status" class="form-select">
                        <option value="">Select</option>
                        <option value="Single" <?= $civil_status == 'Single' ? 'selected' : '' ?>>Single</option>
                        <option value="Married" <?= $civil_status == 'Married' ? 'selected' : '' ?>>Married</option>
                        <option value="Widowed" <?= $civil_status == 'Widowed' ? 'selected' : '' ?>>Widowed</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label>Department *</label>
                    <input type="text" name="department" class="form-control" value="<?= htmlspecialchars($department) ?>" required>
                </div>
                <div class="col-md-6">
                    <label>Designation *</label>
                    <input type="text" name="designation" class="form-control" value="<?= htmlspecialchars($designation) ?>" required>
                </div>
                <div class="col-md-6 text-center">
                    <label>Profile Photo</label>
                    <img id="photoPreview" src="https://via.placeholder.com/120?text=Photo" class="img-preview mb-2" alt="Preview">
                    <input type="file" name="photo" id="photo" class="form-control" accept="image/*">
                </div>
            </div>

            <!-- Contact Info -->
            <h5 class="section-title">Contact Details</h5>
            <div class="row g-3">
                <div class="col-md-6"><label>Email</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($email) ?>"></div>
                <div class="col-md-6"><label>Mobile</label><input type="text" name="mobile" class="form-control" value="<?= htmlspecialchars($mobile) ?>"></div>
                <div class="col-md-6"><label>Phone</label><input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($phone) ?>"></div>
                <div class="col-md-12"><label>Address</label><input type="text" name="address" class="form-control" value="<?= htmlspecialchars($address) ?>"></div>
                <div class="col-md-6"><label>Emergency Contact</label><input type="text" name="emergency_name" class="form-control" value="<?= htmlspecialchars($emergency_name) ?>"></div>
                <div class="col-md-6"><label>Emergency Number</label><input type="text" name="emergency_number" class="form-control" value="<?= htmlspecialchars($emergency_number) ?>"></div>
                <div class="col-md-6"><label>Relation</label><input type="text" name="emergency_relation" class="form-control" value="<?= htmlspecialchars($emergency_relation) ?>"></div>
            </div>

            <!-- Employment Info -->
            <h5 class="section-title">Status & Join Date</h5>
            <div class="row g-3">
                <div class="col-md-6">
                    <label>Join Date *</label>
                    <input type="date" name="join_date" class="form-control" value="<?= htmlspecialchars($join_date) ?>" required>
                </div>
                <div class="col-md-6">
                    <label>Status</label>
                    <select name="status" class="form-select" required>
                        <option value="Active" <?= $status === 'Active' ? 'selected' : '' ?>>Active</option>
                        <option value="Inactive" <?= $status === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-end mt-4">
                <button type="submit" class="btn btn-primary px-4">Add Employee</button>
            </div>
        </form>
    </div>
</div>

<script>
    document.getElementById('photo').addEventListener('change', e => {
        const [file] = e.target.files;
        if (file) document.getElementById('photoPreview').src = URL.createObjectURL(file);
    });
</script>
</body>
</html>
