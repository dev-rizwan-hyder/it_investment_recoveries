<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NIST Data Destruction &amp; E-Waste Compliance Certificate — IT Investment Recoveries</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        @media print {
            .no-print { display: none !important; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            html, body { background: #ffffff !important; padding: 0 !important; margin: 0 !important; }
            .report-sheet { box-shadow: none !important; border: none !important; max-width: 100% !important; width: 100% !important; margin: 0 !important; }
            .report-sheet .p-6, .report-sheet .sm\:p-8 { padding: 1.15rem !important; }
            .report-sheet .px-8 { padding-left: 1.15rem !important; padding-right: 1.15rem !important; }
        }
    </style>
</head>
@php $isEmbedded = request()->boolean('embedded'); @endphp
<body class="{{ $isEmbedded ? 'bg-white' : 'bg-slate-100 p-4 sm:p-8' }} text-slate-800 antialiased">

    @unless($isEmbedded)
        <div class="no-print max-w-6xl mx-auto mb-4 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.report.compliance', $filters) }}"
               class="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 shadow-sm">
                <i class="fas fa-arrow-left"></i> Back to Compliance Report
            </a>
            <button type="button" onclick="window.print()"
                class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider shadow-md inline-flex items-center gap-2">
                <i class="fas fa-print"></i> Print Certificate / Save PDF
            </button>
        </div>
    @endunless

    <div class="report-sheet {{ $isEmbedded ? 'w-full' : 'max-w-6xl mx-auto rounded-2xl border border-slate-200 shadow-lg' }} bg-white overflow-hidden">
        @include('admin.report.partials.report-header', [
            'reportTitle' => 'Certificate of Data Destruction & E-Waste Recycling',
            'reportSubtitle' => 'NIST SP 800-88 Media Sanitization & Environmental Compliance Statement',
            'metaLabel' => 'Audit Period',
            'metaValue' => $filters['start_date'] . ' → ' . $filters['end_date'],
        ])

        @if($selectedClient)
            <div class="px-8 py-4 border-b border-slate-200 bg-slate-50/40 text-xs">
                <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Certified For Client</p>
                <p class="text-sm font-black text-slate-900 mt-0.5">{{ $selectedClient->name }} {{ $selectedClient->company ? '(' . $selectedClient->company . ')' : '' }}</p>
                @if($selectedClient->address)<p class="text-slate-600">{{ $selectedClient->address }}</p>@endif
            </div>
        @endif

        <div class="px-8 py-4 grid grid-cols-2 sm:grid-cols-4 gap-4 border-b border-slate-200 bg-slate-50/70 text-center">
            <div><p class="text-[10px] font-bold uppercase text-slate-400">Records</p><p class="text-lg font-black text-slate-900">{{ number_format($summary['total_items']) }}</p></div>
            <div><p class="text-[10px] font-bold uppercase text-slate-400">NIST Units Wiped/Shredded</p><p class="text-lg font-black text-rose-700">{{ number_format($summary['nist_qty']) }}</p></div>
            <div><p class="text-[10px] font-bold uppercase text-slate-400">E-Waste Weight</p><p class="text-lg font-black text-emerald-700">{{ number_format($summary['ewaste_weight'], 2) }} lbs</p></div>
            <div><p class="text-[10px] font-bold uppercase text-slate-400">Total Weight</p><p class="text-lg font-black text-blue-700">{{ number_format($summary['total_weight'], 2) }} lbs</p></div>
        </div>

        <div class="p-6 sm:p-8 space-y-6">
            @if(count($records) > 0)
                <table class="w-full text-left text-xs border border-slate-200">
                    <thead class="bg-slate-900 text-white text-[10px] font-bold uppercase tracking-wider">
                        <tr>
                            <th class="px-3 py-2.5">#</th>
                            <th class="px-3 py-2.5">Stream</th>
                            <th class="px-3 py-2.5">Date</th>
                            <th class="px-3 py-2.5">Client</th>
                            <th class="px-3 py-2.5">Pallet</th>
                            <th class="px-3 py-2.5">Item / Category</th>
                            <th class="px-3 py-2.5">Serial / Barcode</th>
                            <th class="px-3 py-2.5 text-right">Qty</th>
                            <th class="px-3 py-2.5 text-right">Weight (lbs)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($records as $i => $rec)
                            <tr class="{{ $i % 2 === 1 ? 'bg-slate-50/60' : 'bg-white' }}">
                                <td class="px-3 py-2 font-bold text-slate-500">{{ $i + 1 }}</td>
                                <td class="px-3 py-2 font-bold {{ $rec['is_nist'] ? 'text-rose-700' : 'text-emerald-700' }}">{{ $rec['stream'] }}</td>
                                <td class="px-3 py-2 text-slate-700">{{ $rec['date'] }}</td>
                                <td class="px-3 py-2 font-bold text-slate-800">{{ $rec['client_name'] }}</td>
                                <td class="px-3 py-2 font-mono text-[11px]">{{ $rec['pallet_number'] }}</td>
                                <td class="px-3 py-2"><span class="font-bold">{{ $rec['name'] }}</span> <span class="text-slate-500">({{ $rec['category'] }})</span></td>
                                <td class="px-3 py-2 font-mono text-[11px]">{{ $rec['serial_barcode'] }}</td>
                                <td class="px-3 py-2 text-right font-black">{{ $rec['quantity'] }}</td>
                                <td class="px-3 py-2 text-right font-semibold">{{ number_format($rec['weight'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="p-8 text-center border border-dashed border-slate-300 rounded-xl text-xs font-semibold text-slate-500">No compliance records found for this period.</div>
            @endif

            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 text-[11px] text-slate-600 leading-relaxed">
                <strong class="text-slate-900 uppercase">Certification Statement:</strong>
                IT Investment Recoveries certifies that all listed storage media and electronic assets were sanitized, destroyed, or recycled in accordance with NIST SP 800-88 data sanitization guidelines and applicable environmental e-waste regulations.
            </div>

            <div class="pt-4 grid grid-cols-2 gap-8 text-xs text-slate-500">
                <div class="border-t border-slate-300 pt-2"><p class="font-bold text-slate-700">Compliance Officer Signature</p></div>
                <div class="border-t border-slate-300 pt-2 text-right"><p class="font-bold text-slate-700">Client Representative</p></div>
            </div>
        </div>

        <div class="px-8 py-4 border-t border-slate-200 bg-slate-50 flex items-center justify-between text-[11px] text-slate-500 font-medium">
            <span>IT Investment Recoveries &bull; Compliance &amp; Chain-of-Custody</span>
            <span>{{ $filters['start_date'] }} – {{ $filters['end_date'] }}</span>
        </div>
    </div>
</body>
</html>
