<?php

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class PaginationComponentTest extends TestCase
{
    public function test_component_supports_other_modules_and_pagination_parameter_names(): void
    {
        $paginator = new LengthAwarePaginator(collect(range(11, 20)), 100, 10, 2, [
            'path' => '/otro-modulo',
            'pageName' => 'usuarios_page',
        ]);
        $paginator->appends(['busqueda' => 'docente']);

        $html = Blade::render('<x-pagination :paginator="$paginator" label="Páginas de usuarios" />', compact('paginator'));

        $this->assertStringContainsString('aria-label="Páginas de usuarios"', $html);
        $this->assertStringContainsString('usuarios_page=3', $html);
        $this->assertStringContainsString('busqueda=docente', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringContainsString('rel="prev"', $html);
        $this->assertStringContainsString('rel="next"', $html);
    }

    public function test_single_page_shows_summary_without_navigation(): void
    {
        $paginator = new LengthAwarePaginator(collect(['registro']), 1, 6);

        $html = Blade::render('<x-pagination :paginator="$paginator" />', compact('paginator'));

        $this->assertStringContainsString('Mostrando', $html);
        $this->assertStringNotContainsString('<nav', $html);
    }
}
