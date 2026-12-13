<?php
require_once __DIR__ . '/../models/Telechargement.php';

// ============================================================
// Contrôleur Téléchargements — Historique de l'utilisateur connecté
// (la partie admin est dans AdminController)
// ============================================================
class TelechargementController
{
    private Telechargement $model;

    public function __construct()
    {
        $this->model = new Telechargement();
    }

    // --------------------------------------------------------
    // Historique de l'utilisateur connecté
    // --------------------------------------------------------
    public function historique(): void
    {
        if (empty($_SESSION['user_id'])) {
            header('Location: index.php?page=connexion');
            exit;
        }

        $telechargements = $this->model->findParUtilisateur((int) $_SESSION['user_id']);
        $ongletEspace    = 'telechargements';
        require __DIR__ . '/../views/front/historique.php';
    }
}
