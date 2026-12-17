# Architecture de la plateforme HubMarchand

Ce document décrit l’architecture observée dans le dépôt et la configuration livrée. Il distingue le comportement applicatif actuel des services qui ne deviennent disponibles qu’après configuration de l’environnement.

## 1. Vue d’ensemble

HubMarchand est une application web monolithique. Le navigateur accède aux pages Laravel, les routes appliquent les contrôles d’accès, les contrôleurs traitent les requêtes et les modèles Eloquent lisent ou enregistrent les données. Les règles partagées par plusieurs parcours sont portées par des services métier.

![Schéma des couches et flux de données de HubMarchand](architecture-hubmarchand.svg)

### Flux d’une requête métier

1. Le navigateur demande une page ou soumet un formulaire au serveur web.
2. Laravel résout la route et exécute les middleware d’authentification, de rôle, d’abonnement, de module et de contexte boutique applicables.
3. Le contrôleur valide les données et orchestre le cas d’utilisation.
4. Les services métier appliquent les règles communes; les modèles Eloquent lisent ou modifient les données reliées à la boutique active.
5. Laravel renvoie une page Blade, une redirection avec un message, un document exporté ou une réponse JSON selon la route.
6. Les fichiers téléversés sont conservés par le disque Laravel configuré, puis servis depuis le stockage public lorsque la fonctionnalité le prévoit.

## 2. Pile technologique

| Couche | Technologie | Version observée / contrainte | Responsabilité |
|---|---|---|---|
| Serveur | PHP | Exigence Composer `^8.3`; environnement vérifié PHP 8.5.4 | Exécution de l’application |
| Application | Laravel | 13.32.0 installé | Routes, middleware, validation, sessions, Eloquent |
| Interface | Blade, HTML et CSS | Templates Laravel | Pages de gestion et boutique en ligne |
| Styles | Tailwind CSS | 4.x | Mise en forme responsive |
| JavaScript | JavaScript natif | Bundlé avec Vite | Recherche dynamique, panier et interactions d’écran |
| Compilation front-end | Vite | 8.3.x observé | Compilation des ressources CSS et JavaScript |
| Accès aux données | Eloquent ORM | Fourni avec Laravel | Requêtes et relations entre les entités |
| Documents | DomPDF, PhpSpreadsheet et PhpWord | Dépendances PHP installées | Exports et documents PDF, Excel et Word |

Les versions listées décrivent le dépôt et l’environnement inspectés; la version réellement exécutée en production dépend du déploiement.

## 3. Couches et responsabilités

| Couche / composant | Exemple de responsabilité |
|---|---|
| Vues Blade et ressources front-end | Afficher les formulaires, catalogues, images, commandes et rapports; les ressources compilées sont servies par Vite. |
| Routes web | Définir les écrans et opérations de la plateforme, dont l’administration, les parcours marchands et la boutique client. |
| Middleware et accès | Vérifier l’authentification, le rôle, l’accès au module et le périmètre de la boutique. |
| Contrôleurs HTTP | Valider les entrées, charger les données du parcours et retourner une vue, une redirection ou une réponse JSON. |
| Services métier | Centraliser les règles réutilisées, par exemple le stock, la suppression d’enregistrements et les accès de rôles. |
| Modèles Eloquent | Représenter les boutiques, utilisateurs, produits, clients, commandes, paiements et autres données métier. |
| Base de données | Persister les données structurées et les relations entre les entités. |
| Stockage de fichiers | Conserver les photos de produits et les autres fichiers selon le disque Laravel configuré. |

### Modules métier présents

- **Stocks** : catalogue, recherche, photos, code-barres, variantes, lots/kits, fournisseurs, provenances, mouvements, bons de commande et articles de troc.
- **Caisse** : ventes simples, commandes de troc, lignes de commande, paiements, crédits, retours et documents de commande.
- **Clients** : fiches, historique, règlements, soldes et relances.
- **Analytique** : indicateurs et rapports de ventes, paiements, stock, clients, dépenses, retours, produits et troc.
- **E-commerce** : paramètres de vitrine, publication de produits, panier et commandes en ligne.
- **Livraisons** : zones, livreurs, statuts de colis et rapprochements de fonds.
- **Facturation B2B** : devis, proformas, factures, avoirs et paiements selon le forfait.
- **Administration de plateforme** : marchands, abonnements, forfaits, messages, paramètres système et journal d’audit.

## 4. Données métier et flux du troc

![Vue simplifiée des relations de données métier](modele-donnees-hubmarchand.svg)

La boutique constitue le périmètre métier. Les opérations d’un marchand sont rattachées à la boutique concernée et le contexte actif est utilisé pour limiter les consultations et modifications.

| Ensemble de données | Relations et rôle |
|---|---|
| Boutique et utilisateur | La boutique regroupe les comptes et leurs rôles; le compte de marchand travaille dans le contexte de sa boutique active. |
| Produit et fournisseur | Le produit contient la référence, le code-barres, l’image, la catégorie, le stock et les prix; provenance et fournisseur servent à retracer l’origine. |
| Commande et lignes | La commande enregistre le type d’opération, la source, le client, le paiement et les lignes de produits avec quantités et prix. |
| Troc entrant | La commande de troc conserve le nom, le code-barres facultatif, la valeur reçue et la photo facultative; un produit de troc est ajouté au stock avec un mouvement associé. |
| Mouvement de stock | Les entrées, sorties et ajustements sont tracés avec leur quantité et leur motif. Les ventes, retours et réceptions ont des effets sur le stock. |
| Paiement, retour et avoir | Les versements, remboursements et avoirs sont rattachés au parcours commercial pour conserver le suivi des montants et soldes. |
| Audit et suppression | Les actions sensibles de suppression sont motivées et journalisées; l’archivage conserve les opérations historiques. |

