<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\DataDestructionItem;
use App\Models\EcommerceItem;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\Inventory;
use App\Models\ItAssetsItem;
use App\Models\Order;
use App\Models\Pallet;
use App\Models\RepairEntry;
use App\Models\SalesInvoice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class GlobalSearchController extends Controller
{
    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $results = [];

        // 1. Always search Modules, Pages & Settings
        $modules = $this->getAllModules();
        $matchedModules = [];
        $needle = mb_strtolower($q);

        foreach ($modules as $mod) {
            if ($needle === '' || str_contains(mb_strtolower($mod['title'] . ' ' . $mod['subtitle'] . ' ' . $mod['keywords']), $needle)) {
                $matchedModules[] = [
                    'title' => $mod['title'],
                    'subtitle' => $mod['subtitle'],
                    'url' => $mod['url'],
                    'icon' => $mod['icon'],
                    'badge' => 'Page',
                ];
            }
            if (count($matchedModules) >= ($needle === '' ? 8 : 10)) {
                break;
            }
        }

        if (!empty($matchedModules)) {
            $results[] = [
                'group' => $needle === '' ? 'Quick Navigation' : 'Modules & Pages',
                'items' => $matchedModules,
            ];
        }

        if (mb_strlen($q) < 2) {
            return response()->json(['query' => $q, 'groups' => $results]);
        }

        $like = '%' . $q . '%';

        // 2. Inventory
        $invItems = $this->safeQuery('inventories', function () use ($like) {
            $cols = Schema::getColumnListing('inventories');
            return Inventory::query()
                ->where(function ($sub) use ($like, $cols) {
                    foreach (['barcode', 'name', 'brand', 'model', 'serial_number', 'device_type', 'sku'] as $col) {
                        if (in_array($col, $cols, true)) {
                            $sub->orWhere($col, 'like', $like);
                        }
                    }
                })
                ->latest('id')
                ->limit(5)
                ->get()
                ->map(fn ($item) => [
                    'title' => $item->device_type ?: ($item->name ?: ('Inventory #' . $item->id)),
                    'subtitle' => trim(($item->barcode ? 'Barcode: ' . $item->barcode : '') . ($item->brand ? ' · ' . $item->brand : '') . ($item->model ? ' ' . $item->model : ''), ' ·'),
                    'url' => Route::has('admin.inventory.show') ? route('admin.inventory.show', $item->id) : (Route::has('admin.inventory.index') ? route('admin.inventory.index') : '#'),
                    'icon' => 'fa-warehouse',
                    'badge' => 'Inventory',
                ])->all();
        });
        if (!empty($invItems)) {
            $results[] = ['group' => 'Inventory', 'items' => $invItems];
        }

        // 3. Orders
        $orderItems = $this->safeQuery('orders', function () use ($like) {
            $cols = Schema::getColumnListing('orders');
            return Order::query()
                ->where(function ($sub) use ($like, $cols) {
                    foreach (['order_number', 'customer_name', 'customer_email', 'customer_phone', 'status'] as $col) {
                        if (in_array($col, $cols, true)) {
                            $sub->orWhere($col, 'like', $like);
                        }
                    }
                })
                ->latest('id')
                ->limit(5)
                ->get()
                ->map(fn ($o) => [
                    'title' => 'Order ' . ($o->order_number ?: '#' . $o->id),
                    'subtitle' => trim(($o->customer_name ?: 'Customer') . ' · $' . number_format((float) ($o->total ?? 0), 2) . ' · ' . strtoupper((string) ($o->status ?? ''))),
                    'url' => Route::has('admin.orders.show') ? route('admin.orders.show', $o->id) : '#',
                    'icon' => 'fa-shopping-cart',
                    'badge' => 'Order',
                ])->all();
        });
        if (!empty($orderItems)) {
            $results[] = ['group' => 'Orders', 'items' => $orderItems];
        }

        // 4. Sales Invoices
        $invoiceItems = $this->safeQuery('sales_invoices', function () use ($like) {
            $cols = Schema::getColumnListing('sales_invoices');
            return SalesInvoice::query()
                ->where(function ($sub) use ($like, $cols) {
                    foreach (['invoice_number', 'customer_name', 'customer_email', 'status'] as $col) {
                        if (in_array($col, $cols, true)) {
                            $sub->orWhere($col, 'like', $like);
                        }
                    }
                })
                ->latest('id')
                ->limit(5)
                ->get()
                ->map(fn ($inv) => [
                    'title' => 'Invoice ' . ($inv->invoice_number ?: '#' . $inv->id),
                    'subtitle' => trim(($inv->customer_name ?: 'Client') . ' · $' . number_format((float) ($inv->total ?? 0), 2) . ' · ' . strtoupper((string) ($inv->status ?? ''))),
                    'url' => Route::has('admin.sales.invoices.show') ? route('admin.sales.invoices.show', $inv->id) : '#',
                    'icon' => 'fa-file-invoice-dollar',
                    'badge' => 'Invoice',
                ])->all();
        });
        if (!empty($invoiceItems)) {
            $results[] = ['group' => 'Sales Invoices', 'items' => $invoiceItems];
        }

        // 5. Clients
        $clientItems = $this->safeQuery('clients', function () use ($like) {
            $cols = Schema::getColumnListing('clients');
            return Client::query()
                ->where(function ($sub) use ($like, $cols) {
                    foreach (['name', 'email', 'phone', 'company'] as $col) {
                        if (in_array($col, $cols, true)) {
                            $sub->orWhere($col, 'like', $like);
                        }
                    }
                })
                ->latest('id')
                ->limit(5)
                ->get()
                ->map(fn ($c) => [
                    'title' => $c->name ?: ($c->company ?: 'Client #' . $c->id),
                    'subtitle' => trim(($c->company ? $c->company . ' · ' : '') . ($c->email ?: $c->phone ?: '')),
                    'url' => Route::has('admin.clients.show') ? route('admin.clients.show', $c->id) : route('admin.clients'),
                    'icon' => 'fa-users',
                    'badge' => 'Client',
                ])->all();
        });
        if (!empty($clientItems)) {
            $results[] = ['group' => 'Clients', 'items' => $clientItems];
        }

        // 6. Employees
        $empItems = $this->safeQuery('employees', function () use ($like) {
            $cols = Schema::getColumnListing('employees');
            return Employee::query()
                ->where(function ($sub) use ($like, $cols) {
                    foreach (['name', 'email', 'phone', 'employee_id', 'designation'] as $col) {
                        if (in_array($col, $cols, true)) {
                            $sub->orWhere($col, 'like', $like);
                        }
                    }
                })
                ->latest('id')
                ->limit(5)
                ->get()
                ->map(fn ($e) => [
                    'title' => $e->name ?: ('Employee #' . $e->id),
                    'subtitle' => trim(($e->designation ? $e->designation . ' · ' : '') . ($e->email ?: $e->phone ?: '')),
                    'url' => Route::has('admin.employees.show') ? route('admin.employees.show', $e->id) : route('admin.employees.index'),
                    'icon' => 'fa-user-tie',
                    'badge' => 'Employee',
                ])->all();
        });
        if (!empty($empItems)) {
            $results[] = ['group' => 'HR & Employees', 'items' => $empItems];
        }

        // 7. Pallets / Receiving & Processing
        $palletItems = $this->safeQuery('pallets', function () use ($like) {
            $cols = Schema::getColumnListing('pallets');
            return Pallet::query()
                ->where(function ($sub) use ($like, $cols) {
                    foreach (['barcode_number', 'job_number', 'put_away_location', 'status'] as $col) {
                        if (in_array($col, $cols, true)) {
                            $sub->orWhere($col, 'like', $like);
                        }
                    }
                })
                ->latest('id')
                ->limit(5)
                ->get()
                ->map(fn ($p) => [
                    'title' => 'Pallet ' . ($p->barcode_number ?: ($p->job_number ?: '#' . $p->id)),
                    'subtitle' => trim(($p->job_number ? 'Job: ' . $p->job_number . ' · ' : '') . ($p->status ?: '')),
                    'url' => Route::has('admin.processing-intake.view-pallet') ? route('admin.processing-intake.view-pallet', $p->id) : route('admin.processing-intake.index'),
                    'icon' => 'fa-pallet',
                    'badge' => 'Pallet',
                ])->all();
        });
        if (!empty($palletItems)) {
            $results[] = ['group' => 'Pallets & Receiving', 'items' => $palletItems];
        }

        // 8. Repair Entries
        $repairItems = $this->safeQuery('repair_entries', function () use ($like) {
            $cols = Schema::getColumnListing('repair_entries');
            return RepairEntry::query()
                ->where(function ($sub) use ($like, $cols) {
                    foreach (['customer_name', 'customer_phone', 'device_type', 'serial_number', 'barcode', 'ticket_number'] as $col) {
                        if (in_array($col, $cols, true)) {
                            $sub->orWhere($col, 'like', $like);
                        }
                    }
                })
                ->latest('id')
                ->limit(5)
                ->get()
                ->map(fn ($r) => [
                    'title' => $r->device_type ?: ($r->customer_name ?: 'Repair #' . $r->id),
                    'subtitle' => trim(($r->customer_name ? $r->customer_name . ' · ' : '') . ($r->barcode ?: $r->serial_number ?: '')),
                    'url' => Route::has('admin.repair-intake.show') ? route('admin.repair-intake.show', $r->id) : route('admin.repair-intake.index'),
                    'icon' => 'fa-wrench',
                    'badge' => 'Repair',
                ])->all();
        });
        if (!empty($repairItems)) {
            $results[] = ['group' => 'Repair Intake', 'items' => $repairItems];
        }

        // 9. IT Assets
        $itAssets = $this->safeQuery('it_assets_items', function () use ($like) {
            $cols = Schema::getColumnListing('it_assets_items');
            return ItAssetsItem::query()
                ->where(function ($sub) use ($like, $cols) {
                    foreach (['device_type', 'brand_category', 'model', 'serial_number', 'barcode'] as $col) {
                        if (in_array($col, $cols, true)) {
                            $sub->orWhere($col, 'like', $like);
                        }
                    }
                })
                ->latest('id')
                ->limit(4)
                ->get()
                ->map(fn ($it) => [
                    'title' => $it->device_type ?: ($it->model ?: 'IT Asset #' . $it->id),
                    'subtitle' => trim(($it->brand_category ? $it->brand_category . ' · ' : '') . ($it->barcode ?: $it->serial_number ?: '')),
                    'url' => Route::has('admin.it-assets-entries.show') ? route('admin.it-assets-entries.show', $it->id) : route('admin.it-assets-entries.index'),
                    'icon' => 'fa-desktop',
                    'badge' => 'IT Asset',
                ])->all();
        });
        if (!empty($itAssets)) {
            $results[] = ['group' => 'IT Assets', 'items' => $itAssets];
        }

        // 10. Refurb / E-commerce Items
        $ecomItems = $this->safeQuery('ecommerce_items', function () use ($like) {
            $cols = Schema::getColumnListing('ecommerce_items');
            return EcommerceItem::query()
                ->where(function ($sub) use ($like, $cols) {
                    foreach (['device_type', 'brand_category', 'model', 'serial_number', 'barcode'] as $col) {
                        if (in_array($col, $cols, true)) {
                            $sub->orWhere($col, 'like', $like);
                        }
                    }
                })
                ->latest('id')
                ->limit(4)
                ->get()
                ->map(fn ($ec) => [
                    'title' => $ec->device_type ?: ($ec->model ?: 'Refurb #' . $ec->id),
                    'subtitle' => trim(($ec->brand_category ? $ec->brand_category . ' · ' : '') . ($ec->barcode ?: $ec->serial_number ?: '')),
                    'url' => Route::has('admin.ebay-products.index') ? route('admin.ebay-products.index') : '#',
                    'icon' => 'fa-box-open',
                    'badge' => 'Refurb',
                ])->all();
        });
        if (!empty($ecomItems)) {
            $results[] = ['group' => 'Refurb / E-commerce', 'items' => $ecomItems];
        }

        // 11. NIST / Data Destruction
        $nistItems = $this->safeQuery('data_destruction_items', function () use ($like) {
            $cols = Schema::getColumnListing('data_destruction_items');
            return DataDestructionItem::query()
                ->where(function ($sub) use ($like, $cols) {
                    foreach (['device_type', 'serial_number', 'barcode', 'job_number'] as $col) {
                        if (in_array($col, $cols, true)) {
                            $sub->orWhere($col, 'like', $like);
                        }
                    }
                })
                ->latest('id')
                ->limit(4)
                ->get()
                ->map(fn ($d) => [
                    'title' => $d->device_type ?: ('NIST Item #' . $d->id),
                    'subtitle' => trim(($d->job_number ? 'Job: ' . $d->job_number . ' · ' : '') . ($d->barcode ?: $d->serial_number ?: '')),
                    'url' => Route::has('admin.data-destruction-entries.show') ? route('admin.data-destruction-entries.show', $d->id) : (Route::has('admin.data-destruction-entries.index') ? route('admin.data-destruction-entries.index') : '#'),
                    'icon' => 'fa-eraser',
                    'badge' => 'NIST',
                ])->all();
        });
        if (!empty($nistItems)) {
            $results[] = ['group' => 'NIST / Data Destruction', 'items' => $nistItems];
        }

        // 12. Expenses & Users
        $expenseItems = $this->safeQuery('expenses', function () use ($like) {
            $cols = Schema::getColumnListing('expenses');
            return Expense::query()
                ->where(function ($sub) use ($like, $cols) {
                    foreach (['category', 'description'] as $col) {
                        if (in_array($col, $cols, true)) {
                            $sub->orWhere($col, 'like', $like);
                        }
                    }
                })
                ->latest('id')
                ->limit(4)
                ->get()
                ->map(fn ($ex) => [
                    'title' => ($ex->category ?: 'Expense') . ' — $' . number_format((float) ($ex->amount ?? 0), 2),
                    'subtitle' => (string) ($ex->description ?: $ex->date ?: ''),
                    'url' => Route::has('admin.expenses') ? route('admin.expenses') : '#',
                    'icon' => 'fa-wallet',
                    'badge' => 'Expense',
                ])->all();
        });
        if (!empty($expenseItems)) {
            $results[] = ['group' => 'Expenses', 'items' => $expenseItems];
        }

        $userItems = $this->safeQuery('users', function () use ($like) {
            return User::query()
                ->where('name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->latest('id')
                ->limit(4)
                ->get()
                ->map(fn ($u) => [
                    'title' => $u->name ?: $u->email,
                    'subtitle' => trim(($u->email ?? '') . ' · ' . strtoupper((string) ($u->role ?? 'user'))),
                    'url' => Route::has('admin.settings') ? route('admin.settings') : '#',
                    'icon' => 'fa-user',
                    'badge' => 'User',
                ])->all();
        });
        if (!empty($userItems)) {
            $results[] = ['group' => 'Users & Accounts', 'items' => $userItems];
        }

        return response()->json(['query' => $q, 'groups' => $results]);
    }

    private function safeQuery(string $table, callable $fn): array
    {
        try {
            if (!Schema::hasTable($table)) {
                return [];
            }
            return $fn();
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function getAllModules(): array
    {
        $items = [
            ['title' => 'Dashboard', 'subtitle' => 'Executive Operations & Revenue KPIs', 'keywords' => 'home overview analytics kpi revenue', 'route' => 'admin.dashboard', 'icon' => 'fa-th-large'],
            ['title' => 'Receiving Intake', 'subtitle' => 'Intake & Logistics · Pallet Receiving', 'keywords' => 'recycling intake pallet receiving', 'route' => 'admin.recycling.intake', 'icon' => 'fa-recycle'],
            ['title' => 'Processing Intake', 'subtitle' => 'Intake & Logistics · Pallet Processing', 'keywords' => 'processing pallet sort', 'route' => 'admin.processing-intake.index', 'icon' => 'fa-microchip'],
            ['title' => 'Items / Lot Intake', 'subtitle' => 'Intake & Logistics · Add New Items', 'keywords' => 'lot intake barcode item', 'route' => 'admin.items-lot.intake', 'icon' => 'fa-boxes'],
            ['title' => 'Refurb / E-commerce', 'subtitle' => 'Operations · eBay & Storefront Refurb', 'keywords' => 'refurb ebay ecommerce products', 'route' => 'admin.ebay-products.index', 'icon' => 'fa-box-open'],
            ['title' => 'NIST / Data Intake', 'subtitle' => 'Operations · Data Destruction Entries', 'keywords' => 'nist data destruction wipe shred', 'route' => 'admin.data-destruction-entries.index', 'icon' => 'fa-eraser'],
            ['title' => 'IT Assets Intake', 'subtitle' => 'Operations · ITAD Asset Entries', 'keywords' => 'it assets itad computer', 'route' => 'admin.it-assets-entries.index', 'icon' => 'fa-desktop'],
            ['title' => 'Repair Intake', 'subtitle' => 'Operations · Repair Tickets & Diagnostics', 'keywords' => 'repair service fix ticket', 'route' => 'admin.repair-intake.index', 'icon' => 'fa-wrench'],
            ['title' => 'Universal Waste Intake', 'subtitle' => 'Operations · Hazardous & Universal Waste', 'keywords' => 'universal waste battery recycling', 'route' => 'admin.universal-waste-entries.index', 'icon' => 'fa-dumpster'],
            ['title' => 'Consignment Intake', 'subtitle' => 'Operations · Consignment Entries', 'keywords' => 'consignment partner', 'route' => 'admin.consignment-entries.index', 'icon' => 'fa-handshake'],
            ['title' => 'Shipment Intake', 'subtitle' => 'Operations · Inbound & Outbound Shipments', 'keywords' => 'shipment shipping tracking', 'route' => 'admin.shipment-intake.index', 'icon' => 'fa-shipping-fast'],
            ['title' => 'Downstream Vendor', 'subtitle' => 'Operations · Downstream Recycling Vendors', 'keywords' => 'downstream vendor recycler', 'route' => 'admin.downstream-vendor.index', 'icon' => 'fa-truck'],
            ['title' => 'Inventory Management', 'subtitle' => 'Inventory & Sales · Stock, Prices & Barcodes', 'keywords' => 'inventory stock products catalog', 'route' => 'admin.inventory.index', 'icon' => 'fa-warehouse'],
            ['title' => 'Category Management', 'subtitle' => 'Inventory & Sales · Categories & Subcategories', 'keywords' => 'category categories tree', 'route' => 'admin.categories.index', 'icon' => 'fa-sitemap'],
            ['title' => 'All Sales Invoices', 'subtitle' => 'Inventory & Sales · Invoices List', 'keywords' => 'invoices billing square', 'route' => 'admin.sales.invoices', 'icon' => 'fa-file-invoice-dollar'],
            ['title' => 'Create Invoice', 'subtitle' => 'Inventory & Sales · New Sales Invoice', 'keywords' => 'new create invoice bill', 'route' => 'admin.sales.invoices.create', 'icon' => 'fa-plus-circle'],
            ['title' => 'Store Orders', 'subtitle' => 'Inventory & Sales · Online & Pickup Orders', 'keywords' => 'orders shipping pickup checkout', 'route' => 'admin.orders.index', 'icon' => 'fa-shopping-cart'],
            ['title' => 'Clients', 'subtitle' => 'Inventory & Sales · Customer Directory', 'keywords' => 'clients customers accounts', 'route' => 'admin.clients', 'icon' => 'fa-users'],
            ['title' => 'ESG / Processing Report', 'subtitle' => 'Reports · Sustainability & Processing', 'keywords' => 'report esg processing', 'route' => 'admin.report.index', 'icon' => 'fa-chart-bar'],
            ['title' => 'Vendor Intake Report', 'subtitle' => 'Reports · Vendor Summary', 'keywords' => 'report vendor intake', 'route' => 'admin.report.vendor', 'icon' => 'fa-chart-bar'],
            ['title' => 'Stock Report', 'subtitle' => 'Reports · Inventory Valuation & Stock', 'keywords' => 'report stock valuation', 'route' => 'admin.report.stock', 'icon' => 'fa-chart-bar'],
            ['title' => 'Employee Report', 'subtitle' => 'Reports · Staff Productivity', 'keywords' => 'report employee staff', 'route' => 'admin.report.employees', 'icon' => 'fa-chart-bar'],
            ['title' => 'Profit & Loss Report', 'subtitle' => 'Reports · Financial P&L', 'keywords' => 'report profit loss financial', 'route' => 'admin.report.profit-loss', 'icon' => 'fa-chart-line'],
            ['title' => 'Sales & Receivables Report', 'subtitle' => 'Reports · Revenue & Receivables', 'keywords' => 'report sales receivables', 'route' => 'admin.report.sales', 'icon' => 'fa-chart-pie'],
            ['title' => 'NIST & E-Waste Compliance', 'subtitle' => 'Reports · Compliance & Certificates', 'keywords' => 'report nist compliance ewaste', 'route' => 'admin.report.compliance', 'icon' => 'fa-shield-alt'],
            ['title' => 'eBay Sales & Profit', 'subtitle' => 'Reports · eBay Revenue & Margins', 'keywords' => 'report ebay sales profit', 'route' => 'admin.report.ebay-sales', 'icon' => 'fa-tags'],
            ['title' => 'Employees', 'subtitle' => 'HR Management · Staff Directory', 'keywords' => 'hr employees staff', 'route' => 'admin.employees.index', 'icon' => 'fa-user-shield'],
            ['title' => 'Attendance Sheet', 'subtitle' => 'HR Management · Daily Attendance', 'keywords' => 'hr attendance sheet', 'route' => 'admin.attendance', 'icon' => 'fa-calendar-check'],
            ['title' => 'Attendance Detail', 'subtitle' => 'HR Management · Attendance Logs', 'keywords' => 'hr attendance detail logs', 'route' => 'admin.attendance.list', 'icon' => 'fa-clipboard-list'],
            ['title' => 'Departments', 'subtitle' => 'HR Management · Company Departments', 'keywords' => 'hr departments teams', 'route' => 'admin.departments.index', 'icon' => 'fa-building'],
            ['title' => 'Payroll & Salary Slips', 'subtitle' => 'HR Management · Payroll Processing', 'keywords' => 'hr payroll salary slips', 'route' => 'admin.payrolls.index', 'icon' => 'fa-money-check-alt'],
            ['title' => 'Company Policy', 'subtitle' => 'Policies · Company Policies', 'keywords' => 'policy company rules', 'route' => 'admin.policies.index', 'params' => ['type' => 'company'], 'icon' => 'fa-file-contract'],
            ['title' => 'Company Procedure', 'subtitle' => 'Policies · SOP & Procedures', 'keywords' => 'procedure sop', 'route' => 'admin.policies.index', 'params' => ['type' => 'procedure'], 'icon' => 'fa-file-contract'],
            ['title' => 'Time Tracking', 'subtitle' => 'HR & System · Employee Time Logs', 'keywords' => 'time tracking hours clock', 'route' => 'admin.time-tracking', 'icon' => 'fa-clock'],
            ['title' => 'Expenses', 'subtitle' => 'HR & System · Business Expenses', 'keywords' => 'expenses bills spending', 'route' => 'admin.expenses', 'icon' => 'fa-wallet'],
            ['title' => 'Trash Bin', 'subtitle' => 'HR & System · Deleted Records & Restore', 'keywords' => 'trash deleted restore bin', 'route' => 'admin.trash.index', 'icon' => 'fa-trash-alt'],
            ['title' => 'System Settings', 'subtitle' => 'HR & System · Configuration, Users & Preferences', 'keywords' => 'settings config system preferences users', 'route' => 'admin.settings', 'icon' => 'fa-cog'],
        ];

        $out = [];
        foreach ($items as $item) {
            if (Route::has($item['route'])) {
                $item['url'] = route($item['route'], $item['params'] ?? []);
                $out[] = $item;
            }
        }
        return $out;
    }
}
