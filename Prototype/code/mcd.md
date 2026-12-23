# LES ENTITES :

## AUTEUR
* id_auteur
* nom_auteur
* prenom auteur
* ville_auteur
* age_auteur
* email_auteur
* password_auteur
* photo_auteur

## CATEGORIE
* id_categorie
* nom_categorie
* description_categorie

## ARTICLE
* id_article 
* titre_article
* date_publication
* image_article
* contenu_artice
* status article

# LES RELATIONS
* Ecrire :
- AUTEUR  (0,N)   ____________________________  ARTICLE (1,1)
* Classer :
- CATEGORIE (0,N)  _____________________________ ARTICLE(1,1)

