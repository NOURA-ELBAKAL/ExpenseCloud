<?php
// Authentification + rôles. À inclure en haut de CHAQUE page.
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Qui a le droit d'ouvrir quelle page (une seule source de vérité)
const ACCES = [
    'index.php'        => ['Dashboard',   ['employe', 'responsable', 'directeur', 'admin']],
    'depenses.php'     => ['Dépenses',    ['employe', 'responsable', 'admin']],
    'budgets.php'      => ['Budgets',     ['responsable', 'admin']],
    'categories.php'   => ['Catégories',  ['admin']],
    'rapports.php'     => ['Rapports',    ['responsable', 'directeur', 'admin']],
    'utilisateurs.php' => ['Utilisateurs', ['admin']],
];

const ROLES = [
    'employe'     => 'Employé',
    'responsable' => 'Responsable financier',
    'directeur'   => 'Directeur',
    'admin'       => 'Administrateur',
];

if (!function_exists('flash')) {
    function flash($type, $msg) { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }
}

function estConnecte()  { return isset($_SESSION['user']); }
function utilisateur()  { return $_SESSION['user'] ?? null; }
function roleActuel()   { return $_SESSION['user']['role'] ?? null; }
function aRole(array $roles) { return in_array(roleActuel(), $roles, true); }

function requireLogin() {
    if (!estConnecte()) { header('Location: login.php'); exit; }
}

// Vérifie connexion + droit d'accès à la page courante
function requirePage() {
    requireLogin();
    $page = basename($_SERVER['PHP_SELF']);
    if (isset(ACCES[$page]) && !aRole(ACCES[$page][1])) {
        flash('danger', "Accès refusé : votre rôle ne permet pas d'ouvrir cette page.");
        header('Location: index.php'); exit;
    }
}