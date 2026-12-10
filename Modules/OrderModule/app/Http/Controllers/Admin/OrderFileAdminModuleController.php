<?php

namespace Modules\OrderModule\app\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Modules\OrderModule\app\Http\Requests\OrderPurgeRequest;
use Modules\OrderModule\app\Services\OrderFilePurgeService;

// role:super-admin — the size of the order files and removing those of old closed orders
class OrderFileAdminModuleController extends Controller
{
    public function __construct(private OrderFilePurgeService $purgeService) {}

    // ?days=N: what would be removed (anything else -> the default)
    public function index(Request $request)
    {
        $days = filter_var($request->query('days'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 3650]]) ?: OrderFilePurgeService::DEFAULT_DAYS;

        return view('ordermodule::admin.order-files.index', ['days' => $days, 'summary' => $this->purgeService->summary($days)]);
    }

    public function destroy(OrderPurgeRequest $request)
    {
        $days = (int) $request->validated('days');
        $result = $this->purgeService->purge($days, $request->user());
        $files = fn (int $count) => trans_choice('messages.orders.files_count', $count, ['count' => $count]);

        $message = __('messages.order_files.deleted', ['files' => $files($result['files']), 'size' => Str::fileSize($result['size'])]);
        if ($result['failed'] > 0) {
            $message .= ' ' . __('messages.order_files.failed', ['files' => $files($result['failed'])]);
        }

        return response()->json(['message' => $message, 'redirect' => route('admin.order_files.index', ['days' => $days])]);
    }
}
