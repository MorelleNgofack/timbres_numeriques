<?php
// ============================================================
// Requêtes HTTP vers les serveurs Wikimedia (Commons, Wikidata)
// Partagé par CommonsSource et WikidataSource :
// - User-Agent identifiable exigé par Wikimedia (COMMONS_USER_AGENT)
// - HTTPS seulement, pas de redirection suivie
// - nouvel essai après un refus 429 (débit limité)
// - taille maximale pour les images
// ============================================================
trait RequeteWikimedia
{
    // --------------------------------------------------------
    // Requête HTTP GET via cURL (User-Agent exigé par Wikimedia)
    // --------------------------------------------------------
    private function requeteHttp(string $url, int $timeout, int $tailleMax = 0): string
    {
        // Wikimedia limite le débit (429) : on attend le délai demandé puis on réessaie
        for ($essai = 1; ; $essai++) {
            try {
                return $this->requeteHttpUnique($url, $timeout, $tailleMax, $attente);
            } catch (RuntimeException $e) {
                if ($attente === null || $essai >= 3) {
                    throw $e;
                }
                sleep($attente);
            }
        }
    }

    // $attente : secondes à patienter avant un nouvel essai (429), sinon null
    private function requeteHttpUnique(string $url, int $timeout, int $tailleMax, ?int &$attente): string
    {
        $attente = null;
        $retryAfter = 0;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERAGENT      => COMMONS_USER_AGENT,
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
            CURLOPT_HEADERFUNCTION => function ($ch, $ligne) use (&$retryAfter) {
                if (preg_match('/^Retry-After:\s*(\d+)/i', $ligne, $m)) {
                    $retryAfter = (int) $m[1];
                }
                return strlen($ligne);
            },
        ]);
        if (CA_BUNDLE !== '') {
            curl_setopt($ch, CURLOPT_CAINFO, CA_BUNDLE);
        }
        if ($tailleMax > 0) {
            // Coupe le transfert si le fichier dépasse la taille autorisée
            curl_setopt($ch, CURLOPT_NOPROGRESS, false);
            curl_setopt($ch, CURLOPT_XFERINFOFUNCTION,
                fn($ch, $total, $recu) => $recu > $tailleMax ? 1 : 0);
        }
        $corps = curl_exec($ch);
        $code  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err   = curl_error($ch);
        $errno = curl_errno($ch);
        curl_close($ch);

        if ($corps === false) {
            // 77 = fichier de certificats illisible, 60 = certificat non vérifié
            // (codes cURL en dur : les constantes varient selon la version de PHP)
            $aide = in_array($errno, [77, 60], true)
                ? ' — renseignez CA_BUNDLE dans config/config.php (fichier de certificats).' : '';
            throw new RuntimeException('Connexion à Wikimedia impossible : ' . $err . $aide);
        }
        if ($code === 429) {
            $attente = min(max($retryAfter, 5), 30);
            throw new RuntimeException('Wikimedia limite le débit (429) : réessayez plus tard, ou ajoutez un '
                . 'contact au COMMONS_USER_AGENT dans config/config.php.');
        }
        if ($code === 403) {
            throw new RuntimeException('Wikimedia a refusé la requête (403) : vérifiez le contact du '
                . 'COMMONS_USER_AGENT dans config/config.php.');
        }
        if ($code !== 200) {
            throw new RuntimeException('Wikimedia a répondu ' . $code);
        }
        return $corps;
    }
}