<?php
session_start();
require 'db.php'; // Your DB connection

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $position = trim($_POST["position"]);
    $notes = trim($_POST["notes"]);

    $cv_file = "";
    $picture_file = "";
    $passport_photo_file = "";
    $visa_file = "";
    $maxFileSize = 2 * 1024 * 1024; // 2MB

    $allowedImageTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    // Validate and upload CV (PDF only, optional)
    if (isset($_FILES["cv_file"]) && $_FILES["cv_file"]["error"] == 0) {
        $cvType = mime_content_type($_FILES["cv_file"]["tmp_name"]);
        $cvSize = $_FILES["cv_file"]["size"];

        if ($cvType !== 'application/pdf') {
            $message = "CV must be a PDF file.";
            $message_type = "danger";
        } elseif ($cvSize > $maxFileSize) {
            $message = "CV file size must not exceed 2 MB.";
            $message_type = "danger";
        } else {
            $target_dir = "uploads/cv/";
            if (!is_dir($target_dir)) mkdir($target_dir, 0755, true);

            $cv_file = $target_dir . uniqid() . "_" . basename($_FILES["cv_file"]["name"]);
            if (!move_uploaded_file($_FILES["cv_file"]["tmp_name"], $cv_file)) {
                $message = "Error uploading CV file.";
                $message_type = "danger";
            }
        }
    }

    // Validate and upload Staff Picture (optional)
    if (isset($_FILES["picture_file"]) && $_FILES["picture_file"]["error"] == 0) {
        $picType = mime_content_type($_FILES["picture_file"]["tmp_name"]);
        $picSize = $_FILES["picture_file"]["size"];

        if (!in_array($picType, $allowedImageTypes)) {
            $message = "Staff picture must be an image file (jpg, png, gif, webp).";
            $message_type = "danger";
        } elseif ($picSize > $maxFileSize) {
            $message = "Staff picture size must not exceed 2 MB.";
            $message_type = "danger";
        } else {
            $target_dir_pic = "uploads/pictures/";
            if (!is_dir($target_dir_pic)) mkdir($target_dir_pic, 0755, true);

            $picture_file = $target_dir_pic . uniqid() . "_" . basename($_FILES["picture_file"]["name"]);
            if (!move_uploaded_file($_FILES["picture_file"]["tmp_name"], $picture_file)) {
                $message = "Error uploading staff picture.";
                $message_type = "danger";
            }
        }
    }

    // --- Validate and upload Passport Photo (REQUIRED) ---
    if (!isset($_FILES["passport_photo"]) || $_FILES["passport_photo"]["error"] !== 0) {
        $message = "Passport photo is required.";
        $message_type = "danger";
    } else {
        $passportType = mime_content_type($_FILES["passport_photo"]["tmp_name"]);
        $passportSize = $_FILES["passport_photo"]["size"];

        if (!in_array($passportType, $allowedImageTypes)) {
            $message = "Passport photo must be an image file (jpg, png, gif, webp).";
            $message_type = "danger";
        } elseif ($passportSize > $maxFileSize) {
            $message = "Passport photo size must not exceed 2 MB.";
            $message_type = "danger";
        } else {
            $target_dir_passport = "uploads/passport_photos/";
            if (!is_dir($target_dir_passport)) mkdir($target_dir_passport, 0755, true);

            $passport_photo_file = $target_dir_passport . uniqid() . "_" . basename($_FILES["passport_photo"]["name"]);
            if (!move_uploaded_file($_FILES["passport_photo"]["tmp_name"], $passport_photo_file)) {
                $message = "Error uploading passport photo.";
                $message_type = "danger";
            }
        }
    }

    // --- Validate and upload Visa File (REQUIRED) ---
    if (!$message) { // Only check if no previous errors
        if (!isset($_FILES["visa_file"]) || $_FILES["visa_file"]["error"] !== 0) {
            $message = "Visa file is required.";
            $message_type = "danger";
        } else {
            $visaType = mime_content_type($_FILES["visa_file"]["tmp_name"]);
            $visaSize = $_FILES["visa_file"]["size"];

            // Allow PDF or images for visa
            $allowedVisaTypes = array_merge(['application/pdf'], $allowedImageTypes);

            if (!in_array($visaType, $allowedVisaTypes)) {
                $message = "Visa file must be a PDF or image file (jpg, png, gif, webp).";
                $message_type = "danger";
            } elseif ($visaSize > $maxFileSize) {
                $message = "Visa file size must not exceed 2 MB.";
                $message_type = "danger";
            } else {
                $target_dir_visa = "uploads/visa_files/";
                if (!is_dir($target_dir_visa)) mkdir($target_dir_visa, 0755, true);

                $visa_file = $target_dir_visa . uniqid() . "_" . basename($_FILES["visa_file"]["name"]);
                if (!move_uploaded_file($_FILES["visa_file"]["tmp_name"], $visa_file)) {
                    $message = "Error uploading visa file.";
                    $message_type = "danger";
                }
            }
        }
    }

    // If no errors so far, insert to DB
    if (!$message) {
        $stmt = $pdo->prepare("INSERT INTO applicants (name, email, phone, position, cv_file, notes, picture_file, passport_photo, visa_file) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$name, $email, $phone, $position, $cv_file, $notes, $picture_file, $passport_photo_file, $visa_file])) {
            $message = "Applicant added successfully!";
            $message_type = "success";

            // Clear fields on success
            $name = $email = $phone = $position = $notes = "";
        } else {
            $message = "Database error: Could not add applicant.";
            $message_type = "danger";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Add New Applicant</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      background-color: #f8f9fa;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }
    .card {
      max-width: 700px;
      width: 100%;
      box-shadow: 0 0 20px rgba(0,0,0,0.1);
      border-radius: 0.75rem;
    }
    .form-floating > label {
      color: #495057;
    }
    .btn-primary {
      background: linear-gradient(45deg, #0052D4, #4364F7, #6FB1FC);
      border: none;
      box-shadow: 0 4px 15px rgba(70,130,180,0.4);
      transition: background 0.3s ease;
    }
    .btn-primary:hover {
      background: linear-gradient(45deg, #4364F7, #0052D4, #6FB1FC);
    }
    .btn-secondary {
      background-color: #6c757d;
      border: none;
    }
    .btn-secondary:hover {
      background-color: #5a6268;
    }
    #picturePreview, #passportPhotoPreview {
      max-width: 200px;
      max-height: 200px;
      border: 1px solid #ccc;
      border-radius: 6px;
      display: none;
      margin-top: 10px;
      object-fit: cover;
    }
  </style>
</head>
<body>
  <div class="card p-4 bg-white">
    <h2 class="mb-4 text-center fw-bold">Add New Applicant</h2>

    <?php if ($message): ?>
      <div class="alert alert-<?= $message_type ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" novalidate>
      <div class="form-floating mb-3">
        <input
          type="text"
          class="form-control"
          id="name"
          name="name"
          placeholder="Applicant Name"
          required
          value="<?= htmlspecialchars($name ?? '') ?>"
        />
        <label for="name">Name <span class="text-danger">*</span></label>
      </div>

      <div class="form-floating mb-3">
        <input
          type="email"
          class="form-control"
          id="email"
          name="email"
          placeholder="Email Address"
          value="<?= htmlspecialchars($email ?? '') ?>"
        />
        <label for="email">Email</label>
      </div>

      <div class="form-floating mb-3">
        <input
          type="text"
          class="form-control"
          id="phone"
          name="phone"
          placeholder="Phone Number"
          value="<?= htmlspecialchars($phone ?? '') ?>"
        />
        <label for="phone">Phone</label>
      </div>

      <div class="form-floating mb-3">
        <input
          type="text"
          class="form-control"
          id="position"
          name="position"
          placeholder="Position Applied For"
          value="<?= htmlspecialchars($position ?? '') ?>"
        />
        <label for="position">Position</label>
      </div>

      <div class="mb-3">
        <label for="cv_file" class="form-label fw-semibold">CV File (PDF only, max 2 MB)</label>
        <input
          class="form-control"
          type="file"
          id="cv_file"
          name="cv_file"
          accept="application/pdf"
        />
      </div>

      <div class="mb-3">
        <label for="picture_file" class="form-label fw-semibold">Staff Picture (jpg, png, gif, webp, max 2 MB)</label>
        <input
          class="form-control"
          type="file"
          id="picture_file"
          name="picture_file"
          accept="image/jpeg,image/png,image/gif,image/webp"
        />
        <img id="picturePreview" alt="Staff Picture Preview" />
      </div>

      <div class="mb-3">
        <label for="passport_photo" class="form-label fw-semibold">Passport Photo (required, jpg, png, gif, webp, max 2 MB)</label>
        <input
          class="form-control"
          type="file"
          id="passport_photo"
          name="passport_photo"
          accept="image/jpeg,image/png,image/gif,image/webp"
          required
        />
        <img id="passportPhotoPreview" alt="Passport Photo Preview" />
      </div>

      <div class="mb-3">
        <label for="visa_file" class="form-label fw-semibold">Visa File (required, PDF or image, max 2 MB)</label>
        <input
          class="form-control"
          type="file"
          id="visa_file"
          name="visa_file"
          accept="application/pdf,image/jpeg,image/png,image/gif,image/webp"
          required
        />
      </div>

      <div class="form-floating mb-4">
        <textarea
          class="form-control"
          id="notes"
          name="notes"
          placeholder="Additional notes"
          style="height: 100px;"
        ><?= htmlspecialchars($notes ?? '') ?></textarea>
        <label for="notes">Notes</label>
      </div>

      <div class="d-flex justify-content-between align-items-center">
        <a href="applicant.php" class="btn btn-secondary px-4">Back to List</a>
        <button type="submit" class="btn btn-primary px-4">Add Applicant</button>
      </div>
    </form>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const pictureInput = document.getElementById('picture_file');
    const picturePreview = document.getElementById('picturePreview');
    const passportInput = document.getElementById('passport_photo');
    const passportPreview = document.getElementById('passportPhotoPreview');

    pictureInput.addEventListener('change', function() {
      const file = this.files[0];
      if (file) {
        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (allowedTypes.includes(file.type)) {
          const reader = new FileReader();
          reader.onload = function(e) {
            picturePreview.setAttribute('src', e.target.result);
            picturePreview.style.display = 'block';
          }
          reader.readAsDataURL(file);
        } else {
          picturePreview.style.display = 'none';
          picturePreview.src = '#';
        }
      } else {
        picturePreview.style.display = 'none';
        picturePreview.src = '#';
      }
    });

    passportInput.addEventListener('change', function() {
      const file = this.files[0];
      if (file) {
        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (allowedTypes.includes(file.type)) {
          const reader = new FileReader();
          reader.onload = function(e) {
            passportPreview.setAttribute('src', e.target.result);
            passportPreview.style.display = 'block';
          }
          reader.readAsDataURL(file);
        } else {
          passportPreview.style.display = 'none';
          passportPreview.src = '#';
        }
      } else {
        passportPreview.style.display = 'none';
        passportPreview.src = '#';
      }
    });
  </script>
</body>
</html>
