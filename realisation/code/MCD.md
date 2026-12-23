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

# CATEGORIE
- id_categorie (PK)
- nom_categorie

# COMMANDE
- id_commande (PK)
- date_commande
- statut

# ENTITE ASSOCIATIVE : //Many to many
- id_detail
- quantité
- prix
# LES ASSOCIATIONS :

* Client(0,N) __________ PASSER ________ Comande (1,N) 
* Produit(1,1) _________ CLASSER ________ CATEGORIE (0,N) 
* Comand (1,N) _____ COMPOSER _______ DETAIL_COMMANDE (1,1)
* Produit (0,N) _____ CONCERNER ______DETAIL_COMMANDE (1,1)