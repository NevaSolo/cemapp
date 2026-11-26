@extends('main') 
@extends('ajout')
@extends('logout')
@section('content')
<style>
     #confirmation-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5); /* Couleur de fond semi-transparente */
    z-index: 999; /* Assure que l'overlay est au-dessus de tout le contenu */
}

#confirmation-dialog {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background-color: white;
    padding: 20px;
    border-radius: 5px;
    text-align: center;
}
#confirmation-dialog p {
    margin-bottom: 20px;
}

.buttons-container {
    display: flex;
    justify-content: center;
}

.btn {
    padding: 10px 20px;
    margin: 0 10px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 16px;
    font-weight: bold;
}

.confirm-btn {
    background-color: #4CAF50;
    color: white;
}

.cancel-btn {
    background-color: #f44336;
    color: white;
}
</style>
<div class="main-content">
<div id="confirmation-overlay">
    <div id="confirmation-dialog">
        <p>Êtes-vous sûr de vouloir supprimer cet élément ?</p>
        <button id="confirm-delete" class="btn confirm-btn">Confirmer</button>
        <button id="cancel-delete" class="btn cancel-btn">Annuler</button>
    </div>
</div>




    <div class="col-12 col-lg-10 mx-auto" style="width: 1000px;">
    <div class="text-center position-relative" style="width: 1000px;">
    
    <div class="carte" id="carte" style="font-family: Alatsi, sans-serif;">
    <h2>Versements prévus aujourd'hui</h2>
    <table>
        <thead>
            <tr>
                <th>Client ID</th>
                <th>Date du mois</th>
                <th>Durée</th>
                <th>Situation</th>
            </tr>
        </thead>
        <tbody>
            @foreach($donneesAujourdhui as $donnees)
            <tr>
                <td>{{ optional($donnees->client)->id_client }}</td>
                <td>{{ $donnees->month_date }}</td>
                <td>{{ $donnees->duree }}</td>
                <td>{{ $donnees->situation }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <h2>Versements prévus hier</h2>
    <table>
        <thead>
            <tr>
                <th>Client ID</th>
                <th>Date du mois</th>
                <th>Durée</th>
                <th>Situation</th>
            </tr>
        </thead>
        <tbody>
            @foreach($donneesHier as $donnees)
            <tr>
                <td>{{ optional($donnees->client)->id_client }}</td>
                <td>{{ $donnees->month_date }}</td>
                <td>{{ $donnees->duree }}</td>
                <td>{{ $donnees->situation }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-12 text-center mb-3">
                <p class="navbar-brand display-6 fw-bold" style="font-size: 30px;">Liste des clients avec les crédits en cours</p>
            </div>
            @if(session('success'))
            <div class="col-12">
                <div class="alert alert-success mt-3 text-center">
                    {{ session('success') }}
                </div>
            </div>
            @endif
        </div>
    </div>

<div class="container main-content">
    @foreach($clients as $client)
    <div class="row">
        <div id="client_{{ $client->id }}" class="col-md-6 client-container" style="font-family: Alatsi, sans-serif; background-color: #ffffff; border-radius: 10px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
            <div class="text-end">
                <form action="{{ route('delete.client', $client->id) }}" method="post">
                    @csrf
                    @method('DELETE')
                    <a class="" href="{{ route('client.edit', ['id' => $client->id]) }}"><i class="fas fa-edit" style="color: black;"></i></a>
                    <button class="btn-confirm-delete" style="border-width: 0px;background-color: #ffffff;"type="submit"><i class="far fa-trash-alt" style="color: black;"></i></button>
                </form>
            </div>
            <ul style="list-style-type: none; padding-left: 0;" class="text-start">
                <li class="lead" style="font-weight: bold; color: rgb(183,31,31);">{{ $client->id }}</li>
                <li><strong>ID client:</strong> {{ $client->id_client }}</li>
                <li><strong>IDP:</strong> {{ $client->idp }}</li>
                <li><strong>Numéro de compte:</strong> {{ $client->numero_compte }}</li>
                <li><strong>Nom et prénom titulaire:</strong> {{ $client->nom_prenom_titulaire }}</li>
                <li><strong>Adresse et contact:</strong> {{ $client->adresse_titulaire }}</li>
                <li><strong>Date de naissance:</strong> {{ $client->date_naissance }}</li>
                <li><strong>Nom et prénom caution:</strong> {{ $client->nom_prenom_caution }}</li>
                <li><strong>Adresse et contact:</strong> {{ $client->adresse_caution }}</li>
                <li><strong>Lien avec le débiteur:</strong> {{ $client->lien }}</li>
                <li><strong>Crédit:</strong> {{ $client->credit }}</li>
                <li><strong>Montant demandé:</strong> {{ $client->montant_demande }}</li>
                <li><strong>Montant accordé:</strong> {{ $client->montant_accorde }}</li>
                <li><strong>Mensualité:</strong> {{ $client->mensualite }}</li>
                <li><strong>Date de début d'échéance:</strong> {{ $client->date_debut_echeance }}</li>
                <li><strong>Date de fin d'échéance:</strong> {{ $client->date_fin_echeance }}</li>
                <li><strong>Durée:</strong> {{ $client->duree }}</li>
                <li><strong>Profession:</strong> {{ $client->profession }}</li>
                <li><strong>Entreprise:</strong> {{ $client->entreprise }}</li>
                <li><strong>Statut:</strong> {{ $client->statut }}</li>
                <li><strong>Credit en cours:</strong> {{ $client->encours }}</li>
                <li><strong>Garantie:</strong> {{ $client->garantie }}</li>
                <li><strong>État:</strong> {{ $client->etat }}</li>
                <li><strong>Détail de la garantie:</strong> {{ $client->detail }}</li>
            </ul>
            <div style="margin-top: 20px;">
                    <a class="btn btn-primary float-start month-paid-btn" href="{{ route('client.update', ['id' => $client->id]) }}" type="button" style="background: rgb(183,31,31); color: #fff; border-radius: 20px; border-width: 0px;">1 mois payé</a>
                    <a class="btn btn-primary anticipate-btn" href="{{ route('client.anticiper', ['id' => $client->id]) }}" data-client-id="{{ $client->id }}" type="button" style="background: rgb(183,31,31); color: #fff; border-radius: 20px; border-width: 0px; margin-left: 10px;">Anticiper</a>
            </div>
            <hr style="border-color: #ff0000;">
            <hr style="border-color: #fff;">
        </div>
        <div class="col-md-6">
            <div class="card" style="border-radius: 10px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
                <div class="card-header" style="background: rgb(183,31,31); color: #fff; border-top-left-radius: 10px; border-top-right-radius: 10px;">
                    <h5 class="mb-0">Dates pour le client {{ $client->id_client }}</h5>
                </div>
                <div class="card-body">
                    <ul style="list-style-type: none; padding-left: 0;">
                        @foreach ($client->dates as $date)
                        <li>{{ $date->month_date }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <hr>
    @endforeach
</div>


    </div>
</div>
</div>
<script src="{{ asset('assets/js/calendrier.js') }}"></script>
@endsection