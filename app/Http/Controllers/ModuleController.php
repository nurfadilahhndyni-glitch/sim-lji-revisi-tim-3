<?php
namespace App\Http\Controllers;
use App\Support\MenuAccess;
use Illuminate\Http\Request; use Illuminate\Support\Facades\DB; use Illuminate\Support\Facades\Validator; use Illuminate\Support\Facades\Storage; use Illuminate\Validation\Rule;
class ModuleController extends Controller
{
 private function normalizeFilterValue(string $type, mixed $value): mixed
 {
     if (!is_string($value)) {
         return $value;
     }

     $value = trim($value);
     if ($value === '') {
         return '';
     }

     if ($type === 'date') {
         foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y'] as $format) {
             $date = \DateTime::createFromFormat($format, $value);
             if ($date && $date->format($format) === $value) {
                 return $date->format('Y-m-d');
             }
         }

         return $value;
     }

     if ($type === 'month') {
         foreach (['Y-m', 'm/Y', 'm-Y'] as $format) {
             $date = \DateTime::createFromFormat($format, $value);
             if ($date && $date->format($format) === $value) {
                 return $date->format('Y-m');
             }
         }

         return $value;
     }

     return $value;
 }
 private function definition(string $module): array { $d=config("simlji.$module"); abort_unless($d && $module!=='profit-loss',404); abort_unless(auth()->user()->hasRole($d['roles']),403); return $d; }
 private function ensureAction(string $module, string $action): void
 {
     abort_unless(
         MenuAccess::allowsAction(auth()->user(), $module, $action),
         403,
         'Anda tidak memiliki izin tindakan "' . (config("otorisasi.action_labels.$action") ?? $action) . '" pada menu ini.'
     );
 }
 private function scopedQuery(string $module,array $d){$q=DB::table($d['table']);$u=auth()->user(); if($u->role==='staff'){abort_unless($u->employee_id && $u->employee()->exists(),403,'Akun karyawan belum ditautkan ke data karyawan. Hubungi HRD.'); if($module==='employees')$q->where('id',$u->employee_id); elseif(in_array($module,['attendances','activities','payrolls']))$q->where('employee_id',$u->employee_id); else abort(403);} return $q;}
 private function relationOptions(array $d): array {$out=[];foreach($d['fields'] as $f){if(($f['type']??'')==='relation'){$table=$f['relation'];$label=match($table){'employees'=>'name','clients'=>'company_name','orders'=>'order_number','expense_categories'=>'name',default=>'id'};$out[$f['name']]=DB::table($table)->orderBy($label)->pluck($label,'id');}}return $out;}
 private function listingConfiguration(string $module): array
 {
     $employeeName = [
         'table' => 'employees',
         'local_key' => 'employee_id',
         'remote_key' => 'id',
         'column' => 'name',
     ];
     $clientName = [
         'table' => 'clients',
         'local_key' => 'client_id',
         'remote_key' => 'id',
         'column' => 'company_name',
     ];

     $configurations = [
         'employees' => [
             'filters' => [
                 'department' => ['label' => 'Departemen', 'type' => 'select', 'column' => 'department', 'options_source' => ['table' => 'employees', 'column' => 'department'], 'empty_label' => 'Semua Departemen'],
                 'employment_status' => ['label' => 'Status Kepegawaian', 'type' => 'select', 'column' => 'employment_status', 'options' => ['Tetap', 'Kontrak', 'Magang', 'Nonaktif'], 'empty_label' => 'Semua Status'],
                 'join_date_from' => ['label' => 'Tanggal Bergabung Dari', 'type' => 'date', 'column' => 'join_date', 'operator' => '>='],
                 'join_date_to' => ['label' => 'Tanggal Bergabung Sampai', 'type' => 'date', 'column' => 'join_date', 'operator' => '<='],
             ],
             'ranges' => [['start' => 'join_date_from', 'end' => 'join_date_to']],
             'search_columns' => ['employee_code', 'name', 'email', 'phone', 'position'],
         ],
         'attendances' => [
             'filters' => [
                 'nama' => ['label' => 'Nama Karyawan', 'type' => 'relation_text', 'relation' => $employeeName],
                 'tanggal_mulai' => ['label' => 'Tanggal Mulai', 'type' => 'date', 'column' => 'attendance_date', 'operator' => '>='],
                 'tanggal_akhir' => ['label' => 'Tanggal Akhir', 'type' => 'date', 'column' => 'attendance_date', 'operator' => '<='],
                 'status' => ['label' => 'Status Kehadiran', 'type' => 'select', 'column' => 'status', 'options' => ['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpha'], 'empty_label' => 'Semua Status'],
             ],
             'ranges' => [['start' => 'tanggal_mulai', 'end' => 'tanggal_akhir']],
             'search_columns' => ['attendance_date', 'check_in', 'check_out', 'status', 'notes'],
             'search_relations' => [$employeeName],
         ],
         'activities' => [
             'filters' => [
                 'nama' => ['label' => 'Nama Karyawan', 'type' => 'relation_text', 'relation' => $employeeName],
                 'tanggal_mulai' => ['label' => 'Tanggal Aktivitas Dari', 'type' => 'date', 'column' => 'activity_date', 'operator' => '>='],
                 'tanggal_akhir' => ['label' => 'Tanggal Aktivitas Sampai', 'type' => 'date', 'column' => 'activity_date', 'operator' => '<='],
                 'status' => ['label' => 'Status Aktivitas', 'type' => 'select', 'column' => 'status', 'options' => ['Belum Dimulai', 'Proses', 'Selesai', 'Tertunda'], 'empty_label' => 'Semua Status'],
             ],
             'ranges' => [['start' => 'tanggal_mulai', 'end' => 'tanggal_akhir']],
             'search_columns' => ['title', 'description'],
             'search_relations' => [$employeeName],
         ],
         'payrolls' => [
             'filters' => [
                 'nama' => ['label' => 'Nama Karyawan', 'type' => 'relation_text', 'relation' => $employeeName],
                 'periode_dari' => ['label' => 'Periode Gaji Dari', 'type' => 'month', 'column' => 'payroll_period', 'operator' => '>='],
                 'periode_sampai' => ['label' => 'Periode Gaji Sampai', 'type' => 'month', 'column' => 'payroll_period', 'operator' => '<='],
                 'status' => ['label' => 'Status Pembayaran', 'type' => 'select', 'column' => 'status', 'options' => ['Draft', 'Disetujui', 'Dibayar'], 'empty_label' => 'Semua Status'],
             ],
             'ranges' => [['start' => 'periode_dari', 'end' => 'periode_sampai']],
             'search_columns' => ['payroll_period', 'status'],
             'search_relations' => [$employeeName],
         ],
         'clients' => [
             'filters' => [
                 'status' => ['label' => 'Status Klien', 'type' => 'select', 'column' => 'status', 'options' => ['Aktif', 'Nonaktif', 'Prospek'], 'empty_label' => 'Semua Status'],
             ],
             'search_columns' => ['client_code', 'company_name', 'contact_name', 'email', 'phone'],
         ],
         'orders' => [
             'filters' => [
                 'nama_klien' => ['label' => 'Nama Klien', 'type' => 'relation_text', 'relation' => $clientName],
                 'tanggal_mulai' => ['label' => 'Tanggal Pesanan Dari', 'type' => 'date', 'column' => 'order_date', 'operator' => '>='],
                 'tanggal_akhir' => ['label' => 'Tanggal Pesanan Sampai', 'type' => 'date', 'column' => 'order_date', 'operator' => '<='],
                 'status' => ['label' => 'Status Pesanan', 'type' => 'select', 'column' => 'status', 'options' => ['Penawaran', 'Menunggu', 'Disetujui', 'Diproses', 'Selesai', 'Dibatalkan'], 'empty_label' => 'Semua Status'],
             ],
             'ranges' => [['start' => 'tanggal_mulai', 'end' => 'tanggal_akhir']],
             'search_columns' => ['order_number', 'description'],
             'search_relations' => [$clientName],
         ],
         'contracts' => [
             'filters' => [
                 'nama_klien' => ['label' => 'Nama Klien', 'type' => 'relation_text', 'relation' => $clientName],
                 'tanggal_akhir_dari' => ['label' => 'Kontrak Berakhir Dari', 'type' => 'date', 'column' => 'end_date', 'operator' => '>='],
                 'tanggal_akhir_sampai' => ['label' => 'Kontrak Berakhir Sampai', 'type' => 'date', 'column' => 'end_date', 'operator' => '<='],
                 'status' => ['label' => 'Status Kontrak', 'type' => 'select', 'column' => 'status', 'options' => ['Draft', 'Aktif', 'Berakhir', 'Dibatalkan'], 'empty_label' => 'Semua Status'],
             ],
             'ranges' => [['start' => 'tanggal_akhir_dari', 'end' => 'tanggal_akhir_sampai']],
             'search_columns' => ['contract_number', 'title'],
             'search_relations' => [$clientName],
         ],
         'assets' => [
             'filters' => [
                 'category' => ['label' => 'Kategori Aset', 'type' => 'select', 'column' => 'category', 'options_source' => ['table' => 'assets', 'column' => 'category'], 'empty_label' => 'Semua Kategori'],
                 'acquisition_date_from' => ['label' => 'Tanggal Perolehan Dari', 'type' => 'date', 'column' => 'acquisition_date', 'operator' => '>='],
                 'acquisition_date_to' => ['label' => 'Tanggal Perolehan Sampai', 'type' => 'date', 'column' => 'acquisition_date', 'operator' => '<='],
                 'asset_condition' => ['label' => 'Kondisi Aset', 'type' => 'select', 'column' => 'asset_condition', 'options' => ['Baik', 'Perlu Perbaikan', 'Rusak'], 'empty_label' => 'Semua Kondisi'],
                 'status' => ['label' => 'Status Aset', 'type' => 'select', 'column' => 'status', 'options' => ['Tersedia', 'Dipakai', 'Dihapuskan'], 'empty_label' => 'Semua Status'],
             ],
             'ranges' => [['start' => 'acquisition_date_from', 'end' => 'acquisition_date_to']],
             'search_columns' => ['asset_code', 'name', 'category', 'assigned_to'],
         ],
         'legal_documents' => [
             'filters' => [
                 'expires_from' => ['label' => 'Kedaluwarsa Dari', 'type' => 'date', 'column' => 'expires_at', 'operator' => '>='],
                 'expires_to' => ['label' => 'Kedaluwarsa Sampai', 'type' => 'date', 'column' => 'expires_at', 'operator' => '<='],
                 'status' => ['label' => 'Status Dokumen', 'type' => 'select', 'column' => 'status', 'options' => ['Berlaku', 'Segera Berakhir', 'Kedaluwarsa'], 'empty_label' => 'Semua Status'],
             ],
             'ranges' => [['start' => 'expires_from', 'end' => 'expires_to']],
             'search_columns' => ['document_name', 'document_number', 'issuer'],
         ],
         'invoices' => [
             'filters' => [
                 'nama_klien' => ['label' => 'Nama Klien', 'type' => 'relation_text', 'relation' => $clientName],
                 'tanggal_mulai' => ['label' => 'Tanggal Terbit Dari', 'type' => 'date', 'column' => 'issue_date', 'operator' => '>='],
                 'tanggal_akhir' => ['label' => 'Tanggal Terbit Sampai', 'type' => 'date', 'column' => 'issue_date', 'operator' => '<='],
                 'status' => ['label' => 'Status Invoice', 'type' => 'select', 'column' => 'status', 'options' => ['Draft', 'Terkirim', 'Terbayar', 'Jatuh Tempo', 'Dibatalkan'], 'empty_label' => 'Semua Status'],
             ],
             'ranges' => [['start' => 'tanggal_mulai', 'end' => 'tanggal_akhir']],
             'search_columns' => ['invoice_number'],
             'search_relations' => [
                 $clientName,
                 ['table' => 'orders', 'local_key' => 'order_id', 'remote_key' => 'id', 'column' => 'order_number'],
             ],
         ],
         'expenses' => [
             'filters' => [
                 'tanggal_mulai' => ['label' => 'Tanggal Pengeluaran Dari', 'type' => 'date', 'column' => 'expense_date', 'operator' => '>='],
                 'tanggal_akhir' => ['label' => 'Tanggal Pengeluaran Sampai', 'type' => 'date', 'column' => 'expense_date', 'operator' => '<='],
                 'category' => ['label' => 'Kategori Pengeluaran', 'type' => 'select', 'column' => 'category', 'options_source' => ['table' => 'expenses', 'column' => 'category'], 'empty_label' => 'Semua Kategori'],
                 'payment_method' => ['label' => 'Metode Pembayaran', 'type' => 'select', 'column' => 'payment_method', 'options' => ['Tunai', 'Transfer', 'Kartu', 'Lainnya'], 'empty_label' => 'Semua Metode'],
                  'obligation_status' => ['label' => 'Status Kewajiban', 'type' => 'select', 'column' => 'obligation_status', 'options' => ['Dibayar Langsung', 'Diutang'], 'empty_label' => 'Semua Kewajiban'],
                  'payment_status' => ['label' => 'Status Pembayaran', 'type' => 'select', 'column' => 'payment_status', 'options' => ['Belum Dibayar', 'Dibayar', 'Dibatalkan'], 'empty_label' => 'Semua Pembayaran'],
                 'status' => ['label' => 'Status Pengeluaran', 'type' => 'select', 'column' => 'status', 'options' => ['Draft', 'Menunggu Persetujuan', 'Disetujui', 'Dibayar', 'Dibatalkan'], 'empty_label' => 'Semua Status'],
             ],
             'ranges' => [['start' => 'tanggal_mulai', 'end' => 'tanggal_akhir']],
             'search_columns' => ['expense_number', 'description', 'category', 'item_name', 'recipient', 'pic_name', 'payment_reference'],
         ],
         'expense_categories' => ['filters' => [], 'ranges' => [], 'search_columns' => ['name', 'description']],
         'money_debts' => [
             'filters' => [
                 'tanggal_mulai' => ['label' => 'Transaksi Dari', 'type' => 'date', 'column' => 'transaction_date', 'operator' => '>='],
                 'tanggal_akhir' => ['label' => 'Transaksi Sampai', 'type' => 'date', 'column' => 'transaction_date', 'operator' => '<='],
                 'status' => ['label' => 'Status Utang', 'type' => 'select', 'column' => 'status', 'options' => ['Belum Dibayar', 'Dibayar Sebagian', 'Lunas', 'Jatuh Tempo', 'Dibatalkan'], 'empty_label' => 'Semua Status'],
             ],
             'ranges' => [['start' => 'tanggal_mulai', 'end' => 'tanggal_akhir']],
             'search_columns' => ['debt_number', 'creditor', 'purpose'],
         ],
         'goods_debts' => [
             'filters' => [
                 'tanggal_mulai' => ['label' => 'Diterima Dari', 'type' => 'date', 'column' => 'received_date', 'operator' => '>='],
                 'tanggal_akhir' => ['label' => 'Diterima Sampai', 'type' => 'date', 'column' => 'received_date', 'operator' => '<='],
                 'payment_status' => ['label' => 'Status Pembayaran', 'type' => 'select', 'column' => 'payment_status', 'options' => ['Belum Dibayar', 'Dibayar Sebagian', 'Lunas', 'Jatuh Tempo', 'Dibatalkan'], 'empty_label' => 'Semua Status'],
                 'receipt_status' => ['label' => 'Status Penerimaan', 'type' => 'select', 'column' => 'receipt_status', 'options' => ['Diterima', 'Sebagian', 'Dibatalkan'], 'empty_label' => 'Semua Penerimaan'],
             ],
             'ranges' => [['start' => 'tanggal_mulai', 'end' => 'tanggal_akhir']],
             'search_columns' => ['debt_number', 'supplier', 'item_name', 'specification'],
         ],
     ];

     return $configurations[$module] ?? ['filters' => [], 'ranges' => [], 'search_columns' => [], 'search_relations' => []];
 }
 public function index(Request $r, string $module)
 {
     $d = $this->definition($module);
     if ($module === 'attendances') {
         return app(AttendanceController::class)->index($r);
     }

     if (auth()->user()->role === 'staff' && $module === 'employees') {
         $d['fields'] = array_values(array_filter(
             $d['fields'],
             fn ($f) => $f['name'] !== 'base_salary'
         ));
     }

     $table = $d['table'];
     $q = $this->scopedQuery($module, $d);
     $configuration = $this->listingConfiguration($module);
     $filterFields = $configuration['filters'];
     $isStaff = auth()->user()->role === 'staff';

     if ($isStaff && in_array($module, ['activities', 'attendances', 'payrolls'], true)) {
         unset($filterFields['nama']);
     }

     if ($isStaff && $module === 'activities') {
         $d['title'] = 'Aktivitas Saya';
         $configuration['search_relations'] = [];
     }

     foreach ($filterFields as $key => $field) {
         if (isset($field['options_source'])) {
             $source = $field['options_source'];
             $optionsQuery = DB::table($source['table']);
             if ($module === 'employees' && auth()->user()->role === 'staff') {
                 $optionsQuery->where('id', auth()->user()->employee_id);
             }

             $filterFields[$key]['options'] = $optionsQuery
                 ->whereNotNull($source['column'])
                 ->where($source['column'], '<>', '')
                 ->distinct()
                 ->orderBy($source['column'])
                 ->pluck($source['column'])
                 ->all();
         }
     }

     $rules = ['q' => ['nullable', 'string', 'max:150']];
     foreach ($filterFields as $key => $field) {
         $rules[$key] = match ($field['type']) {
             'date' => ['nullable', 'date_format:Y-m-d'],
             'month' => ['nullable', 'date_format:Y-m'],
             'select' => ['nullable', Rule::in($field['options'] ?? [])],
             'relation_text' => ['nullable', 'string', 'max:150'],
         };
     }

      $queryData = $r->query();
      foreach ($filterFields as $key => $field) {
          if (!array_key_exists($key, $queryData) || !in_array($field['type'], ['date', 'month'], true)) {
              continue;
          }

          $queryData[$key] = $this->normalizeFilterValue($field['type'], $queryData[$key]);
      }

     $filterKeys = array_merge(['q'], array_keys($filterFields));
     $hasFilters = count(array_intersect($filterKeys, array_keys($r->query()))) > 0;
      $validator = Validator::make($queryData, $rules);

     if ($validator->fails()) {
         return redirect()->route('modules.index', $module)
             ->withErrors($validator)
             ->withInput($r->query());
     }

     $validated = $hasFilters ? $validator->validated() : [];
     $searchValue = $hasFilters ? ($validated['q'] ?? '') : $r->old('q', $r->query('q', ''));
     $search = is_string($searchValue) ? trim($searchValue) : '';

     $filters = [];
     foreach ($filterFields as $key => $field) {
         $value = $hasFilters
             ? ($validated[$key] ?? '')
             : $r->old($key, $r->query($key, ''));

         if (in_array($field['type'], ['date', 'month'], true)) {
             $value = $this->normalizeFilterValue($field['type'], $value);
         }

         $filters[$key] = is_string($value) ? $value : '';
     }

     if ($search !== '') {
         $searchColumns = $configuration['search_columns'];
         $searchRelations = $configuration['search_relations'] ?? [];

         $q->where(function ($searchQuery) use ($searchColumns, $searchRelations, $search, $table) {
             foreach ($searchColumns as $column) {
                 $searchQuery->orWhere($table . '.' . $column, 'like', '%' . $search . '%');
             }

             foreach ($searchRelations as $relation) {
                 $searchQuery->orWhereExists(function ($relatedQuery) use ($relation, $search, $table) {
                     $relatedQuery->selectRaw('1')
                         ->from($relation['table'])
                         ->whereColumn(
                             $relation['table'] . '.' . $relation['remote_key'],
                             $table . '.' . $relation['local_key']
                         )
                         ->where($relation['table'] . '.' . $relation['column'], 'like', '%' . $search . '%');
                 });
             }
         });
     }

     if ($hasFilters) {
         foreach ($configuration['ranges'] ?? [] as $range) {
             $start = $this->normalizeFilterValue($filterFields[$range['start']]['type'] ?? 'date', $filters[$range['start']] ?? '');
             $end = $this->normalizeFilterValue($filterFields[$range['end']]['type'] ?? 'date', $filters[$range['end']] ?? '');

             if ($start !== '' && $end !== '' && $end < $start) {
                 return redirect()->route('modules.index', $module)
                     ->withErrors([
                         $range['end'] => 'Nilai akhir tidak boleh sebelum nilai mulai.',
                     ])
                     ->withInput($r->query());
             }
         }

         foreach ($filterFields as $key => $field) {
             $value = $filters[$key] ?? '';
             if ($value === '') {
                 continue;
             }

             if ($field['type'] === 'relation_text') {
                 $relation = $field['relation'];
                 $q->whereExists(function ($relatedQuery) use ($relation, $table, $value) {
                     $relatedQuery->selectRaw('1')
                         ->from($relation['table'])
                         ->whereColumn(
                             $relation['table'] . '.' . $relation['remote_key'],
                             $table . '.' . $relation['local_key']
                         )
                         ->where($relation['table'] . '.' . $relation['column'], 'like', '%' . $value . '%');
                 });
             } elseif (in_array($field['type'], ['date', 'month'], true)) {
                 $column = $table . '.' . $field['column'];
                 if ($field['type'] === 'date') {
                     $q->whereDate($column, $field['operator'], $value);
                 } else {
                     $q->where($column, $field['operator'], $value);
                 }
             } else {
                 $q->where($table . '.' . $field['column'], $value);
             }
         }
     }

     $rows = $q->orderByDesc($table . '.id')
         ->paginate(12)
         ->withQueryString();

     return view('modules.index', compact(
         'module',
         'd',
         'rows',
         'search',
         'filterFields',
         'filters'
     ));
 }
 public function create(string $module)
 {
     $d = $this->definition($module);
     abort_if(auth()->user()->role === 'staff', 403);
     $this->ensureMaker($d);
     $this->ensureAction($module, 'create');

     $row = null;
     $relations = $this->relationOptions($d);
     // Auto-generate nomor untuk modul yang mendukung penomoran otomatis
     $defaults = [];
     $autoNumber = $this->generateNumber($module);
     if ($autoNumber) {
         $defaults[$this->numberField($module)] = $autoNumber;
     }

     return view('modules.form', compact('module', 'd', 'row', 'relations', 'defaults'));
 }

 public function store(Request $r, string $module)
 {
     $d = $this->definition($module);
     abort_if(auth()->user()->role === 'staff', 403);
     $this->ensureMaker($d);
     $this->ensureAction($module, 'create');

     $data = $this->prepareData($module, $this->validated($r, $d));
     $data = $this->applyWorkflowDefaults($d, $data);
     // Jika nomor belum diisi, generate otomatis sebelum simpan (failsafe)
     $numField = $this->numberField($module);
     if ($numField && empty($data[$numField])) {
         $data[$numField] = $this->generateNumber($module);
     }
     if (! empty($d['track_actors'])) {
         $data['requested_by'] = auth()->id();
     }
     if ($module === 'money_debts') {
         $data['remaining_amount'] = round((float) $data['principal'], 2);
     }
     if ($module === 'goods_debts') {
         $data['remaining_amount'] = round((float) $data['total_value'], 2);
     }
     $id = DB::table($d['table'])->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
     $this->audit($module, 'created', $id, null, $data);

     return redirect()->route('modules.index', $module)->with('success', $d['singular'] . ' berhasil ditambahkan.');
 }

 public function edit(string $module, int $id)
 {
     $d = $this->definition($module);
     abort_if($module === 'attendances', 403, 'Gunakan halaman absensi untuk tindakan yang tercatat.');
     // Staff hanya boleh membuka form edit untuk aktivitas miliknya sendiri.
     abort_if(auth()->user()->role === 'staff' && $module !== 'activities', 403);
     $this->ensureMaker($d);
     $this->ensureAction($module, 'update');

     $row = $this->scopedQuery($module, $d)->where('id', $id)->first();
     abort_unless($row, 404);
     $this->ensureEditable($d, $row);

     $relations = $this->relationOptions($d);

     return view('modules.form', compact('module', 'd', 'row', 'relations'));
 }

 public function update(Request $r, string $module, int $id)
 {
     $d = $this->definition($module);
     abort_if($module === 'attendances', 403, 'Gunakan halaman absensi untuk tindakan yang tercatat.');
     // Staff hanya boleh memperbarui aktivitas miliknya sendiri.
     abort_if(auth()->user()->role === 'staff' && $module !== 'activities', 403);
     $this->ensureMaker($d);
     $this->ensureAction($module, 'update');

     $before = $this->scopedQuery($module, $d)->where('id', $id)->first();
     abort_unless($before, 404);
     $this->ensureEditable($d, $before);

     if (auth()->user()->role === 'staff') {
         // Staff hanya boleh mengubah progres & status; field lain diabaikan.
         $data = $this->activityProgressData($r, $d);
     } else {
         $data = $this->prepareData($module, $this->validated($r, $d, $id));
         $data = $this->applyWorkflowDefaults($d, $data, $before);
     }

     if (isset($data['file_path']) && $before->file_path) {
         $data['_old_file'] = $before->file_path;
     }
     $oldFile = $data['_old_file'] ?? null;
     unset($data['_old_file']);

     DB::table($d['table'])->where('id', $id)->update($data + ['updated_at' => now()]);
     $this->audit($module, 'updated', $id, (array) $before, $data);

     if ($oldFile) {
         Storage::disk('local')->delete($oldFile);
     }

     return redirect()->route('modules.index', $module)->with('success', $d['singular'] . ' berhasil diperbarui.');
 }

 public function editProgress(int $id)
 {
     $d = $this->definition('activities');
     $this->ensureAction('activities', 'update');
     $row = $this->scopedQuery('activities', $d)->where('id', $id)->first();
     abort_unless($row, 404);

     $statusField = collect($d['fields'])->firstWhere('name', 'status');
     $statusOptions = $statusField['options'] ?? [];

     return view('modules.progress', compact('d', 'row', 'statusOptions'));
 }

 public function updateProgress(Request $r, int $id)
 {
     $d = $this->definition('activities');
     $this->ensureAction('activities', 'update');
     $before = $this->scopedQuery('activities', $d)->where('id', $id)->first();
     abort_unless($before, 404);

     $validated = $this->activityProgressData($r, $d);

     DB::table('activities')->where('id', $id)->update([
         'progress' => $validated['progress'],
         'status' => $validated['status'],
         'updated_at' => now(),
     ]);

     $this->audit('activities', 'progress_updated', $id, [
         'progress' => $before->progress,
         'status' => $before->status,
     ], [
         'progress' => $validated['progress'],
         'status' => $validated['status'],
     ]);

     return redirect()->route('modules.index', 'activities')
         ->with('success', 'Progres aktivitas berhasil diperbarui.');
 }

 public function submit(Request $r, string $module, int $id)
 {
     $d = $this->definition($module);
     $w = $this->workflow($d);
     abort_unless($w && $w['pending_status'], 403, 'Modul ini tidak menggunakan tahap pengajuan.');
     abort_unless(auth()->user()->hasRole($w['maker_roles']), 403, 'Anda tidak berwenang mengajukan data ini.');
     $this->ensureAction($module, 'submit');

     $row = $this->scopedQuery($module, $d)->where('id', $id)->first();
     abort_unless($row, 404);
     abort_unless($row->status === $w['draft_status'], 409, 'Hanya data berstatus ' . $w['draft_status'] . ' yang dapat diajukan.');

     DB::table($d['table'])->where('id', $id)->update(['status' => $w['pending_status'], 'updated_at' => now()]);
     $this->audit($module, 'submitted', $id, (array) $row, ['status' => $w['pending_status']]);

     return back()->with('success', $d['singular'] . ' berhasil diajukan untuk persetujuan.');
 }

 public function approve(Request $r, string $module, int $id)
 {
     $d = $this->definition($module);
     $w = $this->workflow($d);
     abort_unless($w, 403);
     abort_unless(auth()->user()->hasRole($w['checker_roles']), 403, 'Anda tidak berwenang menyetujui data ini.');
     $this->ensureAction($module, 'approve');

     $row = $this->scopedQuery($module, $d)->where('id', $id)->first();
     abort_unless($row, 404);

     $from = $w['pending_status'] ? [$w['pending_status']] : [$w['draft_status']];
     abort_unless(in_array($row->status, $from, true), 409, 'Data tidak berada pada tahap yang dapat disetujui.');

     $payload = ['status' => $w['approved_status'], 'updated_at' => now()];
     $after = ['status' => $w['approved_status']];
     if (! empty($d['approval_columns'])) {
         $payload['approved_by'] = auth()->id();
         $payload['approved_at'] = now();
         $after['approved_by'] = $payload['approved_by'];
         $after['approved_at'] = $payload['approved_at']->toDateTimeString();
     }
     DB::transaction(function () use ($d, $module, $id, $row, $payload, $after): void {
         DB::table($d['table'])->where('id', $id)->update($payload);
         $this->audit($module, 'approved', $id, (array) $row, $after);
         if (! empty($d['debt_workflow']) && ($row->obligation_status ?? null) === 'Diutang' && empty($row->debt_id)) {
             $this->createDebtFromExpense($row, $id);
         }
     });

     return back()->with('success', $d['singular'] . ' berhasil disetujui.');
 }

 public function pay(Request $r, string $module, int $id)
 {
     $d = $this->definition($module);
     $w = $this->workflow($d);
     abort_unless($w, 403);
     abort_unless(auth()->user()->hasRole($w['checker_roles']), 403, 'Anda tidak berwenang menandai pembayaran.');
     $this->ensureAction($module, 'pay');

     $row = $this->scopedQuery($module, $d)->where('id', $id)->first();
     abort_unless($row, 404);
     abort_unless($row->status === $w['approved_status'], 409, 'Data harus berstatus ' . $w['approved_status'] . ' sebelum dibayar.');

     $data = ['status' => $w['paid_status'], 'updated_at' => now()];
     $audit = ['status' => $w['paid_status']];
     if (($w['set_paid_at'] ?? false) || ! empty($d['payment_columns'])) {
         $data['paid_at'] = now()->toDateString();
     }
     if (! empty($d['payment_columns'])) {
         $payment = $r->validate([
             'payment_method' => ['nullable', 'string', 'max:30'],
             'paid_account' => ['nullable', 'string', 'max:120'],
             'payment_reference' => ['nullable', 'string', 'max:120'],
             'payment_note' => ['nullable', 'string', 'max:1500'],
         ]);
         foreach (['payment_method', 'paid_account', 'payment_reference', 'payment_note'] as $field) {
             if (array_key_exists($field, $payment) && $payment[$field] !== null) {
                 $data[$field] = $payment[$field];
                 $audit[$field] = $payment[$field];
             }
         }
         $data['paid_by'] = auth()->id();
         $data['payment_status'] = 'Dibayar';
         $audit['paid_by'] = $data['paid_by'];
         $audit['payment_status'] = 'Dibayar';
     }
     if (isset($data['paid_at'])) {
         $audit['paid_at'] = $data['paid_at'];
     }
     DB::transaction(function () use ($d, $module, $id, $row, $data, $audit): void {
         DB::table($d['table'])->where('id', $id)->update($data);
         $this->audit($module, 'paid', $id, (array) $row, $audit);
         if (! empty($d['debt_workflow']) && ! empty($row->debt_id)) {
             $this->recordDebtPaymentFromExpense($row, $data);
         }
     });

     return back()->with('success', $d['singular'] . ' ditandai sebagai ' . $w['paid_status'] . '.');
 }

 private function createDebtFromExpense(object $row, int $expenseId): void
 {
     $isGoods = ! empty($row->item_name);
     $module = $isGoods ? 'goods_debts' : 'money_debts';
     $common = [
         'debt_number' => $this->generateNumber($module),
         'requested_by' => $row->requested_by ?: auth()->id(),
         'due_date' => null,
         'created_at' => now(),
         'updated_at' => now(),
     ];
     if ($isGoods) {
         $data = $common + [
             'supplier' => $row->recipient,
             'item_name' => $row->item_name,
             'specification' => mb_substr((string) $row->description, 0, 180),
             'quantity' => 1,
             'unit_price' => $row->amount,
             'total_value' => $row->amount,
             'received_date' => $row->expense_date,
             'paid_amount' => 0,
             'remaining_amount' => $row->amount,
             'receipt_status' => 'Diterima',
             'payment_status' => 'Belum Dibayar',
         ];
     } else {
         $data = $common + [
             'creditor' => $row->recipient,
             'principal' => $row->amount,
             'transaction_date' => $row->expense_date,
             'purpose' => $row->description,
             'paid_amount' => 0,
             'remaining_amount' => $row->amount,
             'status' => 'Belum Dibayar',
         ];
     }
     $debtId = DB::table($module)->insertGetId($data);
     DB::table('expenses')->where('id', $expenseId)->update([
         'debt_module' => $module,
         'debt_id' => $debtId,
         'updated_at' => now(),
     ]);
     $this->audit($module, 'created_from_expense', $debtId, null, $data);
 }

 private function recordDebtPaymentFromExpense(object $row, array $payment): void
 {
     $isGoods = $row->debt_module === 'goods_debts';
     $module = $isGoods ? 'goods_debts' : 'money_debts';
     $foreignKey = $isGoods ? 'goods_debt_id' : 'money_debt_id';
     $statusColumn = $isGoods ? 'payment_status' : 'status';
     $debt = DB::table($module)->where('id', $row->debt_id)->first();
     abort_unless($debt, 404, 'Catatan utang terkait tidak ditemukan.');
     $remaining = round((float) $debt->remaining_amount, 2);
     abort_if($remaining <= 0, 409, 'Utang terkait sudah lunas.');

     $amount = min($remaining, round((float) $row->amount, 2));
     $paid = round((float) $debt->paid_amount + $amount, 2);
     $rest = round($remaining - $amount, 2);
     DB::table('debt_payments')->insert([
         $foreignKey => $debt->id,
         'amount' => $amount,
         'payment_date' => $payment['paid_at'] ?? now()->toDateString(),
         'method' => $payment['payment_method'] ?? 'Transfer',
         'reference' => $payment['payment_reference'] ?? null,
         'note' => $payment['payment_note'] ?? null,
         'recorded_by' => auth()->id(),
         'created_at' => now(),
         'updated_at' => now(),
     ]);
     DB::table($module)->where('id', $debt->id)->update([
         'paid_amount' => $paid,
         'remaining_amount' => $rest,
         $statusColumn => $rest <= 0 ? 'Lunas' : 'Dibayar Sebagian',
         'updated_at' => now(),
     ]);
     $this->audit($module, 'payment_recorded', $debt->id, null, [
         'amount' => $amount,
         'remaining_amount' => $rest,
         'source' => 'expense',
     ]);
 }

 public function cancel(Request $r, string $module, int $id)
 {
     $d = $this->definition($module);
     $w = $this->workflow($d);
     abort_unless($w, 403);
     abort_unless(auth()->user()->hasRole($w['checker_roles']), 403, 'Anda tidak berwenang membatalkan data ini.');
     $this->ensureAction($module, 'cancel');
     abort_unless(! empty($d['cancelable_statuses']), 403, 'Modul ini tidak mendukung pembatalan.');
     $validated = $r->validate(['reason' => ['required', 'string', 'max:1000']]);

     $row = $this->scopedQuery($module, $d)->where('id', $id)->first();
     abort_unless($row, 404);
     abort_unless(in_array($row->status, $d['cancelable_statuses'], true), 409, 'Data belum dapat dibatalkan.');

     $after = ['status' => 'Dibatalkan'];
     if (! empty($d['payment_columns'])) {
         $after['payment_status'] = 'Dibatalkan';
     }
     $debtModule = $row->debt_module ?? null;
     $debtId = $row->debt_id ?? null;

     DB::transaction(function () use ($d, $module, $id, $row, $after, $validated, $debtModule, $debtId): void {
         DB::table($d['table'])->where('id', $id)->update($after + ['updated_at' => now()]);
         $this->audit($module, 'cancelled', $id, (array) $row, $after + ['reason' => $validated['reason']]);

         if ($debtModule && $debtId) {
             $column = $debtModule === 'goods_debts' ? 'payment_status' : 'status';
             DB::table($debtModule)->where('id', $debtId)->update([$column => 'Dibatalkan', 'updated_at' => now()]);
             $this->audit($debtModule, 'cancelled_from_expense', $debtId, null, [
                 $column => 'Dibatalkan',
                 'reason' => $validated['reason'],
             ]);
         }
     });

     return back()->with('success', $d['singular'] . ' dibatalkan. Riwayat transaksi tetap tersimpan.');
 }

 public function returnToDraft(Request $r, string $module, int $id)
 {
     $d = $this->definition($module);
     $w = $this->workflow($d);
     abort_unless($w, 403);
     abort_unless(auth()->user()->hasRole($w['checker_roles']), 403, 'Anda tidak berwenang mengembalikan data ini.');
     $this->ensureAction($module, 'return');

     $validated = $r->validate(['reason' => ['required', 'string', 'max:1000']]);

     $row = $this->scopedQuery($module, $d)->where('id', $id)->first();
     abort_unless($row, 404);
     $returnable = array_values(array_filter([$w['pending_status'], $w['approved_status']]));
     abort_unless(in_array($row->status, $returnable, true), 409, 'Data belum dapat dikembalikan ke Draft.');

     DB::table($d['table'])->where('id', $id)->update(['status' => $w['draft_status'], 'updated_at' => now()]);
     $this->audit($module, 'returned', $id, (array) $row, ['status' => $w['draft_status'], 'reason' => $validated['reason']]);

     return back()->with('success', $d['singular'] . ' dikembalikan ke Draft untuk diperbaiki.');
 }

 public function destroy(string $module,int $id){$d=$this->definition($module);abort_if($module==='attendances',403,'Gunakan halaman absensi untuk tindakan yang tercatat.');abort_if(auth()->user()->role==='staff',403);$this->ensureAction($module,'delete');abort_if(in_array($module,['payrolls','invoices','expenses','money_debts','goods_debts']),403,'Catatan keuangan tidak dihapus; lakukan koreksi melalui status atau prosedur pembatalan.');$before=$this->scopedQuery($module,$d)->where('id',$id)->first();abort_unless($before,404);try{DB::table($d['table'])->where('id',$id)->delete();if(!empty($before->file_path))Storage::disk('local')->delete($before->file_path);$this->audit($module,'deleted',$id,(array)$before,null);}catch(\Throwable $e){return back()->with('error','Data tidak dapat dihapus karena masih digunakan oleh data lain.');}return back()->with('success',$d['singular'].' berhasil dihapus.');}
 private function validated(Request $r,array $d,?int $id=null):array
 {
     $workflowFields = isset($d['workflow']) ? ['status', 'paid_at'] : [];
     $rules = [];
     foreach ($d['fields'] as $f) {
         if (($f['calculated'] ?? false) === true) {
             continue;
         }
         if (in_array($f['name'], $workflowFields, true)) {
             continue;
         }
         $rule = $f['rules'];
         if (str_contains($rule, 'unique:') && $id) {
             $rule = preg_replace('/unique:([^,]+),([^|]+)/', 'unique:$1,$2,' . $id . ',id', $rule);
         }
         $rules[$f['name']] = $rule;
     }

     // Satu karyawan hanya boleh memiliki satu catatan gaji per periode.
     if (($d['table'] ?? null) === 'payrolls') {
         $uniquePeriod = Rule::unique('payrolls', 'payroll_period')
             ->where(fn ($query) => $query->where('employee_id', $r->input('employee_id')));
         if ($id) {
             $uniquePeriod->ignore($id);
         }
         $rules['payroll_period'] = ['required', 'date_format:Y-m', $uniquePeriod];

         // Cegah salah ketik tahun (misalnya 2006 untuk 2026).
         $yearFrom = now()->year - 2;
         $yearTo = now()->year + 2;
         $rules['payroll_period'][] = function (string $attribute, mixed $value, callable $fail) use ($yearFrom, $yearTo): void {
             if (is_string($value) && preg_match('/^(\d{4})-\d{2}$/', $value, $matches)) {
                 $year = (int) $matches[1];
                 if ($year < $yearFrom || $year > $yearTo) {
                     $fail("Periode gaji harus berada dalam rentang tahun {$yearFrom}–{$yearTo}.");
                 }
             }
         };
     }

     return Validator::make($r->all(), $rules, [
         'payroll_period.unique' => 'Gaji untuk karyawan dan periode ini sudah tercatat. Ubah data yang ada atau pilih periode lain.',
     ])->validate();
 }
 private function activityProgressData(Request $r, array $d): array
 {
     $statusField = collect($d['fields'])->firstWhere('name', 'status');
     $statusOptions = $statusField['options'] ?? [];

     $normalized = $this->normalizeActivityProgress($r->input('progress'), $r->input('status'));

     return Validator::make($normalized, [
         'progress' => ['required', 'integer', 'min:0', 'max:100'],
         'status' => ['required', Rule::in($statusOptions)],
     ])->validate();
 }
 /**
  * Samakan progres dan status aktivitas agar tidak ada kombinasi mustahil
  * seperti "80% tapi Belum Dimulai" atau "100% tapi Proses".
  * Dipakai baik oleh jalur staff (Ubah Progres) maupun jalur form lengkap.
  */
 private function normalizeActivityProgress(mixed $progress, mixed $status): array
 {
     $status = (string) $status;
     $value = is_numeric($progress) ? (int) $progress : $progress;

     if (is_int($value)) {
         if ($value >= 100) {
             $value = 100;
             $status = 'Selesai';
         } elseif ($status === 'Selesai') {
             $value = 100;
         } elseif ($value <= 0) {
             $value = 0;
             if (! in_array($status, ['Belum Dimulai', 'Tertunda'], true)) {
                 $status = 'Belum Dimulai';
             }
         } elseif ($status === 'Belum Dimulai') {
             $value = 0;
         }
     }

     return ['progress' => $value, 'status' => $status];
 }
 private function workflow(?array $d): ?array
 {
     return $d['workflow'] ?? null;
 }
 private function ensureMaker(?array $d): void
 {
     $workflow = $this->workflow($d);
     abort_if($workflow && ! auth()->user()->hasRole($workflow['maker_roles']), 403, 'Anda tidak berwenang menambah atau mengubah data pada alur ini.');
 }
 private function ensureEditable(?array $d, object $row): void
 {
     $workflow = $this->workflow($d);
     if (! $workflow) {
         return;
     }

     abort_unless(in_array($row->status, $workflow['editable_statuses'], true), 403, 'Data yang sudah diajukan atau disetujui tidak dapat diubah. Gunakan prosedur koreksi.');
 }
 private function applyWorkflowDefaults(?array $d, array $data, ?object $row = null): array
 {
     $workflow = $this->workflow($d);
     if (! $workflow) {
         return $data;
     }

     $data['status'] = $row->status ?? $workflow['draft_status'];
     if (($workflow['set_paid_at'] ?? false) || array_key_exists('paid_at', $data)) {
         $data['paid_at'] = $row->paid_at ?? null;
     }

     return $data;
 }

 /**
  * Kembalikan nama kolom nomor untuk modul tertentu.
  */
 private function numberField(string $module): string
 {
     return match($module) {
         'expenses'  => 'expense_number',
         'orders'    => 'order_number',
         'invoices'  => 'invoice_number',
         'contracts' => 'contract_number',
         'money_debts' => 'debt_number',
         'goods_debts' => 'debt_number',
         default     => '',
     };
 }

 /**
  * Generate nomor urut otomatis untuk modul tertentu.
  * Format: PREFIX-YYYY-NNN  (mis. EXP-2026-009)
  */
 private function generateNumber(string $module): string
 {
     $year = now()->format('Y');
     $map = [
         'expenses'       => ['prefix' => 'EXP',  'column' => 'expense_number',  'table' => 'expenses'],
         'orders'         => ['prefix' => 'ORD',  'column' => 'order_number',    'table' => 'orders'],
         'invoices'       => ['prefix' => 'INV',  'column' => 'invoice_number',  'table' => 'invoices'],
         'contracts'      => ['prefix' => 'KON',  'column' => 'contract_number', 'table' => 'contracts'],
         'money_debts'    => ['prefix' => 'UTU',  'column' => 'debt_number',      'table' => 'money_debts'],
         'goods_debts'    => ['prefix' => 'UTB',  'column' => 'debt_number',      'table' => 'goods_debts'],
     ];
     if (! isset($map[$module])) {
         return '';
     }
     $cfg    = $map[$module];
     $prefix = $cfg['prefix'] . '-' . $year . '-';
     $existing = DB::table($cfg['table'])
         ->where($cfg['column'], 'like', $prefix . '%')
         ->pluck($cfg['column']);

     $maxSeq = 0;
     foreach ($existing as $val) {
         $suffix = substr((string) $val, strlen($prefix));
         if (is_numeric($suffix)) {
             $maxSeq = max($maxSeq, (int) $suffix);
         }
     }
     $seq = $maxSeq + 1;

     return $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
 }

 private function prepareData(string $module, array $data): array
 {
     if (isset($data['attachment']) && $data['attachment'] instanceof \Illuminate\Http\UploadedFile) {
         $file = $data['attachment'];
         $folder = match ($module) {
             'contracts' => 'contracts',
             'legal_documents' => 'legal',
             'invoices' => 'invoices',
             'expenses' => 'expenses',
             'money_debts' => 'debts',
             'goods_debts' => 'debts',
             default => 'documents',
         };
         $path = $file->store($folder, 'local');
         $data['file_path'] = $path;
         $data['file_name'] = $file->getClientOriginalName();
         $data['file_mime'] = $file->getMimeType();
         $data['file_size'] = $file->getSize();
     }
     unset($data['attachment']);

     // Field numerik opsional memakai rule "nullable", sehingga input kosong
     // jadi NULL oleh middleware ConvertEmptyStringsToNull. Kolom DB terkait
     // bertipe NOT NULL dengan DEFAULT 0, jadi NULL yang dikirim eksplisit
     // menimpa default dan memicu error integritas. Samakan dengan 0.
     foreach (['base_salary', 'allowance', 'deduction', 'tax_amount'] as $numericWithDefault) {
         if (array_key_exists($numericWithDefault, $data) && $data[$numericWithDefault] === null) {
             $data[$numericWithDefault] = 0;
         }
     }

     if ($module === 'orders') {
         $data['total_amount'] = round((float) $data['quantity'] * (float) $data['unit_price'], 2);
     }
     if ($module === 'invoices') {
         $data['total_amount'] = round((float) $data['subtotal'] + (float) ($data['tax_amount'] ?? 0), 2);
     }
     if ($module === 'payrolls') {
         $data['net_salary'] = round((float) $data['basic_salary'] + (float) ($data['allowance'] ?? 0) - (float) ($data['deduction'] ?? 0), 2);
     }
     if ($module === 'activities' && array_key_exists('progress', $data) && array_key_exists('status', $data)) {
         $normalized = $this->normalizeActivityProgress($data['progress'], $data['status']);
         $data['progress'] = $normalized['progress'];
         $data['status'] = $normalized['status'];
     }

     if ($module === 'expenses') {
         $category = ! empty($data['expense_category_id'])
             ? DB::table('expense_categories')->where('id', $data['expense_category_id'])->value('name')
             : null;
         $data['category'] = $category ?: ($data['category'] ?? 'Lainnya');
     }
     if ($module === 'goods_debts' && array_key_exists('quantity', $data)) {
         $data['total_value'] = round((float) $data['quantity'] * (float) ($data['unit_price'] ?? 0), 2);
     }

     return $data;
 }
 public function download(string $module,int $id){$d=$this->definition($module);$this->ensureAction($module,'download');abort_unless(in_array($module,['contracts','legal_documents','invoices','expenses','money_debts','goods_debts']),404);$row=$this->scopedQuery($module,$d)->where('id',$id)->first();abort_unless($row && $row->file_path && Storage::disk('local')->exists($row->file_path),404);return Storage::disk('local')->download($row->file_path,$row->file_name ?: basename($row->file_path));}
 private function audit(string $module,string $action,int $id,?array $before,?array $after):void{DB::table('audit_logs')->insert(['user_id'=>auth()->id(),'module'=>$module,'action'=>$action,'record_id'=>$id,'before_data'=>$before?json_encode($before):null,'after_data'=>$after?json_encode($after):null,'ip_address'=>request()->ip(),'created_at'=>now(),'updated_at'=>now()]);}
}
