<?php
$route = (string)($_GET['r'] ?? 'dashboard');
$user = $_SESSION['user'] ?? ['username' => 'Vendedor', 'full_name' => 'Vendedor'];
$initial = preg_match('/^./us', (string)$user['username'], $initialMatch) ? $initialMatch[0] : 'V';
$initial = function_exists('mb_strtoupper') ? mb_strtoupper($initial, 'UTF-8') : strtoupper($initial);
$navigation = [
    'dashboard' => ['Panel principal', '⌂'],
    'inventory' => ['Inventario', '▦'],
    'sales/create' => ['Registrar venta', '+'],
    'sales/history' => ['Historial de ventas', '≡'],
    'reports' => ['Reportes', '▥'],
];
$active = $route === 'sales/store' || str_starts_with($route, 'sales/') ? ($route === 'sales/create' ? 'sales/create' : 'sales/history') : $route;
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#315d43"><title><?= e($title ?? APP_NAME) ?> · <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="<?= e(BASE_URL) ?>/css/estilos.css">
</head>
<body>
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<div class="app-shell">
  <aside class="sidebar">
    <a class="brand" href="<?= e(url('dashboard')) ?>"><span class="brand-mark">▦</span><span><strong>Bodega</strong><small>GESTIÓN DE INVENTARIO</small></span></a>
    <p class="nav-caption">ESPACIO DE TRABAJO</p>
    <nav class="side-nav" aria-label="Navegación principal">
      <?php foreach ($navigation as $key => [$label, $icon]): ?>
        <a class="nav-link <?= $active === $key ? 'active' : '' ?>" href="<?= e(url($key)) ?>"><span class="nav-icon"><?= e($icon) ?></span><span><?= e($label) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-note"><strong>Conectado a MySQL</strong><span>Persistencia centralizada</span></div>
    <div class="sidebar-user"><div class="avatar"><?= e($initial) ?></div><div><strong><?= e($user['full_name'] ?? $user['username']) ?></strong><small><?= e($user['username']) ?></small></div><form method="post" action="<?= e(url('logout')) ?>"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><button class="logout" aria-label="Cerrar sesión" title="Cerrar sesión">↗</button></form></div>
  </aside>
  <main id="contenido" class="workspace">
    <header class="topbar"><div><span class="eyebrow">SISTEMA DE GESTIÓN DE BODEGA</span><strong><?= e($title ?? APP_NAME) ?></strong></div><span class="live-badge"><i></i> Datos en MySQL</span></header>
    <div class="main-content">
      <?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div><?php endif; ?>
