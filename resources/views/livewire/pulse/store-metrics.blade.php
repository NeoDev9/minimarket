<x-pulse::card :cols="$cols" :rows="$rows" :class="$class" wire:poll.5s="">
    <x-pulse::card-header
        name="Métricas por tienda"
        details="últimos {{ $this->periodForHumans() }}"
        title="Consulta: {{ number_format($queryTime) }}ms; actualizada: {{ $runAt }} UTC"
    >
        <x-slot:icon>
            <x-pulse::icons.scale />
        </x-slot:icon>
    </x-pulse::card-header>

    <x-pulse::scroll :expand="$expand">
        @if ($storeMetrics->isEmpty())
            <x-pulse::no-results />
        @else
            <x-pulse::table>
                <x-pulse::thead>
                    <tr>
                        <x-pulse::th>Tienda</x-pulse::th>
                        <x-pulse::th class="text-right">Solicitudes</x-pulse::th>
                        <x-pulse::th class="text-right">Errores 5xx</x-pulse::th>
                        <x-pulse::th class="text-right">Tasa de error</x-pulse::th>
                        <x-pulse::th class="text-right">Promedio</x-pulse::th>
                        <x-pulse::th class="text-right">Máxima</x-pulse::th>
                    </tr>
                </x-pulse::thead>
                <tbody>
                    @foreach ($storeMetrics as $metric)
                        <tr wire:key="store-metric-{{ $metric['id'] }}">
                            <x-pulse::td class="font-bold text-gray-900 dark:text-gray-100">
                                {{ $metric['name'] }}
                            </x-pulse::td>
                            <x-pulse::td numeric class="font-bold text-gray-700 dark:text-gray-300">
                                @if ($metric['requests'] > 0)
                                    {{ number_format($metric['requests']) }}
                                @else
                                    <span class="font-normal text-gray-400">Sin datos</span>
                                @endif
                            </x-pulse::td>
                            <x-pulse::td numeric>{{ number_format($metric['errors']) }}</x-pulse::td>
                            <x-pulse::td numeric>
                                {{ $metric['error_rate'] === null ? '—' : number_format($metric['error_rate'], 2).'%' }}
                            </x-pulse::td>
                            <x-pulse::td numeric class="whitespace-nowrap">
                                {{ $metric['average_duration_ms'] === null ? '—' : number_format($metric['average_duration_ms'], 1).' ms' }}
                            </x-pulse::td>
                            <x-pulse::td numeric class="whitespace-nowrap">
                                {{ $metric['maximum_duration_ms'] === null ? '—' : number_format($metric['maximum_duration_ms'], 1).' ms' }}
                            </x-pulse::td>
                        </tr>
                    @endforeach
                </tbody>
            </x-pulse::table>
        @endif
    </x-pulse::scroll>
</x-pulse::card>
