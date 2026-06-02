# Service Tracking - Systeme de Suivi et de Reporting des Prestations de Services

Systeme de suivi et de reporting des prestations de services pour optimiser la rentabilite operationnelle. Application web complete couvrant le cycle de vente (bons de commande, facturation, paiements), le suivi SAV (garanties, tickets, interventions) et le reporting de direction (tableaux de bord, rentabilite, exports).

## Stack Technique

| Couche              | Technologie                                    |
|---------------------|------------------------------------------------|
| Backend             | Laravel 11 (PHP 8.2+)                          |
| Frontend            | Vue.js 3 (Composition API + script setup)      |
| Bridge SPA          | Inertia.js                                     |
| CSS                 | Tailwind CSS 3                                 |
| Base de donnees     | SQLite (dev) / MySQL 8 (prod)                  |
| Graphiques          | ApexCharts (vue3-apexcharts)                   |
| Donnees analytiques | Laravel Trend (flowframe/laravel-trend)        |
| Export PDF          | DomPDF (barryvdh/laravel-dompdf)               |
| Export Excel        | Maatwebsite/Laravel-Excel                      |
| Auth                | Laravel Breeze (Inertia + Vue)                 |

## Fonctionnalites principales

### Cycle de vente
- **Gestion des clients** : fiches clients, grands comptes, historique (BC/factures/paiements), indicateur de solvabilite
- **Catalogue produits** : materiel, prestations, consommables, calcul de marges auto, alertes stock bas
- **Bons de commande** : creation avec lignes dynamiques, workflow de validation (brouillon > en attente > valide > facture), export PDF, envoi par email
- **Facturation** : generation depuis BC ou libre, numerotation auto (FAC-YYYY-NNNN), IR 5,5%, net a percevoir, export PDF, envoi par email
- **Paiements** : paiements partiels/complets, mise a jour auto statut facture, suivi des encaissements

### SAV et Garanties
- **Garanties** : suivi avec barre de progression, expiration automatique, alertes <15 jours
- **Tickets SAV** : workflow complet (ouvert > assigne > diagnostic > reparation > resolu/non reparable > cloture), verification auto garantie, couts d'intervention, commentaires fil de discussion
- **SLA** : configuration par priorite (admin), verification delais reponse/resolution, escalade automatique (commande schedulee), reporting taux respect

### Tableaux de bord et Reporting
- **Dashboard** : 7 KPIs filtrables par periode (annee, semestre, trimestre, mois, personnalisee), graphiques CA et repartition (ApexCharts), top 5 clients, 4 panneaux alertes
- **Rentabilite produits** : tableau complet avec marges, filtres dynamiques, graphique barres, export Excel
- **Rapport financier** : synthese mensuelle, comparatif N/N-1, rentabilite par client
- **Suivi encaissements** : factures impayees, delai moyen par client, taux recouvrement, graphique tresorerie, export Excel
- **Reporting SAV** : taux pannes par produit, repartition types pannes, couts SAV, rentabilite corrigee, performance techniciens
- **Synthese direction** : page admin avec KPIs financiers, commerciaux et SAV, graphiques tendances 12 mois

### Administration
- **Configuration SLA** : CRUD des delais de reponse et resolution par priorite
- **Gestion des roles** : admin, gestionnaire, technicien SAV avec middleware de controle d'acces
- **Page d'erreur** : pages 403/404/500 integrees au layout Inertia

### Emails et Exports
- **Envoi email** : factures et BC avec PDF en piece jointe, envoi asynchrone via queue
- **Export PDF** : factures et bons de commande (DomPDF)
- **Export Excel** : rapports rentabilite et encaissements (Laravel-Excel)

### Automatisation
- **Detection factures en retard** : commande schedulee quotidienne (`invoices:detect-overdue`)
- **Escalade SLA** : commande schedulee horaire (`sla:check-escalation`), 3 niveaux (technicien/gestionnaire/admin)

## Devise

L'application utilise l'**Euro (EUR)** comme devise.

## Roles utilisateur

| Role           | Acces                                                              |
|----------------|--------------------------------------------------------------------|
| Administrateur | Acces complet, configuration SLA, rapports direction, rentabilite  |
| Gestionnaire   | Clients, produits, BC, factures, paiements, reporting, SAV         |
| Technicien SAV | Tickets SAV, garanties, reporting SAV                              |

