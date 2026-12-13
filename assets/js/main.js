/**
 * Boutique de Timbres Numériques
 * JavaScript principal — effets UI + utilitaires
 */
(function () {
    'use strict';

    // --------------------------------------------------------
    // Fermeture automatique des alertes après 5 secondes
    // --------------------------------------------------------
    // (sauf les erreurs marquées data-garder, qu'il faut avoir le temps de lire)
    document.querySelectorAll('.alert.alert-dismissible:not([data-garder])').forEach(function (alerte) {
        setTimeout(function () {
            var bsAlerte = bootstrap.Alert.getOrCreateInstance(alerte);
            if (bsAlerte) bsAlerte.close();
        }, 5000);
    });

    // --------------------------------------------------------
    // Œil dans chaque champ mot de passe : afficher / masquer la saisie
    // --------------------------------------------------------
    document.querySelectorAll('input[type="password"]').forEach(function (champ) {
        var cadre = document.createElement('div');
        cadre.className = 'champ-mdp';
        champ.parentNode.insertBefore(cadre, champ);
        cadre.appendChild(champ);

        var oeil = document.createElement('button');
        oeil.type = 'button';
        oeil.className = 'btn-oeil';
        oeil.innerHTML = '<i class="bi bi-eye"></i>';
        oeil.setAttribute('aria-label', 'Afficher le mot de passe');
        oeil.setAttribute('aria-pressed', 'false');
        cadre.appendChild(oeil);

        oeil.addEventListener('click', function () {
            var visible = champ.type === 'password';
            champ.type = visible ? 'text' : 'password';
            oeil.innerHTML = '<i class="bi ' + (visible ? 'bi-eye-slash' : 'bi-eye') + '"></i>';
            oeil.setAttribute('aria-label', visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
            oeil.setAttribute('aria-pressed', visible ? 'true' : 'false');
            champ.focus();
        });
    });

    // --------------------------------------------------------
    // Confirmation de déconnexion (optionnel, lien direct sinon)
    // --------------------------------------------------------
    var lienDeconnexion = document.querySelector('a[href*="deconnexion"]');
    if (lienDeconnexion) {
        lienDeconnexion.addEventListener('click', function (e) {
            if (!confirm('Voulez-vous vraiment vous déconnecter ?')) {
                e.preventDefault();
            }
        });
    }

    // --------------------------------------------------------
    // Activation des tooltips Bootstrap sur tous les éléments [title]
    // --------------------------------------------------------
    document.querySelectorAll('[title]').forEach(function (el) {
        new bootstrap.Tooltip(el, { trigger: 'hover' });
    });

    // --------------------------------------------------------
    // Retour en haut de page — bouton flottant
    // --------------------------------------------------------
    var btnTop = document.createElement('button');
    btnTop.id        = 'btnRetourHaut';
    btnTop.innerHTML = '<i class="bi bi-arrow-up"></i>';
    btnTop.className = 'btn btn-primary btn-sm rounded-circle shadow';
    btnTop.style.cssText =
        'position:fixed;bottom:24px;right:24px;width:42px;height:42px;' +
        'display:none;z-index:1050;padding:0;line-height:1;font-size:1.1rem';
    document.body.appendChild(btnTop);

    window.addEventListener('scroll', function () {
        btnTop.style.display = window.scrollY > 350 ? 'block' : 'none';
    });

    btnTop.addEventListener('click', function () {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    // --------------------------------------------------------
    // Animation d'entrée des cartes (Intersection Observer)
    // --------------------------------------------------------
    if ('IntersectionObserver' in window) {
        var observateur = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    observateur.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.timbre-card, .pays-card, .stat-card').forEach(function (el) {
            el.style.opacity    = '0';
            el.style.transform  = 'translateY(16px)';
            el.style.transition = 'opacity .35s ease, transform .35s ease';
            observateur.observe(el);
        });

        // Rend les éléments visibles quand ils entrent dans la vue
        document.addEventListener('animationstart', function () {}, false);
    }

    // Déclenche l'apparition via la classe 'visible'
    document.head.insertAdjacentHTML('beforeend',
        '<style>' +
        '.timbre-card.visible, .pays-card.visible, .stat-card.visible {' +
        '  opacity:1 !important; transform:translateY(0) !important;' +
        '}' +
        '</style>'
    );

    // --------------------------------------------------------
    // Sélection de timbres (catalogue, Mon catalogue), page par page :
    // « Tout sélectionner », compteur et boutons actifs dès 1 case cochée
    // --------------------------------------------------------
    var formSelection = document.getElementById('formSelection');
    var majSelection  = function () {};
    if (formSelection) {
        var caseTout  = document.getElementById('toutSelectionner');
        var lesCases  = function () { return document.querySelectorAll('.case-selection'); };

        majSelection = function () {
            var cases = lesCases(), nb = 0;
            cases.forEach(function (c) { if (c.checked) nb++; });
            formSelection.querySelectorAll('.nb-selection').forEach(function (s) { s.textContent = nb; });
            formSelection.querySelectorAll('button[name="action"]').forEach(function (b) { b.disabled = nb === 0; });
            caseTout.checked       = nb > 0 && nb === cases.length;
            caseTout.indeterminate = nb > 0 && nb < cases.length;
        };
        document.addEventListener('change', function (e) {
            if (e.target.classList.contains('case-selection')) majSelection();
        });
        caseTout.addEventListener('change', function () {
            lesCases().forEach(function (c) { c.checked = caseTout.checked; });
            majSelection();
        });
        majSelection();   // cases déjà cochées par le navigateur (retour arrière)
    }

    // --------------------------------------------------------
    // « Ajouter / Retirer de mon catalogue » sans recharger la page :
    // le formulaire est envoyé en arrière-plan (fetch), puis seuls les
    // boutons et le message changent : la page ne bouge pas.
    // En cas de problème, le formulaire est envoyé normalement.
    // --------------------------------------------------------
    var BOUTON_AJOUTER = '<i class="bi bi-bookmark-plus me-1"></i>Ajouter à mon catalogue';
    var BOUTON_RETIRER = '<i class="bi bi-bookmark-check-fill me-1"></i>Retirer de mon catalogue';
    var listeMonCatalogue = document.querySelector('.liste-timbres[data-mon-catalogue]');

    var envoyerEnFond = function (form, bouton) {
        var donnees = new FormData(form);
        if (bouton && bouton.name) donnees.append(bouton.name, bouton.value);
        // getAttribute : form.action désignerait les boutons name="action" de la barre
        return fetch(form.getAttribute('action'), { method: 'POST', body: donnees, headers: { 'X-Requested-With': 'fetch' } })
            .then(function (rep) {
                var type = rep.headers.get('Content-Type') || '';
                if (!rep.ok || type.indexOf('application/json') !== 0) throw new Error('réponse inattendue');
                return rep.json();
            });
    };
    var envoyerNormalement = function (form, bouton) {
        if (bouton && bouton.name) {           // garde le bouton cliqué (action=…)
            var champ = document.createElement('input');
            champ.type = 'hidden'; champ.name = bouton.name; champ.value = bouton.value;
            form.appendChild(champ);
        }
        HTMLFormElement.prototype.submit.call(form);
    };
    var afficherMessage = function (zone, texte) {
        zone.innerHTML = '<i class="bi bi-check-circle me-1"></i>';
        zone.appendChild(document.createTextNode(texte));
        zone.hidden = false;
    };
    var messageLigne = function (ligne, texte) {
        var zone = ligne.querySelector('.actions .message-ok');
        if (!zone) {
            zone = document.createElement('span');
            zone.className = 'message-ok';
            ligne.querySelector('.actions').appendChild(zone);
        }
        afficherMessage(zone, texte);
    };
    var messageBarre = function (texte) {
        var zone = formSelection && formSelection.querySelector('.message-ok');
        if (zone) afficherMessage(zone, texte);
    };
    var retirerLignes = function (lignes) {
        lignes.forEach(function (l) { l.remove(); });
        majSelection();
        var compte = document.getElementById('compteCatalogue');
        if (compte && listeMonCatalogue) {
            var n = listeMonCatalogue.querySelectorAll('.ligne-timbre').length;
            compte.textContent = n + (n > 1 ? ' timbres' : ' timbre') + ' dans votre catalogue.';
        }
        if (listeMonCatalogue && !listeMonCatalogue.querySelector('.ligne-timbre')) {
            location.reload();                 // catalogue vide : message « Votre catalogue est vide »
        }
    };

    document.addEventListener('submit', function (e) {
        if (!window.fetch) return;
        var form   = e.target;
        var ligne  = form.closest('.ligne-timbre');
        var bouton = e.submitter;

        // Bouton d'une ligne
        if (ligne) {
            e.preventDefault();
            var btnLigne = form.querySelector('button');
            btnLigne.disabled = true;
            envoyerEnFond(form).then(function (rep) {
                btnLigne.disabled = false;
                if (listeMonCatalogue && !rep.dansCatalogue) {
                    messageBarre(rep.texte);
                    retirerLignes([ligne]);
                } else {
                    btnLigne.innerHTML = rep.dansCatalogue ? BOUTON_RETIRER : BOUTON_AJOUTER;
                    messageLigne(ligne, rep.texte);
                }
            }).catch(function () { envoyerNormalement(form); });
            return;
        }

        // Barre de sélection : ajouter / retirer (le téléchargement reste normal)
        if (form === formSelection && bouton && (bouton.value === 'ajouter' || bouton.value === 'retirer')) {
            e.preventDefault();
            var cochees = Array.prototype.map.call(document.querySelectorAll('.case-selection:checked'),
                function (c) { return c.closest('.ligne-timbre'); });
            envoyerEnFond(form, bouton).then(function (rep) {
                messageBarre(rep.texte);
                if (bouton.value === 'retirer') {
                    retirerLignes(cochees);
                } else {
                    cochees.forEach(function (l) {
                        l.querySelector('.case-selection').checked = false;
                        var b = l.querySelector('form button');
                        if (b) b.innerHTML = BOUTON_RETIRER;
                    });
                    majSelection();
                }
            }).catch(function () { envoyerNormalement(form, bouton); });
        }
    });


    // --------------------------------------------------------
    // Validation HTML5 Bootstrap — styles personnalisés
    // --------------------------------------------------------
    document.querySelectorAll('form[novalidate]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

}());
