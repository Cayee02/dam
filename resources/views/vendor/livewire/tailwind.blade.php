@if ($paginator->hasPages())
    @php
        $pageName = $paginator->getPageName();
    @endphp

    <nav class="lr-pagination" role="navigation" aria-label="{{ __('pagination.label') }}">
        <span class="lr-pagination__info">
            {{ __('pagination.showing', [
                'first' => $paginator->firstItem(),
                'last' => $paginator->lastItem(),
                'total' => $paginator->total(),
            ]) }}
        </span>

        <div class="lr-pagination__pages">
            <button type="button" class="lr-pagination__arrow" aria-label="{{ __('pagination.previous') }}"
                @if ($paginator->onFirstPage()) disabled
                @else wire:click="previousPage('{{ $pageName }}')" @endif>
                <i class="bi bi-chevron-left"></i>
            </button>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="lr-pagination__dots" aria-hidden="true">{{ $element }}</span>
                @elseif (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page === $paginator->currentPage())
                            <span class="lr-pagination__page is-active" aria-current="page">{{ $page }}</span>
                        @else
                            <button type="button" class="lr-pagination__page"
                                wire:click="gotoPage({{ $page }}, '{{ $pageName }}')"
                                aria-label="{{ __('pagination.page', ['page' => $page]) }}">{{ $page }}</button>
                        @endif
                    @endforeach
                @endif
            @endforeach

            <button type="button" class="lr-pagination__arrow" aria-label="{{ __('pagination.next') }}"
                @if ($paginator->hasMorePages()) wire:click="nextPage('{{ $pageName }}')"
                @else disabled @endif>
                <i class="bi bi-chevron-right"></i>
            </button>
        </div>
    </nav>
@endif
