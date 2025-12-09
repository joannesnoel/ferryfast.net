<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Operator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class GenerateDailyReports extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reports:generate-daily';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate daily summary reports for all operators';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Generating daily reports...');

        $yesterday = now()->subDay()->toDateString();

        $operators = Operator::where('is_active', true)->get();

        foreach ($operators as $operator) {
            $stats = $this->generateOperatorDailyStats($operator->id, $yesterday);

            Log::info('Daily report generated', [
                'operator' => $operator->name,
                'date' => $yesterday,
                'stats' => $stats,
            ]);

            $this->line("  - {$operator->name}: {$stats['bookings']} bookings, {$stats['revenue']} revenue");
        }

        $this->info('Daily reports generated for ' . $operators->count() . ' operators.');

        return Command::SUCCESS;
    }

    /**
     * Generate daily statistics for an operator.
     */
    private function generateOperatorDailyStats(int $operatorId, string $date): array
    {
        $bookings = Booking::where('operator_id', $operatorId)
            ->whereDate('created_at', $date)
            ->whereIn('status', ['confirmed', 'completed'])
            ->get();

        return [
            'date' => $date,
            'bookings' => $bookings->count(),
            'passengers' => $bookings->sum('total_passengers'),
            'revenue' => $bookings->sum('total_amount'),
            'platform_fees' => $bookings->sum('platform_fee'),
        ];
    }
}
