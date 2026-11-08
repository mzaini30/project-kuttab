{{-- Kop seperti Formulir PSB cetak --}}
<div class="kop">
    <img src="{{ asset('logo.png') }}" alt="Logo {{ $psb['school']['name'] }}">
    <div>
        <div class="kop-name">{{ strtoupper($psb['school']['name']) }}</div>
        @foreach ($psb['school']['campuses'] as $campusLine)
            <div class="kop-line">{{ $campusLine }}</div>
        @endforeach
        <div class="kop-line">{{ $psb['school']['region'] }}</div>
    </div>
</div>
