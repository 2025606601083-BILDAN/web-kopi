<?php
require_once __DIR__ . '/config.php';

function cek_login(): void {
    if (empty($_SESSION['user_id'])) redirect(BASE_URL . 'admin/login.php');
}
function cek_role(array $roles): void {
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
        flash('danger', 'Anda tidak punya akses ke halaman itu.');
        redirect(BASE_URL . (($_SESSION['role'] ?? '') === 'kasir' ? 'admin/pos.php' : 'admin/index.php'));
    }
}
function uid(): int { return (int)($_SESSION['user_id'] ?? 0); }
function role(): string { return $_SESSION['role'] ?? ''; }
function is_admin(): bool { return in_array(role(), ['superadmin', 'admin'], true); }
function is_super(): bool { return role() === 'superadmin'; }
function home_admin(): string { return BASE_URL . 'admin/' . (role() === 'kasir' ? 'pos.php' : 'index.php'); }
