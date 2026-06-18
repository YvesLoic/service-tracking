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
use App\Models\User;
use App\Models\Warranty;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // --- Users ---
        $admin = User::factory()->admin()->create([
            'name' => 'Admin Principal',
            'email' => 'admin@servicetrack.com',
        ]);

        $gestionnaire = User::factory()->gestionnaire()->create([
            'name' => 'Marie Dupont',
            'email' => 'gestionnaire@servicetrack.com',
        ]);

        $technicien = User::factory()->technicien()->create([
            'name' => 'Jean Technicien',
            'email' => 'technicien@servicetrack.com',
        ]);

        // --- Clients réalistes ---
        $ufcSa = Client::create([
            'raison_sociale' => 'UFC S.A.',
            'type' => ClientType::GrandCompte,
            'adresse' => '123 Boulevard de la Liberté',
            'ville' => 'Douala',
            'email' => 'contact@ufc-sa.cm',
            'telephone' => '+237 233 42 00 00',
            'contact_name' => 'Paul Essomba',
        ]);

        $technoPlus = Client::create([
            'raison_sociale' => 'TechnoPlus SARL',
            'type' => ClientType::Standard,
            'adresse' => '45 Rue de Nachtigal',
            'ville' => 'Yaoundé',
            'email' => 'info@technoplus.cm',
            'telephone' => '+237 222 31 00 00',
            'contact_name' => 'Alice Ngo',
        ]);

        $africanDigital = Client::create([
            'raison_sociale' => 'African Digital Services',
            'type' => ClientType::GrandCompte,
            'adresse' => '78 Avenue Kennedy',
            'ville' => 'Douala',
            'email' => 'direction@ads-cm.com',
            'telephone' => '+237 233 50 00 00',
            'contact_name' => 'Robert Mbarga',
        ]);

        Client::factory(5)->create();

        // --- Produits réalistes ---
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
        ])->map(fn ($p) => Product::create(array_merge($p, [
            'warranty_duration_months' => $p['category'] === ProductCategory::Materiel ? 6 : 0,
            'is_active' => true,
        ])));

        // --- Bons de commande ---
        $po1 = PurchaseOrder::create([
            'client_id' => $ufcSa->id,
            'created_by' => $gestionnaire->id,
            'reference' => 'BC-2026-0001',
            'status' => PurchaseOrderStatus::Facture,
            'total_ht' => 835000,
            'total_tva' => 159650,
            'total_ttc' => 994650,
            'validated_at' => now()->subWeeks(6),
            'validated_by' => $admin->id,
        ]);

        PurchaseOrderItem::create(['purchase_order_id' => $po1->id, 'product_id' => $products[4]->id, 'designation' => 'Laptop HP ProBook 450 G10', 'quantity' => 1, 'unit_price' => 650000, 'total_price' => 650000]);
        PurchaseOrderItem::create(['purchase_order_id' => $po1->id, 'product_id' => $products[3]->id, 'designation' => 'Ecran Dell 24"', 'quantity' => 1, 'unit_price' => 185000, 'total_price' => 185000]);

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

        // --- Factures ---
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
            'issued_at' => now()->subWeeks(5),
            'due_at' => now()->subWeeks(1),
            'paid_at' => now()->subWeeks(2),
        ]);

        InvoiceItem::create(['invoice_id' => $inv1->id, 'product_id' => $products[4]->id, 'designation' => 'Laptop HP ProBook 450 G10', 'quantity' => 1, 'unit_price' => 650000, 'total_price' => 650000]);
        InvoiceItem::create(['invoice_id' => $inv1->id, 'product_id' => $products[3]->id, 'designation' => 'Ecran Dell 24"', 'quantity' => 1, 'unit_price' => 185000, 'total_price' => 185000]);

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

        // --- Paiements ---
        Payment::create([
            'invoice_id' => $inv1->id,
            'recorded_by' => $gestionnaire->id,
            'amount' => 994650,
            'payment_date' => now()->subWeeks(2),
            'method' => PaymentMethod::Virement,
            'reference' => 'VIR-2026-0042',
        ]);

        // --- Garanties ---
        $warranty1 = Warranty::create([
            'invoice_item_id' => 1,
            'product_id' => $products[4]->id,
            'client_id' => $ufcSa->id,
            'start_date' => now()->subWeeks(5),
            'end_date' => now()->subWeeks(5)->addMonths(6),
            'status' => 'active',
        ]);

        // --- Tickets SAV ---
        SavTicket::create([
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

        SavTicket::create([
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

        // --- SLA Configs ---
        SlaConfig::create(['priority' => TicketPriority::Critique, 'response_time_hours' => 2, 'resolution_time_hours' => 8]);
        SlaConfig::create(['priority' => TicketPriority::Haute, 'response_time_hours' => 4, 'resolution_time_hours' => 24]);
        SlaConfig::create(['priority' => TicketPriority::Moyenne, 'response_time_hours' => 24, 'resolution_time_hours' => 48]);
        SlaConfig::create(['priority' => TicketPriority::Basse, 'response_time_hours' => 48, 'resolution_time_hours' => 96]);
    }
}
