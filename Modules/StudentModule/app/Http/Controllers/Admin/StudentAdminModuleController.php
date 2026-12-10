<?php

namespace Modules\StudentModule\app\Http\Controllers\Admin;

use App\Http\Requests\RowActiveRequest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Modules\PickupPointModule\app\Services\PickupPointService;
use Modules\StudentModule\app\Http\Requests\StudentAdminRequest;
use Modules\StudentModule\app\Services\StudentAddressService;
use Modules\StudentModule\app\Services\StudentAdminService;
use Modules\UserModule\app\Contracts\Userable;
use Yajra\DataTables\Facades\DataTables;

/**
 * can:students — the students list, a student's page, add / edit in the popup (ajax), active switch, password link, delete (soft).
 * The row id is "student-{id}", not the bare id: the student page also holds the orders table, whose rows are row-{order id}.
 */
class StudentAdminModuleController extends Controller
{
    const FILTERS = ['search', 'pickup_point_id', 'status', 'orders', 'balance'];

    const DATE_FILTERS = ['registered_from', 'registered_to'];

    public function __construct(
        private StudentAdminService $studentService,
        private PickupPointService $pickupPointService,
    ) {}

    public function index()
    {
        return view('studentmodule::admin.students.index', [
            'colleges' => $this->pickupPointService->filterOptions(),
            'statuses' => Userable::STATUSES,
        ]);
    }

    // DataTables server side
    public function data(Request $request)
    {
        return $this->table(['search' => $request->input('search.value')] + $request->all())->toJson();
    }

    // the list columns, for data() and for one row after a change (row())
    private function table(array $input, $id = null)
    {
        $filters = $this->filters($input);
        $query = $this->studentService->listQuery();
        if ($id) {
            $query->where('students.id', $id);
        }

        return DataTables::eloquent($query)
            ->filter(fn ($query) => $this->studentService->applyFilters($query, $filters))
            ->setRowId(fn ($student) => 'row-student-' . $student->id)
            ->orderColumn('name', 'students.name $1')
            ->orderColumn('college', 'pickup_points.name $1')
            ->orderColumn('orders_count', 'orders_count $1')
            ->orderColumn('paid_total', 'paid_total $1')
            ->orderColumn('last_order_at', 'last_order_at $1')
            ->orderColumn('balance', 'students.balance $1')
            ->orderColumn('created_at', 'students.created_at $1, students.id $1')
            ->addColumn('name_html', fn ($student) => '<a href="' . route('admin.students.show', $student->id) . '" class="fw-semibold">' . e($student->name) . '</a>'
                . '<div class="small text-muted" dir="ltr">' . e($student->phone ?: '—') . '</div>')
            ->addColumn('college_text', fn ($student) => e($student->college_name ?? '—'))
            ->addColumn('orders_text', fn ($student) => (int) $student->orders_count)
            ->addColumn('paid_text', fn ($student) => $this->moneyHtml($student->paid_total))
            ->addColumn('last_order_text', fn ($student) => $student->last_order_at ? e(Str::date($student->last_order_at))
                : '<span class="text-muted">' . e(__('messages.students.no_orders')) . '</span>')
            ->addColumn('balance_text', fn ($student) => $this->moneyHtml($student->balance, 'fw-bold text-primary'))
            ->addColumn('registered_text', fn ($student) => e(Str::date($student->created_at)))
            ->addColumn('active_html', fn ($student) => view('studentmodule::admin.students.partials.active-toggle', compact('student'))->render())
            ->addColumn('actions', fn ($student) => view('studentmodule::admin.students.partials.row-actions', compact('student'))->render())
            ->rawColumns(['name_html', 'paid_text', 'last_order_text', 'balance_text', 'active_html', 'actions'])
            ->only(['DT_RowId', 'name_html', 'college_text', 'orders_text', 'paid_text', 'last_order_text', 'balance_text', 'registered_text', 'active_html', 'actions']);
    }

    // an amount of the list: muted at 0, else with $class
    private function moneyHtml($amount, string $class = ''): string
    {
        $class = (float) $amount > 0 ? $class : 'text-muted';
        $money = e(Str::money($amount));

        return $class === '' ? $money : '<span class="' . $class . '">' . $money . '</span>';
    }

    private function filters(array $input): array
    {
        $text = fn ($value) => is_scalar($value) ? (string) $value : '';
        $filters = [];
        foreach (self::FILTERS as $name) {
            $filters[$name] = $text($input[$name] ?? '');
        }
        foreach (self::DATE_FILTERS as $name) {
            $value = $text($input[$name] ?? '');
            $filters[$name] = Carbon::hasFormat($value, 'Y-m-d') ? Carbon::createFromFormat('!Y-m-d', $value) : null;
        }

        return $filters;
    }

    // the updated row with the list filters (list[...]), null when it does not match them any more
    private function row(Request $request, $id)
    {
        return $this->table((array) $request->input('list', []), $id)->toArray()['data'][0] ?? null;
    }

    public function show(StudentAddressService $addressService, $id)
    {
        $student = $this->studentService->findOne($id);

        return view('studentmodule::admin.students.show', [
            'student' => $student,
            'address' => $addressService->defaultFor($student),
            'totals' => $this->studentService->orderTotals($student),
            'referrals' => $this->studentService->referrals($student),
            'couponUses' => $this->studentService->couponUses($student),
            'canDelete' => $this->studentService->canDelete($student),
        ]);
    }

    public function create()
    {
        return view('studentmodule::admin.students.create', ['colleges' => $this->collegeOptions()]);
    }

    public function store(StudentAdminRequest $request)
    {
        $sent = $this->studentService->create($request->validated());

        return response()->json([
            'message' => __($sent ? 'messages.students.created' : 'messages.students.created_no_email'),
            'reload' => true,
            'redirect' => route('admin.students.index'),
        ]);
    }

    public function edit($id)
    {
        return view('studentmodule::admin.students.edit', ['student' => $this->studentService->findOne($id), 'colleges' => $this->collegeOptions()]);
    }

    public function update(StudentAdminRequest $request, $id)
    {
        $this->studentService->update($id, $request->validated());

        return $this->changed($request, $id, 'updated');
    }

    // the switch of a list row / of the student page
    public function active(RowActiveRequest $request, $id)
    {
        $student = $this->studentService->setActive($id, (bool) $request->validated('is_active'));

        return $this->changed($request, $id, $student->isActive() ? 'activated' : 'deactivated');
    }

    // from the list: the row is updated; from the student page: it loads again
    private function changed(Request $request, $id, string $message)
    {
        return response()->json([
            'message' => __('messages.students.' . $message),
            'row' => $this->row($request, $id),
            'redirect' => route('admin.students.show', $id),
        ]);
    }

    public function passwordLink($id)
    {
        if ($error = $this->studentService->sendPasswordLink($id)) {
            return response()->json(['message' => $error], 422);
        }

        return response()->json(['message' => __('messages.students.link_sent')]);
    }

    public function destroy($id)
    {
        if ($error = $this->studentService->deleteOne($id)) {
            return response()->json(['message' => $error], 422);
        }

        return response()->json([
            'message' => __('messages.students.deleted'),
            'redirect' => route('admin.students.index'),
        ]);
    }

    // the colleges a student can have (active ones): [id => name]
    private function collegeOptions(): array
    {
        return $this->pickupPointService->activePoints()->pluck('name', 'id')->all();
    }
}
