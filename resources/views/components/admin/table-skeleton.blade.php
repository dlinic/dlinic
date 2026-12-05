@props([
    'rows' => 6,
    'cols' => 6,
    'hidden' => true,
])

@php
    $rowCount = max(1, (int) $rows);
    $colCount = max(1, (int) $cols);
    $widthCycle = ['w-50', 'w-75', 'w-100', 'w-75', 'w-50', 'w-75'];
@endphp

<tbody {{ $attributes->merge(['class' => 'admin-table-skeleton' . ($hidden ? ' is-skeleton-hidden' : '')]) }} aria-hidden="true">
    @for($r = 0; $r < $rowCount; $r++)
        <tr class="admin-table-skeleton-row">
            @for($c = 0; $c < $colCount; $c++)
                @php
                    $widthClass = $c === 0
                        ? 'w-50'
                        : ($c === $colCount - 1 ? 'w-75' : $widthCycle[($r + $c) % count($widthCycle)]);
                @endphp
                <td>
                    <span class="skeleton skeleton-text {{ $widthClass }}"></span>
                </td>
            @endfor
        </tr>
    @endfor
</tbody>