## Installation

### Prerequis

- PHP 8.2+
- Composer
- Node.js 18+ & npm

### Etapes

```bash
# Cloner le projet
git clone <url-du-repo> service-tracking
cd service-tracking

# Installer les dependances
composer install
npm install

# Configurer l'environnement
cp .env.example .env
php artisan key:generate

# Executer les migrations et seeders
php artisan migrate --seed

# Lancer le serveur de dev
php artisan serve
npm run dev
```

### Configuration email (optionnel)

Par defaut, les emails sont ecrits dans `storage/logs/` (`MAIL_MAILER=log`).
Pour envoyer de vrais emails, configurer `.env` :

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=votre-email@gmail.com
MAIL_PASSWORD=votre-mot-de-passe-app
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=votre-email@gmail.com
MAIL_FROM_NAME="Service Tracking"
```

### Comptes de test

| Role           | Email                          | Mot de passe |
|----------------|--------------------------------|--------------|
| Administrateur | admin@servicetrack.com         | password     |
| Gestionnaire   | gestionnaire@servicetrack.com  | password     |
| Technicien SAV | technicien@servicetrack.com    | password     |

## Structure du projet

```
app/
├── Console/Commands/   # DetectOverdueInvoices, CheckSlaEscalation
├── Enums/              # 10 enums PHP (UserRole, InvoiceStatus, etc.)
├── Exports/            # ProfitabilityExport, CollectionsExport
├── Http/
│   ├── Controllers/    # 12 controleurs metier + Auth
│   ├── Middleware/     # RoleMiddleware, EnsureUserIsActive
│   └── Requests/       # ClientRequest, ProductRequest, etc.
├── Mail/               # InvoiceMail, PurchaseOrderMail
├── Models/             # 13 modeles Eloquent (+ TicketComment)
└── Providers/

database/
├── factories/          # UserFactory, ClientFactory, ProductFactory
├── migrations/         # 16 migrations
└── seeders/            # DatabaseSeeder avec donnees realistes

resources/
├── js/
│   ├── Components/     # 19 composants reutilisables
│   ├── Layouts/        # AuthenticatedLayout (sidebar scrollable), GuestLayout
│   └── Pages/          # 30+ pages Vue organisees par module
│       ├── Admin/      # SlaConfig
│       ├── Auth/       # Login, Register, etc.
│       ├── Clients/    # Index, Show, Create, Edit, Form
│       ├── CostAnalysis/
│       ├── Dashboard.vue
│       ├── Direction/  # Profitability, Synthesis
│       ├── Error.vue
│       ├── Invoices/   # Index, Show, Create
│       ├── Payments/   # Index, Create
│       ├── Products/   # Index, Show, Create, Edit, Form
│       ├── Profile/
│       ├── PurchaseOrders/ # Index, Show, Create, Edit, Form
│       ├── Reports/    # Profitability, Financial, Collections
│       ├── SavReports/ # Index
│       ├── SavTickets/ # Index, Show, Create
│       └── Warranties/ # Index, Show
└── views/
    ├── emails/         # Templates email (invoice, purchase-order)
    └── pdf/            # Templates PDF (invoice, purchase-order)
```

## Commandes Artisan

| Commande                     | Description                                    | Schedule     |
|------------------------------|------------------------------------------------|--------------|
| `invoices:detect-overdue`    | Marque les factures echeance depassee en retard| Quotidien 8h |
| `sla:check-escalation`       | Verifie les depassements SLA et log les alertes| Toutes les heures |

## Avancement

| Phase | Intitule                                  | Statut     |
|-------|-------------------------------------------|------------|
| 0     | Initialisation et Architecture Technique  | Terminee   |
| 1     | Audit et Gestion du Cycle de Vente        | Terminee   |
| 2     | Tableaux de Bord et Outils de Reporting   | Terminee   |
| 3     | Gestion de la Performance et Qualite (SAV)| Terminee   |
| 4     | Aide a la Decision et Finalisation        | Terminee   |

Voir [ROADMAP.md](ROADMAP.md) pour le detail complet de chaque phase.

## Licence

Ce projet est un projet personnel/academique.
