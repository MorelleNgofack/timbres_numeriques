<?php
require_once __DIR__ . '/Model.php';

// ============================================================
// Modèle ReferenceExclue — timbres importés puis supprimés ou
// rejetés : ils ne sont plus jamais proposés à l'import.
// ============================================================
class ReferenceExclue extends Model
{
    protected string $table = 'references_exclues';
    protected string $pk    = 'id_exclusion';

    public function findRecentes(int $limite = 50): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM references_exclues ORDER BY date_exclusion DESC LIMIT :l"
        );
        $stmt->bindValue(':l', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function supprimerPlusieurs(array $ids): int
    {
        if (!$ids) {
            return 0;
        }
        $marques = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("DELETE FROM references_exclues WHERE id_exclusion IN ($marques)");
        $stmt->execute($ids);
        return $stmt->rowCount();
    }
}
