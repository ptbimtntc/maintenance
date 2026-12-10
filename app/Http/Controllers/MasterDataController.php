<?php

namespace App\Http\Controllers;

use App\Concerns\ExportsSpreadsheet;
use App\Concerns\FiltersByMultipleIds;
use App\Models\Setting;
use App\Models\ShiftComm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Generic CRUD for the simple "lookup" master data tables (departments,
 * positions, shifts, etc.) described in config/master_data.php. One
 * controller + one set of views instead of nine near-identical copies.
 */
class MasterDataController extends Controller
{
    use ExportsSpreadsheet;
    use FiltersByMultipleIds;

    /**
     * How the landing page groups the master data types. Any type not
     * listed here still shows up, under "Other", so a newly added entry
     * in config/master_data.php is never silently hidden.
     */
    private const LANDING_GROUPS = [
        'Organization Structure' => ['departments', 'divisions', 'maintenance-areas', 'maintenance-teams', 'business-units', 'locations'],
        'Positions & Employment' => ['positions', 'skill-positions', 'employment-types', 'employment-sources', 'employment-statuses', 'shifts'],
        'Skills & Competency' => ['skill-categories', 'skills', 'competency-levels'],
        'Training & Certification' => ['training-categories', 'training-types', 'training-providers', 'certificate-types'],
        'Machine & Equipment' => ['machines-cb', 'machines-wwd'],
        'Parameters & Configuration' => ['shift-comm-parameters'],
    ];

    private function isMachineType(string $type): bool
    {
        return in_array($type, ['machines-cb', 'machines-wwd'], true);
    }

    public function landing(): View
    {
        $types = Config::get('master_data');
        $types['shift-comm-parameters'] = [
            'label' => 'Shift Comm Parameters',
            'url' => route('organization.shift-comm-settings'),
            'badge' => ShiftComm::repeatWindowDays().' Hari',
        ];
        $groups = [];

        foreach (self::LANDING_GROUPS as $title => $slugs) {
            $items = collect($slugs)->filter(fn ($slug) => isset($types[$slug]))->mapWithKeys(fn ($slug) => [$slug => $types[$slug]]);

            if ($items->isNotEmpty()) {
                $groups[$title] = $items;
            }
        }

        $ungrouped = collect($types)->except(collect(self::LANDING_GROUPS)->flatten()->all());

        if ($ungrouped->isNotEmpty()) {
            $groups['Other'] = $ungrouped;
        }

        return view('organization.landing', ['groups' => $groups]);
    }

    public function shiftCommSettings(): View
    {
        return view('organization.shift-comm-settings', [
            'repeatWindowDays' => ShiftComm::repeatWindowDays(),
            'repeatThreshold' => ShiftComm::repeatThreshold(),
            'editGracePeriodHours' => ShiftComm::editGracePeriodHours(),
            'deleteGracePeriodHours' => ShiftComm::deleteGracePeriodHours(),
        ]);
    }

