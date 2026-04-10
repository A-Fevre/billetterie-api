<?php

namespace App\Interfaces\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MetricsController extends Controller
{
    public function __invoke(): Response
    {
        $metrics = [];

        $metrics[] = '# HELP php_info PHP version info';
        $metrics[] = '# TYPE php_info gauge';
        $metrics[] = 'php_info{version="'.PHP_VERSION.'"} 1';

        $metrics[] = '# HELP laravel_cache_hits_total Total cache hits';
        $metrics[] = '# TYPE laravel_cache_hits_total counter';
        $metrics[] = 'laravel_cache_hits_total '.$this->cacheHits();

        $metrics[] = '# HELP laravel_db_connections_total Current DB connection count';
        $metrics[] = '# TYPE laravel_db_connections_total gauge';
        $metrics[] = 'laravel_db_connections_total '.$this->dbConnectionCount();

        $metrics[] = '# HELP laravel_tickets_total Total tickets in database';
        $metrics[] = '# TYPE laravel_tickets_total gauge';
        $metrics[] = 'laravel_tickets_total '.$this->ticketCount();

        $metrics[] = '# HELP laravel_events_total Total events in database';
        $metrics[] = '# TYPE laravel_events_total gauge';
        $metrics[] = 'laravel_events_total '.$this->eventCount();

        return new Response(
            implode("\n", $metrics)."\n",
            200,
            ['Content-Type' => 'text/plain; version=0.0.4']
        );
    }

    private function cacheHits(): int
    {
        try {
            return (int) Cache::get('metrics.cache_hits', 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    private function dbConnectionCount(): int
    {
        try {
            return count(DB::getConnections());
        } catch (\Throwable) {
            return 0;
        }
    }

    private function ticketCount(): int
    {
        try {
            return DB::table('tickets')->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    private function eventCount(): int
    {
        try {
            return DB::table('events')->count();
        } catch (\Throwable) {
            return 0;
        }
    }
}
