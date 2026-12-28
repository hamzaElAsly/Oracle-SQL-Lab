-- À exécuter manuellement par le DBA entre deux phases de benchmark.
-- Aucun index n'est créé par les routes HTTP de l'application.
-- Schéma vérifié le 28/12/2026 : COMMANDES(ID_COMMANDE, ID_CLIENT,
-- ID_PRODUIT, DATE_COMMANDE, STATUT, ...), 1 000 000 lignes.
-- Au départ, seul PK_COMMANDES(ID_COMMANDE) était présent.

-- Vérifier à nouveau avant toute création :
SELECT i.index_name, i.status, c.column_name, c.column_position
FROM user_indexes i
JOIN user_ind_columns c ON c.index_name = i.index_name
WHERE i.table_name = 'COMMANDES'
ORDER BY i.index_name, c.column_position;

-- Phase 1 : conserver les médianes, plans et Buffer Gets du benchmark
-- pour plusieurs clients et produits, dont des valeurs fréquentes.
-- Les deux index suivants répondent aux égalités sur ID et à l'ordre
-- DATE_COMMANDE DESC, ID_COMMANDE DESC de la pagination. Ils évitent
-- de créer en plus des index simples redondants sur ID_CLIENT/ID_PRODUIT.
-- Exécuter uniquement si aucun index équivalent ne commence par ces colonnes.
CREATE INDEX IDX_CMD_CLIENT_DATE_ID ON COMMANDES
    (ID_CLIENT, DATE_COMMANDE DESC, ID_COMMANDE DESC);

CREATE INDEX IDX_CMD_PRODUCT_DATE_ID ON COMMANDES
    (ID_PRODUIT, DATE_COMMANDE DESC, ID_COMMANDE DESC);

-- Phase 2 : relancer exactement les mêmes scénarios et paramètres.
-- Comparer les plans et les Buffer Gets. Les deux variantes SQL voient
-- les mêmes index : le gain avant/après index n'est pas le gain
-- "standard contre optimisé" du même instant.

-- STATUT : 4 valeurs observées (70 %, 15 %, 10 %, 5 %). Aucun index
-- simple STATUT proposé d'office. Pour les 70 % "Livrée", le Full
-- Table Scan peut rester le meilleur accès. Examiner STATUT + jour
-- après les deux phases avant d'envisager un index composé supplémentaire.
-- Vérifier aussi les estimations : sans histogramme, la statistique
-- actuelle estime 25 % pour chaque statut malgré cette distribution.
