<?php
require_once __DIR__ . '/../config/config.php';

// ============================================================
// Réglages du panel (dossier de sauvegarde, sauvegarde auto)
// Stockés dans database/parametres.json et non en base :
// restaurer une sauvegarde ne doit pas changer ces réglages.
// ============================================================
class Parametres
{
    private const FICHIER = ROOT_PATH . '/database/parametres.json';

    private const DEFAUTS = [
        'dossier_sauvegarde' => '',     // vide = database/backups
        'auto_sauvegarde'    => true,   // une sauvegarde complète par jour
        'auto_conserver'     => 7,      // sauvegardes automatiques gardées
    ];

    public static function tous(): array
    {
        $lus = is_file(self::FICHIER) ? json_decode((string) file_get_contents(self::FICHIER), true) : null;
        return array_merge(self::DEFAUTS, is_array($lus) ? array_intersect_key($lus, self::DEFAUTS) : []);
    }

    public static function lire(string $cle): mixed
    {
        return self::tous()[$cle] ?? null;
    }

    public static function ecrire(array $valeurs): void
    {
        $tous = array_merge(self::tous(), array_intersect_key($valeurs, self::DEFAUTS));
        $json = json_encode($tous, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (file_put_contents(self::FICHIER, $json, LOCK_EX) === false) {
            throw new RuntimeException('Impossible d\'enregistrer les réglages.');
        }
    }
}
