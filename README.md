# Oracle SQL Lab — Diagnostic et tuning SQL

Atelier DBA de 30 minutes, présenté par trois membres. Laravel 13, PHP 8.5 et Oracle Database 26ai Free via `yajra/laravel-oci8`. L'application lit les tables existantes `CLIENTS`, `PRODUITS` et `COMMANDES`. Le schéma Oracle vérifié contient `COMMANDES(ID_COMMANDE, ID_CLIENT, ID_PRODUIT, DATE_COMMANDE, STATUT, MONTANT_TOTAL)`. Aucune migration métier n'est exécutée.

## Démarrage

Configurer `.env` pour Oracle avec `DB_CONNECTION=oracle`, puis lancer `npm install`, `npm run build` et `php artisan serve`. Sur ce poste Windows, définir d'abord `$env:TNS_ADMIN=(Resolve-Path .oracle-net).Path` dans PowerShell pour désactiver l'authentification NTS du client local. Ne pas lancer `php artisan migrate` sur la base métier. La page d'accueil affiche l'état de connexion.

## Déroulé (3 × 10 minutes)

1. Membre 1 : vue d'ensemble, données réelles, commandes et statuts.
2. Membre 2 : filtre standard `TO_CHAR(DATE_COMMANDE, 'YYYY-MM-DD') = :jour`, plan estimé et accès possible à l'index.
3. Membre 3 : filtre par intervalle de dates, inspection manuelle des index dans `database/scripts/index_date_commande.sql`, puis benchmark alterné.

Le benchmark propose neuf scénarios : jour, client, produit, statut et leurs combinaisons. Il échauffe chaque curseur, alterne ensuite trois mesures par variante et affiche la médiane des durées applicatives de la page ordonnée. La requête mesurée porte le hint `GATHER_PLAN_STATISTICS` dans les deux variantes. Il compare les ensembles complets avec `MINUS` dans les deux sens et l'ordre des 15 identifiants affichés. Les plans réels viennent de `DBMS_XPLAN.DISPLAY_CURSOR` ; les Buffer Gets sont les totaux Oracle de `V$SQL` sur quatre exécutions par variante, échauffement compris. Ils ne sont pas inclus dans la durée applicative. Sans filtre de jour, les SQL standard et optimisé sont identiques : aucun gain structurel n'est attendu. Aucun gain n'est garanti. Le cache du dashboard dure 60 secondes.

## Mesurer avant et après les index

1. Choisir la phase **Avant index** dans `/benchmark`, puis exécuter chaque scénario avec des valeurs concrètes. Conserver les médianes, le nombre de lignes, les plans et les Buffer Gets. Tester plusieurs clients et produits, notamment des valeurs fréquentes.
2. Vérifier les index présents et, si cela se justifie, exécuter manuellement `database/scripts/index_filtres_commandes.sql` depuis un outil DBA. Le script propose deux index composés, commençant par `ID_CLIENT` et `ID_PRODUIT` respectivement. Aucun index n'est créé par Laravel.
3. Choisir **Après index**, réutiliser exactement les mêmes valeurs et comparer les mesures. L'index peut accélérer les deux variantes ; comparer séparément l'effet avant/après index et l'écart standard/optimisé dans chaque phase.

Audit initial : `COMMANDES` comptait 1 000 000 lignes et n'avait que `PK_COMMANDES(ID_COMMANDE)`. Les plans réels des clients et produits fréquents testés, ainsi que des combinaisons testées, faisaient un `TABLE ACCESS FULL` (environ 6 773 buffers pour le scan). `STATUT` comptait quatre valeurs : Livrée 70 %, Confirmée 15 %, En attente 10 %, Annulée 5 %. Sa statistique Oracle n'a pas d'histogramme et estime donc 25 % pour chaque valeur ; une collecte ciblée d'histogramme par le DBA serait un essai séparé, mesuré avant/après. Un index simple sur `STATUT` n'est pas proposé automatiquement. Aucune jointure n'est utilisée par ces filtres.

## Vérification locale

L'installation de Laravel Boost demandée par `AGENTS.md` a été bloquée par l'accès réseau à Packagist. La connexion Oracle fonctionne avec le réglage SQL*Net local décrit ci-dessus. Aucun index ni migration n'a été appliqué automatiquement.

