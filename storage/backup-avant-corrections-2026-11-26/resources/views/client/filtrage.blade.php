@extends('main')
@extends('logout')
@section('content')
<style>
    .soft-red-bg {
            background-color: #f8d7da; /* Adjust the color code as needed */
        }
        .soft-font {
            font-family: 'Open Sans', sans-serif; /* Adjust the font family as needed */
            font-weight: 300; /* Adjust the font weight for a lighter appearance */
            font-size: 14px; /* Adjust the font size as needed */
        }
</style>

<div class="main-content">
    
<section class="" style="font-family: Alatsi, sans-serif;">
<div class="container">
    <div class="row">
        <div class="col">
            <br>
        <h3 class="text-center" style="font-family: Alatsi, sans-serif;">Résultats de recherche : {{ $clientCount }}</h3>
        </div>
    </div>
</div>

        
            <div class="col">
                
            <div class="table-responsive" style="border-radius: 20px;">
    <table class="table table-striped table-hover "style="box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);">
        <thead class="soft-red-bg ">
            <tr>
                <th>ID-client</th>
                <th>Num-Compte</th>
                <th>Nom prenom</th>
                <th>Adresse</th>
                <th>Montant demande</th>
                <th>Montant accordé</th>
                <th>Mensualité</th>
                <th>Date début échéance</th>
                <th>Date fin d'échéance</th>
                <th>Durée</th>
            </tr>
        </thead>
        <tbody>
            @if(isset($clients))
                @foreach($clients as $client)
                    <tr>
                        <td>{{ $client->id_client }}</td>
                        <td>{{ $client->numero_compte }}</td>
                        <td>{{ $client->nom_prenom_titulaire }}</td>
                        <td>{{ $client->adresse_titulaire }}</td>
                        <td>{{ $client->montant_demande }}</td>
                        <td>{{ $client->montant }}</td>
                        <td>{{ $client->mensualite }}</td>
                        <td>{{ $client->date_debut_echeance }}</td>
                        <td>{{ $client->date_fin_echeance }}</td>
                        <td>{{ $client->duree }}</td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="10" class="text-center">Aucun client trouvé.</td>
                </tr>
            @endif
        </tbody>
    </table>
</div>

               
            </div>
        </div>
    </div>
</section>




@endsection
