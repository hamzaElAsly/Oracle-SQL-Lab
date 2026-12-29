SELECT 'CLIENTS' AS table_name, COUNT(*) AS nb_lignes FROM clients
UNION ALL SELECT 'PRODUITS', COUNT(*) FROM produits
UNION ALL SELECT 'COMMANDES', COUNT(*) FROM commandes;

SELECT MIN(date_commande) AS date_min, MAX(date_commande) AS date_max FROM commandes;
SELECT statut, COUNT(*) AS nb FROM commandes GROUP BY statut ORDER BY nb DESC;

SELECT COUNT(*) AS commandes_invalides
FROM commandes c
LEFT JOIN clients cl ON c.id_client = cl.id_client
LEFT JOIN produits p ON c.id_produit = p.id_produit
WHERE cl.id_client IS NULL OR p.id_produit IS NULL
   OR c.date_commande < cl.date_inscription
   OR c.date_commande < DATE '2026-01-01'
   OR c.date_commande >= DATE '2027-01-01'
   OR c.montant_total <> c.quantite * c.prix_unitaire
   OR c.prix_unitaire <> p.prix;

-- Après chargement, statistiques utiles au Cost Based Optimizer.
BEGIN
  DBMS_STATS.GATHER_TABLE_STATS(USER, 'CLIENTS', cascade => TRUE);
  DBMS_STATS.GATHER_TABLE_STATS(USER, 'PRODUITS', cascade => TRUE);
  DBMS_STATS.GATHER_TABLE_STATS(USER, 'COMMANDES', cascade => TRUE);
END;
/
