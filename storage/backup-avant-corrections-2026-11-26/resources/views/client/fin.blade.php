

@extends('main') 

@extends('fin')
@extends('logout')
@section('content')
<style>
    @keyframes pulse {
        0% {
            transform: scale(1);
        }
        50% {
            transform: scale(1.1);
        }
        100% {
            transform: scale(1);
        }
    }

    .btn-danger:hover {
        animation: pulse 0.5s infinite;
    }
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
.soft-font {
            font-family: 'Open Sans', sans-serif; /* Adjust the font family as needed */
            font-weight: 300; /* Adjust the font weight for a lighter appearance */
            font-size: 14px; /* Adjust the font size as needed */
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
    </div>
    @if ($donneesVide)
        <div class="alert alert-warning mt-3 text-center">
            Pas de données sur ce client.
        </div>
        @endif
<div class="container soft-font ">
    @foreach($finTermes as $finTerme)
    <div class="row mb-4 border p-4" style="box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);">
        <div class="col-md-12">
            <form action="{{ route('delete.fin', $finTerme->id) }}" method="post">
                @csrf
                @method('DELETE')
                <button class="btn btn-sm btn-danger float-end" style="background:rgb(183,31,31);border-radius: 10px; transition: background-color 0.3s;">
    <i class="far fa-trash-alt"></i> Supprimer
</button>
            </form>
        </div>
        <div class="col-md-12 client-container" style="font-family: Alatsi, sans-serif;">
            <ul class="list-group list-group-flush">
                <li class="list-group-item"><strong>ID client:</strong> {{ $finTerme->id_client }}</li>
                <li class="list-group-item"><strong>IDP:</strong> {{ $finTerme->idp }}</li>
                <li class="list-group-item"><strong>Numéro de compte:</strong> {{ $finTerme->numero_compte }}</li>
                <li class="list-group-item"><strong>Nom et prénom titulaire:</strong> {{ $finTerme->nom_prenom_titulaire }}</li>
                <li class="list-group-item"><strong>Adresse et contact titulaire:</strong> {{ $finTerme->adresse_titulaire }}</li>
                <li class="list-group-item"><strong>Date de naissance:</strong> {{ $finTerme->date_naissance }}</li>
                <li class="list-group-item"><strong>Nom et prénom caution:</strong> {{ $finTerme->nom_prenom_caution }}</li>
                <li class="list-group-item"><strong>Adresse et contact caution:</strong> {{ $finTerme->adresse_caution }}</li>
                <li class="list-group-item"><strong>Lien avec le débiteur:</strong> {{ $finTerme->lien }}</li>
                <li class="list-group-item"><strong>Crédit:</strong> {{ $finTerme->credit }}</li>
                <li class="list-group-item"><strong>Montant demandé:</strong> {{ $finTerme->montant_demande }}</li>
                <li class="list-group-item"><strong>Montant accordé:</strong> {{ $finTerme->montant_accorde }}</li>
                <li class="list-group-item"><strong>Mensualité:</strong> {{ $finTerme->mensualite }}</li>
                <li class="list-group-item"><strong>Date de début d'échéance:</strong> {{ $finTerme->date_debut_echeance }}</li>
                <li class="list-group-item"><strong>Date de fin d'échéance:</strong> {{ $finTerme->date_fin_echeance }}</li>
                <li class="list-group-item"><strong>Durée:</strong> {{ $finTerme->duree }}</li>
                <li class="list-group-item"><strong>Profession:</strong> {{ $finTerme->profession }}</li>
                <li class="list-group-item"><strong>Entreprise:</strong> {{ $finTerme->entreprise }}</li>
                <li class="list-group-item"><strong>Statut:</strong> {{ $finTerme->statut }}</li>
                <li class="list-group-item"><strong>Credit en cours:</strong> {{ $finTerme->encours }}</li>
                <li class="list-group-item"><strong>Garantie:</strong> {{ $finTerme->garantie }}</li>
                <li class="list-group-item"><strong>État:</strong> {{ $finTerme->etat }}</li>
                <li class="list-group-item"><strong>Détail de la garantie:</strong> {{ $finTerme->detail }}</li>
            </ul>
        </div>
    </div>
    @endforeach
</div>



<script src="{{ asset('assets/js/anticiper.js') }}"></script>
<script src="{{ asset('assets/js/calendrier.js') }}"></script>
@endsection