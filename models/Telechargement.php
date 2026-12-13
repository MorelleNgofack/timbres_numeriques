<?php
require_once __DIR__ . '/Model.php';

// ============================================================
// Modèle Telechargement — Suivi des téléchargements d'images
// ============================================================
class Telechargement extends Model
{
    protected string $table = 'telechargements';
    protected string $pk    = 'id_download';

    // --------------------------------------------------------
    // Enregistre un téléchargement en base
    // --------------------------------------------------------
    public function enregistrer(int $idTimbre, ?int $idUtilisateur, string $format = 'jpg'): int
    {
        $sql = "INSERT INTO telechargements (id_timbre, id_utilisateur, adresse_ip, format_fichier)
                VALUES (:timbre, :user, :ip, :format)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':timbre'  => $idTimbre,
            ':user'    => $idUtilisateur,
            ':ip'      => $this->getIpClient(),
            ':format'  => $format,
        ]);
        return (int) $this->db->lastInsertId();
    }

    // --------------------------------------------------------
    // Historique complet d'un utilisateur
    // --------------------------------------------------------
    public function findParUtilisateur(int $idUtilisateur): array
    {
        $sql = "SELECT dl.*, t.titre, t.image_url, p.nom_pays
                FROM telechargements dl
                INNER JOIN timbres t ON dl.id_timbre = t.id_timbre
                INNER JOIN pays p    ON t.id_pays    = p.id_pays
                WHERE dl.id_utilisateur = :id
                ORDER BY dl.date_download DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $idUtilisateur]);
        return $stmt->fetchAll();
    }

    // --------------------------------------------------------
    // Liste admin avec tous les détails
    // --------------------------------------------------------
    public function findTousAvecDetails(): array
    {
        $sql = "SELECT dl.*,
                    t.titre,
                    CONCAT(u.prenom, ' ', u.nom) AS nom_utilisateur,
                    u.email
                FROM telechargements dl
                INNER JOIN timbres t  ON dl.id_timbre      = t.id_timbre
                LEFT  JOIN utilisateurs u ON dl.id_utilisateur = u.id_utilisateur
                ORDER BY dl.date_download DESC
                LIMIT 500";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    // --------------------------------------------------------
    // Compte les téléchargements pour un timbre donné
    // --------------------------------------------------------
    public function countParTimbre(int $idTimbre): int
    {
        $sql  = "SELECT COUNT(*) FROM telechargements WHERE id_timbre = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $idTimbre]);
        return (int) $stmt->fetchColumn();
    }

    // --------------------------------------------------------
    // Récupère l'adresse IP réelle du client
    // --------------------------------------------------------
    private function getIpClient(): string
    {
        foreach (['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $key) {
            if (!empty($_SERVER[$key])) {
                return filter_var($_SERVER[$key], FILTER_VALIDATE_IP) ?: '0.0.0.0';
            }
        }
        return '0.0.0.0';
    }

    // --------------------------------------------------------
    // Supprime plusieurs lignes de l'historique
    // --------------------------------------------------------
    public function supprimerPlusieurs(array $ids): int
    {
        if (!$ids) {
            return 0;
        }
        $marques = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("DELETE FROM telechargements WHERE id_download IN ($marques)");
        $stmt->execute($ids);
        return $stmt->rowCount();
    }
}
