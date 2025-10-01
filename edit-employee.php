<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch employee details
$stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
$stmt->execute([$id]);
$emp = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$emp) {
    die("Employee not found.");
}

$errors = [];
$success = "";

$name = $emp['name'];
$dob = $emp['dob'];
$gender = $emp['gender'];
$nationality = $emp['nationality'];
$civil_status = $emp['civil_status'];
$email = $emp['email'];
$mobile = $emp['mobile'];
$phone = $emp['phone'];
$address = $emp['address'];
$emergency_name = $emp['emergency_name'];
$emergency_number = $emp['emergency_number'];
$emergency_relation = $emp['emergency_relation'];
$department = $emp['department'];
$designation = $emp['designation'];
$status = $emp['status'];
$join_date = $emp['join_date'];
$emp_code = $emp['emp_code'];
$photo_filename = $emp['photo'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name           = trim($_POST['name'] ?? '');
    $dob            = trim($_POST['dob'] ?? '');
    $gender         = $_POST['gender'] ?? '';
    $nationality    = trim($_POST['nationality'] ?? '');
    $civil_status   = $_POST['civil_status'] ?? '';
    $email          = trim($_POST['email'] ?? '');
    $mobile         = trim($_POST['mobile'] ?? '');
    $phone          = trim($_POST['phone'] ?? '');
    $address        = trim($_POST['address'] ?? '');
    $emergency_name = trim($_POST['emergency_name'] ?? '');
    $emergency_number = trim($_POST['emergency_number'] ?? '');
    $emergency_relation = trim($_POST['emergency_relation'] ?? '');
    $join_date      = trim($_POST['join_date'] ?? '');
    $status         = $_POST['status'] ?? 'Active';
    $department     = trim($_POST['department'] ?? '');
    $designation    = trim($_POST['designation'] ?? '');

    if ($name === '') $errors[] = "Full name is required.";
    if ($dob === '') $errors[] = "Date of birth is required.";
    if (!in_array($gender, ['Male', 'Female', 'Other'])) $errors[] = "Invalid gender.";
    if ($join_date === '') $errors[] = "Join date is required.";
    if ($department === '') $errors[] = "Department is required.";
    if ($designation === '') $errors[] = "Designation is required.";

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
            UPDATE employees SET
                name=?, photo=?, dob=?, gender=?, nationality=?, civil_status=?,
                email=?, mobile=?, phone=?, address=?, emergency_name=?, emergency_number=?, emergency_relation=?,
                join_date=?, status=?, department=?, designation=?
            WHERE id=?
        ");
        $stmt->execute([
            $name, $photo_filename, $dob, $gender, $nationality, $civil_status,
            $email, $mobile, $phone, $address, $emergency_name, $emergency_number, $emergency_relation,
            $join_date, $status, $department, $designation, $id
        ]);

        $success = "Employee updated successfully!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Edit Employee | HRM</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
<style>
body {
    background: #f5f7fa;
}
.card {
    max-width: 950px;
    margin: 30px auto;
    border-radius: 1rem;
    box-shadow: 0 8px 20px rgba(0,0,0,0.1);
}
.card-header {
    background: #ff9f1c;
    color: white;
    font-weight: bold;
    font-size: 1.5rem;
    border-top-left-radius: 1rem;
    border-top-right-radius: 1rem;
}
.section-title {
    margin-top: 25px;
    margin-bottom: 15px;
    font-weight: 600;
    color: #ff9f1c;
    border-bottom: 1px solid #ddd;
    padding-bottom: 5px;
}
.img-preview {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #ff9f1c;
}
.toast-container {
    position: fixed;
    top: 1rem;
    right: 1rem;
    z-index: 1055;
}
</style>
</head>
<body>

<?php if ($success): ?>
<div class="toast-container">
    <div class="toast align-items-center text-bg-success border-0 show" role="alert">
        <div class="d-flex">
            <div class="toast-body">
                ✅ <?= htmlspecialchars($success) ?>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Edit Employee</span>
        <a href="employees.php" class="btn btn-outline-light btn-sm"><i class="bi bi-arrow-left"></i> Back to Employees</a>
    </div>
    <div class="card-body">
        <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
            <h5 class="section-title">✅ Personal Information</h5>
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
                    <div>
                        <?php
                            $photoSrc = $photo_filename && file_exists(__DIR__ . '/uploads/' . $photo_filename)
                                ? 'uploads/' . htmlspecialchars($photo_filename)
                                : 'https://via.placeholder.com/120?text=Photo';
                        ?>
                        <img id="photoPreview" src="<?= $photoSrc ?>" alt="Photo Preview" class="img-preview mb-2">
                    </div>
                    <input type="file" name="photo" id="photo" class="form-control" accept="image/*">
                </div>
            </div>

            <h5 class="section-title">✅ Contact Details</h5>
            <div class="row g-3">
                <div class="col-md-6">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($email) ?>">
                </div>
                <div class="col-md-6">
                    <label>Mobile Number</label>
                    <input type="text" name="mobile" class="form-control" value="<?= htmlspecialchars($mobile) ?>">
                </div>
                <div class="col-md-6">
                    <label>Phone Number</label>
                    <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($phone) ?>">
                </div>
                <div class="col-md-12">
                    <label>Address</label>
                    <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($address) ?>">
                </div>
                <div class="col-md-6">
                    <label>Emergency Contact Person</label>
                    <input type="text" name="emergency_name" class="form-control" value="<?= htmlspecialchars($emergency_name) ?>">
                </div>
                <div class="col-md-6">
                    <label>Emergency Contact Number</label>
                    <input type="text" name="emergency_number" class="form-control" value="<?= htmlspecialchars($emergency_number) ?>">
                </div>
                <div class="col-md-6">
                    <label>Relationship to Contact</label>
                    <input type="text" name="emergency_relation" class="form-control" value="<?= htmlspecialchars($emergency_relation) ?>">
                </div>
            </div>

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
                <button type="submit" class="btn btn-warning px-4">Update Employee</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('photo')?.addEventListener('change', e => {
    const [file] = e.target.files;
    if (file) {
        document.getElementById('photoPreview').src = URL.createObjectURL(file);
    }
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
