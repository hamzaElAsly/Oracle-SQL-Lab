ATELIER ORACLE PERFORMANCE | E-commerce Maroc 2026

1. Génération
   Extraire le ZIP. Dans PowerShell, ouvrir le dossier contenant generate_data.py.
   python --version
   python generate_data.py
   Si la commande python est indisponible, essayer py generate_data.py.
   Python 3.9+ suffit ; aucun pip install. Les fichiers sont dans data/.
   Attention : la relance écrase les trois CSV du dossier de sortie.

   Petit test :
   python generate_data.py --clients 100 --produits 100 --commandes 1000 --output test_data

   Paramétrage :
   Modifier PRENOMS, NOMS, VILLES, CATALOGUE et STATUTS en haut du script.
   Les noms et produits sont fictifs ; les emails utilisent example.invalid.
   Les prix sont exprimés en DH, sans symbole monétaire dans le CSV.
   La seed 2026 permet de répéter la génération dans le même environnement.
   Les commandes sont limitées au 01/01/2026–31/12/2026 (année synthétique complète).
   Les dates d'inscription vont de 2020 à 2026 et précèdent ou égalent la commande.
   Le modèle est volontairement simple : une commande = un produit avec quantité.
   Les références de produits sont uniques ; les noms de clients peuvent se répéter.
   Le stock représente une valeur instantanée fictive, non un historique de mouvements.

2. Création Oracle
   Dans SQL Developer, ouvrir une connexion à votre schéma utilisateur.
   Exécuter create_tables.sql (F5 / Run Script).
   Ne pas exécuter sous SYS. Le script ne supprime aucune table existante.

3. Import SQL Developer
   Importer dans l'ordre CLIENTS, PRODUITS, COMMANDES.
   Pour chaque table : clic droit > Import Data > choisir le CSV correspondant.
   Séparateur : virgule. Encodage : UTF-8. Première ligne : en-tête.
   Associer les colonnes aux champs Oracle.
   Pour DATE_INSCRIPTION et DATE_COMMANDE, format YYYY-MM-DD.
   Pour les prix, séparateur décimal point. Vérifier l'aperçu avant l'import.
   Valider puis attendre la fin de l'import et vérifier le nombre de lignes.
   Si l'import graphique est trop lent, préférer la méthode SQL*Loader décrite ci-dessous.

4. SQL*Loader (si installé et accessible dans le PATH)
   Placer les trois fichiers .ctl et les CSV correspondants dans un même dossier,
   puis ouvrir PowerShell dans ce dossier.
   Exemple avec schéma ATELIER, service FREEPDB1 (adapter à votre connexion) :
   sqlldr userid=ATELIER@//localhost:1521/FREEPDB1 control=clients.ctl log=clients.log
   sqlldr userid=ATELIER@//localhost:1521/FREEPDB1 control=produits.ctl log=produits.log
   sqlldr userid=ATELIER@//localhost:1521/FREEPDB1 control=commandes.ctl log=commandes.log
   Saisir le mot de passe lorsqu'il est demandé ; ne pas l'écrire dans les scripts.
   Les fichiers de contrôle utilisent INSERT (tables vides).
   Vérifier les journaux et les fichiers .bad éventuels avant de poursuivre.

5. Contrôle
   Exécuter verify_data.sql.
   Résultats attendus : CLIENTS 100000, PRODUITS 100000, COMMANDES 1000000.
   COMMANDES_INVALIDES = 0.
   Livrée : 700000, Confirmée : 150000, En attente : 100000, Annulée : 50000.
   Les statistiques sont ensuite collectées pour les tests de l'optimiseur.
   Aucun index secondaire n'est créé, pour permettre la comparaison avant/après.

Tests Oracle : les scripts sont fournis mais n'ont pas été exécutés sur votre instance Oracle.
