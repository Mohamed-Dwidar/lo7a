<?php

namespace Modules\OrderModule\app\Http\Controllers\Account;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\OrderModule\app\Http\Requests\OrderQuoteRequest;
use Modules\OrderModule\app\Http\Requests\OrderRequest;
use Modules\OrderModule\app\Services\OrderPricingService;
use Modules\OrderModule\app\Services\OrderService;
use Modules\OrderModule\app\Services\OrderStatusService;
use Modules\PickupPointModule\app\Services\PickupPointService;
use Modules\SettingModule\app\Services\SettingService;
use Modules\StudentModule\app\Services\StudentAddressService;
use Modules\ZoneModule\app\Services\ZoneService;

// the logged in student's orders (/account/orders): his own only, never by another student's id
class OrderAccountModuleController extends Controller
{
    public function __construct(
        private OrderService $orderService,
        private OrderPricingService $pricingService,
        private PickupPointService $pickupPointService,
        private ZoneService $zoneService,
        private StudentAddressService $addressService,
        private SettingService $settingService,
        private OrderStatusService $statusService,
    ) {}

    public function index(Request $request)
    {
        return view('ordermodule::account.index', [
            'orders' => $this->orderService->paginateFor($request->user()->userable),
            'whatsapp' => $this->whatsappNumber(),
        ]);
    }

    public function create(Request $request)
    {
        $student = $request->user()->userable;

        return view('ordermodule::account.create', [
            'student' => $student,
            'options' => $this->pricingService->optionsForScreen(),
            'points' => $this->pickupPointService->activePoints(),
            'zones' => $this->zoneService->activeZones()->pluck('name', 'id')->all(),
            'address' => $this->addressService->defaultFor($student),
            'payment' => [
                'instapay_number' => $this->settingService->get('instapay_number'),
                'instapay_name' => $this->settingService->get('instapay_name'),
                'wallet_number' => $this->settingService->get('wallet_number'),
            ],
            'leadHours' => $this->orderService->leadHours(),
            'earliest' => $this->orderService->earliestDelivery(),
            'firstSlot' => $this->orderService->firstSlot(),
            'latest' => $this->orderService->latestDelivery(),
            'timeSlots' => $this->orderService->timeSlots(),
            'maxFileMb' => (int) $this->settingService->get('max_file_size_mb'),
            'maxFiles' => (int) config('ordermodule.max_files', 30),
        ]);
    }

    // the summary of the New order screen (JSON): the page shows only this
    public function quote(OrderQuoteRequest $request)
    {
        return response()->json($this->pricingService->quote($request->user()->userable, $request->validated()));
    }

    public function store(OrderRequest $request)
    {
        $order = $this->orderService->place($request->user()->userable, $request->user(), $request->orderData());
        $redirect = route('account.orders.show', $order->id);

        if ($request->expectsJson()) {
            return response()->json(['message' => __('messages.orders.placed', ['code' => $order->code]), 'redirect' => $redirect]);
        }

        return redirect($redirect)->with('success', __('messages.orders.placed', ['code' => $order->code]));
    }

    public function show(Request $request, int $id)
    {
        $order = $this->orderService->findFor($request->user()->userable, $id);
        abort_unless($order, 404);

        return view('ordermodule::account.show', [
            'order' => $order,
            'payment' => [
                'instapay_number' => $this->settingService->get('instapay_number'),
                'instapay_name' => $this->settingService->get('instapay_name'),
                'wallet_number' => $this->settingService->get('wallet_number'),
            ],
            'whatsapp' => $this->whatsappNumber(),
            'trackerSteps' => $this->statusService->trackerSteps(),
        ]);
    }

    // one of the student's own files (private disk, streamed; another student's -> 404)
    public function download(Request $request, int $id, int $file)
    {
        return $this->orderService->downloadFile($request->user()->userable, $id, $file)
            ?? redirect()->route('account.orders.show', $id)->withErrors(['file' => __('messages.orders.show.file_removed')]);
    }

    // the contact WhatsApp number as wa.me wants it (digits only; "" = not set)
    private function whatsappNumber(): string
    {
        return preg_replace('/\D/', '', (string) $this->settingService->get('whatsapp_number'));
    }

    public function cancel(Request $request, int $id)
    {
        $error = $this->orderService->cancel($request->user()->userable, $request->user(), $id);
        if ($error !== null) {
            return redirect()->route('account.orders.show', $id)->withErrors(['order' => $error]);
        }

        return redirect()->route('account.orders.show', $id)->with('success', __('messages.orders.cancelled'));
    }
}
