<?php

namespace Modules\OrderModule\app\Console;

use Illuminate\Console\Command;
use Modules\OrderModule\app\Services\OrderUploadService;

// hourly (OrderModuleServiceProvider): uploads no order took within config('ordermodule.upload_ttl_hours') are deleted
class CleanOrderUploadsCommand extends Command
{
    protected $signature = 'orders:clean-uploads';

    protected $description = 'Delete New order uploads that no order used (file + row) after the TTL';

    public function handle(OrderUploadService $uploadService): int
    {
        $count = $uploadService->cleanup();
        $this->info("Deleted {$count} unused upload(s).");

        return self::SUCCESS;
    }
}
