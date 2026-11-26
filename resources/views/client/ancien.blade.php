@extends('main')
<div class="main-content"> 
@extends('ancienAjout')
@extends('logout')
@section('content')
<style>
    /* Styles pour la barre de défilement */
/* Largeur de la barre de défilement */
.custom-card {
            border: 1px solid #ced4da;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
::-webkit-scrollbar {
  width: 10px;
}

/* Track (la piste) */
::-webkit-scrollbar-track {
  background: #f1f1f1;
}

/* Handle (la poignée) */
::-webkit-scrollbar-thumb {
  background: #888;
}

/* On hover, la poignée */
::-webkit-scrollbar-thumb:hover {
  background: #555;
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
.soft-red-bg {
            background-color: #f8d7da; /* Adjust the color code as needed */
        }
        .soft-font {
            font-family: 'Open Sans', sans-serif; /* Adjust the font family as needed */
            font-weight: 300; /* Adjust the font weight for a lighter appearance */
            font-size: 14px; /* Adjust the font size as needed */
        }
</style>

<div id="confirmation-overlay">
    <div id="confirmation-dialog">
        <p>Êtes-vous sûr de vouloir supprimer cet élément ?</p>
        <button id="confirm-delete" class="btn confirm-btn">Confirmer</button>
        <button id="cancel-delete" class="btn cancel-btn">Annuler</button>
    </div>
</div>
<div class="container">
<form action="{{ route('client.filtrageAncien') }}" method="GET">
        @csrf
    <div class="col">
        <div class="row">
            <div class="col-md-3">

            </div>
            <div class="col-md-3">

            </div>
            
            </div>
        </div>
    </div>
</form>
</div>
<div class="table-responsive main-content soft-font" style="border-radius: 40px;">
    <table class="table table-striped table-hover" style="transform-style: preserve-3d;border-radius: 40px;box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);">
        <thead class="soft-red-bg soft-font" style="color: black;">
            <tr style="color: black;">
                <th>Date début échéance</th>
                <th>ID client</th>
                <th>IDP</th>
                <th>Numéro de compte</th>
                <th>Nom prénom titulaire</th>
                <th>Adresse titulaire</th>
                <th>Nom prénom caution</th>
                <th>Adresse caution</th>
                <th>Crédit</th>
                <th>Montant demandé</th>
                <th>Montant accordé</th>
                <th>Mensualité</th>
                <th>Durée</th>
                <th>Date fin d'échéance</th>
                <th>Observation</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody style=>
            @foreach($ancienClient as $ancienClient)
            <form method="POST" action="{{ route('client.ancienChoix', ['id' => $ancienClient->id]) }}">
                @csrf
                <tr>
                    <td><input type="date" name="date_debut_echeance" value="{{ $ancienClient->date_debut_echeance }}" style="border-width: 0px;background-color: transparent;"></td>
                    <td><input type="text" name="id_client" value="{{ $ancienClient->id_client }}" style="border-width: 0px;background-color: transparent;"></td>
                    <td><input type="text" name="idp" value="{{ $ancienClient->idp }}" style="border-width: 0px;background-color: transparent;"></td>
                    <td><input type="text" name="numero_compte" value="{{ $ancienClient->numero_compte }}" style="border-width: 0px;background-color: transparent;"></td>
                    <td><input type="text" name="nom_prenom_titulaire" value="{{ $ancienClient->nom_prenom_titulaire }}" style="border-width: 0px;background-color: transparent;"></td>
                    <td><input type="text" name="adresse_titulaire" value="{{ $ancienClient->adresse_titulaire }}" style="border-width: 0px;background-color: transparent;"></td>
                    <td><input type="text" name="nom_prenom_caution" value="{{ $ancienClient->nom_prenom_caution }}" style="border-width: 0px;background-color: transparent;"></td>
                    <td><input type="text" name="adresse_caution" value="{{ $ancienClient->adresse_caution }}" style="border-width: 0px;background-color: transparent;"></td>
                    <td><input type="text" name="credit" value="{{ $ancienClient->credit }}" style="border-width: 0px;background-color: transparent;"></td>
                    <td><input type="text" name="montant_demande" value="{{ $ancienClient->montant_demande }}" style="border-width: 0px;background-color: transparent;"></td>
                    <td><input type="text" name="montant" value="{{ $ancienClient->montant }}" style="border-width: 0px;background-color: transparent;"></td>
                    <td><input type="text" name="mensualite" value="{{ $ancienClient->mensualite }}" style="border-width: 0px;background-color: transparent;"></td>
                    <td><input type="text" name="duree" value="{{ $ancienClient->duree }}" style="border-width: 0px;background-color: transparent;"></td>
                    <td><input type="date" name="date_fin_echeance" value="{{ $ancienClient->date_fin_echeance }}" style="border-width: 0px;background-color: transparent;"></td>
                    <td><input type="text" name="observation" value="{{ $ancienClient->observation }}" style="border-width: 0px;background-color: transparent;"></td>
                    <td>
                        <button class="btn btn-primary" name="action" style="background-color: transparent; border-width: 0px;" value="modifier" type="submit"><i class="fas fa-edit" style="color: black;"></i></button>
                        <button class="btn btn-primary" name="action" style="background-color: transparent; border-width: 0px;" value="supprimer" type="submit"><i class="far fa-trash-alt"style="color: black;"></i></button>
                    </td>
                </tr>
            </form>
            @endforeach
        </tbody>
    </table>
    </div>
    </div>


<script src="{{ asset('assets/js/anticiper.js') }}"></script>
<script src="{{ asset('assets/js/calendrier.js') }}"></script>
@endsection