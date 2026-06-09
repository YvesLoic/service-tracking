# Service Tracking - Systeme de Suivi et de Reporting des Prestations de Services

Systeme de suivi et de reporting des prestations de services pour optimiser la rentabilite operationnelle. Application web complete couvrant le cycle de vente (bons de commande, facturation, paiements), le suivi SAV (garanties, tickets, interventions) et le reporting de direction (tableaux de bord, rentabilite, exports).

## Stack Technique

| Couche              | Technologie                                    |
|---------------------|------------------------------------------------|
| Backend             | Laravel 11 (PHP 8.2+)                          |
| Frontend            | Vue.js 3 (Composition API + script setup)      |
| Bridge SPA          | Inertia.js                                     |
| CSS                 | Tailwind CSS 3                                 |
| Base de donnees     | MySQL 8                                        |
| Graphiques          | ApexCharts (vue3-apexcharts)                   |
| Donnees analytiques | Laravel Trend (flowframe/laravel-trend)        |
| Export PDF          | DomPDF (barryvdh/laravel-dompdf)               |
| Export Excel        | Maatwebsite/Laravel-Excel                      |
| Auth                | Laravel Breeze (Inertia + Vue)                 |

## Fonctionnalites principales

- **Gestion des clients** : fiches clients, grands comptes, historique, solvabilite
- **Catalogue produits** : materiel, prestations, consommables, calcul de marges, alertes stock
- **Bons de commande** : creation, workflow de validation, export PDF
- **Facturation** : generation depuis BC, numerotation auto, IR 5,5%, export PDF
- **Paiements** : paiements partiels/complets, suivi des encaissements
- **Garanties** : activation automatique, suivi, alertes d'expiration
- **Tickets SAV** : workflow complet, couts d'intervention, SLA
- **Tableaux de bord** : KPIs temps reel, graphiques, alertes visuelles
- **Reporting** : rentabilite par produit/client, rapports financiers, exports PDF/Excel

## Roles utilisateur

| Role           | Acces                                                    |
|----------------|----------------------------------------------------------|
| Administrateur | Acces complet, configuration, rapports de direction      |
| Gestionnaire   | Clients, bons de commande, factures, reporting           |
| Technicien SAV | Tickets SAV, suivi des garanties                         |

## Installation

### Prerequis

- PHP 8.2+
- Composer
- Node.js 18+ & npm
- MySQL 8

### Etapes

```bash
# Cloner le projet
git clone <url-du-repo> service-tracking
cd service-tracking

# Installer les dependances PHP
composer install

# Installer les dependances JS
npm install

# Configurer l'environnement
cp .env.example .env
php artisan key:generate

# Configurer la base de donnees dans .env
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=service_tracking
# DB_USERNAME=root
# DB_PASSWORD=

# Executer les migrations et seeders
php artisan migrate --seed

# Compiler les assets
npm run dev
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
├── Enums/          # 10 enums PHP (UserRole, InvoiceStatus, etc.)
├── Http/
│   ├── Controllers/Auth/   # Controleurs d'authentification (Breeze)
│   ├── Middleware/          # RoleMiddleware, EnsureUserIsActive
│   └── Requests/           # Form requests
├── Models/         # 12 modeles Eloquent avec casts et relations
└── Providers/

database/
├── factories/      # UserFactory, ClientFactory, ProductFactory
├── migrations/     # 15 migrations (3 defaut + 12 metier)
└── seeders/        # DatabaseSeeder avec donnees realistes

resources/js/
├── Components/     # 19 composants reutilisables (DataTable, Modal, StatCard, etc.)
├── Layouts/        # AuthenticatedLayout, GuestLayout
└── Pages/          # Pages Vue organisees par module
    ├── Auth/       # Login, Register, ForgotPassword, etc.
    ├── Dashboard.vue
    └── Profile/
```

## Avancement

| Phase | Intitule                                  | Statut     |
|-------|-------------------------------------------|------------|
| 0     | Initialisation et Architecture Technique  | Terminee   |
| 1     | Audit et Gestion du Cycle de Vente        | A faire    |
| 2     | Tableaux de Bord et Outils de Reporting   | A faire    |
| 3     | Gestion de la Performance et Qualite (SAV)| A faire    |
| 4     | Aide a la Decision et Finalisation        | A faire    |

Voir [ROADMAP.md](ROADMAP.md) pour le detail complet de chaque phase.

## Licence

Ce projet est un projet personnel/academique.
