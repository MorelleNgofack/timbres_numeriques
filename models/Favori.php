<?php
require_once __DIR__ . '/Model.php';

// ============================================================
// Modèle Favori — timbres mis en favoris par un utilisateur
// (maquette 7.3 « Ajouter aux favoris », 7.7 « Mes favoris »)
// ============================================================
class Favori extends Model
{
    protected string $table = 'favoris';
    protected string $pk    = 'id_favori';

    public function estFavori(int $idUtilisateur, int $idTimbre): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM favoris WHERE id_utilisateur = :u AND id_timbre = :t"
        );
        $stmt->execute([':u' => $idUtilisateur, ':t' => $idTimbre]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // --------------------------------------------------------
    // Ajoute ou retire un favori. Retourne true s'il est ajouté.
    // --------------------------------------------------------
    public function basculer(int $idUtilisateur, int $idTimbre): bool
    {
        if ($this->estFavori($idUtilisateur, $idTimbre)) {
            $stmt = $this->db->prepare("DELETE FROM favoris WHERE id_utilisateur = :u AND id_timbre = :t");
            $stmt->execute([':u' => $idUtilisateur, ':t' => $idTimbre]);
            return false;
        }
        $stmt = $this->db->prepare("INSERT IGNORE INTO favoris (id_utilisateur, id_timbre) VALUES (:u, :t)");
        $stmt->execute([':u' => $idUtilisateur, ':t' => $idTimbre]);
        return true;
    }

    // $classer : '' (ajoutés récemment), 'asc' ou 'desc' (date de parution)
    public function findParUtilisateur(int $idUtilisateur, string $classer = ''): array
    {
        // Ordre choisi dans une liste fermée (jamais de texte de l'URL dans la requête)
        // Les timbres sans date de parution sont toujours placés à la fin
        $ordre = match ($classer) {
            'asc'   => 't.date_parution IS NULL, t.date_parution ASC, t.id_timbre ASC',
            'desc'  => 't.date_parution IS NULL, t.date_parution DESC, t.id_timbre DESC',
            default => 'f.date_ajout DESC',
        };
        $stmt = $this->db->prepare(
            "SELECT f.date_ajout AS date_favori, t.*, p.nom_pays, p.continent, p.drapeau_url
             FROM favoris f
             INNER JOIN timbres t ON f.id_timbre = t.id_timbre
             INNER JOIN pays p    ON t.id_pays   = p.id_pays
             WHERE f.id_utilisateur = :u AND t.statut = 'VALIDE'
             ORDER BY {$ordre}"
        );
        $stmt->execute([':u' => $idUtilisateur]);
        return $stmt->fetchAll();
    }

    // --------------------------------------------------------
    // Identifiants des timbres de « Mon catalogue », placés en clés
    // du tableau : isset($ids[12]) dit si le timbre 12 y est déjà
    // --------------------------------------------------------
    public function idsParUtilisateur(int $idUtilisateur): array
    {
        $stmt = $this->db->prepare("SELECT id_timbre FROM favoris WHERE id_utilisateur = :u");
        $stmt->execute([':u' => $idUtilisateur]);
        return array_fill_keys(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)), true);
    }

    // --------------------------------------------------------
    // Ajoute plusieurs timbres publiés à « Mon catalogue ».
    // Un timbre déjà présent est ignoré (clé unique uq_favori).
    // Retourne le nombre de timbres réellement ajoutés.
    // --------------------------------------------------------
    public function ajouterPlusieurs(int $idUtilisateur, array $idsTimbres): int
    {
        $stmt = $this->db->prepare(
            "INSERT IGNORE INTO favoris (id_utilisateur, id_timbre)
            SELECT :u, id_timbre FROM timbres WHERE id_timbre = :t AND statut = 'VALIDE'"
        );
        $ajoutes = 0;
        foreach (array_unique(array_map('intval', $idsTimbres)) as $id) {
            $stmt->execute([':u' => $idUtilisateur, ':t' => $id]);
            $ajoutes += $stmt->rowCount();
        }
        return $ajoutes;
    }

    // --------------------------------------------------------
    // Retire plusieurs timbres de « Mon catalogue ».
    // Retourne le nombre de timbres réellement retirés.
    // --------------------------------------------------------
    public function retirerPlusieurs(int $idUtilisateur, array $idsTimbres): int
    {
        $stmt = $this->db->prepare("DELETE FROM favoris WHERE id_utilisateur = :u AND id_timbre = :t");
        $retires = 0;
        foreach (array_unique(array_map('intval', $idsTimbres)) as $id) {
            $stmt->execute([':u' => $idUtilisateur, ':t' => $id]);
            $retires += $stmt->rowCount();
        }
        return $retires;
    }
}