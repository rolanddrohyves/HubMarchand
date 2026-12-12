# Core Business Workflows

HubMarchand accompagne les commerçants dans la gestion de leur catalogue, de leurs ventes et de leurs relations clients, tout en permettant à l’administration de la plateforme de gérer les boutiques et leurs abonnements.

## Domain Entities

| Entity | Service / Bounded Context | Description | Key Relationships |
|---|---|---|---|
| Store | Boutique et tenant | Périmètre commercial isolé d’un marchand, point de rattachement des opérations et des accès. | Possède catalogue, commandes, clients, équipe, abonnement et conversation. |
| User | Identité et accès | Compte marchand, membre d’équipe ou administrateur de plateforme. | Appartient à une boutique ou reçoit un périmètre de boutiques administrées. |
| SubscriptionPlan | Abonnements | Offre commerciale définissant prix, quota de produits, modules et inclusion IA. | Peut être attribuée à plusieurs boutiques et sollicitée par des demandes. |
| SubscriptionRequest | Abonnements | Demande d’essai, de forfait ou de renouvellement en attente de revue. | Rattache une boutique, un forfait demandé et le compte ayant traité la demande. |
| Product | Catalogue et stock | Article commercial avec prix, disponibilité, seuil, publication et statut actif. | Appartient à une boutique; peut posséder des variantes, composants et mouvements. |
| ProductVariant | Catalogue et stock | Déclinaison d’un produit comme taille ou couleur. | Dépend d’un produit; compte avec celui-ci pour le quota de produits actifs. |
| StockMovement | Catalogue et stock | Trace les entrées, sorties et ajustements de quantités. | Concerne une boutique et un produit. |
| Supplier | Approvisionnement | Fournisseur auprès duquel la boutique commande ses marchandises. | Associé à la boutique, à des produits et à des bons de commande. |
| PurchaseOrder | Approvisionnement | Commande d’achat et suivi de sa réception. | Regroupe un fournisseur et des lignes de produits. |
| SalesOrder | Vente et caisse | Commande issue de la caisse, du web ou d’un canal social. | Appartient à une boutique; référence client, lignes, paiements, livraison et retours. |
| SalesOrderItem | Vente et caisse | Ligne d’une commande avec quantité et prix appliqué. | Rattache la commande au produit vendu et contribue au total. |
| SalesReturn | Vente et caisse | Opération de retour liée à une commande. | Regroupe les articles retournés et leurs impacts financiers et de stock. |
| Customer | Relation client | Profil d’un particulier ou d’un professionnel et historique commercial. | Possède commandes, soldes, règlements, avoirs et relances. |
| CustomerCredit | Relation client | Avoir disponible après un retour ou une opération commerciale. | Appartient à un client et peut être utilisé sur une commande. |
| Expense | Pilotage financier | Dépense déclarée par la boutique pour le suivi de ses coûts. | Est prise en compte dans les rapports de dépenses et de rentabilité. |
| CashClosing | Caisse | Instantané de rapprochement quotidien entre montants attendus et comptés. | Agrège les montants par moyen de paiement et les écarts. |
| Courier / DeliveryZone | Livraison | Acteur de livraison et périmètre tarifaire desservi. | Livre des commandes et peut recevoir des versements rapprochés. |
| DeliverySettlement | Livraison | Rapprochement d’un montant remis par un livreur. | Lie un livreur à un montant, un mode de paiement et une date de versement. |
| B2bDocument | Facturation B2B | Devis, proforma, facture ou avoir destiné à un client professionnel. | Rattache un client, des lignes de produits, des paiements et des échéances. |
| B2bPayment | Facturation B2B | Règlement associé à un document commercial. | Diminue le solde restant dû du document. |
| ShopVisit | E-commerce et pilotage | Visite enregistrée de la vitrine d’une boutique. | Contribue aux indicateurs de fréquentation de la boutique en ligne. |
| StoreMessage | Assistance | Message entre une boutique et l’administration de la plateforme. | Appartient à une conversation de boutique; peut être un rappel système. |
| PlatformAuditLog | Administration | Trace des opérations sensibles de la plateforme. | Relie un acteur administratif et, si pertinent, une boutique. |
| SystemSetting | Administration | Paramètres d’identité, de support et de fonctionnement de la plateforme. | Configure l’expérience partagée par les boutiques et l’espace d’administration. |

## Service-to-Domain Mapping

