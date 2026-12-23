# LES ENTITES :

## AUTEUR
* id_auteur (PK)
* nom_auteur
* prenom auteur
* ville_auteur
* age_auteur
* email_auteur
* password_auteur
* photo_auteur

## CATEGORIE
* id_categorie (PK)
* nom_categorie
* description_categorie

## ARTICLE
* id_article (PK)
* titre_article
* date_publication
* image_article
* contenu_artice
* status article
* id_auteur (FK)
* id_categorie