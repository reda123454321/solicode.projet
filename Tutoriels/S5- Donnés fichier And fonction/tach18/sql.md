ETUDIANT
- id_etudiant (PK)
- nom
- email (unique)

FORMATION
- id_formation (PK)
- nom_formation
- prix
- id_formateur (FK)

FORMATEUR
- id_formateur (PK)
- nom_formateur
- id_formation (FK)
- spécialisation_formateur

INSCRIPTION
- id_inscription (PK)
- id_etudiant (FK)
- id_formation (FK)
- status_inscription
- note
- anne (unique)

PAIEMENT
- id_paiement (PK)
- id_inscription
- id_etudiant (FK)
- montant
- date_paiement