@extends('layouts.admin')

@section('content')
@php
    $grouped = collect($docs)->groupBy('group', true);
@endphp

<div class="lr-docs" data-lr-docs>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.docs') }}</span>
            <h2>{{ $doc['title'] }}</h2>
            <p>Documentación oficial del sistema, disponible dentro de la aplicación.</p>
        </div>
        <div class="lr-inline">
            <button type="button" class="btn btn-soft btn-lg" onclick="window.print()">
                <i class="bi bi-printer"></i> {{ __('reports.actions.print') }}
            </button>
        </div>
    </div>

    <div class="lr-docs-layout">
        <aside class="lr-docs-nav">
            <label class="form-label" for="docs-search">Buscar documentación</label>
            <input id="docs-search" type="search" class="form-control" placeholder="Manual, caja, PWA, SIFEN…"
                data-docs-search>

            @foreach ($grouped as $group => $items)
                <div class="lr-docs-group" data-docs-group>
                    <div class="lr-docs-group__label">{{ $group }}</div>
                    @foreach ($items as $key => $item)
                        <a href="{{ route('docs.show', $key) }}"
                            class="lr-docs-link {{ $key === $slug ? 'is-active' : '' }}"
                            data-docs-link
                            data-search="{{ strtolower($item['title'].' '.$group) }}">
                            <i class="bi {{ $item['icon'] }}"></i>
                            <span>{{ $item['title'] }}</span>
                        </a>
                    @endforeach
                </div>
            @endforeach
        </aside>

        <main class="lr-docs-main">
            <article class="lr-doc-content" data-doc-content>
                {!! $html !!}
            </article>
        </main>

        <aside class="lr-docs-toc">
            <div class="lr-docs-toc__title">En esta página</div>
            <nav data-docs-toc></nav>
        </aside>
    </div>
</div>

<script>
    (function () {
        const root = document.querySelector('[data-lr-docs]');
        if (!root) return;

        const search = root.querySelector('[data-docs-search]');
        const links = Array.from(root.querySelectorAll('[data-docs-link]'));
        const groups = Array.from(root.querySelectorAll('[data-docs-group]'));

        search?.addEventListener('input', () => {
            const term = search.value.trim().toLowerCase();
            links.forEach((link) => {
                link.hidden = term !== '' && !link.dataset.search.includes(term);
            });
            groups.forEach((group) => {
                const visible = Array.from(group.querySelectorAll('[data-docs-link]')).some((l) => !l.hidden);
                group.hidden = !visible;
            });
        });

        const content = root.querySelector('[data-doc-content]');
        const toc = root.querySelector('[data-docs-toc]');
        const headings = Array.from(content.querySelectorAll('h2'));

        headings.forEach((heading, index) => {
            const id = 'doc-section-' + index;
            heading.id = id;
            const link = document.createElement('a');
            link.href = '#' + id;
            link.textContent = heading.textContent.trim();
            toc.appendChild(link);
        });

        content.querySelectorAll('pre').forEach((block) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'lr-doc-copy';
            button.textContent = 'Copiar';
            button.addEventListener('click', async () => {
                const code = block.querySelector('code')?.innerText || block.innerText;
                try {
                    await navigator.clipboard.writeText(code);
                    button.textContent = 'Copiado';
                } catch (error) {
                    button.textContent = 'No se pudo copiar';
                }
                window.setTimeout(() => { button.textContent = 'Copiar'; }, 1600);
            });
            block.appendChild(button);
        });
    })();
</script>
@endsection
