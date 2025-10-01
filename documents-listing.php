<?php
require 'db.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

$filter_client = trim($_GET['filter_client'] ?? '');
$filter_group = trim($_GET['filter_group'] ?? '');
$filter_doc = trim($_GET['filter_doc'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

$whereClauses = [];
$params = [];

if ($filter_client !== '') {
    $whereClauses[] = "c.name LIKE ?";
    $params[] = "%$filter_client%";
}
if ($filter_group !== '') {
    $whereClauses[] = "g.name LIKE ?";
    $params[] = "%$filter_group%";
}
if ($filter_doc !== '') {
    $whereClauses[] = "cd.document_name LIKE ?";
    $params[] = "%$filter_doc%";
}

$whereSQL = count($whereClauses) ? "WHERE " . implode(" AND ", $whereClauses) : "";

$countStmt = $pdo->prepare("
    SELECT COUNT(*) FROM client_documents cd
    JOIN clients c ON cd.client_id = c.id
    JOIN document_groups g ON cd.group_id = g.id
    $whereSQL
");
$countStmt->execute($params);
$totalRows = $countStmt->fetchColumn();
$totalPages = ceil($totalRows / $perPage);

$stmt = $pdo->prepare("
    SELECT cd.id, cd.document_name, cd.filename, cd.upload_date,
           c.name AS client_name, g.name AS group_name
    FROM client_documents cd
    JOIN clients c ON cd.client_id = c.id
    JOIN document_groups g ON cd.group_id = g.id
    $whereSQL
    ORDER BY cd.upload_date DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Documents Listing - Al Thabitah</title>
  <link rel="icon" href="assets/logo.png" type="image/png" />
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
      max-width: 980px;
      background: #222;
      padding: 25px;
      border-radius: 8px;
      box-shadow: 0 0 20px rgba(255, 203, 116, 0.4);
    }
    .header-bar {
      display: flex;
      align-items: center;
      margin-bottom: 25px;
    }
    .header-bar img {
      height: 60px;
      margin-right: 15px;
    }
    .header-bar h1 {
      font-size: 24px;
      font-weight: 700;
      color: #ffcb74;
      margin: 0;
    }
    table {
      background: #1a1a1a;
    }
    thead th {
      border-bottom: 2px solid #ffcb74;
      color: #ffcb74;
    }
    tbody tr:hover {
      background-color: #333;
    }
    tbody td, thead th {
      vertical-align: middle;
    }
    a {
      color: #ffcb74;
      text-decoration: none;
    }
    a:hover {
      text-decoration: underline;
      color: #e6b955;
    }
    .form-inline input {
      background: #111;
      border: 1px solid #444;
      color: #fff;
    }
    .form-inline input::placeholder {
      color: #bbb;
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
    .btn-secondary {
      background-color: #555;
      border-color: #555;
      color: #fff;
      font-weight: 600;
    }
    .btn-secondary:hover {
      background-color: #444;
      border-color: #444;
      color: #fff;
    }
    .pagination .page-link {
      background: #1a1a1a;
      border-color: #444;
      color: #ffcb74;
    }
    .pagination .page-link:hover {
      background: #e6b955;
      color: #111;
    }
    .pagination .active .page-link {
      background: #ffcb74;
      color: #111;
      border-color: #ffcb74;
    }
    
    @media print {
      body {
        background: #fff;
        color: #000;
      }
      .container {
        box-shadow: none;
        background: #fff;
        color: #000;
        padding: 0;
      }
      .header-bar, .form-inline, .btn, .action-btns, .collapse:not(.show) {
        display: none !important;
      }
      .collapse.show {
        display: block !important;
      }
      table {
        page-break-inside: avoid;
        break-inside: avoid;
      }
      .client-name {
        color: #000 !important;
        font-size: 18px;
        margin-top: 20px;
      }
      a[href]:after {
        content: " (" attr(href) ")";
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header-bar">
      <img src="assets/logo.png" alt="Logo" />
      <h1>Al Thabitah Documents Management</h1>
    </div>

    <div class="mb-3">
      <a href="index.php" class="btn btn-secondary">← Back to Dashboard</a>
    </div>

    <form method="GET" class="form-inline mb-4">
      <input
        type="text"
        name="filter_client"
        placeholder="Filter by Client"
        class="form-control mr-2"
        value="<?= htmlspecialchars($filter_client) ?>"
        autocomplete="off"
      />
      <input
        type="text"
        name="filter_group"
        placeholder="Filter by Document Group"
        class="form-control mr-2"
        value="<?= htmlspecialchars($filter_group) ?>"
        autocomplete="off"
      />
      <input
        type="text"
        name="filter_doc"
        placeholder="Filter by Document Name"
        class="form-control mr-2"
        value="<?= htmlspecialchars($filter_doc) ?>"
        autocomplete="off"
      />
      <button type="submit" class="btn btn-primary">Filter</button>
      <a href="upload-documents.php" class="btn btn-secondary ml-3">Upload New</a>
      <div class="d-flex justify-content-end mb-3">
        <button onclick="window.print()" class="btn btn-outline-light">
          🖨️ Print Documents
        </button>
      </div>
    </form>

    <?php if (!$documents): ?>
      <div class="alert alert-info">No documents found.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-dark table-hover table-bordered">
          <thead>
            <tr>
              <th>Client Name</th>
              <th>Document Group</th>
              <th>Document Name</th>
              <th>Uploaded On</th>
              <th>File</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($documents as $doc): ?>
              <tr>
                <td><?= htmlspecialchars($doc['client_name']) ?></td>
                <td><?= htmlspecialchars($doc['group_name']) ?></td>
                <td><?= htmlspecialchars($doc['document_name']) ?></td>
                <td><?= date('Y-m-d H:i', strtotime($doc['upload_date'])) ?></td>
                <td>
                  <a href="<?= htmlspecialchars($doc['filename']) ?>" target="_blank" download>
                    View / Download
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <?php if ($totalPages > 1): ?>
        <nav>
          <ul class="pagination justify-content-center">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                <a
                  class="page-link"
                  href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>"
                >
                  <?= $p ?>
                </a>
              </li>
            <?php endfor; ?>
          </ul>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</body>
</html>
