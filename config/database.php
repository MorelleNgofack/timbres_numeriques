<?php
require_once __DIR__ . '/config.php';

// ============================================================
// Classe Database — Singleton PDO
// Fournit une connexion unique réutilisable à MySQL
// ============================================================
class Database
{
    private static ?Database $instance = null;
    private PDO $connexion;

    // Constructeur privé : empêche l'instanciation directe
    private function __construct()
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $this->connexion = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // En production, ne pas afficher le message brut
            die('Erreur de connexion à la base de données. Veuillez contacter l\'administrateur.');
        }
    }

    // Retourne l'instance unique (Singleton)
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    // Retourne l'objet PDO
    public function getConnexion(): PDO
    {
        return $this->connexion;
    }

    // Empêche le clonage
    private function __clone() {}
}
