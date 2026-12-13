/**
 * Boutique de Timbres Numériques — panel d'administration
 * - sélection multiple des lignes (cases à cocher)
 * - confirmation avant les actions destructives
 * - actions POST protégées par le jeton CSRF
 */
(function () {
    'use strict';

    var jeton = document.querySelector('meta[name="csrf-token"]').content;
    var modalEl = document.getElementById('modalConfirmation');
    var modal = modalEl ? new bootstrap.Modal(modalEl) : null;
    var actionEnAttente = null;

    // --------------------------------------------------------
    // Fenêtre de confirmation commune
    // --------------------------------------------------------
    function confirmer(message, libelleBouton, action, libelleNon) {
        if (!modal) {
            if (window.confirm(message)) action();
            return;
        }
        document.getElementById('modalConfirmationTexte').textContent = message;
        document.getElementById('modalConfirmationOk').textContent = libelleBouton || 'Confirmer';
        document.getElementById('modalConfirmationNon').textContent = libelleNon || 'Annuler';
        actionEnAttente = action;
        modal.show();
    }

    if (modalEl) {
        document.getElementById('modalConfirmationOk').addEventListener('click', function () {
            modal.hide();
            if (actionEnAttente) actionEnAttente();
            actionEnAttente = null;
        });
    }

    // --------------------------------------------------------
    // Boutons de formulaire avec data-confirm="message"
    // --------------------------------------------------------
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('button[data-confirm][type="submit"]');
        if (!btn || btn.dataset.confirme === '1') return;
        e.preventDefault();
        confirmer(btn.dataset.confirm, btn.dataset.confirmLibelle, function () {
            btn.dataset.confirme = '1';
            btn.form.requestSubmit(btn);
            btn.dataset.confirme = '';
        }, btn.dataset.confirmNon);
    });

    // --------------------------------------------------------
    // Boutons « action POST » sur une ligne :
    // data-post-url, data-post-id, data-confirm (optionnel),
    // data-post-xxx = champ supplémentaire xxx
    // --------------------------------------------------------
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-post-url]');
        if (!btn) return;
        e.preventDefault();

        var envoyer = function () {
            var form = document.createElement('form');
            form.method = 'post';
            form.action = btn.dataset.postUrl;
            var champs = { csrf_token: jeton };
            Object.keys(btn.dataset).forEach(function (cle) {
                if (cle.indexOf('post') === 0 && cle !== 'postUrl') {
                    champs[cle.charAt(4).toLowerCase() + cle.slice(5)] = btn.dataset[cle];
                }
            });
            Object.keys(champs).forEach(function (nom) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = nom;
                input.value = champs[nom];
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
        };

        if (btn.dataset.confirm) {
            confirmer(btn.dataset.confirm, btn.dataset.confirmLibelle, envoyer, btn.dataset.confirmNon);
        } else {
            envoyer();
        }
    });

    // --------------------------------------------------------
    // Sélection multiple : .js-tout-cocher + .js-ligne
    // dans un conteneur [data-selection]
    // --------------------------------------------------------
    document.querySelectorAll('[data-selection]').forEach(function (zone) {
        var tout   = zone.querySelector('.js-tout-cocher');
        var barre  = zone.querySelector('.barre-lot');
        var compte = zone.querySelector('.js-nb-selection');

        function lignes() {
            return Array.prototype.filter.call(zone.querySelectorAll('.js-ligne'), function (c) {
                return !c.disabled && c.closest('tr, .js-carte').style.display !== 'none';
            });
        }

        function maj() {
            var cochees = zone.querySelectorAll('.js-ligne:checked').length;
            if (barre) barre.classList.toggle('visible', cochees > 0);
            if (compte) compte.textContent = cochees;
            zone.querySelectorAll('[data-besoin-selection]').forEach(function (b) {
                b.disabled = cochees === 0;
            });
            if (tout) {
                var visibles = lignes();
                tout.checked = visibles.length > 0 && visibles.every(function (c) { return c.checked; });
                tout.indeterminate = cochees > 0 && !tout.checked;
            }
        }

        if (tout) {
            tout.addEventListener('change', function () {
                lignes().forEach(function (c) { c.checked = tout.checked; });
                maj();
            });
        }
        zone.addEventListener('change', function (e) {
            if (e.target.classList.contains('js-ligne')) maj();
        });
        maj();
    });

    // --------------------------------------------------------
    // Filtre instantané d'un tableau : input[data-filtre-table="#id"]
    // --------------------------------------------------------
    document.querySelectorAll('[data-filtre-table]').forEach(function (input) {
        var table = document.querySelector(input.dataset.filtreTable);
        if (!table) return;
        input.addEventListener('input', function () {
            var q = input.value.toLowerCase();
            table.querySelectorAll('tbody tr[data-ligne]').forEach(function (tr) {
                tr.style.display = tr.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
            });
        });
    });

    // --------------------------------------------------------
    // Fenêtre « Vider la table » : le bouton ne s'active que si
    // l'admin a retapé exactement le nom de la table
    // --------------------------------------------------------
    document.querySelectorAll('[data-confirmation-attendue]').forEach(function (input) {
        var bouton = document.querySelector(input.dataset.bouton);
        input.addEventListener('input', function () {
            bouton.disabled = input.value.trim() !== input.dataset.confirmationAttendue;
        });
    });
    // --------------------------------------------------------
    // Classement des tableaux sans pagination (flèche à côté du
    // titre, entete_tri_js) : les lignes sont réordonnées sur place.
    // Les cases vides (« — », « jamais ») restent toujours à la fin.
    // --------------------------------------------------------
    var comparerTexte = new Intl.Collator('fr', { sensitivity: 'base', numeric: true }).compare;
    var valeurTri = function (cellule, type) {
        if (!cellule) return null;
        var t = (cellule.dataset.tri !== undefined ? cellule.dataset.tri : cellule.innerText).trim();
        if (t === '' || t === '—' || t === 'jamais') return null;
        if (type === 'nombre') {
            var n = parseFloat(t.replace(/[^\d,.-]/g, '').replace(',', '.'));
            return isNaN(n) ? null : n;
        }
        if (type === 'date') {   // 06/05/1840, 06/05/1840 14:32 ou 1943
            var d = t.match(/(\d{2})\/(\d{2})\/(\d{4})(?:\s+(\d{2}):(\d{2})(?::(\d{2}))?)?/);
            if (d) return Number(d[3] + d[2] + d[1] + (d[4] || '00') + (d[5] || '00') + (d[6] || '00'));
            var a = t.match(/^(\d{4})$/);
            return a ? Number(a[1] + '0101000000') : null;
        }
        return t;
    };

    document.addEventListener('click', function (e) {
        var choix = e.target.closest('.entete-tri[data-tri-type] [data-tri-sens]');
        if (!choix) return;
        var entete = choix.closest('.entete-tri');
        var th     = entete.closest('th');
        var table  = th.closest('table');
        var corps  = table.tBodies[0];
        var col    = th.cellIndex;
        var type   = entete.dataset.triType;
        var sens   = choix.dataset.triSens;
        // Lignes de données (pas le message « Aucun … » sur toute la largeur)
        var lignes = Array.prototype.filter.call(corps.rows, function (r) { return !r.querySelector('td[colspan]'); });
        lignes.forEach(function (r, i) { if (r.dataset.ordreInitial === undefined) r.dataset.ordreInitial = i; });

        lignes.sort(function (l1, l2) {
            if (sens === '') return l1.dataset.ordreInitial - l2.dataset.ordreInitial;   // ordre de départ
            var v1 = valeurTri(l1.cells[col], type), v2 = valeurTri(l2.cells[col], type);
            if (v1 === null || v2 === null) return (v1 === null) - (v2 === null);
            var r = type === 'texte' ? comparerTexte(v1, v2) : v1 - v2;
            return sens === 'desc' ? -r : r;
        });
        lignes.forEach(function (r) { corps.appendChild(r); });

        // Colonne active : titre souligné, flèche ↑ ou ↓, choix coché
        table.querySelectorAll('.entete-tri[data-tri-type]').forEach(function (autre) {
            var actif = autre === entete && sens !== '';
            var bouton = autre.querySelector('.btn-entete-tri');
            bouton.classList.toggle('actif', actif);
            bouton.querySelector('.bi').className = 'bi ' + (actif ? (sens === 'desc' ? 'bi-arrow-down' : 'bi-arrow-up') : 'bi-chevron-down');
            autre.querySelectorAll('[data-tri-sens]').forEach(function (c) {
                c.classList.toggle('active', actif && c.dataset.triSens === sens);
            });
            autre.querySelectorAll('[data-tri-retirer]').forEach(function (li) { li.classList.toggle('d-none', !actif); });
        });
    });
}());
