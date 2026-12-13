        </div><!-- /.admin-content -->
    </main>
</div><!-- /.admin-shell -->

<!-- Fenêtre de confirmation commune (boutons data-confirm) -->
<div class="modal fade" id="modalConfirmation" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-exclamation-triangle text-danger me-2"></i>Confirmation
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body" id="modalConfirmationTexte"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" id="modalConfirmationNon">Annuler</button>
                <button type="button" class="btn btn-danger" id="modalConfirmationOk">Confirmer</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= APP_URL ?>/assets/js/main.js?v=<?= filemtime(ROOT_PATH . '/assets/js/main.js') ?>"></script>
<script src="<?= APP_URL ?>/assets/js/admin.js?v=<?= filemtime(ROOT_PATH . '/assets/js/admin.js') ?>"></script>
<?php if (!empty($scriptsPage)) echo $scriptsPage; ?>
</body>
</html>
