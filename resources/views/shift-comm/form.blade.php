@php
$isEdit = $comm !== null;
$value = fn ($field) => old($field, $isEdit ? ($field === 'comm_date' ? $comm->comm_date->toDateString() : $comm->{$field}) : ($defaults[$field] ?? null));
$torsion = old('is_torsion_shaft', $isEdit && $comm->is_torsion_shaft !== null ? (int) $comm->is_torsion_shaft : null);
$input = 'mt-1 block w-full rounded-md border-neutral-300 text-sm';
@endphp

<x-app-layout>
    <x-slot name="header">{{ $isEdit ? 'Edit Shift Comm '.$comm->comm_number : 'New Shift Comm' }}</x-slot>

    <div class="max-w-3xl rounded-lg border border-neutral-200 bg-white p-6 shadow-md">
        <form method="POST" action="{{ $isEdit ? route('shift-comm.update', $comm) : route('shift-comm.store') }}" class="space-y-4">
            @csrf
            @if ($isEdit) @method('PUT') @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                <div>
                    <x-input-label for="comm_number" value="ID" />
                    <input id="comm_number" type="text" value="{{ $isEdit ? $comm->comm_number : 'Assigned on save' }}" disabled class="{{ $input }} bg-neutral-50 text-neutral-500">
                </div>
                <div>
                    <x-input-label for="comm_date" value="Date" />
                    <input id="comm_date" type="date" name="comm_date" value="{{ $value('comm_date') }}" @required(! $isEdit) @disabled($isEdit) class="{{ $input }} @if ($isEdit) bg-neutral-50 text-neutral-500 @endif">
                    <x-input-error :messages="$errors->get('comm_date')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="shift" value="Shift" />
                    <select id="shift" name="shift" @disabled($isEdit) class="{{ $input }} @if ($isEdit) bg-neutral-50 text-neutral-500 @endif">
                        @foreach (\App\Models\ShiftComm::SHIFTS as $v => $label)
                            <option value="{{ $v }}" @selected($value('shift') == $v)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('shift')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="team" value="Team" />
                    <select id="team" name="team" required class="{{ $input }}">
                        <option value="">Select team</option>
                        @foreach (\App\Models\ShiftComm::TEAMS as $team)
                            <option value="{{ $team }}" @selected($value('team') === $team)>{{ $team }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('team')" class="mt-1" />
                </div>
            </div>
            @if ($isEdit)
                <p class="text-[11px] text-neutral-400">Date and shift are part of the ID, so they can't be changed after creation.</p>
            @endif

            <div x-data="{
                machineNo: @js((string) $value('machine_no')),
                machineType: @js((string) $value('machine_type')),
                catalog: @js($machineCatalog ?? []),
                rules: @js($machinePrefixRules ?? []),
                async updateType() {
                    const val = (this.machineNo || '').trim().toUpperCase();
                    if (!val) {
                        this.machineType = '';
                        return;
                    }
                    if (this.catalog[val]) {
                        this.machineType = this.catalog[val];
                        return;
                    }
                    for (const [prefix, type] of Object.entries(this.rules)) {
                        if (val.startsWith(prefix)) {
                            this.machineType = type;
                            return;
                        }
                    }
                    try {
                        const res = await fetch(`{{ route('shift-comm.machine-lookup') }}?no=${encodeURIComponent(val)}`);
                        if (res.ok) {
                            const data = await res.json();
                            if (data.machine_type) {
                                this.machineType = data.machine_type;
                                return;
                            }
                        }
                    } catch (e) {}
                    this.machineType = '';
                },
                prefillEnabled: @js(! $isEdit),
                prefilled: {},
                prefillNo: null,
                {{-- New entry only: copy the other fields from this machine's most recent entry. A field is only overwritten while it is empty or still holds the previous pre-fill, so the user's own typing is never lost. --}}
                async prefillFromLast() {
                    const val = (this.machineNo || '').trim().toUpperCase();
                    if (!this.prefillEnabled || !val || val === this.prefillNo) return;
                    this.prefillNo = val;
                    let last = null;
                    try {
                        const res = await fetch(`{{ route('shift-comm.machine-lookup') }}?prefill=1&no=${encodeURIComponent(val)}`);
                        if (res.ok) last = (await res.json()).last;
                    } catch (e) { return; }
                    const form = this.$root.closest('form');
                    {{-- The Torsion Shaft question (and its relay status) is left blank on purpose: the user must answer it fresh each time. --}}
                    const fields = ['problem', 'progress', 'construction', 'length_m', 'remark'];
                    for (const name of fields) {
                        const next = last && last[name] !== null && last[name] !== undefined ? String(last[name]) : '';
                        const el = form.querySelector(`[name=${name}]`);
                        if (!el) continue;
                        if (el.value !== '' && el.value !== (this.prefilled[name] ?? '')) continue;
                        el.value = next;
                        el.dispatchEvent(new Event('input', { bubbles: true }));
                        this.prefilled[name] = next;
                    }
                }
            }" x-init="if (!machineType && machineNo) updateType()" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="machine_no" value="Machine No." />
                    <input id="machine_no" type="text" name="machine_no" maxlength="50" required
                           list="machine-suggestions" autocomplete="off"
                           x-model="machineNo"
                           @input="updateType()"
                           @change="updateType(); prefillFromLast()"
                           @blur="updateType(); prefillFromLast()"
                           value="{{ $value('machine_no') }}"
                           class="{{ $input }}">
                    <datalist id="machine-suggestions">
                        @foreach ($machineSuggestions ?? [] as $machineSuggestion)
                            <option value="{{ $machineSuggestion }}"></option>
                        @endforeach
                    </datalist>
                    <x-input-error :messages="$errors->get('machine_no')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="machine_type" value="Machine Type" />
                    <input id="machine_type" type="text" name="machine_type" maxlength="50"
                           readonly
                           :value="machineType"
                           tabindex="-1"
                           placeholder="Otomatis terisi..."
                           class="{{ $input }} bg-neutral-100 text-neutral-600 cursor-not-allowed font-medium">
                    <x-input-error :messages="$errors->get('machine_type')" class="mt-1" />
                </div>
            </div>

            <div>
                <x-input-label for="problem" value="Problem" />
                <textarea id="problem" name="problem" rows="4" required maxlength="5000" class="{{ $input }}">{{ $value('problem') }}</textarea>
                <x-input-error :messages="$errors->get('problem')" class="mt-1" />
            </div>

            <div x-data="{ torsion: @js($torsion === null ? null : (string) $torsion) }" class="space-y-4">
            <div>
                <x-input-label value="Apakah problem berkaitan dengan Torsion Shaft?" />
                <div class="mt-1 flex items-center gap-6 text-sm">
                    <label class="inline-flex items-center gap-2"><input type="radio" name="is_torsion_shaft" value="1" x-model="torsion" required class="border-neutral-300 text-brand-600"> YA</label>
                    <label class="inline-flex items-center gap-2"><input type="radio" name="is_torsion_shaft" value="0" x-model="torsion" required class="border-neutral-300 text-brand-600"> TIDAK</label>
                </div>
                <x-input-error :messages="$errors->get('is_torsion_shaft')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="progress" value="Progress" />
                <textarea id="progress" name="progress" rows="4" maxlength="5000" class="{{ $input }}">{{ $value('progress') }}</textarea>
                <x-input-error :messages="$errors->get('progress')" class="mt-1" />
            </div>

            <div x-show="torsion === '1'" x-cloak>
                <x-input-label for="torsion_relay_status" value="Estafet Torsion Shaft" />
                <select id="torsion_relay_status" name="torsion_relay_status" :disabled="torsion !== '1'" :required="torsion === '1'" class="{{ $input }} sm:max-w-xs">
                    <option value="">Pilih status</option>
                    @foreach (\App\Models\ShiftComm::TORSION_RELAY_STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected(old('torsion_relay_status', $isEdit ? $comm->torsion_relay_status : null) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('torsion_relay_status')" class="mt-1" />
            </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <x-input-label for="construction" value="Construction" />
                    <input id="construction" type="text" name="construction" maxlength="150" list="construction-suggestions" autocomplete="off" value="{{ $value('construction') }}" class="{{ $input }}">
                    <datalist id="construction-suggestions">
                        @foreach ($constructions as $construction)
                            <option value="{{ $construction }}"></option>
                        @endforeach
                    </datalist>
                    <x-input-error :messages="$errors->get('construction')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="length_m" value="Length (m)" />
                    <input id="length_m" type="number" step="1" min="0" name="length_m" value="{{ $value('length_m') }}" class="{{ $input }}">
                    <x-input-error :messages="$errors->get('length_m')" class="mt-1" />
                </div>
            </div>

            <div>
                <x-input-label for="remark" value="Remark" />
                <textarea id="remark" name="remark" rows="3" maxlength="5000" class="{{ $input }}">{{ $value('remark') }}</textarea>
                <x-input-error :messages="$errors->get('remark')" class="mt-1" />
            </div>

            <div class="flex items-center gap-3 pt-2">
                <x-primary-button>{{ $isEdit ? 'Save changes' : 'Create' }}</x-primary-button>
                <a href="{{ $isEdit ? route('shift-comm.show', $comm) : route('shift-comm.index') }}" class="text-sm text-neutral-600 hover:underline">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>
