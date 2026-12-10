<?php

namespace Modules\OrderModule\app\Http\Controllers\Admin;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Modules\OrderModule\app\Http\Requests\OrderCancelRequest;
use Modules\OrderModule\app\Http\Requests\OrderDeliveryRequest;
use Modules\OrderModule\app\Http\Requests\OrderNotesRequest;
use Modules\OrderModule\app\Http\Requests\OrderPagesRequest;
use Modules\OrderModule\app\Http\Requests\OrderPaymentRequest;
use Modules\OrderModule\app\Http\Requests\OrderPrintedRequest;
use Modules\OrderModule\app\Http\Requests\OrderRefundRequest;
use Modules\OrderModule\app\Http\Requests\OrderStatusRequest;
use Modules\OrderModule\app\Models\Order;
use Modules\OrderModule\app\Models\OrderStatus;
use Modules\OrderModule\app\Services\OrderAdminService;
use Modules\OrderModule\app\Services\OrderStatsService;
use Modules\OrderModule\app\Services\OrderStatusService;
use Modules\OrderModule\app\Services\OrderZipService;
use Modules\PaperModule\app\Services\PaperSizeService;
use Modules\PaperModule\app\Services\PaperTypeService;
use Modules\PickupPointModule\app\Services\PickupPointService;
use Modules\ZoneModule\app\Services\ZoneService;
use Yajra\DataTables\Facades\DataTables;

// can:orders — the orders list, the order page and its actions (popups, ajax)
class OrderAdminModuleController extends Controller
{
    // the filters sent by the list besides the search, the status tab and the dates (student_id: the table of the admin student page)
    const FILTERS = ['student_id', 'pickup_point_id', 'zone_id', 'payment_method', 'payment_status', 'paper_type_id', 'paper_size_id', 'review', 'late', 'next12h'];

    const DATE_FILTERS = ['placed_from', 'placed_to', 'delivery_from', 'delivery_to'];

    public function __construct(
        private OrderAdminService $orderService,
        private OrderStatusService $statusService,
    ) {}

    public function index(PickupPointService $pickupPointService, ZoneService $zoneService, PaperTypeService $paperTypeService, PaperSizeService $paperSizeService)
    {
        $paper = fn ($rows) => $rows->mapWithKeys(fn ($row) => [$row->id => ['name' => $row->name, 'active' => (bool) $row->is_active]])->all();

        return view('ordermodule::admin.orders.index', [
            'statuses' => $this->statusService->all(),
            'counts' => $this->orderService->statusCounts([]),
            'points' => $pickupPointService->filterOptions(),
            'zones' => $zoneService->filterOptions(),
            'types' => $paper($paperTypeService->ordered()),
            'sizes' => $paper($paperSizeService->ordered()),
        ]);
    }

    // new-order alerts of every admin page (order-alerts.js): ?after=<last order id the browser has seen>, JSON only
    public function poll(Request $request, OrderStatsService $statsService)
    {
        $after = $request->query('after');

        return response()->json($statsService->poll(is_string($after) && ctype_digit($after) ? (int) $after : null));
    }

