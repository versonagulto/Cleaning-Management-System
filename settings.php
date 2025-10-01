<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$page_title = "Settings";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title><?= $page_title ?> - Admin Panel</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />

    <style>
        body {
            background-color: #f8f9fa;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .container {
            flex: 1;
        }
        h1 {
            font-weight: 700;
            color: #212529;
        }
        .settings-card {
            height: 100%;
            border-radius: 12px;
            box-shadow: 0 6px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
            background-color: #fff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 2rem 1.5rem;
            text-align: center;
        }
        .settings-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 25px rgba(0,0,0,0.15);
            text-decoration: none;
        }
        .settings-icon {
            font-size: 3.5rem;
            color: #0d6efd;
            margin-bottom: 1rem;
            transition: color 0.3s ease;
        }
        .settings-card:hover .settings-icon {
            color: #0a58ca;
        }
        .card-title {
            font-size: 1.4rem;
            font-weight: 600;
            margin-bottom: 0.75rem;
            color: #212529;
        }
        .card-text {
            font-size: 1rem;
            color: #6c757d;
            flex-grow: 1;
        }
        /* Responsive */
        @media (max-width: 767.98px) {
            .settings-card {
                padding: 1.5rem 1rem;
            }
            .settings-icon {
                font-size: 3rem;
            }
        }
    </style>
</head>
<body>

<div class="container py-5">
    <h1 class="mb-5 text-center"><?= $page_title ?></h1>
    <div class="row g-4 justify-content-center">
        <div class="col-12 col-md-6 col-lg-4">
            <a href="voucher-list.php" class="settings-card d-block text-decoration-none">
                <i class="bi bi-ticket-perforated settings-icon" aria-hidden="true"></i>
                <h5 class="card-title">Manage Vouchers</h5>
                <p class="card-text">Create and edit discount vouchers for customers.</p>
            </a>
        </div>

        <div class="col-12 col-md-6 col-lg-4">
            <a href="company_settings.php" class="settings-card d-block text-decoration-none">
                <i class="bi bi-building settings-icon" aria-hidden="true"></i>
                <h5 class="card-title">Company Info</h5>
                <p class="card-text">Edit your business details and contact information.</p>
            </a>
        </div>

        <div class="col-12 col-md-6 col-lg-4">
            <a href="invoice_settings.php" class="settings-card d-block text-decoration-none">
                <i class="bi bi-receipt settings-icon" aria-hidden="true"></i>
                <h5 class="card-title">Invoice Settings</h5>
                <p class="card-text">Configure invoice templates and payment options.</p>
            </a>
        </div>

        <div class="col-12 col-md-6 col-lg-4">
            <a href="user_management.php" class="settings-card d-block text-decoration-none">
                <i class="bi bi-people settings-icon" aria-hidden="true"></i>
                <h5 class="card-title">User Management</h5>
                <p class="card-text">Manage admin and staff accounts and permissions.</p>
            </a>
        </div>

        <div class="col-12 col-md-6 col-lg-4">
            <a href="logout.php" class="settings-card d-block text-decoration-none text-danger">
                <i class="bi bi-box-arrow-right settings-icon" aria-hidden="true"></i>
                <h5 class="card-title">Logout</h5>
                <p class="card-text">Sign out of your account securely.</p>
            </a>
        </div>
    </div>
</div>

<!-- Bootstrap Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
