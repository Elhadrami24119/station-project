<?php
// pages/parametres.php
require_once __DIR__ . "/../includes/functions.php";
// ✅ Vérification de sécurité : accès uniquement via index.php avec session active
if (!isset($db) || !isset($_SESSION['user_id'])) {
    header('HTTP/1.1 403 Forbidden');
    die('<div class="alert alert-danger">Accès non autorisé.</div>');
}

$success = '';
$error = '';

// Traitement du changement de mot de passe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // ✅ Récupérer l'utilisateur avec vérification
    $query = "SELECT id_user, password FROM utilisateur WHERE id_user = :id";
    $stmt = $db->prepare($query);
    $stmt->bindValue(':id', $_SESSION['user_id'], PDO::PARAM_INT);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        $error = 'Utilisateur non trouvé.';
    } elseif (!password_verify($current_password, $user['password'])) {
        $error = 'Mot de passe actuel incorrect.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Les mots de passe ne correspondent pas.';
    } elseif (strlen($new_password) < 6) {
        $error = 'Le mot de passe doit contenir au moins 6 caractères.';
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $update = $db->prepare("UPDATE utilisateur SET password = :password WHERE id_user = :id");
        $update->bindValue(':password', $hashed);
        $update->bindValue(':id', $_SESSION['user_id'], PDO::PARAM_INT);
        
        if ($update->execute()) {
            $success = '✅ Mot de passe changé avec succès.';
        } else {
            $error = '❌ Erreur lors de la mise à jour.';
        }
    }
}

