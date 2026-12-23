# LES ENTITES :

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
- id_client (FK)
- date_commande
- statut

# DETAIL_COMMANDE
- id_detail (PK)
- id_commande (FK)
- id_produit (FK)
- quantite
- prix