<?php
require_once __DIR__ . '/database.php';

// ============================================================
// Petites fonctions d'affichage communes aux pages des timbres
// (site public et panel admin)
// ============================================================

// Date de parution telle qu'on l'affiche : « 1943 » si seule l'année
// est connue (precision_date = ANNEE), sinon « 06/05/1840 » ; '' si inconnue
function date_parution_texte(array $t): string
{
    if (empty($t['date_parution'])) {
        return '';
    }
    $ts = strtotime($t['date_parution']);
    return ($t['precision_date'] ?? 'JOUR') === 'ANNEE' ? date('Y', $ts) : date('d/m/Y', $ts);
}

// Nom d'une source (table `sources`) à partir de son code ;
// un timbre sans source est un ajout manuel. La table est lue une seule fois par page.
function nom_source(?string $code): string
{
    static $noms = null;
    if ($noms === null) {
        $noms = Database::getInstance()->getConnexion()
            ->query('SELECT code_source, nom_source FROM sources')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    $code = $code ?: 'manuel';
    return $noms[$code] ?? $code;
}