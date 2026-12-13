</main>

<!-- Pied de page (maquette 7.1) -->
<?php if (empty($enteteSimple)): ?>
<footer class="site-pied">
    <div class="conteneur">
        &copy; <?= date('Y') ?> Boutique de Timbres —
        <a href="index.php?page=accueil">Accueil</a> ·
        <a href="index.php?page=timbres">Timbres</a> ·
        <a href="index.php?page=pays">Pays</a> ·
        <a href="index.php?page=a_propos">À propos</a> ·
        <a href="index.php?page=contact">Contact</a>
    </div>
</footer>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= APP_URL ?>/assets/js/main.js?v=<?= filemtime(ROOT_PATH . '/assets/js/main.js') ?>"></script>
</body>
</html>
