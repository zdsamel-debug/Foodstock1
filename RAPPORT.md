# Rapport : FoodStock
## Objectif
Gérer un inventaire alimentaire : fraîcheur des produits et traçabilité des fournisseurs.
## Architecture MVC
- Modèle : `src/Entity` (Produit, Categorie, Fournisseur) et `src/Repository`
- Vue : `templates/` (Twig + Bootstrap)
- Contrôleur : `src/Controller/Controller.php`, routes dans `config/routes.yaml`
## Base de données
Produit (nom, date_production, date_expiration) appartient à une Categorie (libelle) et à un Fournisseur (nom_entreprise, contact_email, telephone, adresse).
## Fonctions
Ajout, modification, suppression, liste, recherche par nom, filtres par catégorie et fournisseur.
Couleurs : vert conforme, orange expiration dans 7 jours ou moins, rouge périmé.
## Rôles
Admin : tout. Employé : consultation et modification des produits. Comptes en mémoire (démonstration).
