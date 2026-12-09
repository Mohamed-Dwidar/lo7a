<?php

namespace Modules\PaperModule\app\Http\Controllers\Admin;

use Illuminate\Routing\Controller;
use Modules\PaperModule\app\Http\Requests\PaperPriceRequest;
use Modules\PaperModule\app\Services\PaperPriceService;

// can:pricing — the price matrix (types x sizes), saved in one ajax submit
class PaperPriceAdminModuleController extends Controller
{
    private $paperPriceService;

    public function __construct(PaperPriceService $paperPriceService)
    {
        $this->paperPriceService = $paperPriceService;
    }

    public function edit()
    {
        return view('papermodule::admin.paper-prices.edit', $this->paperPriceService->matrix());
    }

    public function update(PaperPriceRequest $request)
    {
        $this->paperPriceService->saveMatrix((array) $request->validated('prices', []));

        return response()->json(['message' => __('messages.paper_prices.saved')]);
    }
}
