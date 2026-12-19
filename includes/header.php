<?php
// includes/header.php - usage: $pageTitle = 'Login'; require 'includes/header.php';
require_once __DIR__ . '/functions.php';
$u = current_user();
?><!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle ?? 'Home') ?> | <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
<link href="<?= url('assets/css/dashboard.css') ?>" rel="stylesheet">
<script>document.documentElement.setAttribute('data-theme',localStorage.getItem('sn-theme')||'dark');</script>
</head>
<body>
<nav class="navbar navbar-expand-lg sticky-top sn-nav">
  <div class="container">
    <a class="navbar-brand brand-grad" href="<?= url('index.php') ?>"><i class="bi bi-journal-bookmark-fill"></i> SmartNotes</a>
    <button class="navbar-toggler border-0" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Toggle menu"><i class="bi bi-list fs-2 text-white"></i></button>
    <div class="collapse navbar-collapse" id="nav">
      <?php $cur = basename($_SERVER['SCRIPT_NAME']);
$links = ['index.php'=>'Home','notes.php'=>'Explore Notes','papers.php'=>'Previous Year Papers','about.php'=>'About Us','contact.php'=>'Contact Us']; ?>
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
        <?php foreach ($links as $f=>$l): ?>
          <li class="nav-item"><a class="nav-link <?= $cur===$f?'active fw-bold':'' ?>" href="<?= url($f) ?>"><?= $l ?></a></li>
        <?php endforeach; ?>
        <li class="nav-item"><a class="nav-link" href="<?= url('index.php#subjects') ?>">Subjects</a></li>
        <?php if ($u): ?>
          <li class="nav-item"><a class="nav-link" href="<?= url($u['role']==='admin'?'admin/dashboard.php':'dashboard.php') ?>">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= url('logout.php') ?>">Logout</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= url('login.php') ?>">Login</a></li>
          <li class="nav-item"><a class="btn btn-grad btn-sm" href="<?= url('register.php') ?>">Get Started</a></li>
        <?php endif; ?>
        <li class="nav-item"><button id="themeToggle" class="btn btn-sm text-white" aria-label="Toggle theme"><i class="bi bi-circle-half"></i></button></li>
      </ul>
    </div>
  </div>
</nav>
<main class="container py-4">
<?php foreach (get_flashes() as $f): ?>
  <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="alert">
    <?= e($f['msg']) ?><button class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endforeach; ?>
