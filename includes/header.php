<?php
$pageTitle  = $pageTitle  ?? 'Katara Flow';
$bodyClass  = $bodyClass  ?? '';
$showHeader = $showHeader ?? true;
$headerName = $headerName ?? '';
$headerRole = $headerRole ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo e($pageTitle); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <link rel="stylesheet" href="css/style.css">
</head>
<body<?php echo $bodyClass ? ' class="' . e($bodyClass) . '"' : ''; ?>>
<?php if ($showHeader): ?>
  <div class="header">
    <div class="logo"><img src="img/katara_flow_name_white.png" alt="Katara Flow"></div>
  </div>
<?php if ($headerName): ?>
  <div class="userbar">
    <span><?php echo e($headerName); ?><?php if ($headerRole): ?> <span class="badge bg-light text-dark"><?php echo e($headerRole); ?></span><?php endif; ?></span>
    <a href="change-password.php">Change password</a>
    <a href="logout.php">Logout</a>
  </div>
<?php endif; ?>
<?php endif; ?>