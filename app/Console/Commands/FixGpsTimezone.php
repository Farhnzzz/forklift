<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ForkliftLocation;
use Carbon\Carbon;

class FixGpsTimezone extends Command
{
    protected $signature = 'gps:fix-timezone {--dry-run : Show what would be fixed without actually fixing}';
    protected $description = 'Fix GPS timestamp timezone issues';

    public function handle()
    {
        $isDryRun = $this->option('dry-run');
        
        $this->info('Fixing GPS timestamp timezone issues...');
        
        if ($isDryRun) {
            $this->warn('DRY RUN MODE - No data will be updated');
        }

        // Find records where gps_timestamp might be in wrong timezone
        // Looking for records where gps_timestamp date != created_at date
        $problematicRecords = ForkliftLocation::whereRaw('DATE(gps_timestamp) != DATE(created_at)')
            ->whereDate('created_at', '2025-10-03') // Records created today
            ->get();

        $this->info('Found ' . $problematicRecords->count() . ' records with potential timezone issues');

        if ($problematicRecords->count() === 0) {
            $this->info('No timezone issues found.');
            return 0;
        }

        $fixed = 0;
        foreach ($problematicRecords as $record) {
            try {
                // Parse the current GPS timestamp
                $currentGpsTimestamp = Carbon::parse($record->gps_timestamp);
                
                // Check if it seems to be in WIB but stored as UTC
                // If the GPS time is showing as Oct 1st but was created on Oct 3rd,
                // it's likely WIB time stored as UTC
                if ($record->created_at->format('Y-m-d') === '2025-10-03' && 
                    $currentGpsTimestamp->format('Y-m-d') === '2025-10-01') {
                    
                    // Add 7 hours to convert from WIB to UTC
                    $correctedTimestamp = $currentGpsTimestamp->addHours(7);
                    
                    if ($isDryRun) {
                        $this->line("Would fix ID {$record->id}: {$record->gps_timestamp} -> {$correctedTimestamp->toISOString()}");
                    } else {
                        $record->update(['gps_timestamp' => $correctedTimestamp]);
                        $this->line("Fixed ID {$record->id}: {$record->gps_timestamp} -> {$correctedTimestamp->toISOString()}");
                        $fixed++;
                    }
                }
            } catch (\Exception $e) {
                $this->error("Error processing record ID {$record->id}: " . $e->getMessage());
            }
        }

        if (!$isDryRun) {
            $this->info("Successfully fixed {$fixed} records");
        } else {
            $this->warn("Would fix {$fixed} records");
        }

        // Show updated distribution
        $this->line('');
        $this->info('Updated data distribution:');
        
        $distribution = ForkliftLocation::selectRaw('DATE(gps_timestamp) as gps_date, COUNT(*) as count')
            ->groupBy('gps_date')
            ->orderBy('gps_date')
            ->get();
        
        foreach ($distribution as $item) {
            $this->line($item->gps_date . ': ' . $item->count . ' records');
        }

        return 0;
    }
}