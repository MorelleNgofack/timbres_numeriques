# Boutique de Timbres Numériques

Plateforme de catalogue de timbres numériques : un **site web PHP**, une **API REST** et une **application mobile Flutter**.

Projet commencé pendant un stage en développement web (2026), puis poursuivi et terminé en projet personnel.

![Application mobile](docs/maquettes/v2/mobile_1.png)

## Fonctionnalités

**Site public et espace membre**
- Catalogue avec recherche par mot-clé, pays, continent et période ; fiche détaillée de chaque timbre (source, auteur, licence).
- Compte utilisateur : inscription, connexion (« Se souvenir de moi »), profil, « Mon catalogue » (favoris), téléchargement d'images en .zip.
- Proposition de timbres par les membres (photo et informations), avec suivi du statut et du motif de refus.

**Panel d'administration**
- Gestion des timbres, pays, utilisateurs et administrateurs (deux niveaux d'accès), tableaux classables.
- Import automatique depuis **3 API publiques** : Wikimedia Commons, Europeana, Smithsonian (National Postal Museum), avec détection des doublons et validation avant publication.
- Validation des propositions des membres, statistiques, sauvegarde, restauration et vidage de la base.

**API REST et application mobile**
- API JSON versionnée (`/api/index.php/v1/...`) : catalogue, comptes, favoris, propositions avec photo.
- Application Flutter (Android) : connexion, catalogue et filtres, favoris, proposition d'un timbre avec l'appareil photo, suivi des propositions.

## Technologies

| Partie | Technologies |
|---|---|
| Site | PHP 8.1+ (architecture MVC sans framework), PDO, Bootstrap 5.3, JavaScript |
| Base de données | MySQL / MariaDB, migrations SQL versionnées (`database/migrations`) |
| API | REST, JSON, authentification par jeton (`Authorization: Bearer`) |
| Mobile | Flutter / Dart : `http`, `flutter_secure_storage`, `image_picker` |
| Outils | XAMPP, Git, PowerShell, Graphviz (diagrammes UML) |

## Sécurité

- Mots de passe hachés avec **bcrypt** ; jetons (« Se souvenir de moi », application mobile) stockés hachés en **SHA-256**.
- Requêtes préparées PDO (injection SQL), échappement HTML (XSS), jeton **CSRF** sur chaque formulaire.
- Contrôle d'accès revérifié à chaque action (compte bloqué = déconnecté partout, téléphones compris).
- API : limite de 5 essais de connexion en 15 minutes (HTTP 429) ; photos des propositions hors d'accès public.
- Clés des API externes jamais enregistrées dans le code (variable d'environnement ou saisie de l'administrateur).

## Installation (Windows)

1. Installer [XAMPP](https://www.apachefriends.org/) (PHP 8.1 ou plus récent, MySQL/MariaDB).
2. Copier le projet dans `C:\xampp\htdocs\timbres_numeriques`.
3. Double-cliquer sur **`lancer.bat`** : il crée la base `timbres_numeriques`, applique les migrations et ouvre le site.

Comptes de démonstration créés par `database/timbres_numeriques.sql` (à changer après l'installation) :

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Super administrateur | `admin@timbres.local` | `Admin@123` |
| Membre | `jean.dupont@example.com` | `User@123` |

Les imports Smithsonian et Europeana demandent une clé personnelle gratuite (api.data.gov, europeana.eu), à saisir dans le panel d'administration.

## API REST

Adresse de base : `http://<serveur>/timbres_numeriques/api/index.php/v1`

| Méthode | Route | Connexion | Rôle |
|---|---|---|---|
| GET | `/pays` | non | Pays ayant des timbres publiés |
| GET | `/timbres` | non | Catalogue (filtres : `q`, `pays`, `continent`, `de`, `a`, `page`, `par_page`) |
| GET | `/timbres/{id}` | non | Détail d'un timbre |
| POST | `/auth/inscription` | non | Créer un compte (renvoie un jeton) |
| POST | `/auth/connexion` | non | Se connecter (renvoie un jeton valable 30 jours) |
| POST | `/auth/deconnexion` | oui | Supprimer le jeton |
| GET | `/moi` | oui | Profil |
| GET | `/favoris` | oui | Mes favoris |
| PUT / DELETE | `/favoris/{id}` | oui | Ajouter / retirer un favori |
| GET | `/soumissions/formulaire` | oui | Listes du formulaire (pays, devises) |
| GET / POST | `/soumissions` | oui | Mes propositions / proposer un timbre (photo, multipart) |
| GET | `/soumissions/{id}` | oui | Détail d'une proposition |
| GET | `/soumissions/{id}/photo` | oui | Photo d'une proposition |

Les erreurs ont toujours la même forme : `{"erreur": {"code": "...", "message": "...", "champs": {...}}}`.

Tests automatisés de l'API (29 tests) :

```powershell
powershell -ExecutionPolicy Bypass -File docs\tests\tester_api.ps1
```

## Organisation du code

```
api/            API REST (routeur, réponses JSON, contrôleurs)
config/         configuration, connexion PDO, fonctions de sécurité
controllers/    contrôleurs du site et du panel
models/         modèles (accès aux données) ; models/sources : API externes
views/          pages du site et du panel
database/       schéma, migrations
docs/           diagrammes UML, maquettes, tests de l'API
```

## Auteure

**Morelle Ngofack Leubou** — étudiante en bachelier Informatique de Gestion (EAFC Uccle, Bruxelles).
