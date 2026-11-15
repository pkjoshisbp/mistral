<?php

namespace App\Console\Commands;

use App\Services\AiQualityReviewService;
use Illuminate\Console\Command;

class ScanAiQuality extends Command
{
    protected $signature = 'ai-quality:scan {--hours=24}';
    protected $description = 'Flag AI response quality risks for manual review (read-only with respect to chat and prompts)';

    public function handle(AiQualityReviewService $review): int
    {
        $result = $review->scan(max(1, min(168, (int) $this->option('hours'))));
        $this->line(json_encode($result));
        return isset($result['error']) ? self::FAILURE : self::SUCCESS;
    }
}