### Séquence d’un échange à la caisse

1. Le marchand choisit **Troc (échange)**.
2. Le catalogue ne présente que les produits actifs classés comme articles de troc; l’image, le nom, la référence et le stock aident à les identifier.
3. Le marchand ajoute au panier les articles de troc remis au client et renseigne le nom et la valeur de l’article reçu.
4. Le code-barres et la photo de l’article reçu peuvent être ajoutés au formulaire.
5. La valeur de l’article reçu est comparée au total de la commande; elle ne peut pas le dépasser.
6. À validation, l’application enregistre la commande et ajoute l’article reçu au stock comme article de troc. La différence éventuelle est réglée selon le moyen de paiement choisi.
7. Le rapport **Troc** présente les échanges, la valeur reçue, le montant encaissé hors troc et le solde restant à régler.

## 5. Sécurité, rôles et historique

- Les routes de gestion sont protégées côté serveur; masquer un bouton ne constitue pas le contrôle d’autorisation.
- Le rôle, l’accès au module et le périmètre boutique sont vérifiés avant une opération protégée.
- La suppression d’un article exige toujours un motif.
- Un marchand autorisé peut supprimer un article sans opérations. Si l’article a des opérations enregistrées, son action l’archive au lieu de l’effacer : il devient inactif et est retiré de la publication, tout en préservant l’historique.
- Une demande de suppression d’un membre de l’équipe peut nécessiter l’approbation du responsable.
- Le Super Admin peut effectuer une suppression même si l’article possède des opérations; l’action est soumise à une autorisation dédiée et son motif est inscrit au journal d’audit.
- Les fichiers image sont gérés séparément des enregistrements de base de données; la suppression d’un produit sans historique retire également son fichier image.
- Les secrets et connexions sont fournis par l’environnement, pas par les fichiers documentaires.

## 6. Stockage et intégrations

| Élément | Comportement livré |
|---|---|
| Base relationnelle | Les pilotes SQLite, MySQL/MariaDB et PostgreSQL sont configurables. L’exemple d’environnement du dépôt est basé sur SQLite. |
| Sessions, cache, files d’attente | Les pilotes sont configurables; l’exemple du dépôt utilise le stockage en base de données. Le traitement effectif des tâches dépend de l’environnement de déploiement. |
| Fichiers et images | Utilisent les disques Laravel; l’exemple livré utilise le stockage public local. Un déploiement doit configurer la persistance et l’accès aux fichiers. |
| E-mail | Le transport est configurable; l’exemple d’environnement prévoit SMTP. Un envoi effectif nécessite des paramètres valides. |
| Paiements | Les moyens sont gérés dans l’application. Les intégrations Wave, Orange Money et carte sont désactivées par défaut dans la configuration inspectée; aucun flux externe ne doit être considéré opérationnel sans activation et paramétrage. |
| Copilot IA | Le contrôleur actuel génère des propositions par règles, modèles et données internes. Aucun appel à une API de modèle IA externe n’a été observé dans ce parcours. |
| Service de recherche | La recherche de catalogue côté navigateur filtre au fil de la saisie; les recherches du module de stock disposent également d’une route applicative dédiée. |

## 7. Configuration de déploiement

Le code ne suffit pas à garantir à lui seul un démarrage sans erreur en production. L’exploitant doit configurer les paramètres d’environnement et les services correspondant au déploiement, notamment :

- URL, mode de production, clé d’application et fuseau horaire ;
- connexion à la base de données, schéma à jour et sauvegardes ;
- disque de fichiers persistant, exposition des fichiers publics et permissions ;
- secrets SMTP si l’envoi de courriels est activé ;
- pilotes de session, cache et file d’attente compatibles avec l’architecture retenue ;
- compilation des ressources front-end et serveur web pointant vers le répertoire public Laravel ;
- tâches planifiées et traitement des files si les fonctions déployées les requièrent.

Ne copiez pas les valeurs de développement en production et ne placez aucun secret dans le dépôt.

## 8. Limites observées et interprétation

- L’application est un monolithe Laravel; les échanges entre interface et serveur passent principalement par des routes web, avec des réponses JSON pour certaines interactions.
- La clôture quotidienne de caisse n’est pas présente dans la version actuelle. Les contrôles reposent sur les commandes, paiements, règlements, retours, rapprochements de livraison et rapports.
- Les options de paiement listées dans l’interface et la configuration ne prouvent pas qu’un prestataire externe est raccordé ou qu’un paiement est confirmé automatiquement.
- Le nom « Copilot IA » est une fonctionnalité applicative, mais son implémentation observée ne fait pas d’appel réseau à un fournisseur d’IA.

## 9. Références dans le dépôt

- Routes et modules : `routes/web.php`
- Enregistrement des middleware : `bootstrap/app.php`
- Accès de rôles : `app/Services/StoreRoleAccess.php`
- Suppression, archivage et audit : `app/Services/StoreRecordDeletion.php`
- Stock : `app/Services/ProductStockService.php`
- Caisse et troc : `app/Http/Controllers/PosController.php`
- Rapports : `app/Http/Controllers/AnalyticsReportController.php`
- Configuration de base de données : `config/database.php`
- Configuration des files : `config/queue.php`
- Exemple de variables : `.env.example`
