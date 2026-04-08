<?php
/**
 * Admin Layout Header
 * Include this at the top of every admin page
 */

if (!isAdminLoggedIn()) {
    redirect('/admin/login.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="description" content="Tourism System Admin Dashboard">
    <title><?php echo isset($pageTitle) ? esc($pageTitle) . ' - ' : ''; ?>Tourism Admin</title>
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Styles -->
    <link rel="stylesheet" href="/admin/css/admin.css">
    
    <?php if (isset($customCSS)): ?>
        <link rel="stylesheet" href="<?php echo esc($customCSS); ?>">
    <?php endif; ?>
</head>
<body>
    <div class="wrapper">
