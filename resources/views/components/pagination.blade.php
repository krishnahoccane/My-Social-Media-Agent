@props(['paginator' => null])

@if ($paginator && $paginator->hasPages())
    <div class="border-t hairline px-4 py-3">
        {{ $paginator->links() }}
    </div>
@endif
