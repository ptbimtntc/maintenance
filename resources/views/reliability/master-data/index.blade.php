<x-app-layout>
    <x-slot name="header">Reliability — Master Data PM Motor Vacuum</x-slot>

    <div class="space-y-4">
        @if (session('status'))
            <div class="rounded-md bg-success-50 px-4 py-3 text-sm text-success-800">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="rounded-md bg-danger-50 px-4 py-3 text-sm text-danger-800">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Navigation Tabs --}}
        <div class="flex flex-wrap items-center gap-2 border-b border-neutral-200 pb-2">
            <a href="{{ route('reliability.master-data.index', ['tab' => 'checklist']) }}"
               class="rounded-md px-3.5 py-2 text-sm font-medium {{ $tab === 'checklist' ? 'bg-brand-600 text-white' : 'bg-white text-neutral-700 border border-neutral-200 hover:bg-neutral-50' }}">
                A. Master Checklist PM ({{ $checklistItems->count() }})
            </a>
            <a href="{{ route('reliability.master-data.index', ['tab' => 'parts']) }}"
               class="rounded-md px-3.5 py-2 text-sm font-medium {{ $tab === 'parts' ? 'bg-brand-600 text-white' : 'bg-white text-neutral-700 border border-neutral-200 hover:bg-neutral-50' }}">
                B. Master Part &amp; Harga ({{ $parts->count() }})
            </a>
            <a href="{{ route('reliability.master-data.index', ['tab' => 'retention']) }}"
               class="rounded-md px-3.5 py-2 text-sm font-medium {{ $tab === 'retention' ? 'bg-brand-600 text-white' : 'bg-white text-neutral-700 border border-neutral-200 hover:bg-neutral-50' }}">
                C. Pengaturan Retensi Checklist
            </a>
        </div>

        {{-- TAB A: Master Checklist PM --}}
        @if ($tab === 'checklist')
            <div class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-neutral-200 bg-white p-4 shadow-xs">
                    <div>
                        <h2 class="text-sm font-semibold text-neutral-900">Import Checklist PM (Excel / CSV)</h2>
                        <p class="text-xs text-neutral-500">Perubahan master checklist hanya berlaku untuk transaksi PM berikutnya dan tidak mengubah histori transaksi lama.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('reliability.master-data.checklist.export') }}" class="inline-flex items-center rounded-md border border-neutral-300 bg-white px-3.5 py-2 text-sm font-medium text-neutral-700 shadow-xs hover:bg-neutral-50">Export Checklist XLSX</a>
                    <form method="POST" action="{{ route('reliability.master-data.checklist.import') }}" enctype="multipart/form-data">
                        @csrf
                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border border-neutral-300 bg-white px-3.5 py-2 text-sm font-medium text-neutral-700 shadow-xs hover:bg-neutral-50">
                            Import Checklist XLSX/CSV
                            <input type="file" name="file" accept=".xlsx,.csv,.txt" class="hidden" onchange="this.form.requestSubmit()">
                        </label>
                    </form>
                    </div>
                </div>

                {{-- Add Item Form --}}
                <form method="POST" action="{{ route('reliability.master-data.checklist.store') }}" class="rounded-lg border border-neutral-200 bg-white p-4 shadow-xs">
                    @csrf
                    <h3 class="mb-3 text-sm font-semibold text-neutral-900">Tambah Item Checklist</h3>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-6 sm:items-end">
                        <div>
                            <x-input-label for="section" value="Pos / Bagian" />
                            <x-text-input id="section" name="section" type="text" class="mt-1 block w-full text-sm" placeholder="Motor / Vacuum Pump" required />
                        </div>
                        <div class="sm:col-span-2">
                            <x-input-label for="item_name" value="Item" />
                            <x-text-input id="item_name" name="item_name" type="text" class="mt-1 block w-full text-sm" required />
                        </div>
                        <div class="sm:col-span-2">
                            <x-input-label for="standard" value="Specification" />
                            <x-text-input id="standard" name="standard" type="text" class="mt-1 block w-full text-sm" />
                        </div>
                        <div>
                            <x-primary-button type="submit" class="w-full justify-center">Tambah</x-primary-button>
                        </div>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-4 text-xs text-neutral-700">
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="has_clean" value="1" class="rounded border-neutral-300"> Clean</label>
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="has_check" value="1" checked class="rounded border-neutral-300"> Check</label>
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="has_lub" value="1" class="rounded border-neutral-300"> Lub.</label>
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="has_repl" value="1" class="rounded border-neutral-300"> Repl</label>
                    </div>
                </form>

                {{-- Checklist Table --}}
                <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white shadow-md">
                    <table class="min-w-full divide-y divide-neutral-200 text-sm">
                        <thead class="bg-neutral-50 text-left text-xs font-semibold uppercase text-neutral-500">
                            <tr>
                                <th class="px-3 py-2">Urutan</th>
                                <th class="px-3 py-2">Pos</th>
                                <th class="px-3 py-2">Item</th>
                                <th class="px-3 py-2">Specification</th>
                                <th class="px-3 py-2 text-center">Clean</th>
                                <th class="px-3 py-2 text-center">Check</th>
                                <th class="px-3 py-2 text-center">Lub.</th>
                                <th class="px-3 py-2 text-center">Repl</th>
                                <th class="px-3 py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            @forelse ($checklistItems as $item)
                                <tr class="hover:bg-neutral-50">
                                    <form method="POST" action="{{ route('reliability.master-data.checklist.update', $item) }}">
                                        @csrf @method('PUT')
                                        <td class="px-3 py-2">
                                            <input type="number" name="sort_order" value="{{ $item->sort_order }}" class="w-16 rounded border-neutral-300 text-xs">
                                        </td>
                                        <td class="px-3 py-2">
                                            <input type="text" name="section" value="{{ $item->section }}" class="w-28 rounded border-neutral-300 text-xs" required>
                                        </td>
                                        <td class="px-3 py-2">
                                            <input type="text" name="item_name" value="{{ $item->item_name }}" class="w-44 rounded border-neutral-300 text-xs font-medium" required>
                                        </td>
                                        <td class="px-3 py-2">
                                            <input type="text" name="standard" value="{{ $item->standard }}" class="w-60 rounded border-neutral-300 text-xs">
                                        </td>
                                        <td class="px-3 py-2 text-center"><input type="checkbox" name="has_clean" value="1" @checked($item->has_clean) class="rounded border-neutral-300"></td>
                                        <td class="px-3 py-2 text-center"><input type="checkbox" name="has_check" value="1" @checked($item->has_check) class="rounded border-neutral-300"></td>
                                        <td class="px-3 py-2 text-center"><input type="checkbox" name="has_lub" value="1" @checked($item->has_lub) class="rounded border-neutral-300"></td>
                                        <td class="px-3 py-2 text-center"><input type="checkbox" name="has_repl" value="1" @checked($item->has_repl) class="rounded border-neutral-300"></td>
                                        <td class="px-3 py-2 text-right whitespace-nowrap">
                                            <button type="submit" class="rounded bg-brand-50 px-2 py-1 text-xs font-medium text-brand-700 hover:bg-brand-100">Simpan</button>
                                    </form>
                                            <form method="POST" action="{{ route('reliability.master-data.checklist.destroy', $item) }}" class="inline" data-confirm="Hapus item checklist ini?">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="rounded bg-danger-50 px-2 py-1 text-xs font-medium text-danger-700 hover:bg-danger-100">Hapus</button>
                                            </form>
                                        </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="px-3 py-8 text-center text-neutral-500">Belum ada item checklist.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- TAB B: Master Part & Harga --}}
        @if ($tab === 'parts')
            <div class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-neutral-200 bg-white p-4 shadow-xs">
                    <div>
                        <h2 class="text-sm font-semibold text-neutral-900">Import Database Part &amp; Harga (Excel / CSV)</h2>
                        <p class="text-xs text-neutral-500">Perubahan harga berlaku untuk transaksi PM berikutnya. Histori biaya transaksi lama tetap menggunakan harga saat transaksi dilakukan.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('reliability.master-data.parts.export') }}" class="inline-flex items-center rounded-md border border-neutral-300 bg-white px-3.5 py-2 text-sm font-medium text-neutral-700 shadow-xs hover:bg-neutral-50">Export Part XLSX</a>
                    <form method="POST" action="{{ route('reliability.master-data.parts.import') }}" enctype="multipart/form-data">
                        @csrf
                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border border-neutral-300 bg-white px-3.5 py-2 text-sm font-medium text-neutral-700 shadow-xs hover:bg-neutral-50">
                            Import Part XLSX/CSV
                            <input type="file" name="file" accept=".xlsx,.csv,.txt" class="hidden" onchange="this.form.requestSubmit()">
                        </label>
                    </form>
                    </div>
                </div>

                {{-- Add Part Form --}}
                <form method="POST" action="{{ route('reliability.master-data.parts.store') }}" class="rounded-lg border border-neutral-200 bg-white p-4 shadow-xs">
                    @csrf
                    <h3 class="mb-3 text-sm font-semibold text-neutral-900">Tambah Part Baru</h3>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-5 sm:items-end">
                        <div>
                            <x-input-label for="part_code" value="Kode Part" />
                            <x-text-input id="part_code" name="part_code" type="text" class="mt-1 block w-full text-sm" />
                        </div>
                        <div class="sm:col-span-2">
                            <x-input-label for="part_name" value="Nama Part" />
                            <x-text-input id="part_name" name="part_name" type="text" class="mt-1 block w-full text-sm" required />
                        </div>
                        <div>
                            <x-input-label for="unit_price" value="Unit Price" />
                            <x-text-input id="unit_price" name="unit_price" type="number" step="0.01" min="0" class="mt-1 block w-full text-sm" required />
                        </div>
                        <div>
                            <x-primary-button type="submit" class="w-full justify-center">Tambah Part</x-primary-button>
                        </div>
                    </div>
                </form>

                {{-- Parts Table --}}
                <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white shadow-md">
                    <table class="min-w-full divide-y divide-neutral-200 text-sm">
                        <thead class="bg-neutral-50 text-left text-xs font-semibold uppercase text-neutral-500">
                            <tr>
                                <th class="px-3 py-2">Kode Part</th>
                                <th class="px-3 py-2">Nama Part</th>
                                <th class="px-3 py-2">Unit</th>
                                <th class="px-3 py-2">Unit Price</th>
                                <th class="px-3 py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            @forelse ($parts as $part)
                                <tr class="hover:bg-neutral-50">
                                    <form method="POST" action="{{ route('reliability.master-data.parts.update', $part) }}">
                                        @csrf @method('PUT')
                                        <td class="px-3 py-2">
                                            <input type="text" name="part_code" value="{{ $part->part_code }}" class="w-28 rounded border-neutral-300 text-xs">
                                        </td>
                                        <td class="px-3 py-2">
                                            <input type="text" name="part_name" value="{{ $part->part_name }}" class="w-72 rounded border-neutral-300 text-xs font-medium" required>
                                        </td>
                                        <td class="px-3 py-2">
                                            <input type="text" name="unit" value="{{ $part->unit }}" class="w-20 rounded border-neutral-300 text-xs" placeholder="pcs">
                                        </td>
                                        <td class="px-3 py-2">
                                            <input type="number" step="0.01" min="0" name="unit_price" value="{{ $part->unit_price }}" class="w-28 rounded border-neutral-300 text-xs text-right" required>
                                        </td>
                                        <td class="px-3 py-2 text-right whitespace-nowrap">
                                            <button type="submit" class="rounded bg-brand-50 px-2 py-1 text-xs font-medium text-brand-700 hover:bg-brand-100">Simpan</button>
                                    </form>
                                            <form method="POST" action="{{ route('reliability.master-data.parts.destroy', $part) }}" class="inline" data-confirm="Hapus part ini?">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="rounded bg-danger-50 px-2 py-1 text-xs font-medium text-danger-700 hover:bg-danger-100">Hapus</button>
                                            </form>
                                        </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-3 py-8 text-center text-neutral-500">Belum ada master part.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- TAB C: Pengaturan Retensi Checklist --}}
        @if ($tab === 'retention')
            <div class="space-y-4">
                <div class="max-w-2xl rounded-lg border border-neutral-200 bg-white p-6 shadow-md">
                    <h2 class="mb-1 text-base font-semibold text-neutral-900">Parameter Masa Penyimpanan Checklist</h2>
                    <p class="mb-4 text-xs text-neutral-500">Default masa penyimpanan histori checklist adalah 365 hari (1 tahun). Data yang melewati masa retensi diprioritaskan untuk diarsipkan terlebih dahulu sebelum dihapus agar tetap dapat dipulihkan.</p>

                    <form method="POST" action="{{ route('reliability.master-data.retention.update') }}" class="flex flex-wrap items-end gap-3">
                        @csrf @method('PUT')
                        <div>
                            <x-input-label for="retention_days" value="Masa Penyimpanan (Hari)" />
                            <x-text-input id="retention_days" name="retention_days" type="number" min="1" max="3650" value="{{ old('retention_days', $retentionDays) }}" class="mt-1 w-40" required />
                        </div>
                        <x-primary-button type="submit">Simpan Retensi</x-primary-button>
                    </form>

                    <div class="mt-6 grid grid-cols-1 gap-3 border-t border-neutral-200 pt-4 sm:grid-cols-2">
                        <div class="rounded-md border border-amber-200 bg-amber-50 p-3">
                            <p class="text-xs font-semibold text-amber-800">Siap Diarsipkan (&gt; {{ $retentionDays }} hari): {{ $expiredUnarchivedCount }} transaksi</p>
                            <form method="POST" action="{{ route('reliability.master-data.retention.archive') }}" class="mt-2">
                                @csrf
                                <x-button type="submit" variant="secondary">1. Arsipkan Checklist Melewati Retensi</x-button>
                            </form>
                        </div>
                        <div class="rounded-md border border-danger-200 bg-danger-50 p-3">
                            <p class="text-xs font-semibold text-danger-800">Sudah Diarsipkan &amp; Siap Dihapus: {{ $archivedDeletableCount }} item</p>
                            <form method="POST" action="{{ route('reliability.master-data.retention.purge') }}" class="mt-2" data-confirm="Hapus detail checklist yang sudah diarsipkan? Arsip snapshot tetap tersimpan untuk pemulihan.">
                                @csrf
                                <x-button type="submit" variant="secondary">2. Hapus Detail Checklist Terarsip</x-button>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Archives Table --}}
                <div class="rounded-lg border border-neutral-200 bg-white p-6 shadow-md">
                    <h3 class="mb-3 text-base font-semibold text-neutral-900">Arsip Checklist (Dapat Dipulihkan)</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-neutral-200 text-sm">
                            <thead class="bg-neutral-50 text-left text-xs font-semibold uppercase text-neutral-500">
                                <tr>
                                    <th class="px-3 py-2">No. Motor</th>
                                    <th class="px-3 py-2">Order Number</th>
                                    <th class="px-3 py-2">Tanggal PM</th>
                                    <th class="px-3 py-2">Diarsipkan Pada</th>
                                    <th class="px-3 py-2">Status Detail</th>
                                    <th class="px-3 py-2 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @forelse ($archives as $arch)
                                    <tr>
                                        <td class="px-3 py-2 font-semibold">{{ $arch->motor_no }}</td>
                                        <td class="px-3 py-2">{{ $arch->order_number }}</td>
                                        <td class="px-3 py-2">{{ $arch->pm_date?->format('d M Y') ?? '-' }}</td>
                                        <td class="px-3 py-2">{{ $arch->archived_at?->format('d M Y H:i') }}</td>
                                        <td class="px-3 py-2">{{ $arch->purged_at ? 'Terhapus dari tabel aktif (Snapshot aman)' : 'Masih ada di tabel aktif' }}</td>
                                        <td class="px-3 py-2 text-right">
                                            <form method="POST" action="{{ route('reliability.master-data.retention.restore', $arch) }}">
                                                @csrf
                                                <button type="submit" class="rounded bg-success-50 px-2.5 py-1 text-xs font-medium text-success-700 hover:bg-success-100">Pulihkan (Restore)</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-3 py-6 text-center text-neutral-500">Belum ada arsip checklist.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
