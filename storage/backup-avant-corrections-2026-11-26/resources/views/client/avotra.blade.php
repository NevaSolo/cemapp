@extends('main') <!-- Assurez-vous d'ajuster le nom du layout selon votre configuration -->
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
    <div class="container">
            @foreach($clients as $client)
            <div class="row">
                
                <div id="client_{{ $client->id }}" class="col-md-6 client-container" style="font-family: Alatsi, sans-serif;">
                    <div class="text-end">
                        
                        <form action="{{ route('delete.client', $client->id) }}" method="post">
                            @csrf
                            @method('DELETE')
                            <a class="btn btn-primary" href="{{ route('client.edit', ['id' => $client->id]) }}" style="background: #ffffff80;border-width: 0px;"><i class="fas fa-edit" style="color: rgb(0,0,0);"></i></a>
                            <button class="btn btn-primary btn-confirm-delete" type="submit" style="background: #ffffff80;border-width: 0px;"><i class="far fa-trash-alt" style="color: rgb(0,0,0);"></i></button></div>
                        </form>
                        
                        <ul>
                        <p class="lead text-start" style="font-weight: bold;">{{ $client->id }}</p>
                        <p class="text-start"><strong>ID client:</strong> {{ $client->id_client }} - <strong>IDP:</strong> {{ $client->idp }} - <strong>Numéro de compte:</strong> {{ $client->numero_compte }}</p>
                        <p class="text-start"><strong>Nom et prénom titulaire:</strong> {{ $client->nom_prenom_titulaire }}</p>
                        <p class="text-start"><strong>Adresse et contact:</strong> {{ $client->adresse_titulaire }}</p>
                        <p class="text-start"><strong>Date de naissance:</strong> {{ $client->date_naissance }}</p>
                        <p class="text-start"><strong>Nom et prénom caution:</strong> {{ $client->nom_prenom_caution }}</p>
                        <p class="text-start"><strong>Adresse et contact:</strong> {{ $client->adresse_caution }}</p>
                        <p class="text-start"><strong>Credit:</strong> {{ $client->credit }}</p>
                        <p class="text-start"><strong>Montant demandé:</strong> {{ $client->montant_demande }}</p>
                        <p class="text-start"><strong>Montant accordé:</strong> {{ $client->montant_accorde }}</p>
                        <p class="text-start"><strong>Mensualité:</strong> {{ $client->mensualite }}</p>
                        <p class="text-start"><strong>Date de début d'échéance:</strong> {{ $client->date_debut_echeance }}</p>
                        <p class="text-start"><strong>Date de fin d'échéance:</strong> {{ $client->date_fin_echeance }}</p>
                        <p class="text-start"><strong>Durée:</strong> {{ $client->duree }}</p>
                        <p class="text-start"><strong>Profession:</strong> {{ $client->profession }}</p>
                        <p class="text-start"><strong>Entreprise:</strong> {{ $client->entreprise }}</p>
                        <p class="text-start"><strong>statut</strong> {{ $client->statut }}</p>
                        <p class="text-start"><strong>Credit en cours</strong> {{ $client->encours }}</p>
                        <p class="text-start"><strong>Garantie:</strong> {{ $client->garantie }}</p>
                        <p class="text-start"><strong>Etat:</strong> {{ $client->etat }}</p>
                        <p class="text-start"><strong>detail de la garantie:</strong> {{ $client->detail }}</p>
                        <div>
                        <form action="{{ route('payer_un_mois', $client->id) }}" method="POST">
                        @csrf
                            <button class="btn btn-primary float-start month-paid-btn" type="button" style="background: rgb(255,255,255);color: rgb(183,31,31);border-radius: 38px;box-shadow: 2px 1px 6px 0px rgb(101,100,100);border-width: 0px;">
                        <a href="{{ route('client.update', ['id' => $client->id]) }}" style="text-decoration: none; color: inherit;"><svg xmlns="http://www.w3.org/2000/svg" viewBox="-8 0 512 512" width="1em" height="1em" fill="currentColor">
                                    <!--! Font Awesome Free 6.1.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free (Icons: CC BY 4.0, Fonts: SIL OFL 1.1, Code: MIT License) Copyright 2022 Fonticons, Inc. -->
                                    <path d="M247.6 8C389.4 8 496 118.1 496 256c0 147.1-118.5 248-248.4 248C113.6 504 0 394.5 0 256 0 123.1 104.7 8 247.6 8zm.8 44.7C130.2 52.7 44.7 150.6 44.7 256c0 109.8 91.2 202.8 203.7 202.8 103.2 0 202.8-81.1 202.8-202.8.1-113.8-90.2-203.3-202.8-203.3zm101 132.4c7.8 0 13.7 6.1 13.7 13.7v182.5c0 7.7-6.1 13.7-13.7 13.7H214.3c-7.7 0-13.7-6-13.7-13.7v-54h-54c-7.8 0-13.7-6-13.7-13.7V131.1c0-8.2 6.6-12.7 12.4-13.7h136.4c7.7 0 13.7 6 13.7 13.7v54h54zM159.9 300.3h40.7V198.9c0-7.4 5.8-12.6 12-13.7h55.8v-40.3H159.9v155.4zm176.2-88.1H227.6v155.4h108.5V212.2z"></path>
                                </svg>1 mois payee</a></button>
                        </form><button class="btn btn-primary anticipate-btn" data-client-id="{{ $client->id }}" type="button" style="background: rgb(255,255,255);color: rgb(183,31,31);border-radius: 38px;box-shadow: 2px 1px 6px 0px rgb(101,100,100);border-width: 0px;">
                                <a href="{{ route('client.anticiper', ['id' => $client->id]) }}" style="text-decoration: none; color: inherit;">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -64 640 640" width="1em" height="1em" fill="currentColor">
                                    <!--! Font Awesome Free 6.1.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free (Icons: CC BY 4.0, Fonts: SIL OFL 1.1, Code: MIT License) Copyright 2022 Fonticons, Inc. -->
                                    <path d="M334.6 217.4l-30 27.49C264 282.1 217.8 256.8 202.9 240.6C176 211.2 178.1 165.7 207.3 138.9L289.1 64H282.5C224.7 64 169.1 86.95 128.2 127.8L32 128.1c-17.6 0-32 14.39-32 31.98v159.8c0 17.59 14.4 32.04 31.1 32.04l114.3-.0604l90.5 81.82c27.5 22.37 67.75 18.11 90-9.255l18.12 15.25c15.88 12.1 39.38 10.5 52.38-5.369l31.38-38.6l5.374 4.498c13.75 11 33.88 9.002 45-4.748l9.576-11.83c11.08-13.7 8.979-33.75-4.701-44.86L334.6 217.4zM608 128.1l-96-.1257c-40.98-40.96-96.56-63.88-154.5-63.88L348.9 64c-8 0-15.62 3.197-21.62 8.568L229 162.3C228.9 162.5 228.8 162.7 228.8 162.7C212 178.5 212.4 203.3 226.6 218.7c9.625 10.5 35 21.62 56.13 2.75c0-.125 .25-.125 .375-.25l80-73.1c6.5-5.871 16.62-5.496 22.62 1s5.5 16.62-1 22.62l-26.12 23.87l145.6 118.1c12.12 9.992 19.5 23.49 22.12 37.98L608 351.7c17.6 0 32-14.38 32-31.98V160.1C640 142.4 625.7 128.1 608 128.1z"></path>
                                </svg>Anticiper</a>
                                </div>
                                <hr>
                        
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Dates pour le client {{ $client->id_client }}</h5>
                            </div>
                            <div class="card-body">
                                <ul>
                                    @foreach ($client->dates as $date)
                                        <li>{{ $date->month_date }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
            </div>
            
            @endforeach
        </div>
    </div>
</div>
@endsection