    public function updateShiftCommSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shift_comm_repeat_window_days' => ['required', 'integer', 'min:1', 'max:365'],
            'shift_comm_repeat_threshold' => ['required', 'integer', 'min:1', 'max:100'],
            'shift_comm_edit_grace_period_hours' => ['required', 'integer', 'min:1', 'max:8760'],
            'shift_comm_delete_grace_period_hours' => ['required', 'integer', 'min:1', 'max:8760'],
        ]);

        Setting::set('shift_comm_repeat_window_days', (string) $data['shift_comm_repeat_window_days']);
        Setting::set('shift_comm_repeat_threshold', (string) $data['shift_comm_repeat_threshold']);
        Setting::set('shift_comm_edit_grace_period_hours', (string) $data['shift_comm_edit_grace_period_hours']);
        Setting::set('shift_comm_delete_grace_period_hours', (string) $data['shift_comm_delete_grace_period_hours']);

        return redirect()->route('organization.shift-comm-settings')->with('status', 'Parameter Shift Comm berhasil diperbarui.');
    }

    public function index(string $type, Request $request): View
    {
        $config = $this->configFor($type);
        $model = $config['model'];

        if ($this->isMachineType($type)) {
            if (! Schema::hasTable('machines')) {
                return view('organization.machines.index', [
                    'type' => $type,
                    'config' => $config,
                    'records' => new LengthAwarePaginator([], 0, 25),
                    'search' => '',
                    'machineTypeFilters' => [],
                    'availableMachineTypes' => collect(),
                    'from' => $this->originFor($request),
                    'migrationPending' => true,
                ]);
            }

            $search = trim((string) $request->query('q', ''));
            $machineTypeFilters = $this->valueList($request->input('machine_type'));

            $records = $model::query()
                ->when($search !== '', function ($q) use ($search) {
                    $q->where(function ($query) use ($search) {
                        $query->where('machine_no', 'like', "%{$search}%")
                            ->orWhere('func_location', 'like', "%{$search}%")
                            ->orWhere('machine_type', 'like', "%{$search}%");
                    });
                })
                ->when($machineTypeFilters !== [], fn ($q) => $q->whereIn('machine_type', $machineTypeFilters))
                ->orderBy('machine_no')
                ->paginate(25)
                ->withQueryString();

            $availableMachineTypes = rescue(
                fn () => $model::query()
                    ->whereNotNull('machine_type')
                    ->where('machine_type', '!=', '')
                    ->distinct()
                    ->orderBy('machine_type')
                    ->pluck('machine_type'),
                collect(),
                false
            );

            return view('organization.machines.index', [
                'type' => $type,
                'config' => $config,
                'records' => $records,
                'search' => $search,
                'machineTypeFilters' => $machineTypeFilters,
                'availableMachineTypes' => $availableMachineTypes,
                'from' => $this->originFor($request),
                'migrationPending' => false,
            ]);
        }

        $search = trim((string) $request->query('search', ''));
        $hasCode = Schema::hasColumn((new $model)->getTable(), 'code');

        $records = $model::query()
            ->when($config['parent'] ?? null, fn ($q, $parent) => $q->with($this->parentRelationName($parent)))
            ->when($search !== '', function ($q) use ($search, $config, $hasCode) {
                $q->where(function ($query) use ($search, $config, $hasCode) {
                    $query->where($config['name_field'], 'like', "%{$search}%");
                    if ($hasCode) {
                        $query->orWhere('code', 'like', "%{$search}%");
                    }
                });
            })
            ->orderBy($config['name_field'])
            ->paginate(20)
            ->withQueryString();

        return view('organization.index', [
            'type' => $type,
            'config' => $config,
            'records' => $records,
            'search' => $search,
            'from' => $this->originFor($request),
        ]);
    }

    public function create(string $type, Request $request): View
    {
        $config = $this->configFor($type);

        if ($this->isMachineType($type)) {
            $availableMachineTypes = rescue(
                fn () => $config['model']::query()
                    ->whereNotNull('machine_type')
                    ->where('machine_type', '!=', '')
                    ->distinct()
                    ->orderBy('machine_type')
                    ->pluck('machine_type'),
                collect(),
                false
            );

            return view('organization.machines.form', [
                'type' => $type,
                'config' => $config,
                'record' => null,
                'availableMachineTypes' => $availableMachineTypes,
                'from' => $this->originFor($request),
            ]);
        }

        return view('organization.form', [
            'type' => $type,
            'config' => $config,
            'record' => null,
            'parentOptions' => $this->parentOptions($config),
            'from' => $this->originFor($request),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $config = $this->configFor($type);
        $model = $config['model'];

        if ($this->isMachineType($type)) {
            $data = $request->validate([
                'machine_no' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('machines', 'machine_no')->where(fn ($q) => $q->where('unit', $config['unit'])),
                ],
                'func_location' => ['nullable', 'string', 'max:255'],
                'machine_type' => ['required', 'string', 'max:255'],
            ]);

            $model::create($data);

            return $this->redirectToIndex($type, $request)->with('status', "{$config['singular']} created.");
        }

        $data = $this->validatedData($request, $config);

        $model::create($data);

        return $this->redirectToIndex($type, $request)->with('status', "{$config['singular']} created.");
    }

    public function edit(string $type, int $id, Request $request): View
    {
        $config = $this->configFor($type);
        $record = $config['model']::findOrFail($id);

        if ($this->isMachineType($type)) {
            $availableMachineTypes = rescue(
                fn () => $config['model']::query()
                    ->whereNotNull('machine_type')
                    ->where('machine_type', '!=', '')
                    ->distinct()
                    ->orderBy('machine_type')
                    ->pluck('machine_type'),
                collect(),
                false
            );

            return view('organization.machines.form', [
                'type' => $type,
                'config' => $config,
                'record' => $record,
                'availableMachineTypes' => $availableMachineTypes,
                'from' => $this->originFor($request),
            ]);
        }

        return view('organization.form', [
            'type' => $type,
            'config' => $config,
            'record' => $record,
            'parentOptions' => $this->parentOptions($config),
            'from' => $this->originFor($request),
        ]);
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $config = $this->configFor($type);
        $record = $config['model']::findOrFail($id);

        if ($this->isMachineType($type)) {
            $data = $request->validate([
                'machine_no' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('machines', 'machine_no')
                        ->where(fn ($q) => $q->where('unit', $config['unit']))
                        ->ignore($record->id),
                ],
                'func_location' => ['nullable', 'string', 'max:255'],
                'machine_type' => ['required', 'string', 'max:255'],
            ]);

            $record->update($data);

            return $this->redirectToIndex($type, $request)->with('status', "{$config['singular']} updated.");
        }

        $data = $this->validatedData($request, $config, $record->id);

        $record->update($data);

        return $this->redirectToIndex($type, $request)->with('status', "{$config['singular']} updated.");
    }

    public function destroy(string $type, int $id, Request $request): RedirectResponse
    {
        $config = $this->configFor($type);
        $record = $config['model']::findOrFail($id);

        $record->delete();

        return $this->redirectToIndex($type, $request)->with('status', "{$config['singular']} removed.");
    }

    /**
     * Which hub page ("Back to ...") a master-data screen should return to.
     * Several types (skills, skill-categories, competency-levels, ...) are
     * linked to from more than one landing page (Organization &amp; Master
     * Data, and Skills &amp; Competencies) - a bare route name can't tell
     * those apart, so the originating page passes ?from=... and every link/
     * redirect on this screen threads it through so "Back" stays correct
     * no matter how many create/edit hops the user takes in between.
     */
    private function originFor(Request $request): ?string
    {
        return $request->query('from') ?: null;
    }

    private function redirectToIndex(string $type, Request $request): RedirectResponse
    {
        return redirect()->route('organization.index', array_filter([
            'type' => $type,
            'from' => $this->originFor($request),
        ]));
    }

    /**
     * Spreadsheet columns for a type, in order: ID, name, Code, Description,
     * the parent's name (if any), every extra field, then Active. The same
     * shape is used for export and import so a downloaded file can be edited
     * and uploaded straight back.
     *
     * @return array<int, array{header: string, key: string, kind: string}>
     */
    private function sheetColumns(array $config): array
    {
        $columns = [
            ['header' => 'ID', 'key' => 'id', 'kind' => 'id'],
            ['header' => $config['singular'].' Name', 'key' => $config['name_field'], 'kind' => 'text'],
            ['header' => 'Code', 'key' => 'code', 'kind' => 'text'],
            ['header' => 'Description', 'key' => 'description', 'kind' => 'text'],
        ];

        if (isset($config['parent'])) {
            $columns[] = ['header' => $config['parent']['label'], 'key' => $config['parent']['field'], 'kind' => 'parent'];
        }

        foreach ($config['extra_fields'] ?? [] as $field => $meta) {
            $columns[] = ['header' => $meta['label'], 'key' => $field, 'kind' => $meta['type']];
        }

        $columns[] = ['header' => 'Active', 'key' => 'is_active', 'kind' => 'boolean'];

        return $columns;
    }

    public function export(string $type): StreamedResponse
    {
        $config = $this->configFor($type);

        if ($this->isMachineType($type)) {
            $headers = ['ID', 'Machine Number', 'Func. Location', 'Machine Type', 'Unit'];

            $rows = $config['model']::query()->orderBy('machine_no')->get()->map(function ($record) {
                return [
                    $record->id,
                    $record->machine_no,
                    $record->func_location,
                    $record->machine_type,
                    $record->unit,
                ];
            });

            return $this->streamXlsx($type.'-'.now()->format('Y-m-d').'.xlsx', $headers, $rows);
        }

        $columns = $this->sheetColumns($config);
        $parentNames = isset($config['parent'])
            ? $config['parent']['model']::withTrashed()->pluck('name', 'id')
            : collect();

        $rows = $config['model']::query()->orderBy($config['name_field'])->get()->map(function ($record) use ($columns, $config, $parentNames) {
            return array_map(function ($column) use ($record, $config, $parentNames) {
                $value = $record->{$column['key']};

                return match ($column['kind']) {
                    'parent' => $parentNames[$value] ?? null,
                    'boolean' => $value ? 'Yes' : 'No',
                    'select' => $config['extra_fields'][$column['key']]['options'][$value] ?? $value,
                    'time' => $value ? substr((string) $value, 0, 5) : null,
                    default => $value,
                };
            }, $columns);
        });

        return $this->streamXlsx($type.'-'.now()->format('Y-m-d').'.xlsx', array_column($columns, 'header'), $rows);
    }

    /**
     * Bulk create/update from an .xlsx shaped like export(). A row is matched
     * to an existing record by ID, else Code, else name; no match creates a
     * new record. On an update a blank cell leaves that field untouched.
     * Every row is validated with the same rules as the single-record form,
     * and a bad row is reported and skipped without stopping the rest.
     */
    public function import(Request $request, string $type): RedirectResponse
    {
        $config = $this->configFor($type);
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx']]);

        if ($this->isMachineType($type)) {
            $model = $config['model'];
            $rows = (new XlsxReader)->load($request->file('file')->getRealPath())->getActiveSheet()->toArray(null, true, true, false);
            $header = array_map(fn ($cell) => strtolower(trim((string) $cell)), array_shift($rows) ?? []);

            $findCol = function (array $candidates) use ($header): ?int {
                foreach ($candidates as $cand) {
                    $idx = array_search(strtolower($cand), $header, true);
                    if ($idx !== false) {
                        return $idx;
                    }
                }

                return null;
            };

            $machineNoCol = $findCol(['machine number', 'machine no.', 'machine no', 'machineno', 'machine_no']);
            $machineTypeCol = $findCol(['machine type', 'machinetype', 'machine_type']);
            $funcLocCol = $findCol(['func. location', 'func location', 'func_location', 'funclocation', 'functional location']);
            $idCol = $findCol(['id']);

            if ($machineNoCol === null || $machineTypeCol === null) {
                return redirect()->route('organization.index', $type)
                    ->with('import_errors', 'The file must contain "Machine Number" and "Machine Type" columns.');
            }

            $created = 0;
            $updated = 0;
            $errors = [];

            foreach ($rows as $index => $row) {
                $rowNumber = $index + 2;
                $machineNo = isset($row[$machineNoCol]) ? trim((string) $row[$machineNoCol]) : '';
                $machineType = isset($row[$machineTypeCol]) ? trim((string) $row[$machineTypeCol]) : '';
                $funcLoc = ($funcLocCol !== null && isset($row[$funcLocCol])) ? trim((string) $row[$funcLocCol]) : null;
                $rowId = ($idCol !== null && isset($row[$idCol]) && is_numeric($row[$idCol])) ? (int) $row[$idCol] : null;

                if ($machineNo === '' && $machineType === '' && ($funcLoc === null || $funcLoc === '')) {
                    continue;
                }

                if ($machineNo === '') {
                    $errors[] = "Row {$rowNumber}: Machine Number is required.";

                    continue;
                }

                if ($machineType === '') {
                    $errors[] = "Row {$rowNumber}: Machine Type is required.";

                    continue;
                }

                $record = null;
                if ($rowId !== null) {
                    $record = $model::find($rowId);
                }
                $record ??= $model::where('machine_no', $machineNo)->first();

                if ($record) {
                    $record->update([
                        'machine_no' => $machineNo,
                        'func_location' => $funcLoc ?: $record->func_location,
                        'machine_type' => $machineType,
                    ]);
                    $updated++;
                } else {
                    $model::create([
                        'machine_no' => $machineNo,
                        'func_location' => $funcLoc,
                        'machine_type' => $machineType,
                        'unit' => $config['unit'],
                    ]);
                    $created++;
                }
            }

            $redirect = redirect()->route('organization.index', $type)
                ->with('status', "{$created} {$config['label']} created, {$updated} updated from import.");

            if ($errors !== []) {
                $shown = array_slice($errors, 0, 8);
                $suffix = count($errors) > 8 ? ' …and '.(count($errors) - 8).' more.' : '';
                $redirect->with('import_errors', count($errors).' issue(s) found: '.implode(' | ', $shown).$suffix);
            }

            return $redirect;
        }

        $columns = $this->sheetColumns($config);
        $model = $config['model'];
        $nameField = $config['name_field'];

        $rows = (new XlsxReader)->load($request->file('file')->getRealPath())->getActiveSheet()->toArray(null, true, true, false);
        $header = array_map(fn ($cell) => trim((string) $cell), array_shift($rows) ?? []);

        if (! in_array($config['singular'].' Name', $header, true)) {
            return redirect()->route('organization.index', $type)
                ->with('import_errors', "The file has no \"{$config['singular']} Name\" column - use the Export XLSX file as the template.");
        }

        $parentIds = isset($config['parent'])
            ? $config['parent']['model']::pluck('id', 'name')
            : collect();

        $created = 0;
        $updated = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $data = array_combine($header, array_pad($row, count($header), null));
            $cells = [];

            foreach ($columns as $column) {
                $raw = $data[$column['header']] ?? null;
                $raw = is_string($raw) ? trim($raw) : $raw;
                $cells[$column['key']] = ($raw === '' || $raw === null) ? null : $raw;
            }

            if (collect($cells)->filter(fn ($v) => $v !== null)->isEmpty()) {
                continue;
            }

            $record = null;

            if ($cells['id'] !== null) {
                $record = $model::find((int) $cells['id']);

                if (! $record) {
                    $errors[] = "Row {$rowNumber}: ID {$cells['id']} not found.";

                    continue;
                }
            } elseif ($cells['code'] !== null) {
                $record = $model::where('code', (string) $cells['code'])->first();
            }

            $record ??= $cells[$nameField] !== null ? $model::where($nameField, (string) $cells[$nameField])->first() : null;

            if (! $record && $cells[$nameField] === null) {
                $errors[] = "Row {$rowNumber}: {$config['singular']} Name is required to create a new record.";

                continue;
            }

            $payload = [];
            $rowFailed = false;

            foreach ($columns as $column) {
                $value = $cells[$column['key']];

                if ($column['kind'] === 'id' || $value === null) {
                    continue;
                }

                switch ($column['kind']) {
                    case 'parent':
                        if (! isset($parentIds[(string) $value])) {
                            $errors[] = "Row {$rowNumber}: {$column['header']} \"{$value}\" not found - row skipped.";
                            $rowFailed = true;
                        } else {
                            $payload[$column['key']] = $parentIds[(string) $value];
                        }
                        break;
                    case 'boolean':
                        $flag = strtolower((string) $value);
                        $payload[$column['key']] = in_array($flag, ['yes', 'y', '1', 'true', 'active'], true);
                        break;
                    case 'select':
                        $options = $config['extra_fields'][$column['key']]['options'];
                        $key = array_search(strtolower((string) $value), array_map('strtolower', $options), true);
                        $payload[$column['key']] = $key !== false ? $key : (array_key_exists($value, $options) ? $value : $value);
                        break;
                    case 'time':
                        try {
                            $payload[$column['key']] = is_numeric($value)
                                ? Carbon::createFromTime(0, 0)->addSeconds((int) round($value * 86400))->format('H:i')
                                : Carbon::parse((string) $value)->format('H:i');
                        } catch (\Throwable) {
                            $errors[] = "Row {$rowNumber}: {$column['header']} \"{$value}\" is not a valid time - row skipped.";
                            $rowFailed = true;
                        }
                        break;
                    case 'number':
                        $payload[$column['key']] = is_numeric($value) ? (int) $value : $value;
                        break;
                    default:
                        $payload[$column['key']] = (string) $value;
                }
            }

            if ($rowFailed) {
                continue;
            }

            if (! $record && ! array_key_exists('is_active', $payload)) {
                $payload['is_active'] = true;
            }

            $validator = Validator::make($payload, $this->importRules($config, $record?->id, (bool) $record));

            if ($validator->fails()) {
                $errors[] = "Row {$rowNumber}: ".$validator->errors()->first().' - row skipped.';

                continue;
            }

            if ($record) {
                $record->update($payload);
                $updated++;
            } else {
                $model::create($payload);
                $created++;
            }
        }

        $redirect = redirect()->route('organization.index', $type)
            ->with('status', "{$created} {$config['label']} created, {$updated} updated from import.");

        if ($errors !== []) {
            $shown = array_slice($errors, 0, 8);
            $suffix = count($errors) > 8 ? ' …and '.(count($errors) - 8).' more.' : '';
            $redirect->with('import_errors', count($errors).' issue(s) found: '.implode(' | ', $shown).$suffix);
        }

        return $redirect;
    }

    /**
     * The form's rules, minus "required" when updating: a blank cell on an
     * existing row just means "leave this field as it is".
     */
    private function importRules(array $config, ?int $ignoreId, bool $isUpdate): array
    {
        $rules = $this->rules($config, $ignoreId);

        if ($isUpdate) {
            $rules = array_map(fn ($fieldRules) => array_map(fn ($r) => $r === 'required' ? 'sometimes' : $r, (array) $fieldRules), $rules);
        }

        return $rules;
    }

    private function configFor(string $type): array
    {
        $config = Config::get("master_data.{$type}");

        if (! $config) {
            throw new NotFoundHttpException;
        }

        return $config;
    }

    private function parentRelationName(array $parent): string
    {
        return lcfirst(class_basename($parent['model']));
    }

    private function parentOptions(array $config): ?Collection
    {
        if (! isset($config['parent'])) {
            return null;
        }

        return $config['parent']['model']::where('is_active', true)->orderBy('name')->get();
    }

    /**
     * Validate the request and normalize checkbox fields, which are simply
     * absent from the payload when unchecked and would otherwise be silently
     * skipped by "sometimes" validation instead of turning the value off.
     */
    private function validatedData(Request $request, array $config, ?int $ignoreId = null): array
    {
        $data = $request->validate($this->rules($config, $ignoreId));

        $data['is_active'] = $request->boolean('is_active');

        foreach ($config['extra_fields'] ?? [] as $field => $meta) {
            if ($meta['type'] === 'boolean') {
                $data[$field] = $request->boolean($field);
            }
        }

        return $data;
    }

    private function rules(array $config, ?int $ignoreId = null): array
    {
        $nameField = $config['name_field'];

        $rules = [
            $nameField => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', Rule::unique($config['model']::make()->getTable(), 'code')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ];

        if (isset($config['parent'])) {
            $rules[$config['parent']['field']] = ['nullable', 'exists:'.$config['parent']['model']::make()->getTable().',id'];
        }

        foreach ($config['extra_fields'] ?? [] as $field => $meta) {
            $fieldRules = match ($meta['type']) {
                'number' => [($meta['required'] ?? false) ? 'required' : 'nullable', 'integer'],
                'boolean' => ['sometimes', 'boolean'],
                'time' => ['nullable', 'date_format:H:i'],
                'select' => [($meta['required'] ?? false) ? 'required' : 'nullable', Rule::in(array_keys($meta['options'] ?? []))],
                'textarea' => [($meta['required'] ?? false) ? 'required' : 'nullable', 'string', 'max:2000'],
                default => [($meta['required'] ?? false) ? 'required' : 'nullable', 'string', 'max:255'],
            };

            if ($meta['unique'] ?? false) {
                $fieldRules[] = Rule::unique($config['model']::make()->getTable(), $field)->ignore($ignoreId);
            }

            $rules[$field] = $fieldRules;
        }

        return $rules;
    }
}
