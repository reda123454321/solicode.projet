# Structure MLD

# CLIENT
- id_client (PK)
- nom
- email
- password

# PRODUIT
- id_produit (PK)
- nom
- prix
- description
- image
- stock
- id_categorie (FK)

# CATEGORIE
- id_categorie (PK)
- nom_categorie

# COMMANDE
- id_commande (PK)
- date_commande
- statut
- id_client (FK)

# DETAIL_COMMANDE
- id_detail (PK)
- quantite
- prix_unitaire
- id_commande (FK)
- id_produit (FK)