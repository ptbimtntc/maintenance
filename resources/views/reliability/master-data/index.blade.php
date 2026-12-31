<x-app-layout>
    <x-slot name="header">Reliability — Master Data</x-slot>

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
            <a href="{{ route('reliability.master-data.index', ['tab' => 'motors']) }}"
               class="rounded-md px-3.5 py-2 text-sm font-medium {{ $tab === 'motors' ? 'bg-brand-600 text-white' : 'bg-white text-neutral-700 border border-neutral-200 hover:bg-neutral-50' }}">
                A. Master Database Motor Vacuum ({{ $motors->count() }})
            </a>
            <a href="{{ route('reliability.master-data.index', ['tab' => 'checklist']) }}"
               class="rounded-md px-3.5 py-2 text-sm font-medium {{ $tab === 'checklist' ? 'bg-brand-600 text-white' : 'bg-white text-neutral-700 border border-neutral-200 hover:bg-neutral-50' }}">
                B. Master Checklist PM ({{ $checklistItems->count() }})
            </a>
            <a href="{{ route('reliability.master-data.index', ['tab' => 'parts']) }}"
               class="rounded-md px-3.5 py-2 text-sm font-medium {{ $tab === 'parts' ? 'bg-brand-600 text-white' : 'bg-white text-neutral-700 border border-neutral-200 hover:bg-neutral-50' }}">
                C. Master Part &amp; Harga ({{ $parts->count() }})
            </a>
            <a href="{{ route('reliability.master-data.index', ['tab' => 'retention']) }}"
               class="rounded-md px-3.5 py-2 text-sm font-medium {{ $tab === 'retention' ? 'bg-brand-600 text-white' : 'bg-white text-neutral-700 border border-neutral-200 hover:bg-neutral-50' }}">
                D. Pengaturan Retensi Checklist
            </a>
            <a href="{{ route('reliability.master-data.index', ['tab' => 'belt-bfold']) }}"
               class="rounded-md px-3.5 py-2 text-sm font-medium {{ $tab === 'belt-bfold' ? 'bg-brand-600 text-white' : 'bg-white text-neutral-700 border border-neutral-200 hover:bg-neutral-50' }}">
                E. PM C&amp;B Inspection
            </a>
        </div>

        {{-- TAB A: Master Database Motor Vacuum --}}
        @if ($tab === 'motors')
            <div class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-neutral-200 bg-white p-4 shadow-xs">
                    <div>
                        <h2 class="text-sm font-semibold text-neutral-900">Master Database Motor Vacuum Excel</h2>
                        <p class="text-xs text-neutral-500">Export seluruh data atau import massal. Import menampilkan preview sebelum disimpan.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('reliability.master-data.motors.export') }}" class="inline-flex items-center rounded-md border border-neutral-300 bg-white px-3.5 py-2 text-sm font-medium text-neutral-700 shadow-xs hover:bg-neutral-50">Export Motor XLSX</a>
                        <form method="POST" action="{{ route('reliability.master-data.motors.import.preview') }}" enctype="multipart/form-data" class="flex items-center gap-2">
                            @csrf
                            <input type="file" name="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" class="block max-w-56 text-xs" required>
                            <x-primary-button type="submit">Preview Import XLSX</x-primary-button>
                        </form>
                    </div>
                </div>

                @if (! empty($motorImportPreview))
                    <div class="rounded-lg border border-amber-200 bg-white p-4 shadow-xs">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-sm font-semibold text-neutral-900">Preview Import Motor Vacuum</h2>
                                <p class="text-xs text-neutral-500">Pastikan seluruh baris valid sebelum menyimpan. Tidak ada data yang diubah pada tahap preview.</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <form method="POST" action="{{ route('reliability.master-data.motors.import.cancel') }}">
                                    @csrf
                                    <button type="submit" class="rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-700">Batalkan</button>
                                </form>
                                @if (collect($motorImportPreview)->every(fn ($row) => empty($row['errors'])))
                                    <form method="POST" action="{{ route('reliability.master-data.motors.import.confirm') }}">
                                        @csrf
                                        <x-primary-button type="submit">Konfirmasi &amp; Simpan</x-primary-button>
                                    </form>
                                @endif
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-neutral-200 text-xs">
                                <thead class="bg-neutral-50 text-left font-semibold uppercase text-neutral-500">
                                    <tr>
                                        <th class="px-2 py-2">Baris</th>
                                        <th class="px-2 py-2">Aksi</th>
                                        <th class="px-2 py-2">No. Motor</th>
                                        <th class="px-2 py-2">Lokasi</th>
                                        <th class="px-2 py-2">Status</th>
                                        <th class="px-2 py-2">Last PM</th>
                                        <th class="px-2 py-2">Next PM</th>
                                        <th class="px-2 py-2">Validasi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-neutral-100">
                                    @foreach ($motorImportPreview as $row)
                                        <tr class="{{ empty($row['errors']) ? '' : 'bg-danger-50' }}">
                                            <td class="px-2 py-2">{{ $row['row'] }}</td>
                                            <td class="px-2 py-2 font-semibold">{{ $row['action'] }}</td>
                                            <td class="px-2 py-2">{{ $row['motor_no'] ?: '-' }}</td>
                                            <td class="px-2 py-2">{{ $row['machine_no'] ?: '-' }}</td>
                                            <td class="px-2 py-2">{{ $row['status'] ?: '-' }}</td>
                                            <td class="px-2 py-2">{{ $row['last_pm_date'] ?: '-' }}</td>
                                            <td class="px-2 py-2">{{ $row['next_pm_date'] ?: '-' }}</td>
                                            <td class="px-2 py-2 {{ empty($row['errors']) ? 'text-success-700' : 'text-danger-700' }}">
                                                {{ empty($row['errors']) ? 'Valid' : implode(' ', $row['errors']) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('reliability.master-data.motors.store') }}" class="rounded-lg border border-neutral-200 bg-white p-4 shadow-xs">
                    @csrf
                    <h2 class="mb-3 text-sm font-semibold text-neutral-900">Tambah Motor Vacuum</h2>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-5 sm:items-end">
                        <div>
                            <x-input-label for="motor_no" value="No. Motor Vacuum" />
                            <x-text-input id="motor_no" name="motor_no" type="text" class="mt-1 w-full text-sm" value="{{ old('motor_no') }}" required />
                        </div>
                        <div>
                            <x-input-label for="machine_no" value="Lokasi Pemasangan" />
                            <x-text-input id="machine_no" name="machine_no" type="text" class="mt-1 w-full text-sm" value="{{ old('machine_no') }}" placeholder="9534 / SPARE 1" />
                        </div>
                        <div>
                            <x-input-label for="status" value="Status Motor" />
                            <select id="status" name="status" class="mt-1 w-full rounded-md border-neutral-300 text-sm" required>
                                @foreach (\App\Models\VacuumMotor::STATUSES as $status)
                                    <option value="{{ $status }}" @selected(old('status') === $status)>{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="last_pm_date" value="Last PM Date" />
                            <x-text-input id="last_pm_date" name="last_pm_date" type="date" class="mt-1 w-full text-sm" value="{{ old('last_pm_date') }}" />
                        </div>
                        <div>
                            <x-primary-button type="submit" class="w-full justify-center">Tambah Motor</x-primary-button>
                        </div>
                    </div>
                </form>

                <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white shadow-md">
                    <table class="min-w-full divide-y divide-neutral-200 text-sm">
                        <thead class="bg-neutral-50 text-left text-xs font-semibold uppercase text-neutral-500">
                            <tr>
                                <th class="px-3 py-2">No. Motor Vacuum</th>
                                <th class="px-3 py-2">Lokasi Pemasangan</th>
                                <th class="px-3 py-2">Status Motor</th>
                                <th class="px-3 py-2">Last PM Date</th>
                                <th class="px-3 py-2">Next PM Date</th>
                                <th class="px-3 py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            @forelse ($motors as $motor)
                                <tr>
                                    <form method="POST" action="{{ route('reliability.master-data.motors.update', $motor) }}">
                                        @csrf @method('PUT')
                                        <td class="px-3 py-2"><input type="text" name="motor_no" value="{{ $motor->motor_no }}" class="w-32 rounded border-neutral-300 text-xs" required></td>
                                        <td class="px-3 py-2"><input type="text" name="machine_no" value="{{ $motor->machine_no }}" class="w-32 rounded border-neutral-300 text-xs"></td>
                                        <td class="px-3 py-2">
                                            <select name="status" class="rounded border-neutral-300 text-xs">
                                                @foreach (\App\Models\VacuumMotor::STATUSES as $status)
                                                    <option value="{{ $status }}" @selected($motor->status === $status)>{{ $status }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="px-3 py-2"><input type="date" name="last_pm_date" value="{{ $motor->last_pm_date?->toDateString() }}" class="rounded border-neutral-300 text-xs"></td>
                                        <td class="px-3 py-2"><input type="date" name="next_pm_date" value="{{ $motor->next_pm_date?->toDateString() }}" class="rounded border-neutral-300 text-xs"></td>
                                        <td class="px-3 py-2 text-right whitespace-nowrap">
                                            <button type="submit" class="rounded bg-brand-50 px-2 py-1 text-xs font-medium text-brand-700">Simpan</button>
                                    </form>
                                            <form method="POST" action="{{ route('reliability.master-data.motors.destroy', $motor) }}" class="inline" data-confirm="Hapus motor tanpa histori? Motor dengan histori tidak boleh dihapus.">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="rounded bg-danger-50 px-2 py-1 text-xs font-medium text-danger-700">Hapus</button>
                                            </form>
                                        </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-3 py-8 text-center text-neutral-500">Belum ada data motor vacuum.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- TAB B: Master Checklist PM --}}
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

        {{-- TAB E: PM C&B Inspection --}}
        @if ($tab === 'belt-bfold')
            @include('reliability.belt-ll-bfold._master-data', [
                'machines' => $beltLlBfoldMachines,
                'items' => $beltLlBfoldItems,
                'machineImportPreview' => $beltLlBfoldMachineImportPreview,
            ])
        @endif
    </div>
</x-app-layout>
