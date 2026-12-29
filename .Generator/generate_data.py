"""Générateur e-commerce marocain fictif — Python 3.9+, sans dépendance externe."""
import argparse
import csv
import random
from datetime import date, timedelta
from pathlib import Path

# Listes personnalisables. Tous les profils sont synthétiques.
PRENOMS = """Hamza Youssef Mohamed Ahmed Mehdi Omar Anas Ayoub Amine Karim
Rachid Hassan Hicham Khalid Zakaria Ismail Othmane Bilal Soufiane Adil
Abdelaziz Nabil Tarik Reda Ilyas Adam Sami Saad Marouane Imad
Fatima Sara Imane Salma Aya Lina Mariam Hajar Asmae Zineb
Khadija Amina Nadia Chaimae Hanane Soukaina Ikram Meryem Amal Yasmine
Sofia Ghita Basma Nisrine Wafae Hind Mouna Dounia Oumaima Rania""".split()
NOMS = [
    "El Amrani", "Benali", "Alaoui", "Berrada", "Idrissi", "El Fassi",
    "El Mansouri", "Bennani", "Lahlou", "Bensaid", "Tazi", "Chraibi",
    "Zouaoui", "El Haddad", "Jabri", "Boukili", "El Khatib", "El Gharbi",
    "Benkirane", "El Ouardi", "El Malki", "Raji", "El Mahdi", "Naciri",
    "Belkadi", "El Alami", "Bouzidi", "El Yousfi", "Amrani", "Slaoui",
    "Cherkaoui", "El Kaddouri", "Benslimane", "Bennis", "Hassani",
    "Berrichi", "El Hachimi", "Mernissi", "Ouahbi", "El Bakkali",
    "El Hamdi", "Boulahya", "El Mernissi", "Bettah", "Ait Ali",
    "Ait Omar", "Ait Said", "Laaroussi", "Bouazza", "El Kabbaj",
    "Bouchta", "El Fadili", "El Hariri", "Bensouda", "Laamiri",
    "Bennouna", "El Azzouzi", "Belhaj", "El Marzouki", "Mahmoudi",
]
VILLES = ["Casablanca", "Rabat", "Fès", "Marrakech", "Tanger", "Agadir",
          "Meknès", "Oujda", "Kénitra", "Tétouan", "Safi", "El Jadida",
          "Béni Mellal", "Nador", "Khouribga", "Mohammedia", "Taza", "Settat"]
POIDS_VILLES = [22, 12, 10, 10, 9, 7, 5, 4, 4, 3, 2, 2, 2, 2, 2, 2, 1, 1]

# catégorie : (type de produit, variantes, prix minimum et maximum en DH)
CATALOGUE = {
    "Smartphones": [
        ("Smartphone", ["128 Go", "256 Go", "512 Go"], 900, 8500),
        ("Téléphone mobile", ["64 Go", "128 Go"], 400, 2500)],
    "Informatique": [
        ("Ordinateur portable", ["8 Go RAM", "16 Go RAM", "32 Go RAM"], 2500, 12500),
        ("Écran", ["22 pouces", "24 pouces", "27 pouces"], 700, 4200),
        ("SSD", ["256 Go", "512 Go", "1 To"], 200, 1400)],
    "Électroménager": [
        ("Réfrigérateur", ["200 L", "300 L", "400 L"], 1800, 7500),
        ("Lave-linge", ["6 kg", "8 kg", "10 kg"], 1500, 6500),
        ("Mixeur", ["500 W", "800 W", "1000 W"], 150, 1200)],
    "Vêtements": [
        ("T-shirt", ["S", "M", "L", "XL"], 50, 250),
        ("Pantalon", ["S", "M", "L", "XL"], 100, 450),
        ("Veste", ["S", "M", "L", "XL"], 200, 1000)],
    "Accessoires": [
        ("Clavier", ["AZERTY", "QWERTY"], 70, 500),
        ("Souris", ["USB", "Sans fil"], 40, 350),
        ("Casque audio", ["Filaire", "Bluetooth"], 100, 900)],
    "Mobilier": [
        ("Bureau", ["100 cm", "120 cm", "140 cm"], 500, 3000),
        ("Chaise", ["Standard", "Ergonomique"], 200, 1800),
        ("Étagère", ["3 niveaux", "4 niveaux", "5 niveaux"], 200, 1600)],
    "Beauté": [
        ("Parfum", ["30 ml", "50 ml", "100 ml"], 50, 900),
        ("Crème hydratante", ["50 ml", "100 ml"], 40, 350)],
    "Sport": [
        ("Chaussures de sport", ["39", "40", "41", "42", "43", "44"], 150, 1500),
        ("Haltères", ["2 kg", "5 kg", "10 kg"], 80, 600),
        ("Tapis de sport", ["6 mm", "8 mm", "10 mm"], 70, 350)],
    "Maison": [
        ("Lampe", ["LED", "Rechargeable"], 60, 450),
        ("Rideau", ["140 cm", "200 cm", "260 cm"], 90, 550)],
    "Papeterie": [
        ("Cahier", ["A4", "A5", "A6"], 10, 80),
        ("Sac à dos", ["15 L", "20 L", "25 L"], 80, 400)],
}
COULEURS = ["Noir", "Blanc", "Gris", "Bleu", "Beige", "Vert"]
STATUTS = [("Livrée", 70), ("Confirmée", 15), ("En attente", 10), ("Annulée", 5)]
DEBUT = date(2026, 1, 1).toordinal()
FIN = date(2026, 12, 31).toordinal()
INSCRIPTION_MIN = date(2020, 1, 1).toordinal()

