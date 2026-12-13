<?php
// ============================================================
// Menu latéral de l'espace utilisateur (maquette 7.7)
// Variable : $ongletEspace (profil | telechargements | favoris |
//            soumissions | application | parametres)// ============================================================
$ongletsEspace = [
    'profil'          => ['bi-person',   'Mon profil',            'profil'],
    'telechargements' => ['bi-download', 'Mes téléchargements',   'historique'],
    'favoris'         => ['bi-bookmark', 'Mon catalogue',         'favoris'],
    'soumissions'     => ['bi-send',     'Mes soumissions',       'mes_soumissions'],
    'application'     => ['bi-phone',    'Application mobile',    'application_mobile'],
];
?>
<aside class="espace-menu">
    <div class="identite">
        <?php if (!empty($_SESSION['user_photo'])): ?>
            <img src="<?= APP_URL ?>/assets/<?= htmlspecialchars($_SESSION['user_photo']) ?>" class="avatar grand" alt="">
        <?php else: ?>
            <span class="avatar grand" aria-hidden="true"><?= htmlspecialchars($_SESSION['user_initiales'] ?? '?') ?></span>
        <?php endif; ?>
        <div>
            <div class="nom"><?= htmlspecialchars($_SESSION['user_nom'] ?? '') ?></div>
            <div class="email"><?= htmlspecialchars($_SESSION['user_email'] ?? '') ?></div>
        </div>
    </div>
    <nav aria-label="Espace utilisateur">
        <?php foreach ($ongletsEspace as $cle => [$icone, $libelle, $route]): ?>
            <a href="index.php?page=<?= $route ?>" class="<?= $ongletEspace === $cle ? 'actif' : '' ?>"
               <?= $ongletEspace === $cle ? 'aria-current="page"' : '' ?>>
                <i class="bi <?= $icone ?>"></i><?= $libelle ?></a>
        <?php endforeach; ?>
        <hr>
        <a href="index.php?page=deconnexion" class="danger"><i class="bi bi-power"></i>Déconnexion</a>
    </nav>
</aside>
