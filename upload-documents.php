<?php
require 'db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $client_name = trim($_POST['client_name'] ?? '');
    $group_name = trim($_POST['group_name'] ?? '');
    $document_name = trim($_POST['document_name'] ?? '');
    $document_base = trim($_POST['document_base'] ?? '');

    if (!$client_name || !$group_name || !$document_name || !$document_base || !isset($_FILES['documents'])) {
        $error = "Please fill all fields and select files.";
    } else {
        // Check if client exists, else insert new
        $stmt = $pdo->prepare("SELECT id FROM clients WHERE name = ?");
        $stmt->execute([$client_name]);
        $client_id = $stmt->fetchColumn();

        if (!$client_id) {
            $insertClient = $pdo->prepare("INSERT INTO clients (name) VALUES (?)");
            $insertClient->execute([$client_name]);
            $client_id = $pdo->lastInsertId();
        }

        // Check if document group exists, else insert new
        $stmt = $pdo->prepare("SELECT id FROM document_groups WHERE name = ?");
        $stmt->execute([$group_name]);
        $group_id = $stmt->fetchColumn();

        if (!$group_id) {
            $insertGroup = $pdo->prepare("INSERT INTO document_groups (name) VALUES (?)");
            $insertGroup->execute([$group_name]);
            $group_id = $pdo->lastInsertId();
        }

        $allowed_exts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'txt'];
        $uploadBaseDir = __DIR__ . "/uploads/clients/$client_id/";

        if (!is_dir($uploadBaseDir)) {
            mkdir($uploadBaseDir, 0755, true);
        }

        $files = $_FILES['documents'];
        $uploaded = 0;

        for ($i = 0; $i < count($files['name']); $i++) {
            $name = $files['name'][$i];
            $tmp = $files['tmp_name'][$i];
            $errorCode = $files['error'][$i];
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

            if ($errorCode !== 0 || !in_array($ext, $allowed_exts)) {
                continue;
            }

            $origName = pathinfo($name, PATHINFO_FILENAME);
            $docName = $document_base . ' - ' . $origName;

            $newFilename = uniqid() . '.' . $ext;
            $uploadPath = $uploadBaseDir . $newFilename;

            if (move_uploaded_file($tmp, $uploadPath)) {
                $filePath = "uploads/clients/$client_id/$newFilename";

                $stmt = $pdo->prepare("INSERT INTO client_documents (client_id, group_id, document_name, filename, upload_date) VALUES (?, ?, ?, ?, NOW())");
                $stmt->execute([$client_id, $group_id, $document_name, $filePath]);
                $uploaded++;
            }
        }

        if ($uploaded > 0) {
            $success = "$uploaded file(s) uploaded successfully.";
        } else {
            $error = "No valid files uploaded.";
        }
    }
}

// AJAX autocomplete handler
if (isset($_GET['autocomplete'])) {
    $field = $_GET['field'] ?? '';
    $term = $_GET['term'] ?? '';
    $results = [];

    if ($term && in_array($field, ['client_name', 'group_name', 'document_name'])) {
        switch ($field) {
            case 'client_name':
                $stmt = $pdo->prepare("SELECT DISTINCT name FROM clients WHERE name LIKE ? ORDER BY name LIMIT 10");
                $stmt->execute(["%$term%"]);
                $results = $stmt->fetchAll(PDO::FETCH_COLUMN);
                break;
            case 'group_name':
                $stmt = $pdo->prepare("SELECT DISTINCT name FROM document_groups WHERE name LIKE ? ORDER BY name LIMIT 10");
                $stmt->execute(["%$term%"]);
                $results = $stmt->fetchAll(PDO::FETCH_COLUMN);
                break;
            case 'document_name':
                $stmt = $pdo->prepare("SELECT DISTINCT document_name FROM client_documents WHERE document_name LIKE ? ORDER BY document_name LIMIT 10");
                $stmt->execute(["%$term%"]);
                $results = $stmt->fetchAll(PDO::FETCH_COLUMN);
                break;
        }
    }

    header('Content-Type: application/json');
    echo json_encode($results);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Upload Documents</title>
  <link rel="icon" type="image/png" href="assets/logo.png" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      background-color: #111;
      color: #f6f6f6;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      padding: 30px 0;
    }
    .container {
      max-width: 720px;
      background: #222;
      padding: 25px;
      border-radius: 8px;
      box-shadow: 0 0 20px rgba(255, 203, 116, 0.4);
    }
    .drop-zone {
      border: 2px dashed #ffcb74;
      padding: 30px;
      text-align: center;
      background-color: #1a1a1a;
      color: #ffcb74;
      cursor: pointer;
      transition: background-color 0.2s, border-color 0.2s;
      border-radius: 6px;
    }
    .drop-zone.dragover {
      border-color: #ffd966;
      background-color: #2e2e2e;
    }
    small.text-muted {
      color: #bbb !important;
    }
    .btn-primary {
      background-color: #ffcb74;
      border-color: #ffcb74;
      color: #111;
      font-weight: 600;
    }
    .btn-primary:hover {
      background-color: #e6b955;
      border-color: #e6b955;
      color: #111;
    }
    label {
      font-weight: 600;
      color: #ffcb74;
    }
    .autocomplete-list {
      background: #333;
      border: 1px solid #ffcb74;
      max-height: 150px;
      overflow-y: auto;
      position: absolute;
      z-index: 1000;
      width: 100%;
      border-radius: 0 0 6px 6px;
      color: #fff;
      font-size: 0.9rem;
    }
    .autocomplete-list div {
      padding: 5px 10px;
      cursor: pointer;
    }
    .autocomplete-list div:hover {
      background-color: #e6b955;
      color: #111;
    }
    .position-relative {
      position: relative;
    }
    .invalid-feedback {
      display: block;
      color: #ff6666;
    }
  </style>
