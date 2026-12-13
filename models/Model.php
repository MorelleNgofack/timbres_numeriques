<?php
require_once __DIR__ . '/../config/database.php';

// ============================================================
// Classe abstraite Model — Base commune à tous les modèles
// Fournit les opérations CRUD génériques via PDO
// ============================================================
abstract class Model
{
    protected PDO   $db;
    protected string $table;   // Nom de la table SQL
    protected string $pk;      // Nom de la clé primaire

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnexion();
    }

    // --------------------------------------------------------
    // Récupère tous les enregistrements
    // --------------------------------------------------------
    public function findAll(string $orderBy = ''): array
    {
        $sql = "SELECT * FROM {$this->table}";
        if ($orderBy) {
            $sql .= " ORDER BY {$orderBy}";
        }
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    // --------------------------------------------------------
    // Récupère un enregistrement par sa clé primaire
    // --------------------------------------------------------
    public function findById(int $id): array|false
    {
        $sql  = "SELECT * FROM {$this->table} WHERE {$this->pk} = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    // --------------------------------------------------------
    // Supprime un enregistrement par sa clé primaire
    // --------------------------------------------------------
    public function deleteById(int $id): bool
    {
        $sql  = "DELETE FROM {$this->table} WHERE {$this->pk} = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    // --------------------------------------------------------
    // Compte le nombre total d'enregistrements
    // --------------------------------------------------------
    public function count(): int
    {
        $sql  = "SELECT COUNT(*) FROM {$this->table}";
        $stmt = $this->db->query($sql);
        return (int) $stmt->fetchColumn();
    }

    // --------------------------------------------------------
    // Récupère une page d'enregistrements (pagination)
    // --------------------------------------------------------
    public function findPage(int $page, int $perPage, string $orderBy = ''): array
    {
        $offset = ($page - 1) * $perPage;
        $sql = "SELECT * FROM {$this->table}";
        if ($orderBy) {
            $sql .= " ORDER BY {$orderBy}";
        }
        $sql .= " LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
