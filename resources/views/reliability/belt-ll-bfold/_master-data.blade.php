<div class="space-y-4">
        <section class="glass-hero rounded-2xl p-5">
            <h1 class="text-xl font-bold text-neutral-900">Master Data · Belt LL BFOLD</h1>
            <p class="mt-1 text-sm text-neutral-600">Perubahan master hanya menjadi snapshot pada siklus berikutnya. Histori yang sudah dibuat tidak berubah.</p>
            <p class="mt-1 text-xs text-neutral-500">Data PM C&amp;B disimpan terpisah dari master mesin bersama dan master PM Motor Vacuum.</p>
        </section>

        <section class="glass-card space-y-4 rounded-2xl p-4 sm:p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                <h2 class="text-lg font-bold text-neutral-900">Master Database Mesin</h2>
                <p class="text-xs text-neutral-600">Standar tension boleh dikosongkan sampai tersedia dari SOP. Isi satuan sesuai sumber standar.</p>
                <p class="mt-1 text-xs text-neutral-500">Import memakai template dari Export. Baris dengan No. Mesin sama akan memperbarui master tersebut.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('reliability.belt-ll-bfold.master-data.machines.export') }}" class="glass-btn glass-btn--secondary rounded-lg px-3 py-2 text-sm font-semibold">Export XLSX</a>
                    <form method="POST" action="{{ route('reliability.belt-ll-bfold.master-data.machines.import.preview') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <input type="file" name="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required class="block max-w-56 text-xs">
                        <button type="submit" class="glass-btn glass-btn--secondary rounded-lg px-3 py-2 text-sm font-semibold">Preview Import</button>
                    </form>
                </div>
            </div>

            @if (! empty($machineImportPreview))
                <div class="rounded-xl border border-amber-300/70 bg-white/40 p-4">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="font-semibold text-neutral-900">Preview Import Master Mesin</h3>
                            <p class="text-xs text-neutral-600">Belum ada data yang disimpan. Baris tidak valid harus diperbaiki sebelum import dapat dikonfirmasi.</p>
                        </div>
                        <div class="flex gap-2">
                            <form method="POST" action="{{ route('reliability.belt-ll-bfold.master-data.machines.import.cancel') }}">@csrf<button class="glass-btn glass-btn--secondary rounded-lg px-3 py-2 text-sm">Batalkan</button></form>
                            @if (collect($machineImportPreview)->every(fn ($row) => empty($row['errors'])))
                                <form method="POST" action="{{ route('reliability.belt-ll-bfold.master-data.machines.import.confirm') }}">@csrf<button class="glass-btn glass-btn--primary rounded-lg px-3 py-2 text-sm font-semibold">Konfirmasi &amp; Simpan</button></form>
                            @endif
                        </div>
                    </div>
                    <div class="overflow-x-auto rounded-lg">
                        <table class="min-w-full divide-y divide-white/60 text-xs">
                            <thead class="bg-white/50 text-left font-semibold uppercase text-neutral-600">
                                <tr><th class="px-2 py-2">Baris</th><th class="px-2 py-2">Aksi</th><th class="px-2 py-2">No. Mesin</th><th class="px-2 py-2">Tipe</th><th class="px-2 py-2">Belt</th><th class="px-2 py-2">Satuan</th><th class="px-2 py-2">Standar 390H</th><th class="px-2 py-2">Standar 1400XPZ</th><th class="px-2 py-2">Standar 480H GB</th><th class="px-2 py-2">Standar 480H LL</th><th class="px-2 py-2">Validasi</th></tr>
                            </thead>
                            <tbody class="divide-y divide-white/50">
                                @foreach ($machineImportPreview as $row)
                                    <tr class="{{ empty($row['errors']) ? '' : 'bg-danger-50/70' }}">
                                        <td class="px-2 py-2">{{ $row['row'] }}</td><td class="px-2 py-2 font-semibold">{{ $row['action'] }}</td>
                                        <td class="px-2 py-2">{{ $row['machine_no'] ?: '—' }}</td><td class="px-2 py-2">{{ $row['machine_type'] ?: '—' }}</td>
                                        <td class="px-2 py-2">{{ $row['belt_used'] ?: '—' }}</td><td class="px-2 py-2">{{ $row['tension_unit'] ?: '—' }}</td>
                                        <td class="px-2 py-2">{{ $row['tension_390h'] ?? '—' }}</td><td class="px-2 py-2">{{ $row['tension_1400xpz'] ?? '—' }}</td>
                                        <td class="px-2 py-2">{{ $row['tension_480h_gb'] ?? '—' }}</td><td class="px-2 py-2">{{ $row['tension_480h_ll'] ?? '—' }}</td>
                                        <td class="px-2 py-2 {{ empty($row['errors']) ? 'text-success-700' : 'text-danger-700' }}">{{ empty($row['errors']) ? 'Valid' : implode(' ', $row['errors']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('reliability.belt-ll-bfold.master-data.machines.store') }}" class="grid gap-3 rounded-xl bg-white/35 p-3 sm:grid-cols-2 lg:grid-cols-4">
                @csrf
                <div><label class="mb-1 block text-xs font-medium text-neutral-600">No. Mesin</label><input name="machine_no" required maxlength="50" value="{{ old('machine_no') }}" class="w-full rounded-lg text-sm"></div>
                <div><label class="mb-1 block text-xs font-medium text-neutral-600">Tipe Mesin</label><input name="machine_type" required maxlength="50" value="{{ old('machine_type') }}" class="w-full rounded-lg text-sm"></div>
                <div><label class="mb-1 block text-xs font-medium text-neutral-600">Belt yang digunakan</label><input name="belt_used" maxlength="50" value="{{ old('belt_used') }}" class="w-full rounded-lg text-sm" placeholder="390H / 1400XPZ / lainnya"></div>
                <div><label class="mb-1 block text-xs font-medium text-neutral-600">Satuan frekuensi</label><input name="tension_unit" maxlength="20" value="{{ old('tension_unit') }}" class="w-full rounded-lg text-sm" placeholder="Isi sesuai SOP"></div>
                @foreach (['tension_390h' => 'Standar 390H', 'tension_1400xpz' => 'Standar 1400XPZ', 'tension_480h_gb' => 'Standar 480H GB', 'tension_480h_ll' => 'Standar 480H LL'] as $field => $label)
                    <div><label class="mb-1 block text-xs font-medium text-neutral-600">{{ $label }}</label><input name="{{ $field }}" type="number" min="0" step="any" inputmode="decimal" value="{{ old($field) }}" class="w-full rounded-lg text-sm" placeholder="Belum tersedia"></div>
                @endforeach
                <div class="flex items-end"><button type="submit" class="glass-btn glass-btn--primary w-full rounded-lg px-4 py-2 text-sm font-semibold">Tambah Mesin</button></div>
            </form>

            <div class="overflow-x-auto rounded-xl border border-white/70">
                <table class="min-w-full divide-y divide-white/60 text-xs">
                    <thead class="bg-white/40 text-left font-semibold uppercase text-neutral-600">
                        <tr><th class="px-3 py-2">No. Mesin</th><th class="px-3 py-2">Tipe</th><th class="px-3 py-2">Belt</th><th class="px-3 py-2">Satuan</th><th class="px-3 py-2">390H</th><th class="px-3 py-2">1400XPZ</th><th class="px-3 py-2">480H GB</th><th class="px-3 py-2">480H LL</th><th class="px-3 py-2">Aksi</th></tr>
                    </thead>
                    <tbody class="divide-y divide-white/50">
                        @forelse ($machines as $machine)
                            <tr>
                                @foreach (['machine_no' => 'text', 'machine_type' => 'text', 'belt_used' => 'text', 'tension_unit' => 'text', 'tension_390h' => 'number', 'tension_1400xpz' => 'number', 'tension_480h_gb' => 'number', 'tension_480h_ll' => 'number'] as $field => $type)
                                    <td class="px-2 py-2">
                                        @if ($field === 'machine_no')
                                            <form id="machine-{{ $machine->id }}" method="POST" action="{{ route('reliability.belt-ll-bfold.master-data.machines.update', $machine) }}" class="hidden">@csrf @method('PUT')</form>
                                        @endif
                                        <input form="machine-{{ $machine->id }}" name="{{ $field }}" type="{{ $type }}" @if($type === 'number') min="0" step="any" inputmode="decimal" @endif value="{{ $machine->{$field} }}" class="w-28 rounded-md text-xs">
                                    </td>
                                @endforeach
                                <td class="whitespace-nowrap px-2 py-2">
                                    <button form="machine-{{ $machine->id }}" type="submit" class="glass-btn glass-btn--secondary rounded-md px-2 py-1 font-semibold">Simpan</button>
                                    <form method="POST" action="{{ route('reliability.belt-ll-bfold.master-data.machines.destroy', $machine) }}" class="inline" data-confirm="Hapus mesin dari master aktif? Histori siklus yang sudah dibuat tetap ada.">@csrf @method('DELETE')<button class="rounded-md bg-danger-50/80 px-2 py-1 font-semibold text-danger-700">Hapus</button></form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="px-3 py-8 text-center text-neutral-500">Belum ada mesin. Tambahkan mesin sebelum siklus dimulai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="glass-card space-y-4 rounded-2xl p-4 sm:p-5">
            <div>
                <h2 class="text-lg font-bold text-neutral-900">Master Item Inspeksi</h2>
                <p class="text-xs text-neutral-600">Opsi dropdown satu per baris. Item baru atau perubahan akan dipakai saat siklus berikutnya dibuat.</p>
            </div>
            <form method="POST" action="{{ route('reliability.belt-ll-bfold.master-data.items.store') }}" class="grid gap-3 rounded-xl bg-white/35 p-3 md:grid-cols-3">
                @csrf
                <div><label class="mb-1 block text-xs font-medium text-neutral-600">Kode unik</label><input name="code" required maxlength="60" class="w-full rounded-lg text-sm"></div>
                <div><label class="mb-1 block text-xs font-medium text-neutral-600">Bagian</label><input name="section" required maxlength="100" class="w-full rounded-lg text-sm"></div>
                <div><label class="mb-1 block text-xs font-medium text-neutral-600">Nama item</label><input name="label" required maxlength="255" class="w-full rounded-lg text-sm"></div>
                <div><label class="mb-1 block text-xs font-medium text-neutral-600">Jenis input</label><select name="input_type" class="w-full rounded-lg text-sm"><option value="select">Dropdown</option><option value="number">Angka</option></select></div>
                <div><label class="mb-1 block text-xs font-medium text-neutral-600">Urutan</label><input name="sort_order" type="number" min="0" value="100" required class="w-full rounded-lg text-sm"></div>
                <div><label class="mb-1 block text-xs font-medium text-neutral-600">Standar / keterangan</label><input name="standard" class="w-full rounded-lg text-sm"></div>
                <div class="md:col-span-2"><label class="mb-1 block text-xs font-medium text-neutral-600">Opsi dropdown</label><textarea name="options_text" rows="3" class="w-full rounded-lg text-sm" placeholder="Satu opsi per baris (wajib untuk dropdown)"></textarea></div>
                <div class="flex items-end"><button type="submit" class="glass-btn glass-btn--primary w-full rounded-lg px-4 py-2 text-sm font-semibold">Tambah Item</button></div>
            </form>

            <div class="space-y-3">
                @foreach ($items as $item)
                    <article class="rounded-xl border border-white/70 bg-white/30 p-3">
                        <form id="item-{{ $item->id }}" method="POST" action="{{ route('reliability.belt-ll-bfold.master-data.items.update', $item) }}">@csrf @method('PUT')</form>
                        <div class="grid gap-2 md:grid-cols-4">
                            <div><label class="mb-1 block text-[11px] text-neutral-600">Kode</label><input form="item-{{ $item->id }}" name="code" value="{{ $item->code }}" class="w-full rounded-md text-xs"></div>
                            <div><label class="mb-1 block text-[11px] text-neutral-600">Bagian</label><input form="item-{{ $item->id }}" name="section" value="{{ $item->section }}" class="w-full rounded-md text-xs"></div>
                            <div><label class="mb-1 block text-[11px] text-neutral-600">Nama</label><input form="item-{{ $item->id }}" name="label" value="{{ $item->label }}" class="w-full rounded-md text-xs"></div>
                            <div><label class="mb-1 block text-[11px] text-neutral-600">Jenis input</label><select form="item-{{ $item->id }}" name="input_type" class="w-full rounded-md text-xs"><option value="select" @selected($item->input_type === 'select')>Dropdown</option><option value="number" @selected($item->input_type === 'number')>Angka</option></select></div>
                            <div><label class="mb-1 block text-[11px] text-neutral-600">Urutan</label><input form="item-{{ $item->id }}" name="sort_order" type="number" min="0" value="{{ $item->sort_order }}" class="w-full rounded-md text-xs"></div>
                            <div><label class="mb-1 block text-[11px] text-neutral-600">Standar / keterangan</label><input form="item-{{ $item->id }}" name="standard" value="{{ $item->standard }}" class="w-full rounded-md text-xs"></div>
                            <div><label class="mb-1 block text-[11px] text-neutral-600">Opsi dropdown (satu per baris)</label><textarea form="item-{{ $item->id }}" name="options_text" rows="3" class="w-full rounded-md text-xs">{{ implode("\n", $item->options ?? []) }}</textarea></div>
                            <div class="flex flex-wrap items-end gap-2">
                                <label class="flex items-center gap-1 text-xs"><input form="item-{{ $item->id }}" type="checkbox" name="is_active" value="1" @checked($item->is_active)> Aktif</label>
                                <button form="item-{{ $item->id }}" class="glass-btn glass-btn--secondary rounded-md px-2 py-1 text-xs font-semibold">Simpan</button>
                                <form method="POST" action="{{ route('reliability.belt-ll-bfold.master-data.items.destroy', $item) }}" data-confirm="Hapus item dari siklus mendatang? Snapshot histori tetap ada.">@csrf @method('DELETE')<button class="rounded-md bg-danger-50/80 px-2 py-1 text-xs font-semibold text-danger-700">Hapus</button></form>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
</div>