    // DataTables server side; "counts" = the numbers on the status tabs
    public function data(Request $request)
    {
        $filters = $this->filters($request);
        // one student's orders (the student page): the scope of the list, not only a filter, so "recordsTotal" counts just them
        $table = DataTables::eloquent($this->orderService->listQuery($filters['student_id'] === '' ? null : (int) $filters['student_id']));
        // no column order chosen: the soonest delivery first
        if (! collect((array) $request->input('order', []))->contains(fn ($item) => in_array($item['dir'] ?? '', ['asc', 'desc'], true))) {
            $table->order(fn ($query) => $query->orderBy('orders.delivery_at')->orderBy('orders.id'));
        }

        return $table
            ->filter(fn ($query) => $this->orderService->applyFilters($query, $filters))
            ->setRowId(fn ($order) => 'row-' . $order->id)
            ->setRowClass(fn ($order) => $order->isLate() ? 'order-late' : '')
            ->orderColumn('code', 'orders.id $1')
            ->orderColumn('student', 'students.name $1')
            ->orderColumn('boards', 'boards_count $1')
            ->orderColumn('delivery_at', 'orders.delivery_at $1, orders.id $1')
            ->orderColumn('total', 'orders.total $1')
            ->addColumn('code_html', fn ($order) => view('ordermodule::admin.orders.partials.code', compact('order'))->render())
            ->addColumn('student_html', fn ($order) => e($order->student_name) . '<div class="small text-muted" dir="ltr">' . e($order->student_phone) . '</div>')
            ->addColumn('boards_html', fn ($order) => e(trans_choice('orders.files_count', $order->files_count, ['count' => $order->files_count]))
                . '<div class="small text-muted">' . e(trans_choice('orders.boards_count', (int) $order->boards_count, ['count' => (int) $order->boards_count])) . '</div>')
            ->addColumn('destination_html', fn ($order) => '<i class="ti ' . ($order->destination_type === Order::DESTINATION_PICKUP_POINT ? 'ti-building' : 'ti-map-pin') . '"></i> '
                . e($order->destination_type === Order::DESTINATION_PICKUP_POINT ? $order->pickup_point_name : $order->zone_name))
            ->addColumn('delivery_html', fn ($order) => view('ordermodule::admin.orders.partials.delivery-time', compact('order'))->render())
            ->addColumn('total_text', fn ($order) => e(Str::money($order->total)))
            ->addColumn('payment_html', fn ($order) => view('ordermodule::admin.orders.partials.payment', compact('order'))->render())
            ->addColumn('status_html', fn ($order) => view('ordermodule::partials.status-badge', ['status' => $order->orderStatus])->render())
            ->rawColumns(['code_html', 'delivery_html', 'student_html', 'boards_html', 'destination_html', 'payment_html', 'status_html'])
            ->only(['DT_RowId', 'DT_RowClass', 'code_html', 'delivery_html', 'student_html', 'boards_html', 'destination_html', 'total_text', 'payment_html', 'status_html'])
            ->with('counts', collect($this->orderService->statusCounts($filters))->mapWithKeys(fn ($count, $key) => ['orders-' . $key => $count])->all())
            ->toJson();
    }

    private function filters(Request $request): array
    {
        $filters = ['search' => $request->input('search.value'), 'status' => $request->input('status')];
        foreach (self::FILTERS as $name) {
            $value = $request->input($name);
            $filters[$name] = is_scalar($value) ? (string) $value : '';
        }
        foreach (self::DATE_FILTERS as $name) {
            $value = (string) (is_scalar($request->input($name)) ? $request->input($name) : '');
            $filters[$name] = Carbon::hasFormat($value, 'Y-m-d') ? Carbon::createFromFormat('!Y-m-d', $value) : null;
        }

        return $filters;
    }

    public function show(int $id)
    {
        $order = $this->orderService->find($id);

        return view('ordermodule::admin.orders.show', [
            'order' => $order,
            'printed' => $order->files->whereNotNull('printed_at')->count(),
            'hasFiles' => $order->files->contains(fn ($file) => ! $file->isPurged()),
        ]);
    }

    /* ---------------- files ---------------- */

    public function download(int $id, int $file)
    {
        return $this->orderService->downloadFile($id, $file) ?? $this->fileRemoved($id);
    }

