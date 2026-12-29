<?php

return [
    'sections' => [
        'Overview' => [
            ['icon' => 'fa-th-large', 'label' => 'Dashboard', 'route' => 'admin.dashboard', 'match' => ['admin.dashboard']],
            ['icon' => 'fa-robot', 'label' => 'AI Assistant', 'route' => 'admin.ai.index', 'match' => ['admin.ai.index']],
            ['icon' => 'fa-camera', 'label' => 'AI Product Scanner', 'route' => 'admin.ai.scanner', 'match' => ['admin.ai.scanner*']],
        ],
        'Intake & Logistics' => [
            ['icon' => 'fa-recycle', 'label' => 'Receiving Intake', 'route' => 'admin.recycling.intake', 'match' => ['admin.recycling.*']],
            ['icon' => 'fa-microchip', 'label' => 'Processing Intake', 'route' => 'admin.processing-intake.index', 'match' => ['admin.processing-intake.*']],
            ['icon' => 'fa-boxes', 'label' => 'Items / Lot Intake', 'route' => 'admin.items-lot.intake', 'match' => ['admin.items-lot.intake*']],
        ],
        'Operations & Entries' => [
            ['icon' => 'fa-box-open', 'label' => 'Refurb / E-commerce', 'route' => 'admin.ebay-products.index', 'match' => ['admin.ebay-products.*']],
            ['icon' => 'fa-eraser', 'label' => 'NIST / Data Intake', 'route' => 'admin.data-destruction-entries.index', 'match' => ['admin.data-destruction-entries.*']],
            ['icon' => 'fa-desktop', 'label' => 'IT Assets Intake', 'route' => 'admin.it-assets-entries.index', 'match' => ['admin.it-assets-entries.*']],
            ['icon' => 'fa-wrench', 'label' => 'Repair Intake', 'route' => 'admin.repair-intake.index', 'match' => ['admin.repair-intake.*']],
            ['icon' => 'fa-dumpster', 'label' => 'Universal Waste Intake', 'route' => 'admin.universal-waste-entries.index', 'match' => ['admin.universal-waste-entries.*']],
            ['icon' => 'fa-handshake', 'label' => 'Consignment Intake', 'route' => 'admin.consignment-entries.index', 'match' => ['admin.consignment-entries.*']],
            ['icon' => 'fa-shipping-fast', 'label' => 'Shipment Intake', 'route' => 'admin.shipment-intake.index', 'match' => ['admin.shipment-intake.*']],
            ['icon' => 'fa-truck', 'label' => 'Downstream Vendor', 'route' => 'admin.downstream-vendor.index', 'match' => ['admin.downstream-vendor.*']],
        ],
        'Inventory & Sales' => [
            ['icon' => 'fa-warehouse', 'label' => 'Inventory', 'route' => 'admin.inventory.index', 'match' => ['admin.inventory.*']],
            [
                'icon' => 'fa-sitemap',
                'label' => 'Categories',
                'is_dropdown' => true,
                'submenu' => [
                    ['label' => 'Category Management', 'route' => 'admin.categories.index'],
                ],
            ],
            [
                'icon' => 'fa-file-invoice-dollar',
                'label' => 'Invoices',
                'is_dropdown' => true,
                'submenu' => [
                    ['label' => 'All Invoices', 'route' => 'admin.sales.invoices'],
                    ['label' => 'Create Invoice', 'route' => 'admin.sales.invoices.create'],
                ],
            ],
            ['icon' => 'fa-shopping-cart', 'label' => 'Orders', 'route' => 'admin.orders.index', 'match' => ['admin.orders.*']],
            ['icon' => 'fa-users', 'label' => 'Clients', 'route' => 'admin.clients', 'match' => ['admin.clients*']],
            [
                'icon' => 'fa-chart-bar',
                'label' => 'Reports',
                'is_dropdown' => true,
                'submenu' => [
                    ['label' => 'ESG / Processing Report', 'route' => 'admin.report.index'],
                    ['label' => 'Vendor Intake Report', 'route' => 'admin.report.vendor'],
                    ['label' => 'Stock Report', 'route' => 'admin.report.stock'],
                    ['label' => 'Employee Report', 'route' => 'admin.report.employees'],
                    ['label' => 'Profit & Loss Report', 'route' => 'admin.report.profit-loss'],
                    ['label' => 'Sales & Receivables', 'route' => 'admin.report.sales'],
                    ['label' => 'NIST & E-Waste Compliance', 'route' => 'admin.report.compliance'],
                    ['label' => 'eBay Sales & Profit', 'route' => 'admin.report.ebay-sales'],
                ],
            ],
        ],
        'HR & System' => [
            [
                'icon' => 'fa-user-shield',
                'label' => 'HR Management',
                'is_dropdown' => true,
                'submenu' => [
                    ['label' => 'Employees', 'route' => 'admin.employees.index'],
                    ['label' => 'Attendance Sheet', 'route' => 'admin.attendance'],
                    ['label' => 'Time Clock', 'route' => 'admin.attendance.clock'],
                    ['label' => 'Attendance Detail', 'route' => 'admin.attendance.list'],
                    ['label' => 'Corrections', 'route' => 'admin.attendance.corrections.index'],
                    ['label' => 'Holidays', 'route' => 'admin.hr.holidays.index'],
                    ['label' => 'Leaves & PTO', 'route' => 'admin.leaves.index'],
                    ['label' => 'Payroll & Slips', 'route' => 'admin.payrolls.index'],
                ],
            ],
            [
                'icon' => 'fa-file-contract',
                'label' => 'Policies',
                'is_dropdown' => true,
                'submenu' => [
                    ['label' => 'Company Policy', 'route' => 'admin.policies.index', 'params' => ['type' => 'company']],
                    ['label' => 'Company Procedure', 'route' => 'admin.policies.index', 'params' => ['type' => 'procedure']],
                    ['label' => 'Policy & Procedure', 'route' => 'admin.policies.index', 'params' => ['type' => 'policy_procedure']],
                ],
            ],
            ['icon' => 'fa-clock', 'label' => 'Time Tracking', 'route' => 'admin.time-tracking', 'match' => ['admin.time-tracking*']],
            ['icon' => 'fa-wallet', 'label' => 'Expenses', 'route' => 'admin.expenses', 'match' => ['admin.expenses*']],
            ['icon' => 'fa-trash-alt', 'label' => 'Trash', 'route' => 'admin.trash.index', 'match' => ['admin.trash.*']],
            ['icon' => 'fa-cog', 'label' => 'Settings', 'route' => 'admin.settings', 'match' => ['admin.settings*']],
        ],
    ],
];
