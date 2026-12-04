# TODO : remise à neuf du Géocodeur

Contexte et analyse : [RESUME.md](RESUME.md). Mis à jour le 4 décembre 2026.

**Décidé** : Symfony 7.4 · nouveau géocodeur addok (geomadagascar) · e-mails envoyés par Symfony Mailer · dump complet de la base récupéré.

## Décisions encore ouvertes
- [ ] **Version de PHP** : 8.2 (celle du serveur actuel, mise en ligne rapide, mais plus de correctifs de sécurité après le 31/12/2026) ou 8.5. Dans les deux cas, le code restera compatible 8.2.
- [ ] **Ordre de travail** : d'abord un correctif rapide sur le code actuel (addok, faille de connexion, double e-mail), puis la refonte ; ou la refonte Symfony 7.4 directement.
- [ ] **Où tournent l'application et la base** : tout sur Windows (sans latence, `COPY` sur le disque), ou tout sur Linux. À éviter : l'application sur Windows avec la base sur Linux.
- [ ] Qui a le droit de géocoder (compte obligatoire pour la carte ? vraie vérification de l'e-mail ?)
- [ ] Exporter ou non les candidats addok (`result_candidat_*`) quand aucune adresse n'est trouvée

## 0. À fournir
- [x] Infos sur le serveur : Windows, Apache, PHP 8.2, PostgreSQL 13.7
- [x] Accès addok (`/search` public, `/search/csv/` en Basic auth) : dans `.env.local`, hors Git
- [x] Dump complet et structure de la base (`../dumps/`, hors dépôt)
- [ ] Valeurs du `.env` de production (hors Git)
- [ ] `MAILER_DSN` pour Symfony Mailer et une adresse e-mail de test
- [ ] 3 ou 4 CSV de test anonymisés, avec les ZIP produits par la prod actuelle

## 1. Sécurité, à faire tout de suite
- [ ] **Changer le mot de passe SMTP** écrit en clair dans les fonctions PL/Perl `envoi_mail_fin_traitement` et `envoi_mail_progression`, puis **supprimer ces deux fonctions** (les e-mails passent par Symfony)
- [ ] Changer le mot de passe addok (il est passé dans une conversation) et le mettre seulement dans les `.env`
- [ ] Restreindre le token Mapbox au domaine
- [ ] Éteindre agreg.geocodeur.com si personne ne l'utilise (certificat expiré depuis le 27/04/2022)

## 2. Nouveau socle Symfony 7.4
- [x] Squelette testé : Symfony 7.4.25, DBAL 4.6, ORM 3.8, DoctrineBundle 2.19, MigrationsBundle 3.7 (compatibles PHP 8.2)
- [ ] `composer.json` avec `config.platform.php = 8.2.0` pour rester compatible avec le serveur
- [ ] Ne pas reprendre `sensio/framework-extra-bundle`, `jsor/doctrine-postgis`, `nelexa/zip`
- [ ] Configuration : `doctrine.yaml` (pdo_pgsql, `server_version: '13'`, `schema_filter`, variables `database_*`), `security.yaml` (`password_hashers`), `mailer`, `twig`
- [ ] `symfony/apache-pack` (`public/.htaccess`) ; site servi sous `/geocodeurim/`
- [ ] `.env` versionné avec des valeurs factices, `.env.local` pour les secrets

## 3. Report du code
- [ ] Entités : annotations → attributs PHP ; `User::getRoles()` renvoie un tableau
- [ ] Contrôleurs : `#[Route]`, injection de services à la place de `getDoctrine()` et `$this->get()`
- [ ] E-mails : `MailerController` → service `App\Service\MailerService` (Symfony Mailer, templates Twig) pour l'inscription, le dépôt d'un batch et la fin d'un batch
- [ ] Commandes : `#[AsCommand]`, constructeurs corrigés ; supprimer `geoc_simple_batch`
- [ ] Repositories : remplacer `prepare()->execute()` par `executeQuery()` / `executeStatement()` (DBAL 4)
- [ ] Gérer les cas où PHP 8 est strict (`count(null)`, `null` passé aux fonctions de chaînes)
- [ ] Reporter les templates et `public/` ; supprimer `ADR_AGREG` et le code mort (`FileService::agreg/upload`, méthodes `geo.*` inutilisées, routes `/test` et `file_to_bdd/`)

## 4. Nouveau géocodeur addok
- [ ] Client basé sur `HttpClient` : `ADR_BANO`, `ADR_BANO_CSV`, `BANO_USER`, `BANO_PASSWORD`
- [ ] `/search` : `rawurlencode`, plus de port 7878 forcé, gestion des erreurs sans arrêter le batch
- [ ] `/search/csv/` : envoi du fichier en multipart (fini le `?csv&uuid=` qui lisait un disque partagé)
- [ ] Lecture de la réponse : retirer le BOM, connaître `result_score_next` et `result_candidat_*`, prendre `result_name` quand `result_street` est vide
- [ ] Batch en mode CSV par paquets de 5000 lignes (adapter `geocBigFileCsv`)

## 5. Corrections
- [ ] **Connexion sans mot de passe** : supprimer la connexion manuelle dans `SecurityController::login`
- [ ] Vérification d'e-mail : ne plus forcer `isVerified`, ou retirer la fonctionnalité
- [ ] Batch : mettre `envoimail` à jour (plus de double e-mail) et ajouter un verrou (`LockFactory`)
- [ ] Agrégation : lancer l'export dans tous les cas, ouvrir les CSV en mode `'w'`, utiliser `fputcsv(';')`, retirer le `GROUP BY` sur `nombre`, ne zipper que les fichiers qui existent
- [ ] Mettre les CSV envoyés hors de `public/` et les supprimer après traitement ; noms de résultat impossibles à deviner ; téléchargement protégé
- [ ] Chemins Windows tirés du `.env`
- [ ] Remplacer `bdf_perl_supprimer_ligne_vide` (PL/Perl) par un nettoyage en PHP
- [ ] Documenter pour les utilisateurs que les points au centre de la commune (`XXXX` / `0000`) ont des coordonnées modifiées

## 6. Base de données
- [ ] Supprimer les ~811 tables `w.*` restées après d'anciens traitements, et planifier ce nettoyage (tables de plus de N jours)
- [ ] Versionner dans `sql/` les 3 fonctions `bdf_poi_*` et la structure des tables utiles (sans les fonctions d'e-mail)
- [ ] Migration Doctrine de départ (`users_allow`, `geocodeur_batch`, `reset_password_request`), à marquer comme déjà appliquée en prod (`doctrine:migrations:version --add`)
- [ ] Si la base passe sur Linux : PostgreSQL 17 + PostGIS seulement, restauration filtrée (`pg_restore -L`) des tables utiles listées dans RESUME.md
- [ ] À terme : passer de PostgreSQL 13 (plus maintenu depuis novembre 2025) à 16/17

## 7. Tests et mise en production
- [ ] Tests unitaires : lecture des réponses addok, utilitaires CSV
- [ ] Déployer dans un dossier séparé, avec une adresse de test, sur la même base
- [ ] Si PHP 8.5 : l'installer à côté du 8.2 (Thread Safe x64, `mod_fcgid` + `php-cgi.exe`, build Apache VS17) avec `pdo_pgsql`, `intl`, `zip`, `curl`, `mbstring`, `curl.cainfo`
- [ ] Comparer avec les CSV de test (carte, batch, agrégation)
- [ ] Planifier le cron `geoc_batch` (Planificateur de tâches Windows)
- [ ] Basculer, en gardant l'ancien dossier comme solution de repli
