<?php
require_once __DIR__ . '/Model.php';

// ============================================================
// Modèle Source — table `sources` (dossier §8.8 et §9.14)
// Liste des origines possibles d'un timbre (Commons, Wikidata,
// ajout manuel...). Une source inactive n'est pas proposée à l'import.
// ============================================================
class Source extends Model
{
    protected string $table = 'sources';
    protected string $pk    = 'code_source';

    // Toutes les sources, indexées par code
    public function findToutesParCode(): array
    {
        $liste = [];
        foreach ($this->findAll('nom_source') as $s) {
            $liste[$s['code_source']] = $s;
        }
        return $liste;
    }

    // La source existe-t-elle et est-elle active ?
    public function estActive(string $code): bool
    {
        $stmt = $this->db->prepare("SELECT est_active FROM sources WHERE code_source = :code");
        $stmt->execute([':code' => $code]);
        return (int) $stmt->fetchColumn() === 1;
    }

    // Active ou désactive une source externe (type API) ; les sources
    // de saisie (manuel, soumission) restent toujours actives
    public function changerEtat(string $code, bool $active): bool
    {
        $stmt = $this->db->prepare("UPDATE sources SET est_active = :active
                                    WHERE code_source = :code AND type_acces = 'API'");
        $stmt->execute([':active' => $active ? 1 : 0, ':code' => $code]);
        return $stmt->rowCount() === 1;
    }
    }