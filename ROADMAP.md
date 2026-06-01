# ROADMAP — Système de Suivi et de Reporting des Prestations de Services

## Thème

**« Mise en place d'un système de suivi et de reporting des prestations de services pour optimiser la rentabilité opérationnelle. »**

## Stack Technique

| Couche        | Technologie                          |
|---------------|--------------------------------------|
| Backend       | Laravel 11 (PHP 8.2+)               |
| Frontend      | Vue.js 3 (Composition API + script setup) |
| Bridge SPA    | Inertia.js                           |
| CSS           | Tailwind CSS 3                       |
| Base de données | MySQL 8                            |
| Graphiques    | ApexCharts (vue3-apexcharts)         |
| Données analytiques | Laravel Trend (flowframe/laravel-trend) |
| Export PDF    | DomPDF (barryvdh/laravel-dompdf)     |
| Export Excel  | Maatwebsite/Laravel-Excel            |
| Auth          | Laravel Breeze (Inertia)             |

---

## Phase 0 — Initialisation et Architecture Technique [TERMINEE]

**Durée estimée : 1 semaine**
**Objectif : Poser les fondations techniques du projet.**

> **Correctif appliqué (branche `feature/phase_0`, commit abdbef4)** :
> - [x] Contrainte `unique` sur `clients.email` (nullable unique)
> - [x] Contrainte `unique` sur `clients.telephone` (nullable unique)

### 0.1 — Mise en place de l'environnement de développement [FAIT]

- [x] Création du projet Laravel 11 (v11.31)
- [x] Installation et configuration de Vue.js 3 via Inertia.js (adaptateur Vue, `@inertiajs/vue3` v2.0.0)
- [x] Installation et configuration de Tailwind CSS 3 (v3.2.1, `tailwind.config.js` avec plugin forms, directives dans `app.css`)
- [x] Configuration de la base de données MySQL (fichier `.env`, paramètres de connexion)
- [x] Mise en place du versioning Git et du `.gitignore` adapté
- [x] Installation des dépendances complémentaires : ApexCharts, DomPDF, Laravel-Excel, Laravel Trend

### 0.2 — Modélisation de la base de données [FAIT]

Conception et écriture de toutes les migrations Laravel (12 migrations métier + 3 par défaut).

**Convention importante** : toutes les colonnes à valeurs limitées (rôles, statuts, types, etc.) utilisent le type `string` en migration (et non `enum` MySQL). Les valeurs autorisées sont définies dans des **classes PHP Enum** (`App\Enums\*`), castées via `$casts` dans les modèles Eloquent. Cela permet d'ajouter, renommer ou supprimer des valeurs sans migration destructive.

- [x] 12 modèles Eloquent créés avec `$fillable`, `$casts` (enums) et relations complètes
- [x] 10 classes Enum PHP avec méthodes `label()` et `color()`

| Table                  | Description                                                        | Statut |
|------------------------|--------------------------------------------------------------------|--------|
| `users`                | Utilisateurs du système (admin, gestionnaire, technicien SAV)      | Fait   |
| `clients`              | Fiches clients / grands comptes (ex : UFC S.A.)                    | Fait   |
| `products`             | Catalogue produits et prestations (matériel HP, Dell, services)    | Fait   |
| `purchase_orders`      | Bons de commande (référence, statut, totaux)                      | Fait   |
| `purchase_order_items` | Lignes de détail des bons de commande                              | Fait   |
| `invoices`             | Factures (numérotation auto, IR 5,5%, montant net)                | Fait   |
| `invoice_items`        | Lignes de détail des factures                                      | Fait   |
| `payments`             | Paiements enregistrés sur les factures                             | Fait   |
| `warranties`           | Suivi des garanties (6 mois) rattachées aux ventes de matériel     | Fait   |
| `sav_tickets`          | Tickets SAV (pannes, interventions, coûts)                         | Fait   |
| `sla_configs`          | Configuration SLA par priorité                                     | Fait   |
| `activity_logs`        | Journal d'activité pour traçabilité                                | Fait   |

