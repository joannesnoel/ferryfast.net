<?php

namespace App\Console\Commands;

use App\Enums\ScheduleStatus;
use App\Models\Operator;
use App\Models\Schedule;
use App\Models\ScheduleAccommodation;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ExtendSchedules extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'schedules:extend
                            {--days= : How many days ahead to keep sailings for (default: ferry.schedules.auto_extend_days)}
                            {--operator= : Only extend this operator (slug)}
                            {--lookback=7 : Days of history to learn the recurring pattern from}
                            {--dry-run : Report what would be created without writing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Keep sailings available by repeating each operator\'s recent weekly pattern into the coming days';

    /**
     * Execute the console command.
     *
     * The "pattern" is every distinct (route, vessel, departure time, arrival time)
     * that sailed in the lookback window. For each day up to the horizon that
     * does not already have that sailing, one is created with full capacity and
     * the fares of the most recent matching sailing.
     */
    public function handle(): int
    {
        $days = (int) ($this->option('days') ?? config('ferry.schedules.auto_extend_days', 0));
        $lookback = max(1, (int) $this->option('lookback'));
        $dryRun = (bool) $this->option('dry-run');

        if ($days <= 0) {
            $this->info('Automatic schedule extension is disabled (SCHEDULE_AUTO_EXTEND_DAYS=0).');
            return Command::SUCCESS;
        }

        $operators = Operator::query()
            ->where('status', 'active')
            ->when($this->option('operator'), fn ($q, $slug) => $q->where('slug', $slug))
            ->get();

        $horizon = Carbon::today()->addDays($days);
        $totalCreated = 0;

        foreach ($operators as $operator) {
            $created = $this->extendOperator($operator, $lookback, $horizon, $dryRun);
            $totalCreated += $created;
            $this->line(sprintf('  %-30s %s %d sailing(s) through %s', $operator->name, $dryRun ? 'would add' : 'added', $created, $horizon->toDateString()));
        }

        Log::info('schedules:extend finished', ['created' => $totalCreated, 'through' => $horizon->toDateString(), 'dry_run' => $dryRun]);
        $this->info(($dryRun ? 'Would create ' : 'Created ') . $totalCreated . ' sailing(s).');

        return Command::SUCCESS;
    }

    private function extendOperator(Operator $operator, int $lookback, Carbon $horizon, bool $dryRun): int
    {
        $since = Carbon::today()->subDays($lookback);

        // Most recent sailing per recurring slot; it carries the fares to copy
        $patterns = Schedule::query()
            ->where('operator_id', $operator->id)
            ->whereDate('departure_date', '>=', $since)
            ->whereIn('status', [ScheduleStatus::SCHEDULED, ScheduleStatus::DELAYED, ScheduleStatus::BOARDING, ScheduleStatus::DEPARTED, ScheduleStatus::ARRIVED])
            ->with('accommodations')
            ->orderByDesc('departure_date')
            ->get()
            ->unique(fn (Schedule $s) => implode('|', [$s->route_id, $s->vessel_id, $s->departure_time->format('H:i'), $s->arrival_time->format('H:i')]));

        if ($patterns->isEmpty()) {
            return 0;
        }

        // Existing (date, route, vessel, time) keys so nothing is duplicated
        $existing = Schedule::query()
            ->where('operator_id', $operator->id)
            ->whereDate('departure_date', '>=', Carbon::today())
            ->whereDate('departure_date', '<=', $horizon)
            ->get()
            ->map(fn (Schedule $s) => implode('|', [$s->departure_date->toDateString(), $s->route_id, $s->vessel_id, $s->departure_time->format('H:i')]))
            ->flip();

        $created = 0;

        for ($date = Carbon::today(); $date->lte($horizon); $date->addDay()) {
            foreach ($patterns as $template) {
                $departure = $template->departure_time->format('H:i');
                $key = implode('|', [$date->toDateString(), $template->route_id, $template->vessel_id, $departure]);

                if (isset($existing[$key])) {
                    continue;
                }

                // Do not create sailings that have already left today
                $departureAt = Carbon::parse($date->toDateString() . ' ' . $departure);
                if ($departureAt->lt(now())) {
                    continue;
                }

                if (!$dryRun) {
                    $this->cloneSailing($template, $date);
                }

                $existing[$key] = true;
                $created++;
            }
        }

        return $created;
    }

    private function cloneSailing(Schedule $template, Carbon $date): void
    {
        DB::transaction(function () use ($template, $date) {
            $schedule = Schedule::create([
                'operator_id' => $template->operator_id,
                'route_id' => $template->route_id,
                'vessel_id' => $template->vessel_id,
                'departure_date' => $date->toDateString(),
                'departure_time' => $template->departure_time->format('H:i'),
                'arrival_time' => $template->arrival_time->format('H:i'),
                'status' => ScheduleStatus::SCHEDULED,
                'booking_open_until' => null,
                'notes' => null,
            ]);

            foreach ($template->accommodations as $acc) {
                $capacity = $acc->total_capacity ?: $acc->total_slots ?: $acc->available_slots;

                ScheduleAccommodation::create([
                    'schedule_id' => $schedule->id,
                    'vessel_accommodation_id' => $acc->vessel_accommodation_id,
                    'accommodation_class_id' => $acc->accommodation_class_id,
                    'adult_price' => $acc->adult_price,
                    'child_price' => $acc->child_price,
                    'infant_price' => $acc->infant_price,
                    'available_slots' => $capacity,
                    'total_slots' => $capacity,
                    'total_capacity' => $capacity,
                    'status' => 'available',
                ]);
            }
        });
    }
}