</head>
<body>
  <div class="container">
    <h2 class="mb-4 text-warning">⬆️ Upload Documents</h2>

    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php elseif ($success): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="uploadForm" novalidate>
      <div class="form-group position-relative">
        <label for="client_name">Client Name</label>
        <input
          type="text"
          name="client_name"
          id="client_name"
          class="form-control"
          placeholder="Enter client name"
          required
          autocomplete="off"
        />
        <div id="client_name_list" class="autocomplete-list" style="display:none;"></div>
        <div class="invalid-feedback" id="client_name_feedback">Client name is required.</div>
      </div>

      <div class="form-group position-relative">
        <label for="group_name">Document Group Name</label>
        <input
          type="text"
          name="group_name"
          id="group_name"
          class="form-control"
          placeholder="Enter document group name"
          required
          autocomplete="off"
        />
        <div id="group_name_list" class="autocomplete-list" style="display:none;"></div>
        <div class="invalid-feedback" id="group_name_feedback">Document group is required.</div>
      </div>

      <div class="form-group position-relative">
        <label for="document_name">Document Name</label>
        <input
          type="text"
          name="document_name"
          id="document_name"
          class="form-control"
          placeholder="Type or select a document name"
          required
          autocomplete="off"
        />
        <div id="document_name_list" class="autocomplete-list" style="display:none;"></div>
        <div class="invalid-feedback" id="document_name_feedback">Document name is required.</div>
      </div>

      <div class="form-group">
        <label for="document_base">Document Base Name</label>
        <input
          type="text"
          name="document_base"
          id="document_base"
          class="form-control"
          placeholder="e.g. Contract Agreement"
          required
        />
        <small class="text-muted">This will prefix each uploaded file's name.</small>
      </div>

      <div class="form-group">
        <label>Select Files</label>
        <div class="drop-zone" id="dropZone">
          Drag & Drop files here or click to select
          <input type="file" name="documents[]" id="documents" multiple hidden required />
        </div>
        <div id="fileList" class="small text-muted mt-2"></div>
      </div>

      <button type="submit" class="btn btn-primary">Upload</button>
      <a href="documents-listing.php" class="btn btn-secondary ml-2">View All Documents</a>
    </form>
  </div>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script>
    // Drag & drop file input UI
    const dropZone = document.getElementById('dropZone');
    const fileInput = document.getElementById('documents');
    const fileList = document.getElementById('fileList');

    dropZone.addEventListener('click', () => fileInput.click());

    dropZone.addEventListener('dragover', (e) => {
      e.preventDefault();
      dropZone.classList.add('dragover');
    });

    dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragover'));

    dropZone.addEventListener('drop', (e) => {
      e.preventDefault();
      dropZone.classList.remove('dragover');
      fileInput.files = e.dataTransfer.files;
      updateFileList();
    });

    fileInput.addEventListener('change', updateFileList);

    function updateFileList() {
      fileList.innerHTML = '';
      if (fileInput.files.length === 0) {
        fileList.textContent = 'No files selected.';
      } else {
        Array.from(fileInput.files).forEach(file => {
          fileList.innerHTML += `<div>📄 ${file.name}</div>`;
        });
      }
    }

    // Autocomplete AJAX helper function
    function setupAutocomplete(fieldId, listId) {
      const $input = $(`#${fieldId}`);
      const $list = $(`#${listId}`);

      $input.on('input', function () {
        const val = this.value.trim();
        if (val.length < 1) {
          $list.hide();
          return;
        }

        $.get('', { autocomplete: 1, field: fieldId, term: val })
          .done(function (data) {
            if (data.length) {
              $list.empty();
              data.forEach(item => {
                $list.append(`<div>${item}</div>`);
              });
              $list.show();
            } else {
              $list.hide();
            }
          })
          .fail(() => {
            $list.hide();
          });
      });

      // When clicking on a suggestion, fill input and hide list
      $list.on('click', 'div', function () {
        $input.val($(this).text());
        $list.hide();
      });

      // Hide list if clicking outside
      $(document).on('click', function (e) {
        if (!$(e.target).closest(`#${fieldId}, #${listId}`).length) {
          $list.hide();
        }
      });
    }

    // Setup autocompletes for all 3 inputs
    setupAutocomplete('client_name', 'client_name_list');
    setupAutocomplete('group_name', 'group_name_list');
    setupAutocomplete('document_name', 'document_name_list');

    // Simple form validation before submit
    $('#uploadForm').on('submit', function (e) {
      let valid = true;

      ['client_name', 'group_name', 'document_name', 'document_base', 'documents'].forEach(id => {
        const $el = $('#' + id);
        if (id === 'documents') {
          if (fileInput.files.length === 0) {
            valid = false;
            fileList.textContent = 'Please select at least one file.';
            fileList.style.color = '#ff6666';
          } else {
            fileList.style.color = '';
          }
        } else {
          if (!$el.val() || $el.val().trim() === '') {
            valid = false;
            $(`#${id}_feedback`).show();
            $el.addClass('is-invalid');
          } else {
            $(`#${id}_feedback`).hide();
            $el.removeClass('is-invalid');
          }
        }
      });

      if (!valid) {
        e.preventDefault();
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    });
  </script>
</body>
</html>