// ✅ Récupérer les informations de l'utilisateur connecté (sécurisé)
$query = "SELECT id_user, nom, prenom, email, role FROM utilisateur WHERE id_user = :id";
$stmt = $db->prepare($query);
$stmt->bindValue(':id', $_SESSION['user_id'], PDO::PARAM_INT);
$stmt->execute();
$currentUser = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$currentUser) {
    session_destroy();
    header('Location: login.php?error=session_expired');
    exit;
}
?>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px;">
    <!-- Profil utilisateur -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><i class="fas fa-user-circle"></i> Mon Profil</h2>
        </div>
        <div style="padding: 20px;">
            <div style="text-align: center; margin-bottom: 30px;">
                <div style="width: 120px; height: 120px; border-radius: 50%; background: linear-gradient(135deg, #667eea, #764ba2); display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 48px; margin: 0 auto 20px;">
                    <?php 
                    $firstLetter = strtoupper(substr($currentUser['prenom'] ?? 'U', 0, 1));
                    $secondLetter = strtoupper(substr($currentUser['nom'] ?? 'U', 0, 1));
                    echo $firstLetter . $secondLetter;
                    ?>
                </div>
                <h3 style="margin: 0 0 5px 0;">
                    <?php echo htmlspecialchars(($currentUser['prenom'] ?? '') . ' ' . ($currentUser['nom'] ?? '')); ?>
                </h3>
                <p style="color: var(--text-secondary); margin: 0;">
                    <i class="fas fa-envelope"></i> 
                    <?php echo htmlspecialchars($currentUser['email'] ?? 'N/A'); ?>
                </p>
                <span style="background: <?php 
                    echo match($currentUser['role'] ?? '') {
                        'admin' => 'linear-gradient(135deg, #F56565, #C53030)',
                        'gerant', 'manager' => 'linear-gradient(135deg, #ED8936, #DD6B20)',
                        'employe', 'employé' => 'linear-gradient(135deg, #48BB78, #38A169)',
                        default => 'linear-gradient(135deg, #4A90E2, #667EEA)'
                    };
                ?>; 
                color: white; padding: 8px 20px; border-radius: 20px; font-size: 14px; font-weight: 600; display: inline-block; margin-top: 15px;">
                    <i class="fas fa-<?php 
                        echo match($currentUser['role'] ?? '') {
                            'admin' => 'user-shield',
                            'gerant', 'manager' => 'user-tie',
                            'employe', 'employé' => 'user-hard-hat',
                            default => 'user'
                        };
                    ?>"></i> 
                    <?php echo ucfirst(htmlspecialchars($currentUser['role'] ?? 'Utilisateur')); ?>
                </span>
            </div>
            
            <div style="background: var(--light); padding: 20px; border-radius: 10px;">
                <h4 style="margin: 0 0 15px 0; color: var(--text-primary);">
                    <i class="fas fa-info-circle"></i> Informations du compte
                </h4>
                <div style="display: grid; gap: 10px;">
                    <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid var(--border-color);">
                        <span style="color: var(--text-secondary);">ID utilisateur:</span>
                        <strong>#<?php echo (int)($currentUser['id_user'] ?? 0); ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid var(--border-color);">
                        <span style="color: var(--text-secondary);">Membre depuis:</span>
                        <strong><?php 
                            // ✅ Contournement : comme il n'y a pas de created_at, on affiche "N/A" ou la date de première connexion si vous l'ajoutez plus tard
                            echo '<span style="color: var(--text-secondary);">Non disponible</span>';
                        ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 10px 0;">
                        <span style="color: var(--text-secondary);">Statut:</span>
                        <span style="background: #48BB78; color: white; padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 600;">
                            <i class="fas fa-check-circle"></i> Actif
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Changement de mot de passe -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><i class="fas fa-lock"></i> Sécurité</h2>
        </div>
        <div style="padding: 20px;">
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <input type="hidden" name="change_password" value="1">
                
                <div class="form-group">
                    <label class="form-label">Mot de passe actuel *</label>
                    <input type="password" name="current_password" class="form-control" required autocomplete="current-password">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Nouveau mot de passe *</label>
                    <input type="password" name="new_password" id="new_password" class="form-control" required minlength="6" autocomplete="new-password">
                    <small style="color: var(--text-secondary); display: block; margin-top: 5px;">
                        <i class="fas fa-info-circle"></i> Minimum 6 caractères, avec lettres et chiffres recommandés
                    </small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Confirmer le nouveau mot de passe *</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" required minlength="6" autocomplete="new-password">
                </div>
                
                <div id="password-strength" style="margin: 15px 0; min-height: 30px;"></div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-key"></i> Changer le mot de passe
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Paramètres système -->
<div class="card" style="margin-top: 25px;">
    <div class="card-header">
        <h2 class="card-title"><i class="fas fa-cog"></i> Paramètres système</h2>
    </div>
    <div style="padding: 20px;">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
            <!-- Thème -->
            <div style="background: var(--light); padding: 20px; border-radius: 10px;">
                <h4 style="margin: 0 0 15px 0; color: var(--text-primary);">
                    <i class="fas fa-palette"></i> Apparence
                </h4>
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <span>Mode sombre</span>
                    <button class="theme-toggle" id="theme-toggle-settings" title="Basculer le thème">
                        <i class="fas fa-<?php echo isset($_COOKIE['theme']) && $_COOKIE['theme'] === 'dark' ? 'sun' : 'moon'; ?>"></i>
                    </button>
                </div>
            </div>
            
            <!-- Notifications -->
            <div style="background: var(--light); padding: 20px; border-radius: 10px;">
                <h4 style="margin: 0 0 15px 0; color: var(--text-primary);">
                    <i class="fas fa-bell"></i> Notifications
                </h4>
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                    <span>Notifications email</span>
                    <label class="switch">
                        <input type="checkbox" checked>
                        <span class="slider"></span>
                    </label>
                </div>
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <span>Notifications push</span>
                    <label class="switch">
                        <input type="checkbox">
                        <span class="slider"></span>
                    </label>
                </div>
            </div>
            
            <!-- Langue -->
            <div style="background: var(--light); padding: 20px; border-radius: 10px;">
                <h4 style="margin: 0 0 15px 0; color: var(--text-primary);">
                    <i class="fas fa-language"></i> Langue
                </h4>
                <select class="form-control" id="language-select">
                    <option value="fr" <?php echo (!isset($_COOKIE['lang']) || $_COOKIE['lang'] === 'fr') ? 'selected' : ''; ?>>Français</option>
                    <option value="ar" <?php echo isset($_COOKIE['lang']) && $_COOKIE['lang'] === 'ar' ? 'selected' : ''; ?>>العربية</option>
                    <option value="en" <?php echo isset($_COOKIE['lang']) && $_COOKIE['lang'] === 'en' ? 'selected' : ''; ?>>English</option>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- Informations système -->
