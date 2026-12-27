# Oracle SQL Lab — Diagnostic et tuning SQL

Atelier DBA de 30 minutes, présenté par trois membres. Laravel 13, PHP 8.5 et Oracle Database 26ai Free via `yajra/laravel-oci8`. L'application lit les tables existantes `CLIENTS`, `PRODUITS` et `COMMANDES`. Elle attend `COMMANDES(ID, CLIENT_ID, PRODUIT_ID, DATE_COMMANDE, STATUT, MONTANT_TOTAL)` ; adapter les requêtes si le schéma local diffère. Aucune migration métier n'est exécutée.

## Démarrage

Configurer `.env` pour Oracle avec `DB_CONNECTION=oracle`, puis lancer `npm install`, `npm run build` et `php artisan serve`. Ne pas lancer `php artisan migrate` sur la base métier. La page d'accueil affiche l'état de connexion.

## Déroulé (3 × 10 minutes)

1. Membre 1 : vue d'ensemble, données réelles, commandes et statuts.
2. Membre 2 : filtre standard `TO_CHAR(DATE_COMMANDE, 'YYYY-MM-DD') = :jour`, plan estimé et accès possible à l'index.
3. Membre 3 : filtre par intervalle de dates, inspection manuelle des index dans `database/scripts/index_date_commande.sql`, puis benchmark alterné.

Le benchmark fait trois mesures par variante et affiche leur médiane. Il vérifie l'égalité des ensembles avec MINUS dans les deux sens, en plus du nombre de lignes et de la somme des IDs. Les temps sont des durées applicatives. Le plan réellement exécuté et ses statistiques nécessitent une capture ciblée via `DBMS_XPLAN.DISPLAY_CURSOR` et des droits sur `V$SQL`, `V$SQL_PLAN` et `V$SQL_PLAN_STATISTICS_ALL`. Aucun gain n'est garanti. Le cache du dashboard dure 60 secondes.

## Vérification locale

L'installation de Laravel Boost demandée par `AGENTS.md` a été bloquée par l'accès réseau à Packagist. La connexion Oracle a retourné `ORA-12638` lors de la vérification initiale ; les pages de données restent à valider contre la base lorsque cette erreur NTS sera résolue. Aucun index ni migration n'a été appliqué.

