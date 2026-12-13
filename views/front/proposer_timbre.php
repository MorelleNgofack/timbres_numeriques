<?php
// ============================================================
// Dossier §6.3 — Espace utilisateur : Proposer un timbre
// Variables : $listePays, $paysAbsents (pays du monde hors catalogue), $devises, $ongletEspace, $saisie (valeurs
//             déjà tapées), $erreurs, $nbAttente, $maxAttente
// ============================================================
$pageTitle = 'Proposer un timbre — ' . APP_NAME;
require __DIR__ . '/../layouts/header.php';
?>

<div class="espace">
    <?php require __DIR__ . '/partials/espace_menu.php'; ?>

    <section class="espace-contenu" style="max-width:760px">
        <a href="index.php?page=mes_soumissions" class="small text-decoration-none">
            <i class="bi bi-arrow-left me-1"></i>Mes soumissions</a>
        <h1 class="mt-2">Proposer un timbre</h1>

        <?php if ($erreurs): ?>
            <div class="alert alert-danger py-2" role="alert">
                <strong>La proposition n'a pas été envoyée :</strong>
                <ul class="mb-0 ps-3">
                    <?php foreach ($erreurs as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <?php if ($nbAttente >= $maxAttente): ?>
            <div class="alert alert-warning py-2 small" role="note">
                <i class="bi bi-hourglass-split me-1"></i>Vous avez <?= $nbAttente ?> propositions en attente
                (maximum <?= $maxAttente ?>) : attendez qu'elles soient traitées avant d'en envoyer une autre.
            </div>
        <?php endif; ?>

        <form method="post" action="index.php?page=proposer_timbre" enctype="multipart/form-data" class="carte-profil">
            <?= csrf_champ() ?>
            <div class="row g-3">
                <div class="col-12">
                    <label for="photo" class="form-label">Photo du timbre * <span class="text-muted">(JPEG ou PNG, 5 Mo max)</span></label>
                    <input type="file" id="photo" name="photo" class="form-control" accept="image/jpeg,image/png" required>
                    <?php if ($erreurs): ?><div class="form-text">Pour votre sécurité, la photo doit être choisie à nouveau.</div><?php endif; ?>
                </div>
                <div class="col-12">
                    <label for="titre" class="form-label">Titre *</label>
                    <input type="text" id="titre" name="titre" class="form-control" maxlength="200" required
                           value="<?= htmlspecialchars($saisie['titre']) ?>">
                </div>
                <div class="col-sm-6">
                    <label for="id_pays" class="form-label">Pays *</label>
                    <select id="id_pays" name="id_pays" class="form-select" required>
                        <option value="">— Choisir —</option>
                        <optgroup label="Pays du catalogue">
                            <?php foreach ($listePays as $p): ?>
                                <option value="<?= (int) $p['id_pays'] ?>" <?= (string) $p['id_pays'] === $saisie['id_pays'] ? 'selected' : '' ?>><?= htmlspecialchars($p['nom_pays']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Autres pays du monde">
                            <?php foreach ($paysAbsents as $code => $nom): ?>
                                <option value="nouveau:<?= $code ?>" <?= 'nouveau:' . $code === $saisie['id_pays'] ? 'selected' : '' ?>><?= htmlspecialchars($nom) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    </select>
                    <div class="form-text">Tous les pays du monde : un pays qui n'a encore aucun timbre
                        sera ajouté au catalogue si votre proposition est acceptée.</div>
                </div>
                <div class="col-sm-6">
                    <label for="date_parution" class="form-label">Date de parution *</label>
                    <input type="text" id="date_parution" name="date_parution" class="form-control" required
                           placeholder="1958 ou 12/06/1985" pattern="\d{4}|\d{2}/\d{2}/\d{4}"
                           value="<?= htmlspecialchars($saisie['date_parution']) ?>">
                    <div class="form-text">L'année seule suffit si le jour n'est pas connu.</div>
                </div>
                <div class="col-sm-6">
                    <label for="valeur" class="form-label">Valeur faciale *</label>
                    <input type="number" id="valeur" name="valeur" class="form-control" min="0" step="0.01" required
                        value="<?= htmlspecialchars($saisie['valeur']) ?>">
                </div>
                <div class="col-sm-6">
                    <label for="devise" class="form-label">Devise *</label>
                    <select id="devise" name="devise" class="form-select" required>
                        <?php foreach ($devises as $d): ?>
                            <option <?= $saisie['devise'] === $d ? 'selected' : '' ?>><?= $d ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label for="description" class="form-label">Description <span class="text-muted">(facultatif)</span></label>
                    <textarea id="description" name="description" class="form-control" rows="3" maxlength="2000"><?= htmlspecialchars($saisie['description']) ?></textarea>
                </div>
            </div>
            <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Votre proposition sera examinée
                par un administrateur. Elle ne pourra plus être modifiée ni retirée après l'envoi.</p>
            <button type="submit" class="btn btn-sombre mt-3" <?= $nbAttente >= $maxAttente ? 'disabled' : '' ?>>
                <i class="bi bi-send me-1"></i>Envoyer la proposition</button>
        </form>
    </section>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>