| Service | Domain Context | Owned Entities | External Dependencies |
|---|---|---|---|
| Application HubMarchand (monolithe Laravel) | Identité, boutique et catalogue | User, Store, Product, ProductVariant, StockMovement | Une base de données partagée; aucun service métier distribué n’est identifié dans le code examiné. |
| Modules Stocks et Approvisionnement | Catalogue et approvisionnement | Supplier, PurchaseOrder, PurchaseOrderItem, StockMovement | Catalogue de la boutique; relations stock-produits dans la même application. |
| Modules Caisse et Clients | Vente, caisse et relation client | SalesOrder, SalesOrderItem, SalesReturn, CashClosing, Customer, CustomerCredit, CreditPayment | Catalogue, prix et stock; données partagées dans la même application. |
| Modules E-commerce et Livraison | Vente numérique et exécution | ShopVisit, commandes web, Courier, DeliveryZone, DeliverySettlement | Boutique, catalogue publié, commandes et clients; aucune plateforme externe de paiement n’est démontrée par les parcours inspectés. |
| Modules Analytique et Facturation B2B | Pilotage et pièces commerciales | Expense, B2bDocument, B2bDocumentItem, B2bPayment | Ventes, produits, clients et mouvements issus des contextes de la même application. |
| Modules Abonnements et Administration | Accès à la plateforme et contrôle | SubscriptionPlan, SubscriptionRequest, PlatformAuditLog, SystemSetting | Demandes marchandes et décisions du Super Admin; traitements périodiques de rappel et d’expiration. |
| Messagerie | Assistance marchand-administration | StoreMessage | Comptes marchand et Super Admin; messages automatiques d’échéance. |

HubMarchand est organisé en modules métier dans une application unique, plutôt qu’en microservices autonomes. Les modules partagent leurs données applicatives; il n’existe donc pas de flux de composition inter-service ou de comportement de repli réseau démontré dans le code analysé.

## Primary Workflows

### Workflow 1: Enregistrer une vente en boutique

1. Le vendeur choisit des produits actifs dans le catalogue de caisse.
2. La caisse contrôle les disponibilités; les articles en rupture ne sont pas sélectionnables.
3. Le vendeur précise les quantités, le prix négocié, les remises, le client éventuel, la source et le mode de paiement.
4. L’application valide la commande, ses lignes, les montants et les conditions du paiement.
5. La commande et les changements de stock sont enregistrés pour la boutique.
6. La commande devient consultable dans l’historique et ses informations alimentent les rapports, le suivi client et, si demandé, la livraison.

Une vente à crédit associe un client et peut avoir une échéance; un règlement ultérieur met à jour le solde. Une clôture due peut interrompre l’accès à la caisse et rediriger l’utilisateur vers le rapprochement avant toute nouvelle opération de caisse.

### Workflow 2: Réapprovisionner et réceptionner un achat

1. L’équipe surveille les niveaux de stock et les seuils minimum.
2. Elle sélectionne un fournisseur, des références, quantités, prix d’achat et date prévue.
3. Un bon de commande conserve la demande d’approvisionnement.
4. À la livraison réelle, l’équipe réceptionne le bon et vérifie les quantités.
5. La réception et les mouvements correspondants mettent à jour le stock disponible.

Le stock reçu ne doit être confirmé qu’après vérification physique. Les écarts nécessitent une correction documentée au moyen des opérations disponibles.

### Workflow 3: Demander et faire approuver un abonnement

1. Une boutique demande un essai Pro de 14 jours ou un forfait payant.
2. Pour un forfait payant, elle choisit le cycle, le moyen de paiement et transmet une référence de transaction.
3. La demande reste en attente; aucune nouvelle offre n’est attribuée par le simple envoi du formulaire.
4. Le Super Admin vérifie la demande et, si elle est payante, le paiement par la procédure administrative.
5. Il approuve ou refuse avec un motif facultatif; l’opération sensible est journalisée.
6. Une approbation active le forfait; l’essai commence à la date d’approbation. Un renouvellement approuvé du même forfait peut prolonger une échéance future.
7. Des rappels de fin d’abonnement sont créés dans la messagerie à J-7 et J-1. L’expiration peut suspendre l’accès, mais ne supprime pas les données.

### Workflow 4: Préparer une commande web et la livrer

1. Le marchand configure sa vitrine et publie les produits disponibles.
2. Le client visite la boutique, choisit ses articles et passe une commande.
3. La commande web rejoint les opérations de vente de la boutique.
4. L’équipe prépare la commande, affecte un livreur et met à jour le statut réel du colis.
5. À la livraison, le marchand marque la commande livrée et rapproche les fonds remis par le livreur si nécessaire.

Le statut et les informations de livraison sont saisis dans les modules de gestion; le guide ne suppose pas de synchronisation avec un transporteur externe.

### Workflow 5: Produire puis suivre un document B2B

1. Le marchand sélectionne un client professionnel et les produits concernés.
2. Il crée un devis, une proforma, une facture ou un avoir, précise remises, TVA et échéances pertinentes.
3. Le document est créé en brouillon puis suivi dans le registre.
4. Le marchand peut enregistrer des règlements, consulter le solde et convertir un devis en facture lorsque l’action est disponible.
5. Les paiements et échéances alimentent le suivi des créances et les rapports.

## Cross-Service Data Flows

Les parcours métier sont orchestrés au sein de la même application Laravel et utilisent une base applicative commune. La vente relie le catalogue et le stock au registre des commandes, puis aux clients, à la caisse, aux livraisons et à l’analytique. Les achats relient les fournisseurs et les bons de commande aux mouvements de stock. Les documents B2B réutilisent les clients et les produits; leurs paiements sont suivis avec les créances.