    public function zip(int $id, OrderZipService $zipService)
    {
        $order = $this->orderService->find($id);
        $path = $zipService->build($order);

        return $path === null ? $this->fileRemoved($id)
            : response()->download($path, $order->code . '.zip', ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }

    private function fileRemoved(int $id)
    {
        return redirect()->route('admin.orders.show', $id)->withErrors(['file' => __('orders.show.file_removed')]);
    }

    // the "Printed" switch of a file: the progress and the "who / when" line change in place
    public function printed(OrderPrintedRequest $request, int $id, int $file)
    {
        $row = $this->orderService->setPrinted($id, $file, (bool) $request->validated('printed'), $request->user());
        [, $printed] = $this->orderService->printedCounts($id);

        return response()->json([
            'message' => __($row->printed_at ? 'orders.admin.printed_on' : 'orders.admin.printed_off'),
            'counts' => [
                'printed' => $printed,
                'printed-by-' . $row->id => $row->printed_at ? $request->user()->displayName() . ' · ' . Str::dateTime($row->printed_at) : '',
            ],
        ]);
    }

    public function editPages(int $id, int $file)
    {
        return view('ordermodule::admin.orders.pages', ['order' => $this->orderService->find($id), 'file' => $this->orderService->findFile($id, $file)]);
    }

    public function updatePages(OrderPagesRequest $request, int $id, int $file)
    {
        $this->orderService->fixPages($id, $file, (int) $request->validated('pages'), $request->user());

        return $this->saved($id, 'pages_saved');
    }

    /* ---------------- actions ---------------- */

    public function editStatus(int $id)
    {
        $order = $this->orderService->find($id);

        return view('ordermodule::admin.orders.status', [
            'order' => $order,
            'options' => $this->statusService->all()->map(fn (OrderStatus $status) => $status->label())->all(),
            'newDelivery' => $this->orderService->needsNewDelivery($order->status, OrderStatus::OUT_FOR_DELIVERY),
        ]);
    }

    public function updateStatus(OrderStatusRequest $request, int $id)
    {
        $this->orderService->changeStatus($id, $request->validated('status'), $request->user(), $request->validated('note'), $request->deliveryAt());

        return $this->saved($id, 'status_saved');
    }

    public function editCancel(int $id)
    {
        return view('ordermodule::admin.orders.cancel', ['order' => $this->orderService->find($id)]);
    }

    public function cancel(OrderCancelRequest $request, int $id)
    {
        $this->orderService->changeStatus($id, OrderStatus::CANCELLED, $request->user(), $request->validated('reason'));

        return response()->json(['message' => __('orders.cancelled'), 'redirect' => route('admin.orders.show', $id)]);
    }

    public function payment(OrderPaymentRequest $request, int $id)
    {
        $this->orderService->setPaid($id, (bool) $request->validated('paid'), $request->user());

        return $this->saved($id, 'payment_saved');
    }

    // only while there is something to give back
    public function editRefund(int $id)
    {
        $order = $this->orderService->find($id);
        abort_unless($order->paymentState() === Order::PAYMENT_REFUND, 404);

        return view('ordermodule::admin.orders.refund', ['order' => $order]);
    }

    public function updateRefund(OrderRefundRequest $request, int $id)
    {
        $this->orderService->markRefunded($id, (float) $request->validated('amount'), $request->user(), $request->validated('note'));

        return $this->saved($id, 'refund_saved');
    }

    public function editDelivery(int $id)
    {
        return view('ordermodule::admin.orders.delivery', ['order' => $this->orderService->find($id)]);
    }

    public function updateDelivery(OrderDeliveryRequest $request, int $id)
    {
        $this->orderService->updateDelivery($id, ['delivery_at' => $request->deliveryAt()] + $request->validated(), $request->user());

        return $this->saved($id, 'delivery_saved');
    }

    public function editNotes(int $id)
    {
        return view('ordermodule::admin.orders.notes', ['order' => $this->orderService->find($id)]);
    }

    public function updateNotes(OrderNotesRequest $request, int $id)
    {
        $this->orderService->updateNotes($id, $request->validated('admin_notes'));

        return $this->saved($id, 'notes_saved');
    }

    // every action answers the same: a toast and the order page again
    private function saved(int $id, string $message)
    {
        return response()->json(['message' => __('orders.admin.' . $message), 'redirect' => route('admin.orders.show', $id)]);
    }
}
