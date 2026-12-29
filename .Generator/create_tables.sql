-- À exécuter dans le schéma utilisateur de l'atelier, pas sous SYS.
-- Les tables ne doivent pas déjà exister. Aucun DROP automatique.
CREATE TABLE clients (
    id_client        NUMBER(10) CONSTRAINT pk_clients PRIMARY KEY,
    nom              VARCHAR2(100 CHAR) NOT NULL,
    prenom           VARCHAR2(100 CHAR) NOT NULL,
    email            VARCHAR2(254 CHAR) NOT NULL,
    ville            VARCHAR2(100 CHAR) NOT NULL,
    date_inscription DATE NOT NULL
);

CREATE TABLE produits (
    id_produit  NUMBER(10) CONSTRAINT pk_produits PRIMARY KEY,
    nom_produit VARCHAR2(200 CHAR) NOT NULL,
    categorie   VARCHAR2(100 CHAR) NOT NULL,
    prix        NUMBER(12,2) NOT NULL CONSTRAINT chk_produits_prix CHECK (prix >= 0),
    stock       NUMBER(10) NOT NULL CONSTRAINT chk_produits_stock CHECK (stock >= 0)
);

CREATE TABLE commandes (
    id_commande    NUMBER(10) CONSTRAINT pk_commandes PRIMARY KEY,
    id_client      NUMBER(10) NOT NULL,
    id_produit     NUMBER(10) NOT NULL,
    date_commande  DATE NOT NULL,
    quantite       NUMBER(10) NOT NULL CONSTRAINT chk_cmd_qte CHECK (quantite > 0),
    prix_unitaire  NUMBER(12,2) NOT NULL CONSTRAINT chk_cmd_prix CHECK (prix_unitaire >= 0),
    montant_total  NUMBER(14,2) NOT NULL,
    statut         VARCHAR2(30 CHAR) NOT NULL,
    CONSTRAINT fk_cmd_client FOREIGN KEY (id_client) REFERENCES clients(id_client),
    CONSTRAINT fk_cmd_produit FOREIGN KEY (id_produit) REFERENCES produits(id_produit),
    CONSTRAINT chk_cmd_total CHECK (montant_total = quantite * prix_unitaire),
    CONSTRAINT chk_cmd_statut CHECK (statut IN ('Livrée','Confirmée','En attente','Annulée')),
    CONSTRAINT chk_cmd_date CHECK (date_commande >= DATE '2026-01-01' AND date_commande < DATE '2027-01-01')
);

-- Pas d'index secondaire : ils pourront être créés durant l'atelier
-- pour comparer les plans d'exécution avant / après.