### 0.3 — Authentification et gestion des rôles [FAIT]

- [x] Installation de Laravel Breeze (stack Inertia + Vue) avec 9 contrôleurs d'authentification
- [x] Définition de 3 rôles utilisateur via `UserRole` enum :
  - **Administrateur** : accès complet, configuration, rapports de direction
  - **Gestionnaire** : gestion des clients, bons de commande, factures, reporting
  - **Technicien SAV** : gestion des tickets SAV, suivi des garanties
- [x] Middleware de contrôle d'accès par rôle (`RoleMiddleware`)
- [x] Middleware de vérification utilisateur actif (`EnsureUserIsActive`)
- [x] Pages de login, inscription, réinitialisation de mot de passe (6 composants Vue Auth)

### 0.4 — Layout et navigation de base [FAIT]

- [x] Création du layout principal (`AuthenticatedLayout.vue` : sidebar responsive + navbar)
- [x] Layout invité (`GuestLayout.vue`) pour les pages d'authentification
- [x] Système de navigation dynamique selon le rôle de l'utilisateur (filtrage par rôle)
- [x] 19 composants Vue réutilisables : boutons (Primary, Secondary, Danger), Modal, ConfirmModal, DataTable, Pagination, StatCard, StatusBadge, FlashMessages, Dropdown, inputs, etc.
- [x] Configuration des couleurs et du design system dans Tailwind (sidebar #1F2937, accents indigo)
- [x] Page Dashboard avec structure KPI

### 0.5 — Données de test (Seeders & Factories) [FAIT]

- [x] 3 Factories Laravel (User, Client, Product) avec variantes par type/rôle
- [x] Seeder principal avec données réalistes :
  - [x] 3 utilisateurs (admin, gestionnaire, technicien) avec identifiants définis
  - [x] 6+ clients (UFC S.A., TechnoPlus SARL, African Digital Services + factory)
  - [x] 9 produits (matériel informatique, prestations de service, consommables)
  - [x] 2 bons de commande avec lignes de détail
  - [x] 2 factures (1 payée, 1 en retard) avec calculs IR 5,5%
  - [x] 1 paiement par virement
  - [x] 1 garantie active
  - [x] 2 tickets SAV (différents statuts et priorités)
  - [x] 4 configurations SLA (par niveau de priorité)

**Livrables Phase 0 : TOUS LIVRES**
- [x] Projet fonctionnel avec authentification
- [x] Base de données complète et peuplée
- [x] Interface de base navigable

---

## Phase 1 — Audit et Gestion du Cycle de Vente [TERMINEE]

**Durée estimée : 2 semaines**
**Objectif : Digitaliser et optimiser le flux complet allant du bon de commande à la facture définitive, et analyser la structure des coûts.**

### 1.1 — Gestion des clients [FAIT]

- [x] **Liste des clients** : tableau paginé, recherchable, filtrable (type, statut) — `ClientController@index`, `Clients/Index.vue`
- [x] **Fiche client détaillée** : raison sociale, adresse, contacts, email, téléphone, type (grand compte / standard) — `Clients/Show.vue`
- [x] **Création / modification / suppression** de clients avec validation des données — `ClientRequest`, `Clients/Create.vue`, `Clients/Edit.vue`, `Clients/Form.vue`
- [x] **Historique par client** : liste des 10 derniers bons de commande, factures et paiements associés
- [x] **Indicateur de solvabilité** : total facturé vs total payé, solde en cours (KPIs sur fiche client + colonne dans la liste)

### 1.2 — Gestion du catalogue produits et prestations [FAIT]

- [x] **Liste des produits** : tableau avec catégorisation, filtre stock bas — `ProductController@index`, `Products/Index.vue`
- [x] **Fiche produit** complète (nom, référence, description, catégorie, prix achat/vente, garantie, stock) — `Products/Show.vue`
- [x] **CRUD complet** avec validation — `ProductRequest`, `Products/Create.vue`, `Products/Edit.vue`, `Products/Form.vue`
- [x] **Calcul automatique de la marge unitaire** : prix de vente − prix d'achat (affiché en temps réel dans le formulaire)
- [x] **Alerte de stock bas** pour les produits matériels (badge rouge dans la liste)

### 1.3 — Gestion des bons de commande [FAIT]

- [x] **Création d'un bon de commande** avec lignes dynamiques (ajout/suppression), calcul auto totaux HT/TVA/TTC, numérotation auto (BC-YYYY-NNNN) — `PurchaseOrderController`, `PurchaseOrders/Form.vue`
- [x] **Workflow de statuts** avec transitions contrôlées : Brouillon → En attente → Validé → Partiellement facturé → Facturé → Annulé
- [x] **Validation par un administrateur/gestionnaire** (actions submit/validate/cancel)
- [x] **Modification** limitée aux statuts brouillon/en attente
- [ ] **Export PDF** du bon de commande *(non implémenté — seule la facture a un export PDF)*

### 1.4 — Gestion de la facturation [FAIT]

- [x] **Génération de facture depuis un bon de commande validé** : reprise auto des lignes, mise à jour statut BC
- [x] **Facturation libre** (sans BC) également possible
- [x] Numérotation automatique chronologique (FAC-YYYY-NNNN)
- [x] **Structure complète** : en-tête, lignes, Total HT, TVA (19,25%), Total TTC, IR 5,5%, Net à percevoir
- [x] **Workflow** : Brouillon → Émise → Partiellement payée → Payée → Annulée
- [x] **Export PDF** de la facture (DomPDF, template professionnel) — `resources/views/pdf/invoice.blade.php`
- [ ] **Envoi par email** *(optionnel, non implémenté)*
- [ ] **Détection automatique des factures en retard** *(à implémenter en Phase 2 via scheduler)*

### 1.5 — Enregistrement des paiements [FAIT]

- [x] **Saisie d'un paiement** : montant, date, mode de règlement (virement, chèque, espèces, mobile money), référence
- [x] **Gestion des paiements partiels** : mise à jour automatique du solde restant dû
- [x] **Passage automatique du statut** : facture passe en "partiellement payée" ou "payée" selon montant
- [x] **Historique des paiements** par facture (visible sur la fiche facture) et par client (fiche client)
- [x] **Suppression** d'un paiement avec recalcul automatique du statut facture

### 1.6 — Analyse de la structure des coûts [FAIT]

- [x] **Tableau récapitulatif par facture** : HT, TVA, TTC, IR 5,5%, Net, Coût d'achat, Marge brute (valeur + %), Marge nette (valeur + %)
- [x] **Vue consolidée** : totaux agrégés avec KPIs (CA HT, IR total, marge brute, marge nette)
- [x] **Comparaison coût/revenu par catégorie** (matériel, prestation, consommable)
- [x] **Filtres dynamiques** par période (date début / date fin)
- [x] **Indicateurs visuels** : vert > 20%, orange 10-20%, rouge < 10%

**Livrables Phase 1 : TOUS LIVRES**
- [x] Module complet de gestion clients
- [x] Catalogue produits avec calcul de marges
- [x] Circuit complet bon de commande → facture → paiement
- [x] Calcul automatique IR 5,5% et net à percevoir
- [x] Export PDF pour factures
- [ ] Export PDF pour bons de commande *(à faire)*

---

## Phase 2 — Tableaux de Bord et Outils de Reporting [TERMINEE]

**Durée estimée : 2 semaines**
**Objectif : Fournir des outils de pilotage visuels et des rapports exploitables pour la direction.**

### 2.1 — Tableau de bord principal (Dashboard) [FAIT]

- [x] **7 KPIs** filtrables par période (année, semestre, trimestre, mois, personnalisée) — `DashboardController`, `Dashboard.vue`
- [x] **Graphique évolution CA** : courbe area mensuelle via Laravel Trend + ApexCharts
- [x] **Graphique répartition CA** : donut par catégorie (matériel/prestation/consommable)
- [x] **Top 5 clients** : classement par volume de facturation sur la période
- [x] **4 panneaux d'alertes** : factures impayées >30j, BC en attente validation, garanties expirant <15j, tickets SAV >48h

### 2.2 — Reporting de rentabilité par produit [FAIT]

- [x] **Tableau complet** : nom, catégorie, qté vendue, CA HT, coût achat, marge brute (valeur+%), IR prélevé, marge nette (valeur+%), indicateur visuel — `ReportController@profitability`, `Reports/Profitability.vue`
- [x] **Filtres dynamiques** : par période, par client, par catégorie
- [x] **Graphique barres horizontales** comparant la marge nette par produit
- [ ] **Export Excel et PDF** *(non implémenté)*

### 2.3 — Reporting financier périodique [FAIT]

- [x] **Synthèse mensuelle** : CA HT/TTC, charges, IR, marge opérationnelle, factures émises/payées, taux recouvrement avec variation N/N-1 — `ReportController@financial`, `Reports/Financial.vue`
- [x] **Graphique comparatif N / N-1** : courbes superposées année en cours vs précédente (Laravel Trend)
- [x] **Rentabilité par client** : CA, coûts, IR, coût SAV, rentabilité nette, classement
- [ ] **Planification rapports automatiques** *(non implémenté)*
- [ ] **Export PDF/Excel** *(non implémenté)*

### 2.4 — Suivi des encaissements [FAIT]

- [x] **Tableau factures impayées** : total TTC, payé, reste dû, échéance, jours de retard, badge relance — `ReportController@collections`, `Reports/Collections.vue`
- [x] **Délai moyen de paiement par client** avec indicateur couleur
- [x] **KPIs** : taux recouvrement, montant impayé, taux ponctualité, nb relances
- [x] **Graphique trésorerie** : flux encaissements par mois (Laravel Trend + ApexCharts barres)

**Livrables Phase 2 : LIVRES**
- [x] Dashboard interactif avec KPIs, graphiques et filtres période
- [x] Rapports de rentabilité par produit et client
- [x] Rapports financiers mensuels avec comparatif N/N-1
- [x] Suivi des encaissements et relances
- [ ] Exports PDF et Excel pour rapports *(à faire)*

---

## Phase 3 — Gestion de la Performance et Qualité (SAV) [TERMINEE]

**Durée estimée : 2 semaines**
**Objectif : Mettre en place un système complet de suivi des garanties et du service après-vente pour mesurer et maîtriser les coûts associés.**

### 3.1 — Gestion des garanties [FAIT]

- [x] **Tableau de suivi des garanties** : produit, client, dates, jours restants, barre de progression visuelle, statut, nb tickets — `WarrantyController`, `Warranties/Index.vue`
- [x] **Fiche garantie** : KPIs (jours restants, progression, tickets, historique produit), détails produit/client, facture liée, tickets SAV associés — `Warranties/Show.vue`
- [x] **Expiration automatique** : mise à jour statut Active → Expirée à chaque accès
- [x] **Alertes** : garanties expirant <15j visibles dans le dashboard (Phase 2.1)
- [x] **Historique** : nombre total de garanties par produit affiché sur la fiche

### 3.2 — Système de tickets SAV [FAIT]

- [x] **Création ticket** : client, produit, type de panne (6 types), description, priorité, technicien assigné — `SavTicketController`, `SavTickets/Create.vue`
- [x] **Vérification automatique garantie** : détection sous/hors garantie à la création, liaison warranty, mise à jour statut warranty
- [x] **Numérotation auto** : SAV-YYYY-NNNN
- [x] **Workflow complet** : Ouvert → Assigné → Diagnostic → Réparation → Résolu/Non réparable → Clôturé (modales de transition) — `SavTickets/Show.vue`
- [x] **Suivi temps** : opened_at, assigned_at, resolved_at, closed_at, calcul auto délai résolution
- [x] **Coûts intervention** : heures, coût main d'oeuvre, coût pièces, total, indication charge entreprise/client
- [x] **Assignation technicien** via modale dédiée
- [ ] **Commentaires fil de discussion** *(non implémenté)*

### 3.3 — Reporting SAV [FAIT]

- [x] **6 KPIs** : ouverts, en cours, résolus, délai moyen, coût SAV mois, taux respect SLA — `SavReportController`, `SavReports/Index.vue`
- [x] **Taux de pannes par produit** : tickets / unités vendues × 100
- [x] **Répartition par type de panne** : graphique donut ApexCharts
- [x] **Coût SAV par produit** et **par client** (sous garantie)
- [x] **Délai moyen par technicien** avec nb tickets traités
- [x] **Trend tickets** : graphique barres 12 mois (Laravel Trend)
- [ ] **Rentabilité corrigée par produit** *(calcul dans Phase 4)*
- [ ] **Export PDF/Excel rapports SAV** *(non implémenté)*

### 3.4 — Optimisation des délais d'intervention [FAIT]

- [x] **SLA configurés** via `sla_configs` (délai réponse + résolution par priorité)
- [x] **Vérification SLA** : badges "SLA dépassé" sur fiche ticket (réponse + résolution)
- [x] **Taux respect SLA** global dans le reporting SAV
- [x] **Performance par technicien** : délai moyen, nb tickets dans reporting
- [ ] **Notifications d'escalade automatique** *(non implémenté — nécessite système de notifications/queue)*

**Livrables Phase 3 : LIVRES**
- [x] Gestion garanties avec suivi, progression, expiration auto
- [x] Tickets SAV avec workflow complet et coûts intervention
- [x] Dashboard SAV avec taux pannes, coûts, délais, SLA
- [x] Navigation sidebar complète (Tickets SAV, Garanties, Reporting SAV)
- [ ] Commentaires tickets et notifications escalade *(à faire)*

---

## Phase 4 — Aide à la Décision Stratégique et Finalisation

**Durée estimée : 1 semaine**
**Objectif : Consolider toutes les données en outils d'aide à la décision pour la direction et finaliser le projet.**

### 4.1 — Tableau comparatif de rentabilité des prestations

- **Vue consolidée** regroupant pour chaque type de prestation :
  - Chiffre d'affaires généré
  - Coûts directs (achat, main d'oeuvre)
  - Prélèvements (IR 5,5%)
  - Coûts indirects (SAV sous garantie)
  - **Rentabilité réelle** = CA − Coûts directs − IR − Coûts SAV
  - Marge réelle en pourcentage
- **Indicateurs visuels d'aide à la décision** :
  - Vert : marge réelle > 20% → prestation très rentable, à développer
  - Orange : marge réelle entre 10% et 20% → prestation correcte, à surveiller
  - Rouge : marge réelle < 10% → prestation peu rentable, à réévaluer
- **Recommandations automatiques** basées sur les données :
  - Produits/prestations les plus rentables à privilégier
  - Produits avec un taux de SAV élevé à reconsidérer
  - Clients les plus rentables vs clients à forte consommation SAV

### 4.2 — Rapport de synthèse pour la direction

- **Page dédiée "Rapport Direction"** accessible uniquement aux administrateurs :
  - Synthèse financière globale (CA, marges, prélèvements, trésorerie)
  - Performance commerciale (nombre de prestations, évolution, top clients)
  - Performance SAV (coûts, délais, taux de pannes)
  - Analyse comparative des prestations par rentabilité réelle
  - Graphiques de tendance sur 6 et 12 mois
- **Export PDF formaté** : rapport complet prêt à être présenté en réunion de direction
- **Programmation mensuelle** : génération automatique du rapport en fin de mois

### 4.3 — Tests et corrections

- Tests fonctionnels de tous les modules :
  - Parcours complet : création client → bon de commande → facture → paiement
  - Parcours SAV : vente → garantie → ticket → résolution → coût
  - Vérification des calculs (marges, IR, coûts SAV)
  - Vérification des exports PDF et Excel
  - Test des rôles et permissions
- Correction des bugs identifiés
- Optimisation des performances (requêtes N+1, pagination, cache)

### 4.4 — Documentation

- **Guide utilisateur** : document décrivant chaque fonctionnalité avec captures d'écran
- **Documentation technique** : architecture, modèle de données, procédure d'installation
- **Procédure de déploiement** : étapes pour mettre en production

**Livrables Phase 4 :**
- Tableau comparatif de rentabilité réelle par prestation
- Rapport de synthèse direction (PDF)
- Application testée et corrigée
- Documentation utilisateur et technique

---

## Résumé du planning

| Phase | Intitulé                                    | Durée     | Semaines |
|-------|---------------------------------------------|-----------|----------|
| 0     | Initialisation et Architecture Technique    | 1 semaine | S1       |
| 1     | Audit et Gestion du Cycle de Vente          | 2 semaines| S2 – S3  |
| 2     | Tableaux de Bord et Outils de Reporting     | 2 semaines| S4 – S5  |
| 3     | Gestion de la Performance et Qualité (SAV)  | 2 semaines| S6 – S7  |
| 4     | Aide à la Décision et Finalisation          | 1 semaine | S8       |
| **Total** |                                         | **8 semaines** |      |

---

## Schéma relationnel de la base de données

> **Convention** : toutes les colonnes marquées `(string, Enum)` utilisent `$table->string('colonne')` dans la migration.
> Les valeurs autorisées sont gérées par des classes PHP Enum dans `App\Enums\*` et castées dans le modèle Eloquent via `$casts`.
> Cela évite les migrations destructives lors de l'ajout ou la modification de valeurs.

```
users
├── id (PK)
├── name
├── email (unique)
├── password
├── role (string, Enum: UserRole)
├── is_active (boolean)
└── timestamps

clients
├── id (PK)
├── raison_sociale
├── type (string, Enum: ClientType)
├── adresse
├── ville
├── email
├── telephone
├── contact_name
├── notes
└── timestamps

products
├── id (PK)
├── name
├── reference (unique)
├── description
├── category (string, Enum: ProductCategory)
├── purchase_price (decimal)
├── selling_price (decimal)
├── warranty_duration_months (int, default: 6)
├── stock_quantity (int, nullable)
├── stock_alert_threshold (int, nullable)
├── is_active (boolean)
└── timestamps

purchase_orders
├── id (PK)
├── client_id (FK → clients)
├── created_by (FK → users)
├── reference (unique, auto)
├── status (string, Enum: PurchaseOrderStatus)
├── total_ht (decimal)
├── total_tva (decimal)
├── total_ttc (decimal)
├── notes
├── validated_at (datetime, nullable)
├── validated_by (FK → users, nullable)
└── timestamps

purchase_order_items
├── id (PK)
├── purchase_order_id (FK → purchase_orders)
├── product_id (FK → products)
├── designation
├── quantity (int)
├── unit_price (decimal)
├── total_price (decimal)
└── timestamps

invoices
├── id (PK)
├── purchase_order_id (FK → purchase_orders, nullable)
├── client_id (FK → clients)
├── created_by (FK → users)
├── invoice_number (unique, auto, ex: FAC-2026-0180)
├── status (string, Enum: InvoiceStatus)
├── total_ht (decimal)
├── total_tva (decimal)
├── total_ttc (decimal)
├── ir_rate (decimal, default: 5.5)
├── ir_amount (decimal)
├── net_amount (decimal)
├── issued_at (date)
├── due_at (date)
├── paid_at (date, nullable)
├── notes
└── timestamps

invoice_items
├── id (PK)
├── invoice_id (FK → invoices)
├── product_id (FK → products, nullable)
├── designation
├── quantity (int)
├── unit_price (decimal)
├── total_price (decimal)
└── timestamps

payments
├── id (PK)
├── invoice_id (FK → invoices)
├── recorded_by (FK → users)
├── amount (decimal)
├── payment_date (date)
├── method (string, Enum: PaymentMethod)
├── reference
├── notes
└── timestamps

warranties
├── id (PK)
├── invoice_item_id (FK → invoice_items)
├── product_id (FK → products)
├── client_id (FK → clients)
├── start_date (date)
├── end_date (date)
├── status (string, Enum: WarrantyStatus)
└── timestamps

sav_tickets
├── id (PK)
├── warranty_id (FK → warranties, nullable)
├── client_id (FK → clients)
├── product_id (FK → products)
├── assigned_to (FK → users, nullable)
├── created_by (FK → users)
├── ticket_number (unique, auto)
├── fault_type (string, Enum: FaultType)
├── description (text)
├── priority (string, Enum: TicketPriority)
├── status (string, Enum: TicketStatus)
├── is_under_warranty (boolean)
├── labor_hours (decimal, nullable)
├── labor_cost (decimal, nullable)
├── parts_cost (decimal, nullable)
├── total_cost (decimal, nullable)
├── opened_at (datetime)
├── assigned_at (datetime, nullable)
├── resolved_at (datetime, nullable)
├── closed_at (datetime, nullable)
├── resolution_notes (text, nullable)
└── timestamps

sla_configs
├── id (PK)
├── priority (string, Enum: TicketPriority)
├── response_time_hours (int)
├── resolution_time_hours (int)
└── timestamps

activity_logs
├── id (PK)
├── user_id (FK → users)
├── action (string)
├── model_type (string)
├── model_id (int)
├── changes (json, nullable)
└── timestamps
```

---

## Classes Enum PHP — `App\Enums\*`

Toutes les enums sont des **Backed Enums** PHP 8.1+ (`string` backed). Elles sont utilisées via le cast Eloquent natif `$casts` dans les modèles. Chaque enum possède une méthode `label(): string` pour l'affichage UI.

Emplacement : `app/Enums/`

### UserRole

```php
namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Gestionnaire = 'gestionnaire';
    case Technicien = 'technicien';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Gestionnaire => 'Gestionnaire',
            self::Technicien => 'Technicien SAV',
        };
    }
}
```

### ClientType

```php
namespace App\Enums;

enum ClientType: string
{
    case GrandCompte = 'grand_compte';
    case Standard = 'standard';

    public function label(): string
    {
        return match ($this) {
            self::GrandCompte => 'Grand Compte',
            self::Standard => 'Standard',
        };
    }
}
```

### ProductCategory

```php
namespace App\Enums;

enum ProductCategory: string
{
    case Materiel = 'materiel';
    case Prestation = 'prestation';
    case Consommable = 'consommable';

    public function label(): string
    {
        return match ($this) {
            self::Materiel => 'Matériel',
            self::Prestation => 'Prestation de service',
            self::Consommable => 'Consommable',
        };
    }
}
```

### PurchaseOrderStatus

```php
namespace App\Enums;

enum PurchaseOrderStatus: string
{
    case Brouillon = 'brouillon';
    case EnAttente = 'en_attente';
    case Valide = 'valide';
    case PartiellementFacture = 'partiellement_facture';
    case Facture = 'facture';
    case Annule = 'annule';

    public function label(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::EnAttente => 'En attente de validation',
            self::Valide => 'Validé',
            self::PartiellementFacture => 'Partiellement facturé',
            self::Facture => 'Entièrement facturé',
            self::Annule => 'Annulé',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Brouillon => 'gray',
            self::EnAttente => 'yellow',
            self::Valide => 'blue',
            self::PartiellementFacture => 'indigo',
            self::Facture => 'green',
            self::Annule => 'red',
        };
    }
}
```

### InvoiceStatus

```php
namespace App\Enums;

enum InvoiceStatus: string
{
    case Brouillon = 'brouillon';
    case Emise = 'emise';
    case PartiellementPayee = 'partiellement_payee';
    case Payee = 'payee';
    case EnRetard = 'en_retard';
    case Annulee = 'annulee';

    public function label(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::Emise => 'Émise',
            self::PartiellementPayee => 'Partiellement payée',
            self::Payee => 'Payée',
            self::EnRetard => 'En retard',
            self::Annulee => 'Annulée',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Brouillon => 'gray',
            self::Emise => 'blue',
            self::PartiellementPayee => 'yellow',
            self::Payee => 'green',
            self::EnRetard => 'red',
            self::Annulee => 'red',
        };
    }
}
```

### PaymentMethod

```php
namespace App\Enums;

enum PaymentMethod: string
{
    case Virement = 'virement';
    case Cheque = 'cheque';
    case Especes = 'especes';
    case MobileMoney = 'mobile_money';

    public function label(): string
    {
        return match ($this) {
            self::Virement => 'Virement bancaire',
            self::Cheque => 'Chèque',
            self::Especes => 'Espèces',
            self::MobileMoney => 'Mobile Money',
        };
    }
}
```

### WarrantyStatus

```php
namespace App\Enums;

enum WarrantyStatus: string
{
    case Active = 'active';
    case Expiree = 'expiree';
    case ReclamationEnCours = 'reclamation_en_cours';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Expiree => 'Expirée',
            self::ReclamationEnCours => 'Réclamation en cours',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'green',
            self::Expiree => 'gray',
            self::ReclamationEnCours => 'orange',
        };
    }
}
```

### FaultType

```php
namespace App\Enums;

enum FaultType: string
{
    case Choc = 'choc';
    case Surtension = 'surtension';
    case DefautFabrication = 'defaut_fabrication';
    case Usure = 'usure';
    case ProblemeLogiciel = 'probleme_logiciel';
    case Autre = 'autre';

    public function label(): string
    {
        return match ($this) {
            self::Choc => 'Choc physique',
            self::Surtension => 'Surtension électrique',
            self::DefautFabrication => 'Défaut de fabrication',
            self::Usure => 'Usure normale',
            self::ProblemeLogiciel => 'Problème logiciel',
            self::Autre => 'Autre',
        };
    }
}
```

### TicketPriority

```php
namespace App\Enums;

enum TicketPriority: string
{
    case Basse = 'basse';
    case Moyenne = 'moyenne';
    case Haute = 'haute';
    case Critique = 'critique';

    public function label(): string
    {
        return match ($this) {
            self::Basse => 'Basse',
            self::Moyenne => 'Moyenne',
            self::Haute => 'Haute',
            self::Critique => 'Critique',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Basse => 'gray',
            self::Moyenne => 'blue',
            self::Haute => 'orange',
            self::Critique => 'red',
        };
    }
}
```

### TicketStatus

```php
namespace App\Enums;

enum TicketStatus: string
{
    case Ouvert = 'ouvert';
    case Assigne = 'assigne';
    case Diagnostic = 'diagnostic';
    case Reparation = 'reparation';
    case Resolu = 'resolu';
    case NonReparable = 'non_reparable';
    case Cloture = 'cloture';

    public function label(): string
    {
        return match ($this) {
            self::Ouvert => 'Ouvert',
            self::Assigne => 'Assigné',
            self::Diagnostic => 'En cours de diagnostic',
            self::Reparation => 'En réparation',
            self::Resolu => 'Résolu',
            self::NonReparable => 'Non réparable',
            self::Cloture => 'Clôturé',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Ouvert => 'blue',
            self::Assigne => 'indigo',
            self::Diagnostic => 'yellow',
            self::Reparation => 'orange',
            self::Resolu => 'green',
            self::NonReparable => 'red',
            self::Cloture => 'gray',
        };
    }
}
```

---

## Utilisation dans les modèles Eloquent

Exemple avec le modèle `Invoice` :

```php
namespace App\Models;

use App\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $casts = [
        'status' => InvoiceStatus::class,
    ];
}
```

Exemple dans une migration :

```php
// On utilise string() au lieu de enum()
$table->string('status')->default(InvoiceStatus::Brouillon->value);
```

Exemple dans un contrôleur :

```php
// Comparaison type-safe
if ($invoice->status === InvoiceStatus::Payee) { ... }

// Récupérer toutes les valeurs pour un select HTML
InvoiceStatus::cases(); // Retourne tous les cas

// Afficher le label dans une vue
$invoice->status->label(); // "Émise"
$invoice->status->color(); // "blue"
```
