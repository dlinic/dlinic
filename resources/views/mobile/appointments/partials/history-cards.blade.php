{{-- Past or cancelled booking cards, as the tab shows them (also sent by "عرض المزيد"). --}}
@foreach ($items as $item)
    @if ($group === 'cancelled')
        <x-mobile.appointments.cancelled-card :apt="$item"/>
    @else
        <x-mobile.appointments.past-card :apt="$item"/>
    @endif
@endforeach
