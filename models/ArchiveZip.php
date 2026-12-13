<?php
// ============================================================
// Lecture / écriture de fichiers .zip en PHP pur
// L'extension « zip » de PHP n'est pas toujours activée
// (Laragon, certains XAMPP) : seule zlib est nécessaire.
// Formats gérés : stocké (0) et compressé « deflate » (8),
// sans ZIP64 (archives de moins de 4 Go).
// ============================================================
class ArchiveZip
{
    // ========================================================
    // Écriture
    // ========================================================

    private $flux = null;
    private array $central = [];
    private int $position = 0;

    public static function creer(string $chemin): self
    {
        $zip = new self();
        $zip->flux = fopen($chemin, 'wb');
        if ($zip->flux === false) {
            throw new RuntimeException('Impossible de créer le fichier ' . basename($chemin) . '.');
        }
        return $zip;
    }

    // Ajoute un contenu sous le nom $nom (chemin interne avec des /)
    public function ajouterContenu(string $nom, string $donnees, ?int $horodatage = null): void
    {
        $nom = str_replace('\\', '/', $nom);
        $crc = crc32($donnees);
        $compresse = gzdeflate($donnees, 6);
        $methode = 8;
        if ($compresse === false || strlen($compresse) >= strlen($donnees)) {
            $compresse = $donnees;
            $methode = 0;
        }
        [$heure, $date] = self::dateDos($horodatage ?? time());

        // 0x0800 : nom encodé en UTF-8
        $entete = pack('vvvvvVVVvv', 20, 0x0800, $methode, $heure, $date, $crc,
                       strlen($compresse), strlen($donnees), strlen($nom), 0);
        fwrite($this->flux, "PK\x03\x04" . $entete . $nom);
        fwrite($this->flux, $compresse);

        $this->central[] = "PK\x01\x02" . pack('vvvvvvVVVvvvvvVV', 20, 20, 0x0800, $methode, $heure, $date, $crc,
                                               strlen($compresse), strlen($donnees), strlen($nom), 0, 0, 0, 0, 0,
                                               $this->position) . $nom;
        $this->position += 30 + strlen($nom) + strlen($compresse);
    }

    public function ajouterFichier(string $nom, string $chemin): void
    {
        $this->ajouterContenu($nom, (string) file_get_contents($chemin), filemtime($chemin) ?: null);
    }

    public function fermer(): void
    {
        $repertoire = implode('', $this->central);
        fwrite($this->flux, $repertoire);
        fwrite($this->flux, "PK\x05\x06" . pack('vvvvVVv', 0, 0, count($this->central), count($this->central),
                                                 strlen($repertoire), $this->position, 0));
        fclose($this->flux);
        $this->flux = null;
    }

    // ========================================================
    // Lecture
    // ========================================================

    // Liste des entrées : nom => [methode, crc, taille_comp, taille, offset]
    public static function lister(string $chemin): array
    {
        $f = fopen($chemin, 'rb');
        if ($f === false) {
            throw new RuntimeException('Archive illisible.');
        }
        try {
            $taille = filesize($chemin);
            $lecture = min($taille, 65557);
            fseek($f, $taille - $lecture);
            $fin = fread($f, $lecture);
            $pos = strrpos($fin, "PK\x05\x06");
            if ($pos === false || strlen($fin) - $pos < 22) {
                throw new RuntimeException('Ce fichier n\'est pas une archive .zip valide.');
            }
            $eocd = unpack('vdisque/vdebut/vnbDisque/vnb/Vtaille/Voffset', substr($fin, $pos + 4, 16));
            if ($eocd['offset'] === 0xFFFFFFFF || $eocd['offset'] + $eocd['taille'] > $taille) {
                throw new RuntimeException('Archive .zip non prise en charge (trop grande ou abîmée).');
            }

            fseek($f, $eocd['offset']);
            $donnees = fread($f, $eocd['taille']);
            $entrees = [];
            $p = 0;
            for ($i = 0; $i < $eocd['nb']; $i++) {
                if (substr($donnees, $p, 4) !== "PK\x01\x02") {
                    throw new RuntimeException('Répertoire de l\'archive .zip abîmé.');
                }
                $e = unpack('vfait/vbesoin/vdrapeaux/vmethode/vheure/vdate/Vcrc/Vcomp/Vtaille/vlNom/vlExtra/vlComm/vdisque/vattrInt/VattrExt/Voffset',
                            substr($donnees, $p + 4, 42));
                $nom = substr($donnees, $p + 46, $e['lNom']);
                $p += 46 + $e['lNom'] + $e['lExtra'] + $e['lComm'];
                if (str_ends_with($nom, '/')) {
                    continue; // dossier
                }
                $entrees[str_replace('\\', '/', $nom)] = [
                    'methode' => $e['methode'], 'crc' => $e['crc'], 'comp' => $e['comp'],
                    'taille'  => $e['taille'],  'offset' => $e['offset'],
                ];
            }
            return $entrees;
        } finally {
            fclose($f);
        }
    }

    // Contenu d'une entrée (refusée si plus grande que $max octets)
    public static function lire(string $chemin, array $entree, int $max): string
    {
        if ($entree['taille'] > $max) {
            throw new RuntimeException('Fichier trop volumineux dans l\'archive.');
        }
        $f = fopen($chemin, 'rb');
        try {
            fseek($f, $entree['offset']);
            $local = fread($f, 30);
            if (substr($local, 0, 4) !== "PK\x03\x04") {
                throw new RuntimeException('Entrée de l\'archive .zip abîmée.');
            }
            $l = unpack('vlNom/vlExtra', substr($local, 26, 4));
            fseek($f, $entree['offset'] + 30 + $l['lNom'] + $l['lExtra']);
            $brut = $entree['comp'] > 0 ? fread($f, $entree['comp']) : '';
        } finally {
            fclose($f);
        }

        $contenu = match ($entree['methode']) {
            0       => $brut,
            8       => @gzinflate($brut, $max + 1),
            default => throw new RuntimeException('Méthode de compression non prise en charge dans l\'archive.'),
        };
        if ($contenu === false || strlen($contenu) !== $entree['taille'] || crc32($contenu) !== $entree['crc']) {
            throw new RuntimeException('Entrée de l\'archive .zip abîmée (contrôle CRC).');
        }
        return $contenu;
    }

    private static function dateDos(int $t): array
    {
        $d = getdate($t);
        $annee = max(1980, $d['year']);
        return [
            ($d['hours'] << 11) | ($d['minutes'] << 5) | intdiv($d['seconds'], 2),
            (($annee - 1980) << 9) | ($d['mon'] << 5) | $d['mday'],
        ];
    }
}
