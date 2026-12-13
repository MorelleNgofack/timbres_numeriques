<?php
require_once __DIR__ . '/Model.php';

// ============================================================
// Modèle JetonApi — connexion de l'application mobile
// (dossier 8.9 et 10.3). Le jeton en clair n'est donné qu'une
// fois à l'application ; la base ne garde que son empreinte
// SHA-256 : une fuite de la base ne permet pas de se connecter.
// ============================================================
class JetonApi extends Model
{
    protected string $table = 'jetons_api';
    protected string $pk    = 'id_jeton';

    public const DUREE_JOURS = 30;

    // --------------------------------------------------------
    // Crée un jeton pour un utilisateur et un téléphone.
    // Retourne ['jeton' => en clair, 'expire_le' => date].
    // --------------------------------------------------------
    public function creer(int $idUtilisateur, string $appareil): array
    {
        // Ménage : les jetons expirés ne servent plus à rien
        $this->db->exec("DELETE FROM jetons_api WHERE date_expiration < NOW()");

        $jeton  = bin2hex(random_bytes(32));                 // 64 caractères
        $expire = date('Y-m-d H:i:s', strtotime('+' . self::DUREE_JOURS . ' days'));
        $stmt   = $this->db->prepare(
            "INSERT INTO jetons_api (id_utilisateur, jeton_hash, nom_appareil, date_expiration)
             VALUES (:id, :h, :app, :exp)"
        );
        $stmt->execute([
            ':id'  => $idUtilisateur,
            ':h'   => hash('sha256', $jeton),
            ':app' => $appareil !== '' ? mb_substr($appareil, 0, 100) : null,
            ':exp' => $expire,
        ]);
        return ['jeton' => $jeton, 'expire_le' => $expire];
    }

    // --------------------------------------------------------
    // Retrouve le propriétaire d'un jeton encore valable.
    // Retourne l'utilisateur (avec id_jeton) ou false.
    // Le compte bloqué est renvoyé quand même : l'appelant
    // répond alors 403 au lieu de 401.
    // --------------------------------------------------------
    public function trouverUtilisateur(string $jeton): array|false
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $jeton)) {
            return false;
        }
        $stmt = $this->db->prepare(
            "SELECT u.*, j.id_jeton
             FROM jetons_api j
             JOIN utilisateurs u ON u.id_utilisateur = j.id_utilisateur
             WHERE j.jeton_hash = :h AND j.date_expiration > NOW()
             LIMIT 1"
        );
        $stmt->execute([':h' => hash('sha256', $jeton)]);
        $user = $stmt->fetch();
        if ($user) {
            $this->db->prepare("UPDATE jetons_api SET derniere_utilisation = NOW() WHERE id_jeton = :id")
                     ->execute([':id' => $user['id_jeton']]);
        }
        return $user;
    }

    // Déconnexion d'un téléphone
    public function supprimerJeton(int $idJeton): void
    {
        $this->deleteById($idJeton);
    }

    // Déconnexion de tous les téléphones d'un utilisateur
    // (compte bloqué, mot de passe changé ou réinitialisé)
    public function supprimerTous(int $idUtilisateur): void
    {
        $this->db->prepare("DELETE FROM jetons_api WHERE id_utilisateur = :id")
                 ->execute([':id' => $idUtilisateur]);
    }
}