def monnaie(centimes):
    return f"{centimes // 100}.{centimes % 100:02d}"

def iso(ordinal):
    return date.fromordinal(ordinal).isoformat()

def ouvrir_csv(path):
    return path.open("w", encoding="utf-8", newline="")

def choix_populaire(rng, n):
    # 65 % des tirages ciblent les 20 % premiers IDs.
    return rng.randint(1, max(1, n // 5) if rng.random() < .65 else n)

def generer(dossier, n_clients, n_produits, n_commandes, seed):
    rng = random.Random(seed)
    dossier.mkdir(parents=True, exist_ok=True)
    inscriptions = [0]
    prix = [0]

    with ouvrir_csv(dossier / "clients.csv") as f:
        w = csv.writer(f)
        w.writerow(["id_client", "nom", "prenom", "email", "ville", "date_inscription"])
        for i in range(1, n_clients + 1):
            prenom, nom = rng.choice(PRENOMS), rng.choice(NOMS)
            ville = rng.choices(VILLES, weights=POIDS_VILLES, k=1)[0]
            inscription = rng.randint(INSCRIPTION_MIN, FIN)
            inscriptions.append(inscription)
            # Domaine réservé, aucune adresse de messagerie réelle.
            email = f"client{i:06d}@example.invalid"
            w.writerow([i, nom, prenom, email, ville, iso(inscription)])
    print(f"Clients : {n_clients:,} lignes", flush=True)

    categories = list(CATALOGUE)
    with ouvrir_csv(dossier / "produits.csv") as f:
        w = csv.writer(f)
        w.writerow(["id_produit", "nom_produit", "categorie", "prix", "stock"])
        for i in range(1, n_produits + 1):
            categorie = rng.choice(categories)
            type_, variantes, mini, maxi = rng.choice(CATALOGUE[categorie])
            nom = f"{type_} {rng.choice(variantes)} {rng.choice(COULEURS)} - REF{i:06d}"
            centimes = rng.randint(mini * 100, maxi * 100)
            prix.append(centimes)
            stock = rng.randint(0, 500)
            w.writerow([i, nom, categorie, monnaie(centimes), stock])
    print(f"Produits : {n_produits:,} lignes", flush=True)

    # Quotas exacts pour 1 million de commandes (arrondi pour les petits tests).
    statuts = []
    for statut, pourcentage in STATUTS[:-1]:
        statuts.extend([statut] * (n_commandes * pourcentage // 100))
    statuts.extend([STATUTS[-1][0]] * (n_commandes - len(statuts)))
    rng.shuffle(statuts)

    # Garantir que chaque client/produit apparaît si le volume le permet.
    clients = list(range(1, n_clients + 1))
    produits = list(range(1, n_produits + 1))
    rng.shuffle(clients)
    rng.shuffle(produits)

    with ouvrir_csv(dossier / "commandes.csv") as f:
        w = csv.writer(f)
        w.writerow(["id_commande", "id_client", "id_produit", "date_commande",
                    "quantite", "prix_unitaire", "montant_total", "statut"])
        for i, statut in enumerate(statuts, 1):
            client = clients[i-1] if i <= n_clients else choix_populaire(rng, n_clients)
            produit = produits[i-1] if i <= n_produits else choix_populaire(rng, n_produits)
            jour = rng.randint(max(DEBUT, inscriptions[client]), FIN)
            quantite = rng.choices([1, 2, 3, 4, 5, 6, 7, 8, 9, 10],
                                   weights=[45, 25, 12, 6, 4, 2, 2, 2, 1, 1], k=1)[0]
            unite = prix[produit]
            w.writerow([i, client, produit, iso(jour), quantite,
                        monnaie(unite), monnaie(quantite * unite), statut])
            if i % 100_000 == 0:
                print(f"Commandes : {i:,}/{n_commandes:,}", flush=True)
    print(f"Terminé : {n_clients+n_produits+n_commandes:,} lignes dans {dossier}")

def main():
    p = argparse.ArgumentParser(description=__doc__)
    p.add_argument("--output", type=Path, default=Path("data"))
    p.add_argument("--clients", type=int, default=100_000)
    p.add_argument("--produits", type=int, default=100_000)
    p.add_argument("--commandes", type=int, default=3_000_000)
    p.add_argument("--seed", type=int, default=2026)
    a = p.parse_args()
    if min(a.clients, a.produits, a.commandes) <= 0:
        p.error("Les volumes doivent être strictement positifs.")
    generer(a.output, a.clients, a.produits, a.commandes, a.seed)

if __name__ == "__main__":
    main()
