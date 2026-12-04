# Géocodeur IM : résumé de l'analyse et des décisions

_Mis à jour le 4 décembre 2026, branche `maj_geocodeur`._

## Le site en bref

Application Symfony 5.3 (PHP 7.2+) d'Infostat Marketing. Les utilisateurs envoient un CSV (séparateur `;`, avec une colonne `adresse`). Les adresses sont géocodées par un service BAN, puis enrichies dans PostgreSQL/PostGIS avec l'IRIS, la commune et le carreau. Le résultat est renvoyé en CSV dans un ZIP.

Trois parcours :

| Parcours | Route | Fonctionnement |
|---|---|---|
| Géocodage (carte) | `ajax-file-send` | Traitement immédiat dans la requête HTTP : appel BAN en mode CSV, affichage sur une carte Leaflet, ZIP à télécharger. Aucun compte demandé. |
| Géocodage batch | `ajax-file-send-bigfile` + cron `geoc_batch` | Le fichier est chargé dans `w.tmp_geoc_base{suffixe}` et enregistré dans `geocodeur_batch`. Le cron géocode par paquets de 5000 lignes, puis envoie un e-mail avec le lien du ZIP. L'e-mail doit appartenir à un compte inscrit. |
| Créer mon compte | `/register` | Inscription dans `users_allow`. `isVerified` est mis à `true` d'office, donc la vérification de l'e-mail ne sert à rien. |

**Option « nombre d'adresses à l'IRIS, à la commune et au carreau »** : la fonction SQL `bdf_poi_geocodeur_agregation` remplit `w.agreg_iris/com/car{suffixe}`, et le PHP exporte trois CSV supplémentaires dans le ZIP.

**L'IRIS est toujours calculé**, dans les deux parcours, avec ou sans agrégation. Il passe par `bdf_poi_recherche_dcomiris_geocodeur` et `bdf_poi_geocodeur_champs_admin`. Le fichier client reçoit seulement `dcomiris` et `idinspire`.

## Dépendances hors du dépôt

- **Base PostgreSQL de production** : schémas `w`, `geo` (`iris_geo`, `commune_geo`), `corresp` (`dico_commune_ref2019`), une table de carreaux pas encore identifiée, et 4 fonctions `bdf_*`, dont une en PL/Perl. **Aucune migration et aucun fichier SQL dans le dépôt.**
- **Service de géocodage** : désormais l'addok `https://geocodeur.geomadagascar.com` (données BAN, licence ETALAB-2.0).
  - `/search` est public et compatible avec `BanoService::exportFileResultBatch`.
  - `/search/csv/` demande une authentification Basic (utilisateur `addok`, mot de passe uniquement dans `.env.local`). Testé : environ 1,5 s pour 3 lignes. Il renvoie des colonnes en plus (`result_score_next`, `result_candidat_*`) et un BOM UTF-8. La rue est parfois dans `result_name` au lieu de `result_street`.
- **E-mails** : expéditeur `geocodeur@infostat-marketing.com`. **Décision : tous les e-mails passent par Symfony Mailer** (`MAILER_DSN` à fournir). Les anciennes fonctions PL/Perl d'envoi dans la base sont à supprimer.
- **Variables d'environnement** : `database_*`, `ADR_BANO`, `ADR_BANO_CSV`, `BANO_USER`, `BANO_PASSWORD`, `ADR_AGREG` (inutile : sert seulement à un lien commenté vers agreg.geocodeur.com, application séparée abandonnée, certificat expiré depuis avril 2022), `DIR_FILE`, `DIR_FILE_START`, `ADR_MAIL`, `MAILER_DSN`, `APP_SECRET`.

## Base de données (dump du 4 décembre 2026, PostgreSQL 13.7)

La base de production contient à la fois les tables de l'application et les référentiels. Le géocodeur utilise seulement :

| Table | Utilisée par | Rôle |
|---|---|---|
| `geo.iris_geo` (millésime 2026, réf. 2025) | dcomiris, champs admin, agrégation | contours IRIS en 3857, index GiST |
| `geo.commune_geo` (réf. 2025) | dcomiris, champs admin, agrégation | contours des communes, centres |
| `geo.departement_geo`, `geo.region_geo` | champs admin | noms et codes |
| `geo.carroyage_200m_geo_geocodeur` | champs admin, agrégation | **carreaux de 200 m** (`idinspire`) |
| `corresp.dico_commune_lastref` | dcomiris | `comirisables` (et non `dico_commune_ref2019`) |
| `public.users_allow`, `geocodeur_batch`, `reset_password_request` | application | comptes, lots, mots de passe oubliés |

