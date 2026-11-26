@extends('main')

@section('content')
@extends('logout')
    <section class="py-5 mt-5" style="font-family: Alatsi, sans-serif;">
        <div class="container py-5">
            <div class="row">
                <div class="col">
                    <h3 class="text-center" style="font-weight: bold;">Agenda</h3>
                </div>
            </div>
            <div class="row">
                @foreach ($calendriers as $calendrier)
                    <div class="col-md-12">
                        <h3 class="text-start" style="font-weight: bold;">Année {{ $calendrier['annee'] }}</h3>
                        @foreach ($calendrier['mois_calendrier'] as $mois_calendrier)
                            <h5>{{ $mois_calendrier['mois_noms'][$mois_calendrier['mois']] }}</h5>
                            <table class="table">
                                <thead>
                                    <tr>
                                        @foreach ($mois_calendrier['jours_semaine'] as $jour)
                                            <th>{{ $jour }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $premier_jour_semaine = $mois_calendrier['premier_jour_semaine'];
                                        $nombre_jours = $mois_calendrier['nombre_jours'];
                                        $jours_mois = $mois_calendrier['jours_mois'];
                                        $jour_index = 0;
                                    @endphp
                                    @for ($i = 0; $i < 6; $i++)
                                        <tr>
                                            @for ($j = 0; $j < 7; $j++)
                                                @if ($i == 0 && $j < $premier_jour_semaine - 1)
                                                    <td></td>
                                                @elseif ($jour_index < count($jours_mois))
                                                    @php
                                                    $cell_date = $calendrier['annee'].'-'.$mois_calendrier['mois'].'-'.$jours_mois[$jour_index]['jour'];
                                                        $clients = \App\Models\Client::whereHas('dates', function ($query) use ($cell_date) {
                                                            $query->where('month_date', $cell_date);
                                                        })->pluck('id')->toArray();

                                                        $situation = $jours_mois[$jour_index]['situation'];

                                                        $color = $situation === 'Impayer' ? 'red' : ($situation === 'Impayer' ? 'green' : ($situation === 'rien' ? 'red' : ''));
                                                    @endphp
                                                    
                                                    <td style="color: {{ $color }}">
                                                        {{ $jours_mois[$jour_index]['jour'] }} 
                                                        @foreach ($clients as $client)
                                                        {{ $client }}
                                                        @endforeach
                                                    </td>
                                                    @php
                                                        $jour_index++;
                                                    @endphp
                                                @else
                                                    <td></td>
                                                @endif
                                            @endfor
                                        </tr>
                                    @endfor
                                </tbody>
                            </table>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
