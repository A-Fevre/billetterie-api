<?php

namespace Tests\Feature\Api;

use Tests\TestCase;

class MetricsTest extends TestCase
{
    public function test_metrics_endpoint_returns_prometheus_format(): void
    {
        $response = $this->get('/api/metrics');

        $response->assertStatus(200);
        $this->assertStringStartsWith('text/plain; version=0.0.4', $response->headers->get('Content-Type'));
    }

    public function test_metrics_contains_php_info(): void
    {
        $response = $this->get('/api/metrics');

        $this->assertStringContainsString('# HELP php_info', $response->getContent());
        $this->assertStringContainsString('# TYPE php_info gauge', $response->getContent());
        $this->assertStringContainsString('php_info{version="'.PHP_VERSION.'"}', $response->getContent());
    }

    public function test_metrics_contains_cache_hits(): void
    {
        $response = $this->get('/api/metrics');

        $this->assertStringContainsString('# HELP laravel_cache_hits_total', $response->getContent());
        $this->assertStringContainsString('# TYPE laravel_cache_hits_total counter', $response->getContent());
        $this->assertStringContainsString('laravel_cache_hits_total', $response->getContent());
    }

    public function test_metrics_contains_db_connections(): void
    {
        $response = $this->get('/api/metrics');

        $this->assertStringContainsString('# HELP laravel_db_connections_total', $response->getContent());
        $this->assertStringContainsString('laravel_db_connections_total', $response->getContent());
    }

    public function test_metrics_contains_tickets_total(): void
    {
        $response = $this->get('/api/metrics');

        $this->assertStringContainsString('# HELP laravel_tickets_total', $response->getContent());
        $this->assertStringContainsString('laravel_tickets_total', $response->getContent());
    }

    public function test_metrics_contains_events_total(): void
    {
        $response = $this->get('/api/metrics');

        $this->assertStringContainsString('# HELP laravel_events_total', $response->getContent());
        $this->assertStringContainsString('laravel_events_total', $response->getContent());
    }
}