La boutique en ligne consomme les produits publiés et disponibles, puis ses commandes rejoignent les opérations de vente et de livraison. Les rappels d’abonnement sont écrits comme messages dans la conversation de la boutique, sans envoi par e-mail dans le parcours décrit. Aucun agrégateur de services externes ni fallback de circuit breaker n’a été identifié; les décisions et traitements sont effectués dans la même application.

## Business Workflow Sequence

<!-- mermaid-checked: every participant uses `participant Id as "Label"`, no \n in aliases/messages/notes, every alt/opt/loop closed by end, no `:` inside any alias -->
```mermaid
sequenceDiagram
    participant Merchant as "Marchand"
    participant POS as "Caisse HubMarchand"
    participant Catalog as "Catalogue et stock"
    participant DB as "Base applicative"
    participant Customer as "Client"

    Merchant->>POS: Ouvrir la caisse et choisir les articles
    POS->>Catalog: Verifier les produits et les quantites disponibles
    Catalog->>DB: Lire le catalogue et le stock de la boutique
    DB-->>Catalog: Retourner les disponibilites
    Catalog-->>POS: Presenter les articles vendables
    alt Quantites disponibles
        POS-->>Merchant: Afficher les articles et le panier
        Merchant->>POS: Confirmer quantites remises client et paiement
        POS->>DB: Valider la commande et ses lignes
        DB-->>POS: Confirmer la commande enregistree
        POS->>Catalog: Enregistrer la sortie des articles vendus
        Catalog->>DB: Mettre a jour le stock et son historique
        DB-->>Catalog: Confirmer le nouveau stock
        Catalog-->>POS: Retourner le stock actualise
        POS-->>Customer: Presenter le recu ou la reference de commande
        POS-->>Merchant: Afficher la commande et son statut
    else Stock insuffisant
        POS-->>Merchant: Signaler les lignes indisponibles avant validation
    end
```

## Business Rules & Decision Logic

### Validation and business decisions

- Un produit ajouté à la caisse doit être actif et avoir une quantité disponible suffisante; une vente ne doit pas consommer un stock négatif.
- Une commande conserve ses lignes, ses prix appliqués, remises, source, paiement et statut nécessaires au suivi.
- Le mode crédit implique un suivi du client et du solde restant; les paiements ultérieurs diminuent la dette.
- Un avoir client ne peut être utilisé qu’à concurrence du montant disponible.
- Une clôture quotidienne est requise selon le calendrier de caisse. La période va de 22 h la veille à 22 h le jour sélectionné; les clôtures enregistrées sont des instantanés non modifiables.
- Les produits actifs seuls comptent dans le quota du forfait. Les variantes ne multiplient pas le quota; les fiches inactives restent conservées.
- L’accès à un module dépend du forfait et de l’activation correspondante sur la boutique; Copilot IA doit aussi être inclus au forfait.
- L’essai Pro dure 14 jours, commence à l’approbation, est utilisable une fois et ne déclenche aucun renouvellement automatique.
- Les demandes d’abonnement payant et les renouvellements sont soumis à approbation manuelle du Super Admin; la référence déclarée ne confirme pas à elle seule le paiement.
- Les rappels sont insérés dans la messagerie à 7 jours et à 1 jour de l’échéance; ils ne sont pas envoyés par e-mail.
- Les statuts d’exécution d’une commande doivent refléter l’avancement réel de la préparation et de la livraison.
- Les documents B2B conservent leur type, leur statut, les échéances et les paiements pour permettre le suivi des soldes.

### State transitions and computed values

- Une demande d’abonnement évolue de **pending** vers **approved** ou **rejected**; une demande déjà traitée n’est pas à nouveau approuvable.
- Une commande suit les états opérationnels de préparation et de livraison, notamment à préparer, en préparation, prête, en transit, livrée, échouée ou retournée.
- Le stock disponible évolue selon les ventes, réceptions et mouvements consignés.
- Le solde d’une créance est calculé à partir du montant dû et des règlements et retours associés.
- Les montants de clôture rapprochent les montants nets attendus, les remboursements et les montants comptés.
- Les rapports de marge utilisent les prix d’achat et dépenses enregistrés; leur exactitude dépend de la qualité de ces données.

### Transactions, audit and authorization

- Les décisions d’approbation et de refus de demande d’abonnement sont traitées dans une transaction; les demandes sont verrouillées pour empêcher une double décision concurrente.
- L’approbation, le refus et d’autres changements sensibles de plateforme laissent une trace dans le journal d’audit.
- Seul un Super Admin peut approuver ou refuser une demande d’abonnement. Un administrateur délégué est limité aux boutiques qui lui sont attribuées et ne reçoit pas, par ce seul rôle, le droit de validation Super Admin.
- Les parcours de marchand sont rattachés au périmètre de sa boutique; un compte marchand ne doit pas accéder aux opérations d’une autre boutique.
- L’expiration d’un abonnement peut suspendre une boutique et ses accès; les données de la boutique sont conservées.
- La messagerie d’assistance conserve un historique; les rappels système utilisent la même conversation pour prévenir le marchand.
