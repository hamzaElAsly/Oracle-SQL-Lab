-- Vérifier les index existants avant toute création manuelle.
SELECT i.index_name, i.status, c.column_name, c.column_position
FROM user_indexes i JOIN user_ind_columns c ON c.index_name = i.index_name
WHERE i.table_name = 'COMMANDES' ORDER BY i.index_name, c.column_position;

-- Si aucun index adapté ne commence par DATE_COMMANDE, exécuter séparément :
-- CREATE INDEX IDX_COMMANDES_DATE ON COMMANDES (DATE_COMMANDE);