Pas utilisés : 12 tables `geo.*_20xx` d'anciens millésimes, 7 tables `corresp.dico_commune_ref20xx`, le schéma `stats`, `public.debug`, et environ 811 tables `w.*` restées après d'anciens traitements. Seule l'extension **PostGIS** est nécessaire. `plperlu` ne sert qu'à `bdf_perl_supprimer_ligne_vide`, que le PHP peut remplacer. Les autres extensions (tiger, pgrouting, pointcloud, ogr_fdw…) sont inutiles.

Logique de `bdf_poi_recherche_dcomiris_geocodeur` :
1. `depcom` = `result_citycode`.
2. Si le résultat est une commune (`locality`/`municipality`), le point est placé au centre de la commune.
3. Sinon, le point est placé dans l'IRIS par `ST_Intersects`.
4. Si l'IRIS trouvé n'est pas dans la commune de BAN, ou si aucun n'est trouvé, `dcomiris` = `depcom` + `XXXX` (commune irisable) ou + `0000` (commune non irisable), et les coordonnées sont remplacées par le centre de la commune.

**Les coordonnées et `result_type` du fichier client sont donc modifiés dans ces cas.** Les fonctions `bdf_poi_*` sont du SQL pur, sans chemin Windows : on peut les reprendre telles quelles sous Linux.

## Problèmes repérés

**Sécurité**
- **Critique** : `SecurityController::login` connecte n'importe qui sans mot de passe via `/login?email=…`.
- Les CSV envoyés restent dans `public/file/post/`, accessible depuis le web.
- Les ZIP de résultat ont des noms faciles à deviner (timestamp), sont publics sur `data.geocodeur.com/export/`, et les routes `download/{file}` et `downloadZip/{file}` ne demandent pas d'être connecté.
- Les routes `/test` et `file_to_bdd/` sont publiques.

**Batch**
- E-mail de fin envoyé deux fois quand le lot était déjà entièrement géocodé (`envoimail` n'est pas mis à jour).
- Aucun verrou : deux passages du cron peuvent traiter le même lot en même temps.
- Une erreur de cURL vers BAN arrête tout le passage.
- Adresses mal encodées : seuls les espaces sont remplacés par `+`.

**Agrégation**
- Quand le lot était déjà géocodé, l'agrégation est commentée, alors que le ZIP essaie quand même d'y mettre les trois fichiers d'agrégation.
- Les CSV sont ouverts en mode ajout (`'a+'`) : en cas de deuxième passage, les lignes sont en double.
- Le `GROUP BY` inclut `nombre`, il n'agrège donc rien. Les valeurs ne sont pas échappées.

**Base**
- Mot de passe SMTP écrit en clair dans deux fonctions PL/Perl d'envoi d'e-mails (`envoi_mail_*`), qui ne sont plus utilisées.

**Code**
- Chemins Windows écrits en dur (`E:\home\geocodeur_files\export\`, `\\public\\file\\post\\`).
- `CURLOPT_PORT => 7878` forcé dans `Bano`, et une IP du réseau local écrite en dur.
- Beaucoup de code mort : `FileService::agreg`, les méthodes `geo.*` de `FileAgregRepository`, `geoc_simple_batch`, `PhpZip`, `jsor/doctrine-postgis`.
- Symfony 5.3 ne reçoit plus de mises à jour.

## Décisions prises

1. **On reste sur le serveur de production Windows** (Apache, PHP 8.2 actuellement, PostgreSQL 13). La base est sur la même machine, donc les `COPY` sur le disque et l'absence de latence sont conservés. Le déplacement vers Linux (dump complet déjà récupéré) reste possible, à condition de déplacer l'application et la base ensemble.
2. **Passage à Symfony 7.4** (version à support long), en repartant d'un squelette propre. Le code reste compatible PHP 8.2. Le choix entre PHP 8.2 (mise en ligne rapide) et 8.5 reste ouvert.
3. **Géocodage avec le nouvel addok**, en mode CSV avec authentification. Le batch passe aussi au mode CSV par paquets : un appel par adresse prendrait environ 39 h pour 100 000 lignes.
4. **Corrections de sécurité et du batch** faites dans le même chantier.
5. **Les e-mails sont envoyés par Symfony Mailer**, et non plus par la base.

## Déjà fait

- Dépôt Git nettoyé (`vendor/` et `.DS_Store` ignorés), premier commit poussé sur `origin/main`.
- Branche `maj_geocodeur` créée.
- `CLAUDE.md` rédigé (pas encore commité).
- `.env.local` créé avec les accès addok (ignoré par Git).
- Liste des éléments à fournir publiée : https://claude.ai/artifact/FvUqfknyAgfStV3SBQG2AC
