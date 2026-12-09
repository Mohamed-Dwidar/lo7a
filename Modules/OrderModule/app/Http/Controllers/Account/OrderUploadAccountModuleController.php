<?php

namespace Modules\OrderModule\app\Http\Controllers\Account;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\OrderModule\app\Http\Requests\OrderUploadRequest;
use Modules\OrderModule\app\Services\OrderUploadService;

// the New order screen's uploads (ajax, one file per request): only the logged in student's own uploads
class OrderUploadAccountModuleController extends Controller
{
    public function __construct(private OrderUploadService $uploadService) {}

    public function store(OrderUploadRequest $request)
    {
        $data = $request->validated();
        $upload = $this->uploadService->store($request->user()->userable, $request->file('file'), isset($data['pages']) ? (int) $data['pages'] : null);

        return response()->json($this->uploadService->toJson($upload));
    }

    public function destroy(Request $request, string $uuid)
    {
        abort_unless($this->uploadService->destroy($request->user()->userable, $uuid), 404);

        return response()->json(['message' => __('messages.orders.upload.removed')]);
    }
}
