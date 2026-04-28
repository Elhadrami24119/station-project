<?php
// logout.php
session_start();

// Sauvegarder le nom de l'utilisateur avant de détruire la session
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Utilisateur';

// Détruire toutes les variables de session
session_unset();

// Détruire la session
session_destroy();

// Supprimer le cookie de session
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

// Rediriger vers la page de connexion avec un message
header('Location: login.php?logout=success');
exit;
?>