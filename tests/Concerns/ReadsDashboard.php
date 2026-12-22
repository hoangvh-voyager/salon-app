<?php

namespace Tests\Concerns;

use Illuminate\Testing\TestResponse;

trait ReadsDashboard
{
    /**
     * The dashboard's props for a response of route('dashboard').
     *
     * @return array<string, mixed>
     */
    protected function dashboardProps(TestResponse $response): array
    {
        $response->assertOk();

        /** @var array{props: array<string, mixed>} $page */
        $page = $response->viewData('page');

        return $page['props'];
    }

    /**
     * The widgets of a dashboard response, keyed by widget key.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function dashboardWidgets(TestResponse $response): array
    {
        /** @var list<array<string, mixed>> $widgets */
        $widgets = $this->dashboardProps($response)['widgets'];

        return array_column($widgets, null, 'key');
    }
}