<div class="card" style="margin-top: 25px;">
    <div class="card-header">
        <h2 class="card-title"><i class="fas fa-server"></i> Informations système</h2>
    </div>
    <div style="padding: 20px;">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
            <div>
                <strong>Version de l'application:</strong>
                <p style="color: var(--text-secondary);">2.0.0-beta</p>
            </div>
            <div>
                <strong>Version PHP:</strong>
                <p style="color: var(--text-secondary);"><?= htmlspecialchars(phpversion()) ?></p>
            </div>
            <div>
                <strong>Base de données:</strong>
                <p style="color: var(--text-secondary);">
                    <?php 
                        try {
                            $version = $db->query('SELECT VERSION()')->fetchColumn();
                            echo htmlspecialchars($version);
                        } catch (Exception $e) {
                            echo 'Inconnue';
                        }
                    ?>
                </p>
            </div>
            <div>
                <strong>Serveur web:</strong>
                <p style="color: var(--text-secondary);"><?= htmlspecialchars($_SERVER['SERVER_SOFTWARE'] ?? 'Inconnu') ?></p>
            </div>
        </div>
    </div>
</div>

<!-- CSS pour les interrupteurs (toggle switch) -->
<style>
.switch {
    position: relative; display: inline-block; width: 50px; height: 24px;
}
.switch input { opacity: 0; width: 0; height: 0; }
.slider {
    position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0;
    background-color: #ccc; transition: .4s; border-radius: 24px;
}
.slider:before {
    position: absolute; content: ""; height: 16px; width: 16px; left: 4px; bottom: 4px;
    background-color: white; transition: .4s; border-radius: 50%;
}
input:checked + .slider { background-color: #48BB78; }
input:checked + .slider:before { transform: translateX(26px); }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 🔐 Force autocomplete="off" sur les mots de passe critiques
    document.querySelectorAll('input[type="password"]').forEach(el => {
        el.setAttribute('autocomplete', 'off');
    });

    // 🔋 Force le thème à partir du localStorage
    if (localStorage.getItem('darkMode') === 'enabled') {
        document.body.classList.add('dark-mode');
    }

    // 🌙 Toggle thème
    document.getElementById('theme-toggle-settings')?.addEventListener('click', function() {
        document.body.classList.toggle('dark-mode');
        const isDark = document.body.classList.contains('dark-mode');
        localStorage.setItem('darkMode', isDark ? 'enabled' : 'disabled');
        this.innerHTML = `<i class="fas fa-${isDark ? 'sun' : 'moon'}"></i>`;
    });

    // 🌍 Changement de langue
    document.getElementById('language-select')?.addEventListener('change', function() {
        const lang = this.value;
        document.cookie = `lang=${lang}; path=/; max-age=${30*24*60*60}`;
        // Optionnel : recharger ou changer dynamiquement
        // alert(`Langue changée en ${lang === 'ar' ? 'العربية' : lang === 'en' ? 'English' : 'Français'}`);
    });

    // 🔒 Force du mot de passe (optionnel — amélioration UX)
    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');
    const strengthDiv = document.getElementById('password-strength');

    newPassword?.addEventListener('input', function() {
        const pwd = this.value;
        let score = 0;
        if (pwd.length >= 6) score++;
        if (pwd.length >= 8) score++;
        if (/[a-z]/.test(pwd) && /[A-Z]/.test(pwd)) score++;
        if (/\d/.test(pwd)) score++;
        if (/[^a-zA-Z\d]/.test(pwd)) score++;

        const colors = ['#F56565', '#ED8936', '#ECC94B', '#48BB78', '#38A169'];
        const labels = ['Très faible', 'Faible', 'Moyen', 'Fort', 'Très fort'];
        const color = colors[Math.min(score, 4)] || '#ccc';
        const label = labels[score] || 'Très faible';

        strengthDiv.innerHTML = `
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="flex:1;height:8px;background:#E2E8F0;border-radius:4px;overflow:hidden;">
                    <div style="width:${Math.min(score * 20, 100)}%;height:100%;background:${color};transition:width 0.3s;"></div>
                </div>
                <span style="color:${color};font-weight:600;">${label}</span>
            </div>
        `;
    });

    confirmPassword?.addEventListener('input', function() {
        if (this.value && this.value !== newPassword?.value) {
            this.style.borderColor = '#F56565';
            this.style.boxShadow = '0 0 0 2px rgba(245,101,101,0.2)';
        } else if (this.value) {
            this.style.borderColor = '#48BB78';
            this.style.boxShadow = '0 0 0 2px rgba(72,187,120,0.2)';
        } else {
            this.style.borderColor = '';
            this.style.boxShadow = '';
        }
    });
});
</script>