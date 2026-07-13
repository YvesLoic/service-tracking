<?php

namespace Database\Seeders;

use App\Enums\ClientType;
use App\Enums\FaultType;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProductCategory;
use App\Enums\PurchaseOrderStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\SavTicket;
use App\Models\SlaConfig;
use App\Models\TicketComment;
use App\Models\User;
use App\Models\Warranty;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // =========================================================
        // UTILISATEURS (3 rôles)
        // =========================================================
        $admin = User::factory()->admin()->create([
            'name' => 'Admin Principal',
            'email' => 'admin@servicetrack.com',
        ]);

        $gestionnaire = User::factory()->gestionnaire()->create([
            'name' => 'Marie Dupont',
            'email' => 'gestionnaire@servicetrack.com',
        ]);

        $gestionnaire2 = User::factory()->gestionnaire()->create([
            'name' => 'Sophie Kamga',
            'email' => 'sophie.kamga@servicetrack.com',
        ]);

        $technicien = User::factory()->technicien()->create([
            'name' => 'Jean Technicien',
            'email' => 'technicien@servicetrack.com',
        ]);

        $technicien2 = User::factory()->technicien()->create([
            'name' => 'Pierre Nkoulou',
            'email' => 'pierre.nkoulou@servicetrack.com',
        ]);

        // =========================================================
        // CLIENTS (8 clients — 2 types)
        // =========================================================
        $ufcSa = Client::create([
            'raison_sociale' => 'UFC S.A.',
            'type' => ClientType::GrandCompte,
            'adresse' => '123 Boulevard de la Liberté',
            'ville' => 'Douala',
            'email' => 'contact@ufc-sa.cm',
            'telephone' => '+237233420000',
            'contact_name' => 'Paul Essomba',
        ]);

        $technoPlus = Client::create([
            'raison_sociale' => 'TechnoPlus SARL',
            'type' => ClientType::Standard,
            'adresse' => '45 Rue de Nachtigal',
            'ville' => 'Yaoundé',
            'email' => 'info@technoplus.cm',
            'telephone' => '+237222310000',
            'contact_name' => 'Alice Ngo',
        ]);

        $africanDigital = Client::create([
            'raison_sociale' => 'African Digital Services',
            'type' => ClientType::GrandCompte,
            'adresse' => '78 Avenue Kennedy',
            'ville' => 'Douala',
            'email' => 'direction@ads-cm.com',
            'telephone' => '+237233500000',
            'contact_name' => 'Robert Mbarga',
        ]);

        $cabinetMballa = Client::create([
            'raison_sociale' => 'Cabinet Mballa & Associés',
            'type' => ClientType::Standard,
            'adresse' => '12 Rue du Marché Central',
            'ville' => 'Yaoundé',
            'email' => 'cabinet@mballa-avocats.cm',
            'telephone' => '+237222458900',
            'contact_name' => 'Maître Mballa',
        ]);

        $hotelAkwa = Client::create([
            'raison_sociale' => 'Hôtel Akwa Palace',
            'type' => ClientType::GrandCompte,
            'adresse' => '56 Boulevard Ahidjo',
            'ville' => 'Douala',
            'email' => 'it@akwapalace.cm',
            'telephone' => '+237233423000',
            'contact_name' => 'Jean-Claude Fouda',
        ]);

        $pharmacieCentrale = Client::create([
            'raison_sociale' => 'Pharmacie Centrale du Mfoundi',
            'type' => ClientType::Standard,
            'adresse' => '3 Carrefour Nlongkak',
            'ville' => 'Yaoundé',
            'email' => 'phcie.mfoundi@gmail.com',
            'telephone' => '+237222214500',
            'contact_name' => 'Dr. Atangana',
        ]);

        $ecoleExcellence = Client::create([
            'raison_sociale' => 'Groupe Scolaire Excellence',
            'type' => ClientType::Standard,
            'adresse' => '89 Quartier Bastos',
            'ville' => 'Yaoundé',
            'email' => 'admin@gs-excellence.cm',
            'telephone' => '+237222201234',
            'contact_name' => 'Directeur Onana',
        ]);

        $transAfrique = Client::create([
            'raison_sociale' => 'Trans-Afrique Logistics',
            'type' => ClientType::GrandCompte,
            'adresse' => '200 Zone Industrielle Bassa',
            'ville' => 'Douala',
            'email' => 'dsi@transafrique.cm',
            'telephone' => '+237233678900',
            'contact_name' => 'Ibrahim Moussa',
        ]);

        // =========================================================
        // PRODUITS (12 produits — 3 catégories)
        // =========================================================
        $products = collect([
            ['name' => 'Clavier HP USB', 'reference' => 'HP-CLV-001', 'category' => ProductCategory::Materiel, 'purchase_price' => 8000, 'selling_price' => 15000, 'stock_quantity' => 50, 'stock_alert_threshold' => 10],
            ['name' => 'Souris HP filaire', 'reference' => 'HP-SRS-001', 'category' => ProductCategory::Materiel, 'purchase_price' => 5000, 'selling_price' => 10000, 'stock_quantity' => 80, 'stock_alert_threshold' => 15],
            ['name' => 'Chargeur Dell 65W', 'reference' => 'DELL-CHG-001', 'category' => ProductCategory::Materiel, 'purchase_price' => 15000, 'selling_price' => 25000, 'stock_quantity' => 30, 'stock_alert_threshold' => 5],
            ['name' => 'Ecran Dell 24"', 'reference' => 'DELL-MON-001', 'category' => ProductCategory::Materiel, 'purchase_price' => 120000, 'selling_price' => 185000, 'stock_quantity' => 12, 'stock_alert_threshold' => 3],
            ['name' => 'Laptop HP ProBook 450 G10', 'reference' => 'HP-LPT-001', 'category' => ProductCategory::Materiel, 'purchase_price' => 450000, 'selling_price' => 650000, 'stock_quantity' => 8, 'stock_alert_threshold' => 2],
            ['name' => 'Installation réseau LAN', 'reference' => 'SRV-NET-001', 'category' => ProductCategory::Prestation, 'purchase_price' => 0, 'selling_price' => 150000, 'stock_quantity' => null, 'stock_alert_threshold' => null],
            ['name' => 'Maintenance préventive serveur', 'reference' => 'SRV-MNT-001', 'category' => ProductCategory::Prestation, 'purchase_price' => 0, 'selling_price' => 75000, 'stock_quantity' => null, 'stock_alert_threshold' => null],
            ['name' => 'Câble réseau Cat6 (lot 10)', 'reference' => 'CON-CBL-001', 'category' => ProductCategory::Consommable, 'purchase_price' => 3000, 'selling_price' => 5000, 'stock_quantity' => 200, 'stock_alert_threshold' => 20],
            ['name' => 'Cartouche encre HP 305', 'reference' => 'CON-ENC-001', 'category' => ProductCategory::Consommable, 'purchase_price' => 12000, 'selling_price' => 18000, 'stock_quantity' => 3, 'stock_alert_threshold' => 5],
            ['name' => 'Laptop Dell Latitude 5540', 'reference' => 'DELL-LPT-001', 'category' => ProductCategory::Materiel, 'purchase_price' => 520000, 'selling_price' => 750000, 'stock_quantity' => 5, 'stock_alert_threshold' => 2],
            ['name' => 'Audit sécurité réseau', 'reference' => 'SRV-AUD-001', 'category' => ProductCategory::Prestation, 'purchase_price' => 0, 'selling_price' => 200000, 'stock_quantity' => null, 'stock_alert_threshold' => null],
            ['name' => 'Toner Samsung MLT-D101S', 'reference' => 'CON-TON-001', 'category' => ProductCategory::Consommable, 'purchase_price' => 8000, 'selling_price' => 14000, 'stock_quantity' => 15, 'stock_alert_threshold' => 5],
        ])->map(fn ($p) => Product::create(array_merge($p, [
            'warranty_duration_months' => $p['category'] === ProductCategory::Materiel ? 6 : 0,
            'is_active' => true,
        ])));

        // =========================================================
        // BONS DE COMMANDE (7 BC — tous les statuts)
        // =========================================================

        // BC1 : Facturé (cycle complet)
        $po1 = PurchaseOrder::create([
            'client_id' => $ufcSa->id,
            'created_by' => $gestionnaire->id,
            'reference' => 'BC-2026-0001',
            'status' => PurchaseOrderStatus::Facture,
            'total_ht' => 835000,
            'total_tva' => 159650,
            'total_ttc' => 994650,
            'validated_at' => now()->subWeeks(8),
            'validated_by' => $admin->id,
        ]);
        PurchaseOrderItem::create(['purchase_order_id' => $po1->id, 'product_id' => $products[4]->id, 'designation' => 'Laptop HP ProBook 450 G10', 'quantity' => 1, 'unit_price' => 650000, 'total_price' => 650000]);
        PurchaseOrderItem::create(['purchase_order_id' => $po1->id, 'product_id' => $products[3]->id, 'designation' => 'Ecran Dell 24"', 'quantity' => 1, 'unit_price' => 185000, 'total_price' => 185000]);

        // BC2 : Validé (en attente de facturation)
        $po2 = PurchaseOrder::create([
            'client_id' => $africanDigital->id,
            'created_by' => $gestionnaire->id,
            'reference' => 'BC-2026-0002',
            'status' => PurchaseOrderStatus::Valide,
            'total_ht' => 300000,
            'total_tva' => 57000,
            'total_ttc' => 357000,
            'validated_at' => now()->subWeeks(2),
            'validated_by' => $admin->id,
        ]);
        PurchaseOrderItem::create(['purchase_order_id' => $po2->id, 'product_id' => $products[5]->id, 'designation' => 'Installation réseau LAN', 'quantity' => 2, 'unit_price' => 150000, 'total_price' => 300000]);

        // BC3 : Brouillon
        $po3 = PurchaseOrder::create([
            'client_id' => $cabinetMballa->id,
            'created_by' => $gestionnaire2->id,
            'reference' => 'BC-2026-0003',
            'status' => PurchaseOrderStatus::Brouillon,
            'total_ht' => 25000,
            'total_tva' => 4750,
            'total_ttc' => 29750,
        ]);
        PurchaseOrderItem::create(['purchase_order_id' => $po3->id, 'product_id' => $products[0]->id, 'designation' => 'Clavier HP USB', 'quantity' => 1, 'unit_price' => 15000, 'total_price' => 15000]);
        PurchaseOrderItem::create(['purchase_order_id' => $po3->id, 'product_id' => $products[1]->id, 'designation' => 'Souris HP filaire', 'quantity' => 1, 'unit_price' => 10000, 'total_price' => 10000]);

        // BC4 : En attente de validation
        $po4 = PurchaseOrder::create([
            'client_id' => $hotelAkwa->id,
            'created_by' => $gestionnaire->id,
            'reference' => 'BC-2026-0004',
            'status' => PurchaseOrderStatus::EnAttente,
            'total_ht' => 1700000,
            'total_tva' => 323000,
            'total_ttc' => 2023000,
        ]);
        PurchaseOrderItem::create(['purchase_order_id' => $po4->id, 'product_id' => $products[9]->id, 'designation' => 'Laptop Dell Latitude 5540', 'quantity' => 2, 'unit_price' => 750000, 'total_price' => 1500000]);
        PurchaseOrderItem::create(['purchase_order_id' => $po4->id, 'product_id' => $products[10]->id, 'designation' => 'Audit sécurité réseau', 'quantity' => 1, 'unit_price' => 200000, 'total_price' => 200000]);

        // BC5 : Annulé
        $po5 = PurchaseOrder::create([
            'client_id' => $pharmacieCentrale->id,
            'created_by' => $gestionnaire2->id,
            'reference' => 'BC-2026-0005',
            'status' => PurchaseOrderStatus::Annule,
            'total_ht' => 75000,
            'total_tva' => 14250,
            'total_ttc' => 89250,
        ]);
        PurchaseOrderItem::create(['purchase_order_id' => $po5->id, 'product_id' => $products[6]->id, 'designation' => 'Maintenance préventive serveur', 'quantity' => 1, 'unit_price' => 75000, 'total_price' => 75000]);

        // BC6 : Facturé (gros client — multiples produits)
        $po6 = PurchaseOrder::create([
            'client_id' => $transAfrique->id,
            'created_by' => $gestionnaire->id,
            'reference' => 'BC-2026-0006',
            'status' => PurchaseOrderStatus::Facture,
            'total_ht' => 2195000,
            'total_tva' => 417050,
            'total_ttc' => 2612050,
            'validated_at' => now()->subWeeks(10),
            'validated_by' => $admin->id,
        ]);
        PurchaseOrderItem::create(['purchase_order_id' => $po6->id, 'product_id' => $products[9]->id, 'designation' => 'Laptop Dell Latitude 5540', 'quantity' => 2, 'unit_price' => 750000, 'total_price' => 1500000]);
        PurchaseOrderItem::create(['purchase_order_id' => $po6->id, 'product_id' => $products[3]->id, 'designation' => 'Ecran Dell 24"', 'quantity' => 2, 'unit_price' => 185000, 'total_price' => 370000]);
        PurchaseOrderItem::create(['purchase_order_id' => $po6->id, 'product_id' => $products[0]->id, 'designation' => 'Clavier HP USB', 'quantity' => 2, 'unit_price' => 15000, 'total_price' => 30000]);
        PurchaseOrderItem::create(['purchase_order_id' => $po6->id, 'product_id' => $products[1]->id, 'designation' => 'Souris HP filaire', 'quantity' => 2, 'unit_price' => 10000, 'total_price' => 20000]);
        PurchaseOrderItem::create(['purchase_order_id' => $po6->id, 'product_id' => $products[5]->id, 'designation' => 'Installation réseau LAN', 'quantity' => 1, 'unit_price' => 150000, 'total_price' => 150000]);
        PurchaseOrderItem::create(['purchase_order_id' => $po6->id, 'product_id' => $products[7]->id, 'designation' => 'Câble réseau Cat6 (lot 10)', 'quantity' => 25, 'unit_price' => 5000, 'total_price' => 125000]);

        // BC7 : Facturé (école)
        $po7 = PurchaseOrder::create([
            'client_id' => $ecoleExcellence->id,
            'created_by' => $gestionnaire2->id,
            'reference' => 'BC-2026-0007',
            'status' => PurchaseOrderStatus::Facture,
            'total_ht' => 160000,
            'total_tva' => 30400,
            'total_ttc' => 190400,
            'validated_at' => now()->subWeeks(4),
            'validated_by' => $admin->id,
        ]);
        PurchaseOrderItem::create(['purchase_order_id' => $po7->id, 'product_id' => $products[8]->id, 'designation' => 'Cartouche encre HP 305', 'quantity' => 3, 'unit_price' => 18000, 'total_price' => 54000]);
        PurchaseOrderItem::create(['purchase_order_id' => $po7->id, 'product_id' => $products[11]->id, 'designation' => 'Toner Samsung MLT-D101S', 'quantity' => 4, 'unit_price' => 14000, 'total_price' => 56000]);
        PurchaseOrderItem::create(['purchase_order_id' => $po7->id, 'product_id' => $products[7]->id, 'designation' => 'Câble réseau Cat6 (lot 10)', 'quantity' => 10, 'unit_price' => 5000, 'total_price' => 50000]);

        // =========================================================
        // FACTURES (6 factures — tous les statuts)
        // =========================================================

        // FAC1 : Payée (paiement total par virement)
        $inv1 = Invoice::create([
            'purchase_order_id' => $po1->id,
            'client_id' => $ufcSa->id,
            'created_by' => $gestionnaire->id,
            'invoice_number' => 'FAC-2026-0180',
            'status' => InvoiceStatus::Payee,
            'total_ht' => 835000,
            'total_tva' => 159650,
            'total_ttc' => 994650,
            'ir_rate' => 5.50,
            'ir_amount' => 54706,
            'net_amount' => 939944,
            'issued_at' => now()->subWeeks(7),
            'due_at' => now()->subWeeks(3),
            'paid_at' => now()->subWeeks(4),
        ]);
        $inv1Item1 = InvoiceItem::create(['invoice_id' => $inv1->id, 'product_id' => $products[4]->id, 'designation' => 'Laptop HP ProBook 450 G10', 'quantity' => 1, 'unit_price' => 650000, 'total_price' => 650000]);
        $inv1Item2 = InvoiceItem::create(['invoice_id' => $inv1->id, 'product_id' => $products[3]->id, 'designation' => 'Ecran Dell 24"', 'quantity' => 1, 'unit_price' => 185000, 'total_price' => 185000]);

        // FAC2 : En retard (aucun paiement — 6 semaines)
        $inv2 = Invoice::create([
            'client_id' => $technoPlus->id,
            'created_by' => $gestionnaire->id,
            'invoice_number' => 'FAC-2026-0181',
            'status' => InvoiceStatus::EnRetard,
            'total_ht' => 75000,
            'total_tva' => 14250,
            'total_ttc' => 89250,
            'ir_rate' => 5.50,
            'ir_amount' => 4909,
            'net_amount' => 84341,
            'issued_at' => now()->subWeeks(6),
            'due_at' => now()->subWeeks(2),
        ]);
        InvoiceItem::create(['invoice_id' => $inv2->id, 'product_id' => $products[6]->id, 'designation' => 'Maintenance préventive serveur', 'quantity' => 1, 'unit_price' => 75000, 'total_price' => 75000]);

        // FAC3 : Partiellement payée (Trans-Afrique — gros montant, 2 paiements partiels)
        $inv3 = Invoice::create([
            'purchase_order_id' => $po6->id,
            'client_id' => $transAfrique->id,
            'created_by' => $gestionnaire->id,
            'invoice_number' => 'FAC-2026-0182',
            'status' => InvoiceStatus::PartiellementPayee,
            'total_ht' => 2195000,
            'total_tva' => 417050,
            'total_ttc' => 2612050,
            'ir_rate' => 5.50,
            'ir_amount' => 143663,
            'net_amount' => 2468387,
            'issued_at' => now()->subWeeks(9),
            'due_at' => now()->subWeeks(5),
        ]);
        InvoiceItem::create(['invoice_id' => $inv3->id, 'product_id' => $products[9]->id, 'designation' => 'Laptop Dell Latitude 5540', 'quantity' => 2, 'unit_price' => 750000, 'total_price' => 1500000]);
        InvoiceItem::create(['invoice_id' => $inv3->id, 'product_id' => $products[3]->id, 'designation' => 'Ecran Dell 24"', 'quantity' => 2, 'unit_price' => 185000, 'total_price' => 370000]);
        InvoiceItem::create(['invoice_id' => $inv3->id, 'product_id' => $products[0]->id, 'designation' => 'Clavier HP USB', 'quantity' => 2, 'unit_price' => 15000, 'total_price' => 30000]);
        InvoiceItem::create(['invoice_id' => $inv3->id, 'product_id' => $products[1]->id, 'designation' => 'Souris HP filaire', 'quantity' => 2, 'unit_price' => 10000, 'total_price' => 20000]);
        InvoiceItem::create(['invoice_id' => $inv3->id, 'product_id' => $products[5]->id, 'designation' => 'Installation réseau LAN', 'quantity' => 1, 'unit_price' => 150000, 'total_price' => 150000]);
        InvoiceItem::create(['invoice_id' => $inv3->id, 'product_id' => $products[7]->id, 'designation' => 'Câble réseau Cat6 (lot 10)', 'quantity' => 25, 'unit_price' => 5000, 'total_price' => 125000]);

        // FAC4 : Émise (récente, pas encore de paiement)
        $inv4 = Invoice::create([
            'purchase_order_id' => $po7->id,
            'client_id' => $ecoleExcellence->id,
            'created_by' => $gestionnaire2->id,
            'invoice_number' => 'FAC-2026-0183',
            'status' => InvoiceStatus::Emise,
            'total_ht' => 160000,
            'total_tva' => 30400,
            'total_ttc' => 190400,
            'ir_rate' => 5.50,
            'ir_amount' => 10472,
            'net_amount' => 179928,
            'issued_at' => now()->subDays(5),
            'due_at' => now()->addDays(25),
        ]);
        InvoiceItem::create(['invoice_id' => $inv4->id, 'product_id' => $products[8]->id, 'designation' => 'Cartouche encre HP 305', 'quantity' => 3, 'unit_price' => 18000, 'total_price' => 54000]);
        InvoiceItem::create(['invoice_id' => $inv4->id, 'product_id' => $products[11]->id, 'designation' => 'Toner Samsung MLT-D101S', 'quantity' => 4, 'unit_price' => 14000, 'total_price' => 56000]);
        InvoiceItem::create(['invoice_id' => $inv4->id, 'product_id' => $products[7]->id, 'designation' => 'Câble réseau Cat6 (lot 10)', 'quantity' => 10, 'unit_price' => 5000, 'total_price' => 50000]);

        // FAC5 : Brouillon (pas encore émise)
        $inv5 = Invoice::create([
            'client_id' => $pharmacieCentrale->id,
            'created_by' => $gestionnaire2->id,
            'invoice_number' => 'FAC-2026-0184',
            'status' => InvoiceStatus::Brouillon,
            'total_ht' => 42000,
            'total_tva' => 7980,
            'total_ttc' => 49980,
            'ir_rate' => 5.50,
            'ir_amount' => 2749,
            'net_amount' => 47231,
        ]);
        InvoiceItem::create(['invoice_id' => $inv5->id, 'product_id' => $products[11]->id, 'designation' => 'Toner Samsung MLT-D101S', 'quantity' => 3, 'unit_price' => 14000, 'total_price' => 42000]);

        // FAC6 : Annulée
        $inv6 = Invoice::create([
            'client_id' => $cabinetMballa->id,
            'created_by' => $gestionnaire->id,
            'invoice_number' => 'FAC-2026-0185',
            'status' => InvoiceStatus::Annulee,
            'total_ht' => 650000,
            'total_tva' => 123500,
            'total_ttc' => 773500,
            'ir_rate' => 5.50,
            'ir_amount' => 42543,
            'net_amount' => 730957,
            'issued_at' => now()->subWeeks(3),
            'due_at' => now()->addWeeks(1),
        ]);
        InvoiceItem::create(['invoice_id' => $inv6->id, 'product_id' => $products[4]->id, 'designation' => 'Laptop HP ProBook 450 G10', 'quantity' => 1, 'unit_price' => 650000, 'total_price' => 650000]);

        // =========================================================
        // PAIEMENTS (5 paiements — toutes les méthodes, partiel et total)
        // =========================================================

        // Paiement total pour FAC1 (virement)
        Payment::create([
            'invoice_id' => $inv1->id,
            'recorded_by' => $gestionnaire->id,
            'amount' => 939944,
            'payment_date' => now()->subWeeks(4),
            'method' => PaymentMethod::Virement,
            'reference' => 'VIR-2026-0042',
        ]);

        // Paiement partiel 1 pour FAC3 (chèque — 1 000 000)
        Payment::create([
            'invoice_id' => $inv3->id,
            'recorded_by' => $gestionnaire->id,
            'amount' => 1000000,
            'payment_date' => now()->subWeeks(7),
            'method' => PaymentMethod::Cheque,
            'reference' => 'CHQ-2026-0018',
        ]);

        // Paiement partiel 2 pour FAC3 (mobile money — 500 000)
        Payment::create([
            'invoice_id' => $inv3->id,
            'recorded_by' => $gestionnaire2->id,
            'amount' => 500000,
            'payment_date' => now()->subWeeks(5),
            'method' => PaymentMethod::MobileMoney,
            'reference' => 'OM-2026-87654',
        ]);

        // Paiement ancien pour données historiques (espèces)
        $invOld = Invoice::create([
            'client_id' => $hotelAkwa->id,
            'created_by' => $gestionnaire->id,
            'invoice_number' => 'FAC-2025-0150',
            'status' => InvoiceStatus::Payee,
            'total_ht' => 150000,
            'total_tva' => 28500,
            'total_ttc' => 178500,
            'ir_rate' => 5.50,
            'ir_amount' => 9818,
            'net_amount' => 168682,
            'issued_at' => now()->subMonths(4),
            'due_at' => now()->subMonths(3),
            'paid_at' => now()->subMonths(3)->addDays(5),
        ]);
        InvoiceItem::create(['invoice_id' => $invOld->id, 'product_id' => $products[5]->id, 'designation' => 'Installation réseau LAN', 'quantity' => 1, 'unit_price' => 150000, 'total_price' => 150000]);

        Payment::create([
            'invoice_id' => $invOld->id,
            'recorded_by' => $gestionnaire->id,
            'amount' => 168682,
            'payment_date' => now()->subMonths(3)->addDays(5),
            'method' => PaymentMethod::Especes,
            'reference' => 'ESP-2025-0099',
        ]);

        // Paiement ancien 2 (virement)
        $invOld2 = Invoice::create([
            'client_id' => $africanDigital->id,
            'created_by' => $gestionnaire->id,
            'invoice_number' => 'FAC-2025-0160',
            'status' => InvoiceStatus::Payee,
            'total_ht' => 400000,
            'total_tva' => 76000,
            'total_ttc' => 476000,
            'ir_rate' => 5.50,
            'ir_amount' => 26180,
            'net_amount' => 449820,
            'issued_at' => now()->subMonths(5),
            'due_at' => now()->subMonths(4),
            'paid_at' => now()->subMonths(4)->addDays(2),
        ]);
        InvoiceItem::create(['invoice_id' => $invOld2->id, 'product_id' => $products[10]->id, 'designation' => 'Audit sécurité réseau', 'quantity' => 2, 'unit_price' => 200000, 'total_price' => 400000]);

        Payment::create([
            'invoice_id' => $invOld2->id,
            'recorded_by' => $gestionnaire->id,
            'amount' => 449820,
            'payment_date' => now()->subMonths(4)->addDays(2),
            'method' => PaymentMethod::Virement,
            'reference' => 'VIR-2025-0098',
        ]);

        // =========================================================
        // GARANTIES (5 — active, expirée, réclamation en cours)
        // =========================================================

        // Garantie active (laptop UFC)
        $warranty1 = Warranty::create([
            'invoice_item_id' => $inv1Item1->id,
            'product_id' => $products[4]->id,
            'client_id' => $ufcSa->id,
            'start_date' => now()->subWeeks(7),
            'end_date' => now()->subWeeks(7)->addMonths(6),
            'status' => 'active',
        ]);

        // Garantie active (écran UFC)
        $warranty2 = Warranty::create([
            'invoice_item_id' => $inv1Item2->id,
            'product_id' => $products[3]->id,
            'client_id' => $ufcSa->id,
            'start_date' => now()->subWeeks(7),
            'end_date' => now()->subWeeks(7)->addMonths(6),
            'status' => 'active',
        ]);

        // Garantie réclamation en cours (Dell Trans-Afrique)
        $warranty3 = Warranty::create([
            'invoice_item_id' => InvoiceItem::where('invoice_id', $inv3->id)->where('product_id', $products[9]->id)->first()->id,
            'product_id' => $products[9]->id,
            'client_id' => $transAfrique->id,
            'start_date' => now()->subWeeks(9),
            'end_date' => now()->subWeeks(9)->addMonths(6),
            'status' => 'reclamation_en_cours',
        ]);

        // Garantie expirée (ancienne installation Hotel Akwa)
        $warranty4 = Warranty::create([
            'invoice_item_id' => InvoiceItem::where('invoice_id', $invOld->id)->first()->id,
            'product_id' => $products[5]->id,
            'client_id' => $hotelAkwa->id,
            'start_date' => now()->subMonths(10),
            'end_date' => now()->subMonths(4),
            'status' => 'expiree',
        ]);

        // Garantie bientôt expirée (écran Trans-Afrique, expire dans 2 semaines)
        $warranty5 = Warranty::create([
            'invoice_item_id' => InvoiceItem::where('invoice_id', $inv3->id)->where('product_id', $products[3]->id)->first()->id,
            'product_id' => $products[3]->id,
            'client_id' => $transAfrique->id,
            'start_date' => now()->subMonths(6)->addWeeks(2),
            'end_date' => now()->addWeeks(2),
            'status' => 'active',
        ]);

        // =========================================================
        // TICKETS SAV (8 tickets — tous les statuts, toutes les priorités)
        // =========================================================

        // Ticket 1 : En réparation (haute priorité, sous garantie)
        $ticket1 = SavTicket::create([
            'warranty_id' => $warranty1->id,
            'client_id' => $ufcSa->id,
            'product_id' => $products[4]->id,
            'assigned_to' => $technicien->id,
            'created_by' => $gestionnaire->id,
            'ticket_number' => 'SAV-2026-0001',
            'fault_type' => FaultType::ProblemeLogiciel,
            'description' => 'Le laptop ne démarre plus après mise à jour Windows. Ecran bleu au boot.',
            'priority' => TicketPriority::Haute,
            'status' => TicketStatus::Reparation,
            'is_under_warranty' => true,
            'opened_at' => now()->subDays(3),
            'assigned_at' => now()->subDays(2),
        ]);

        // Ticket 2 : Ouvert (basse priorité, hors garantie)
        $ticket2 = SavTicket::create([
            'client_id' => $technoPlus->id,
            'product_id' => $products[0]->id,
            'created_by' => $gestionnaire->id,
            'ticket_number' => 'SAV-2026-0002',
            'fault_type' => FaultType::Choc,
            'description' => 'Clavier HP avec touches cassées suite à une chute.',
            'priority' => TicketPriority::Basse,
            'status' => TicketStatus::Ouvert,
            'is_under_warranty' => false,
            'opened_at' => now()->subDay(),
        ]);

        // Ticket 3 : Résolu (critique, sous garantie — résolu en 6h)
        $ticket3 = SavTicket::create([
            'warranty_id' => $warranty3->id,
            'client_id' => $transAfrique->id,
            'product_id' => $products[9]->id,
            'assigned_to' => $technicien->id,
            'created_by' => $gestionnaire->id,
            'ticket_number' => 'SAV-2026-0003',
            'fault_type' => FaultType::Surtension,
            'description' => 'Laptop Dell Latitude ne s\'allume plus suite à une surtension électrique. Chargeur grillé.',
            'priority' => TicketPriority::Critique,
            'status' => TicketStatus::Resolu,
            'is_under_warranty' => true,
            'total_cost' => 0,
            'resolution_notes' => 'Remplacement du chargeur sous garantie. Test complet OK.',
            'opened_at' => now()->subWeeks(2),
            'assigned_at' => now()->subWeeks(2)->addHours(1),
            'resolved_at' => now()->subWeeks(2)->addHours(6),
        ]);

        // Ticket 4 : Clôturé (moyenne priorité, hors garantie)
        $ticket4 = SavTicket::create([
            'client_id' => $hotelAkwa->id,
            'product_id' => $products[2]->id,
            'assigned_to' => $technicien2->id,
            'created_by' => $gestionnaire2->id,
            'ticket_number' => 'SAV-2026-0004',
            'fault_type' => FaultType::Usure,
            'description' => 'Chargeur Dell 65W avec câble effiloché. Ne charge plus correctement.',
            'priority' => TicketPriority::Moyenne,
            'status' => TicketStatus::Cloture,
            'is_under_warranty' => false,
            'total_cost' => 25000,
            'resolution_notes' => 'Remplacement du chargeur à la charge du client. Facturé 25 000 FCFA.',
            'opened_at' => now()->subWeeks(3),
            'assigned_at' => now()->subWeeks(3)->addHours(12),
            'resolved_at' => now()->subWeeks(3)->addDays(2),
        ]);

        // Ticket 5 : Diagnostic en cours (haute priorité)
        $ticket5 = SavTicket::create([
            'warranty_id' => $warranty2->id,
            'client_id' => $ufcSa->id,
            'product_id' => $products[3]->id,
            'assigned_to' => $technicien2->id,
            'created_by' => $gestionnaire->id,
            'ticket_number' => 'SAV-2026-0005',
            'fault_type' => FaultType::DefautFabrication,
            'description' => 'Ecran Dell 24" présente des lignes verticales sur la moitié droite de l\'écran.',
            'priority' => TicketPriority::Haute,
            'status' => TicketStatus::Diagnostic,
            'is_under_warranty' => true,
            'opened_at' => now()->subDays(2),
            'assigned_at' => now()->subDays(1),
        ]);

        // Ticket 6 : Assigné (moyenne priorité)
        $ticket6 = SavTicket::create([
            'client_id' => $ecoleExcellence->id,
            'product_id' => $products[8]->id,
            'assigned_to' => $technicien->id,
            'created_by' => $gestionnaire2->id,
            'ticket_number' => 'SAV-2026-0006',
            'fault_type' => FaultType::Autre,
            'description' => 'Cartouche HP 305 neuve ne fonctionne pas. Imprimante ne reconnait pas la cartouche.',
            'priority' => TicketPriority::Moyenne,
            'status' => TicketStatus::Assigne,
            'is_under_warranty' => false,
            'opened_at' => now()->subHours(8),
            'assigned_at' => now()->subHours(4),
        ]);

        // Ticket 7 : Non réparable (critique)
        $ticket7 = SavTicket::create([
            'client_id' => $africanDigital->id,
            'product_id' => $products[4]->id,
            'assigned_to' => $technicien->id,
            'created_by' => $gestionnaire->id,
            'ticket_number' => 'SAV-2026-0007',
            'fault_type' => FaultType::Surtension,
            'description' => 'Laptop HP ProBook carte mère grillée suite à un orage. Dégâts irréversibles.',
            'priority' => TicketPriority::Critique,
            'status' => TicketStatus::NonReparable,
            'is_under_warranty' => false,
            'total_cost' => 0,
            'resolution_notes' => 'Carte mère HS. Coût de remplacement supérieur au prix du laptop. Produit déclaré non réparable.',
            'opened_at' => now()->subWeeks(1),
            'assigned_at' => now()->subWeeks(1)->addHours(2),
            'resolved_at' => now()->subDays(5),
        ]);

        // Ticket 8 : Résolu ancien (pour données historiques, basse priorité)
        $ticket8 = SavTicket::create([
            'client_id' => $pharmacieCentrale->id,
            'product_id' => $products[1]->id,
            'assigned_to' => $technicien2->id,
            'created_by' => $gestionnaire2->id,
            'ticket_number' => 'SAV-2026-0008',
            'fault_type' => FaultType::DefautFabrication,
            'description' => 'Souris HP filaire : clic gauche ne répond plus de manière intermittente.',
            'priority' => TicketPriority::Basse,
            'status' => TicketStatus::Cloture,
            'is_under_warranty' => false,
            'total_cost' => 10000,
            'resolution_notes' => 'Remplacement de la souris. Ancienne souris défectueuse récupérée.',
            'opened_at' => now()->subMonths(2),
            'assigned_at' => now()->subMonths(2)->addDays(2),
            'resolved_at' => now()->subMonths(2)->addDays(4),
        ]);

        // =========================================================
        // COMMENTAIRES TICKETS (fil de discussion)
        // =========================================================

        // Commentaires sur ticket 1 (en réparation)
        TicketComment::create([
            'sav_ticket_id' => $ticket1->id,
            'user_id' => $gestionnaire->id,
            'body' => 'Client prioritaire UFC S.A. Merci de traiter ce ticket en urgence.',
            'created_at' => now()->subDays(3),
        ]);
        TicketComment::create([
            'sav_ticket_id' => $ticket1->id,
            'user_id' => $technicien->id,
            'body' => 'Pris en charge. Diagnostic : écran bleu BSOD lié à un pilote incompatible. Tentative de restauration système en cours.',
            'created_at' => now()->subDays(2),
        ]);
        TicketComment::create([
            'sav_ticket_id' => $ticket1->id,
            'user_id' => $technicien->id,
            'body' => 'Restauration système échouée. Réinstallation complète de Windows en cours. Sauvegarde des données effectuée.',
            'created_at' => now()->subDay(),
        ]);

        // Commentaires sur ticket 3 (résolu)
        TicketComment::create([
            'sav_ticket_id' => $ticket3->id,
            'user_id' => $technicien->id,
            'body' => 'Diagnostic : chargeur grillé suite à surtension. Le laptop fonctionne sur batterie. Remplacement du chargeur sous garantie.',
            'created_at' => now()->subWeeks(2)->addHours(2),
        ]);
        TicketComment::create([
            'sav_ticket_id' => $ticket3->id,
            'user_id' => $technicien->id,
            'body' => 'Chargeur remplacé. Tests de charge OK. Laptop fonctionnel. Ticket résolu.',
            'created_at' => now()->subWeeks(2)->addHours(6),
        ]);

        // Commentaires sur ticket 5 (diagnostic)
        TicketComment::create([
            'sav_ticket_id' => $ticket5->id,
            'user_id' => $technicien2->id,
            'body' => 'Ecran reçu. Lignes verticales confirmées. En attente de diagnostic approfondi pour déterminer si c\'est un défaut dalle ou câble nappe.',
            'created_at' => now()->subHours(12),
        ]);

        // Commentaires sur ticket 7 (non réparable)
        TicketComment::create([
            'sav_ticket_id' => $ticket7->id,
            'user_id' => $technicien->id,
            'body' => 'Inspection visuelle : traces de brûlure sur la carte mère et l\'alimentation interne. Composants CMS fondus.',
            'created_at' => now()->subDays(6),
        ]);
        TicketComment::create([
            'sav_ticket_id' => $ticket7->id,
            'user_id' => $technicien->id,
            'body' => 'Devis réparation estimé à 480 000 FCFA (carte mère + main d\'oeuvre). Supérieur au prix neuf. Recommandation : remplacement.',
            'created_at' => now()->subDays(5),
        ]);
        TicketComment::create([
            'sav_ticket_id' => $ticket7->id,
            'user_id' => $gestionnaire->id,
            'body' => 'Client informé. Produit déclaré non réparable. African Digital souhaite un devis pour un remplacement neuf.',
            'created_at' => now()->subDays(5)->addHours(3),
        ]);

        // =========================================================
        // SLA CONFIGS (4 niveaux)
        // =========================================================
        SlaConfig::create(['priority' => TicketPriority::Critique, 'response_time_hours' => 2, 'resolution_time_hours' => 8]);
        SlaConfig::create(['priority' => TicketPriority::Haute, 'response_time_hours' => 4, 'resolution_time_hours' => 24]);
        SlaConfig::create(['priority' => TicketPriority::Moyenne, 'response_time_hours' => 24, 'resolution_time_hours' => 48]);
        SlaConfig::create(['priority' => TicketPriority::Basse, 'response_time_hours' => 48, 'resolution_time_hours' => 96]);
    }
}
