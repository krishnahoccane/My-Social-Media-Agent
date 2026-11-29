@props(['headers' => []])
<div class="overflow-x-auto">
    <table {{ $attributes->merge(['class' => 'table']) }}>
        @if (count($headers) > 0)
            <thead>
                <tr>
                    @foreach ($headers as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
        @endif
        <tbody>
            {{ $slot }}
        </tbody>
    </table>
</div>
