<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use League\CommonMark\CommonMarkConverter;

class DocsController extends Controller
{
    /**
     * @var array<string, array{file: string, title: string, group: string, icon: string}>
     */
    private array $docs = [
        'manual' => ['file' => 'MANUAL.md', 'title' => 'Manual de uso', 'group' => 'Principal', 'icon' => 'bi-journal-richtext'],
        'guia-rapida' => ['file' => 'GUIA_RAPIDA.md', 'title' => 'Guía rápida', 'group' => 'Principal', 'icon' => 'bi-lightning-charge'],
        'dam-menu' => ['file' => 'DAM_MENU_IMPORT.md', 'title' => 'Menú DAM', 'group' => 'Principal', 'icon' => 'bi-grid-3x3'],
        'smart-dining' => ['file' => 'SMART_DINING.md', 'title' => 'Smart Dining', 'group' => 'Principal', 'icon' => 'bi-qr-code'],
        'installation' => ['file' => 'INSTALLATION.md', 'title' => 'Instalación', 'group' => 'Principal', 'icon' => 'bi-download'],
        'order-workflow' => ['file' => 'ORDER_WORKFLOW.md', 'title' => 'Flujo de pedido', 'group' => 'Operación', 'icon' => 'bi-arrow-repeat'],
        'dining-pos' => ['file' => 'DINING_POS.md', 'title' => 'Mesas y POS táctil', 'group' => 'Operación', 'icon' => 'bi-grid-3x3'],
        'kitchen-workflow' => ['file' => 'KITCHEN_WORKFLOW.md', 'title' => 'Flujo de cocina', 'group' => 'Operación', 'icon' => 'bi-fire'],
        'printing-system' => ['file' => 'PRINTING_SYSTEM.md', 'title' => 'Impresión', 'group' => 'Operación', 'icon' => 'bi-printer'],
        'payment-system' => ['file' => 'PAYMENT_SYSTEM.md', 'title' => 'Caja y pagos', 'group' => 'Operación', 'icon' => 'bi-cash-coin'],
        'refunds' => ['file' => 'REFUNDS.md', 'title' => 'Cancelaciones y devoluciones', 'group' => 'Operación', 'icon' => 'bi-arrow-repeat'],
        'roles-permissions' => ['file' => 'ROLES_PERMISSIONS.md', 'title' => 'Roles y permisos', 'group' => 'Usuarios', 'icon' => 'bi-people'],
        'multi-language' => ['file' => 'MULTI_LANGUAGE.md', 'title' => 'Idiomas', 'group' => 'Configuración', 'icon' => 'bi-translate'],
        'multi-currency' => ['file' => 'MULTI_CURRENCY.md', 'title' => 'Monedas', 'group' => 'Configuración', 'icon' => 'bi-currency-exchange'],
        'database-schema' => ['file' => 'DATABASE_SCHEMA.md', 'title' => 'Modelo de datos', 'group' => 'Configuración', 'icon' => 'bi-database'],
        'state-machines' => ['file' => 'STATE_MACHINES.md', 'title' => 'Estados del sistema', 'group' => 'Configuración', 'icon' => 'bi-diagram-3'],
        'business-rules' => ['file' => 'BUSINESS_RULES.md', 'title' => 'Reglas de negocio', 'group' => 'Configuración', 'icon' => 'bi-list-check'],
        'requirements' => ['file' => 'REQUIREMENTS.md', 'title' => 'Requisitos', 'group' => 'Configuración', 'icon' => 'bi-check2-square'],
        'ui-ux-guidelines' => ['file' => 'UI_UX_GUIDELINES.md', 'title' => 'Diseño táctil', 'group' => 'Diseño', 'icon' => 'bi-input-cursor-text'],
        'security' => ['file' => 'SECURITY.md', 'title' => 'Seguridad', 'group' => 'Diseño', 'icon' => 'bi-shield-lock'],
        'testing-strategy' => ['file' => 'TESTING_STRATEGY.md', 'title' => 'Estrategia de pruebas', 'group' => 'Diseño', 'icon' => 'bi-bug'],
        'pwa' => ['file' => 'PWA.md', 'title' => 'PWA y offline', 'group' => 'Plataforma', 'icon' => 'bi-phone'],
        'sifen-integration' => ['file' => 'SIFEN_INTEGRATION.md', 'title' => 'SIFEN / e-Kuatia', 'group' => 'Plataforma', 'icon' => 'bi-file-earmark-check'],
        'sifen-sources' => ['file' => 'SIFEN_SOURCES.md', 'title' => 'Fuentes DNIT', 'group' => 'Plataforma', 'icon' => 'bi-link-45deg'],
        'fiscal-adapter' => ['file' => 'FISCAL_ADAPTER.md', 'title' => 'Adaptador fiscal', 'group' => 'Plataforma', 'icon' => 'bi-plug'],
        'production-checklist' => ['file' => 'CHECKLIST_PRODUCCION.md', 'title' => 'Checklist de producción', 'group' => 'Lanzamiento', 'icon' => 'bi-clipboard-check'],
        'real-testing' => ['file' => 'PRUEBAS_REALES.md', 'title' => 'Pruebas reales', 'group' => 'Lanzamiento', 'icon' => 'bi-tablet'],
        'changelog' => ['file' => 'CHANGELOG.md', 'title' => 'Novedades', 'group' => 'Lanzamiento', 'icon' => 'bi-clock-history'],
    ];

    public function index(): Response
    {
        return $this->show('manual');
    }

    public function show(string $slug): Response
    {
        abort_unless(isset($this->docs[$slug]), 404);

        $doc = $this->docs[$slug];
        $path = base_path('docs'.DIRECTORY_SEPARATOR.$doc['file']);
        abort_unless(is_file($path), 404);

        $converter = new CommonMarkConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        $html = $converter->convert((string) file_get_contents($path))->__toString();

        $html = preg_replace_callback(
            '/href="([A-Za-z0-9_-]+)\.md"/',
            fn (array $matches): string => 'href="'.route('docs.show', strtolower($matches[1])).'"',
            $html,
        ) ?? $html;

        return response()->view('docs.index', [
            'slug' => $slug,
            'doc' => $doc,
            'html' => $html,
            'docs' => $this->docs,
        ]);
    }
}
