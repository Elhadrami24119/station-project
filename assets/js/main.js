// assets/js/main.js

document.addEventListener('DOMContentLoaded', function() {

    // ========================================
    // 1. VÉRIFICATION DU RÔLE UTILISATEUR
    // ========================================

    const userRole = document.body.dataset.userRole || 'admin';
    const userId   = document.body.dataset.userId   || null;

    const permissions = {
        admin:   { canCreate: true,  canEdit: true,  canDelete: true,  canView: true, canExport: true  },
        gerant:  { canCreate: true,  canEdit: true,  canDelete: false, canView: true, canExport: true  },
        employe: { canCreate: false, canEdit: false, canDelete: false, canView: true, canExport: false },
        client:  { canCreate: false, canEdit: false, canDelete: false, canView: true, canExport: false }
    };

    const userPermissions = permissions[userRole] || permissions.client;

    if (!userPermissions.canCreate) {
        document.querySelectorAll('.btn-create, [data-action="create"]').forEach(btn => {
            btn.disabled = true;
            btn.title = "Vous n'avez pas la permission";
            btn.style.opacity = '0.5';
            btn.style.cursor  = 'not-allowed';
        });
    }

    if (!userPermissions.canDelete) {
        document.querySelectorAll('.btn-delete, [data-action="delete"]').forEach(btn => {
            btn.disabled = true;
            btn.title = "Vous n'avez pas la permission de supprimer";
            btn.style.opacity = '0.5';
            btn.style.cursor  = 'not-allowed';
        });
    }

    // ========================================
    // 2. TOGGLE SIDEBAR
    // ========================================

    const toggleSidebar = document.getElementById('toggle-sidebar');
    const mobileToggle  = document.getElementById('mobile-toggle');
    const sidebar       = document.getElementById('sidebar');
    const mainContent   = document.querySelector('.main-content');

    // Restaurer l'état sauvegardé
    if (localStorage.getItem('sidebarCollapsed') === 'true') {
        sidebar && sidebar.classList.add('collapsed');
        if (mainContent) mainContent.style.marginLeft = '80px';
    }

    if (toggleSidebar) {
        toggleSidebar.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            const collapsed = sidebar.classList.contains('collapsed');
            if (mainContent) mainContent.style.marginLeft = collapsed ? '80px' : '280px';
            localStorage.setItem('sidebarCollapsed', collapsed);
        });
    }

    if (mobileToggle) {
        mobileToggle.addEventListener('click', function() {
            sidebar && sidebar.classList.toggle('active');
        });
    }

    document.querySelectorAll('.sidebar-nav a').forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                sidebar && sidebar.classList.remove('active');
            }
        });
    });

    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 768 && sidebar) {
            if (!sidebar.contains(e.target) && mobileToggle && !mobileToggle.contains(e.target)) {
                sidebar.classList.remove('active');
            }
        }
    });

    // ========================================
    // 3. DARK / LIGHT MODE  ← CORRIGÉ
    // ========================================

    const themeToggle = document.getElementById('theme-toggle');

    function applyTheme(theme) {
        const icon = themeToggle ? themeToggle.querySelector('i') : null;
        if (theme === 'dark') {
            document.body.classList.add('dark-mode');
            if (icon) { icon.classList.remove('fa-moon'); icon.classList.add('fa-sun'); }
        } else {
            document.body.classList.remove('dark-mode');
            if (icon) { icon.classList.remove('fa-sun'); icon.classList.add('fa-moon'); }
        }
    }

    // Appliquer le thème sauvegardé immédiatement
    applyTheme(localStorage.getItem('theme') || 'light');

    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            const newTheme = document.body.classList.contains('dark-mode') ? 'light' : 'dark';
            applyTheme(newTheme);
            localStorage.setItem('theme', newTheme);
        });
    }

    // ========================================
    // 4. RECHERCHE SIDEBAR
    // ========================================

    const sidebarSearch = document.getElementById('sidebar-search');
    if (sidebarSearch) {
        sidebarSearch.addEventListener('input', function(e) {
            const term = e.target.value.toLowerCase();
            document.querySelectorAll('.sidebar-nav li').forEach(item => {
                item.style.display = item.textContent.toLowerCase().includes(term) ? '' : 'none';
            });
        });
    }

    // ========================================
    // 5. FORMULAIRES AJAX
    // ========================================

    document.querySelectorAll('.ajax-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();

            const action = form.querySelector('[name="action"]')?.value;
            if (action === 'add'    && !userPermissions.canCreate) { showNotification('Erreur', "Pas la permission de créer",     'error'); return; }
            if (action === 'update' && !userPermissions.canEdit)   { showNotification('Erreur', "Pas la permission de modifier",  'error'); return; }
            if (action === 'delete' && !userPermissions.canDelete) { showNotification('Erreur', "Pas la permission de supprimer", 'error'); return; }

            if (!validateForm(form)) return;

            const formData  = new FormData(form);
            const submitBtn = form.querySelector('button[type="submit"]');
            const origHTML  = submitBtn ? submitBtn.innerHTML : '';

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Traitement...';
            }

            formData.append('user_role', userRole);
            formData.append('user_id',   userId);

            fetch(form.action || window.location.href, { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Succès', data.message || 'Opération réussie', 'success');
                        if (data.reload)    setTimeout(() => location.reload(),                    1000);
                        if (data.redirect)  setTimeout(() => window.location.href = data.redirect, 1000);
                        const m = form.closest('.modal');
                        if (m && m.id) closeModal(m.id);
                    } else {
                        showNotification('Erreur', data.message || 'Une erreur est survenue', 'error');
                    }
                })
                .catch(() => showNotification('Erreur', 'Erreur de connexion', 'error'))
                .finally(() => {
                    if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = origHTML; }
                });
        });
    });

    // ========================================
    // 6. VALIDATION DES FORMULAIRES
    // ========================================

    function validateForm(form) {
        let valid = true;

        form.querySelectorAll('[required]').forEach(field => {
            field.style.borderColor = '';
            field.parentNode.querySelectorAll('.error-message').forEach(e => e.remove());

            const addError = msg => {
                valid = false;
                field.style.borderColor = '#F56565';
                const span = document.createElement('span');
                span.className = 'error-message';
                span.style.cssText = 'color:#F56565;font-size:12px;display:block;margin-top:4px;';
                span.textContent = msg;
                field.parentNode.appendChild(span);
            };

            if (!field.value.trim()) addError('Ce champ est obligatoire');
            else if (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(field.value)) addError('Email invalide');
        });

        return valid;
    }

    window.validateForm = validateForm;

    // ========================================
    // 7. NOTIFICATIONS
    // ========================================

    function showNotification(title, message, type = 'info') {
        document.querySelectorAll('.admin-notification').forEach(n => n.remove());

        const colors = { success: '#48BB78', error: '#F56565', warning: '#ED8936', info: '#4299E1' };
        const icons  = { success: 'fa-check-circle', error: 'fa-times-circle', warning: 'fa-exclamation-triangle', info: 'fa-info-circle' };
        const isDark = document.body.classList.contains('dark-mode');

        const notif = document.createElement('div');
        notif.className = 'admin-notification';
        notif.style.cssText = `
            position:fixed; top:20px; right:20px; z-index:99999;
            background:${isDark ? '#2D3748' : '#fff'}; border-left:4px solid ${colors[type]};
            border-radius:10px; padding:15px 20px; min-width:300px; max-width:400px;
            box-shadow:0 10px 30px rgba(0,0,0,0.2);
            animation:notifIn 0.3s ease; display:flex; align-items:flex-start; gap:12px;
        `;
        notif.innerHTML = `
            <i class="fas ${icons[type]}" style="color:${colors[type]};font-size:20px;margin-top:2px;flex-shrink:0;"></i>
            <div style="flex:1;">
                <strong style="display:block;color:${isDark ? '#E2E8F0' : '#2D3748'};margin-bottom:3px;">${title}</strong>
                <span style="color:${isDark ? '#A0AEC0' : '#718096'};font-size:14px;">${message}</span>
            </div>
            <button style="background:none;border:none;font-size:18px;cursor:pointer;color:#A0AEC0;padding:0;line-height:1;">&times;</button>
        `;

        if (!document.getElementById('notif-keyframes')) {
            const s = document.createElement('style');
            s.id = 'notif-keyframes';
            s.textContent = `
                @keyframes notifIn  { from { transform:translateX(120%); opacity:0; } to { transform:translateX(0); opacity:1; } }
                @keyframes notifOut { from { transform:translateX(0);    opacity:1; } to { transform:translateX(120%); opacity:0; } }
            `;
            document.head.appendChild(s);
        }

        document.body.appendChild(notif);

        const closeBtn = notif.querySelector('button');
        const dismiss  = () => { notif.style.animation = 'notifOut 0.3s ease'; setTimeout(() => notif.remove(), 300); };
        closeBtn.addEventListener('click', dismiss);
        setTimeout(() => { if (notif.parentElement) dismiss(); }, 5000);
    }

    window.showNotification = showNotification;

    // ========================================
    // 8. CONFIRMATION SUPPRESSION
    // ========================================

    document.querySelectorAll('.btn-delete:not([disabled])').forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!userPermissions.canDelete) {
                e.preventDefault();
                showNotification('Erreur', "Vous n'avez pas la permission de supprimer", 'error');
                return;
            }
            if (typeof Swal === 'undefined' && !confirm('Êtes-vous sûr de vouloir supprimer cet élément ?')) {
                e.preventDefault();
            }
        });
    });

    // ========================================
    // 9. ANIMATION AU SCROLL
    // ========================================

    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity   = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });

    document.querySelectorAll('.stat-card, .card').forEach(card => {
        card.style.opacity    = '0';
        card.style.transform  = 'translateY(20px)';
        card.style.transition = 'all 0.5s ease';
        observer.observe(card);
    });

    // ========================================
    // 10. EXPORT CSV
    // ========================================

    window.exportTableToCSV = function(tableId, filename = 'export.csv') {
        if (!userPermissions.canExport) { showNotification('Erreur', "Pas la permission d'exporter", 'error'); return; }

        const table = document.getElementById(tableId);
        if (!table) { showNotification('Erreur', 'Tableau non trouvé', 'error'); return; }

        const csv = Array.from(table.querySelectorAll('tr')).map(row =>
            Array.from(row.querySelectorAll('td, th')).slice(0, -1)
                 .map(col => '"' + col.innerText.replace(/"/g, '""').trim() + '"').join(',')
        );

        const link = document.createElement('a');
        link.download = filename;
        link.href = URL.createObjectURL(new Blob([csv.join('\n')], { type: 'text/csv' }));
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        showNotification('Succès', 'Export CSV réussi', 'success');
    };

    // ========================================
    // 11. GESTION DES MODALS
    // ========================================

    window.openModal = function(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) { modal.style.display = 'flex'; document.body.style.overflow = 'hidden'; }
    };

    window.closeModal = function(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
        const form = modal.querySelector('form');
        if (form) {
            form.reset();
            form.querySelectorAll('.error-message').forEach(el => el.remove());
            form.querySelectorAll('[style*="border-color"]').forEach(el => el.style.borderColor = '');
        }
    };

    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', e => { if (e.target === modal && modal.id) closeModal(modal.id); });
    });

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal[style*="display: flex"]').forEach(m => { if (m.id) closeModal(m.id); });
        }
    });

    // ========================================
    // 12. FONCTIONS UTILITAIRES
    // ========================================

    window.formatNumber   = n => new Intl.NumberFormat('fr-FR').format(n);
    window.formatCurrency = n => new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(n) + ' MRU';
    window.printPage      = () => window.print();
    window.confirmDelete  = (msg = 'Êtes-vous sûr ?') => confirm(msg);

    // ========================================
    // 13. GESTION DES ERREURS
    // ========================================

    window.addEventListener('error',              e => console.error('Erreur JS :', e.error));
    window.addEventListener('unhandledrejection', e => console.error('Promesse rejetée :', e.reason));

    console.log('✅ main.js chargé | Rôle:', userRole, '| Permissions:', userPermissions);
});