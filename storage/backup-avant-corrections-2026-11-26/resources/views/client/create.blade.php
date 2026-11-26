@extends('main') 
@extends('ajout')
@extends('style')
@extends('logout')
@section('content')

<div id="confirmation-overlay">
    <div id="confirmation-dialog">
        <p>Êtes-vous sûr de vouloir supprimer cet élément ?</p>
        <button id="confirm-delete" class="btn confirm-btn">Confirmer</button>
        <button id="cancel-delete" class="btn cancel-btn">Annuler</button>
    </div>
</div>

    <div class="col-12 col-lg-10 mx-auto" style="width: 1000px;">
    <div class="text-center " style="width: 1000px;">
    
    <div class="carte" id="carte" style="font-family: Alatsi, sans-serif;">
    <h2>Versements prévus aujourd'hui</h2>
    <table>
        <thead>
            <tr>
                <th>Client ID</th>
                <th>Date du mois</th>
                <th>Situation</th>
            </tr>
        </thead>
        <tbody>
            @foreach($donneesAujourdhui as $donnees)
            <tr>
                <td>{{ optional($donnees->client)->id_client }}</td>
                <td>{{ $donnees->month_date }}</td>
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
</div>
<div class="container mt-4">
        <div class="row">
            <div class="col-12 text-center">
                <p class="navbar-brand  fw-bold" style="font-size: 30px;">Liste des clients avec les crédits en cours</p>
            </div>
            @if(session('success'))
            <div class="col-12">
                <div class="alert alert-success mt-3 text-center">
                    {{ session('success') }}
                </div>
            </div>
            @endif
            @if ($errors->any())
            <div class="alert alert-danger mt-3 text-center">
                <ul>
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
            
            @endif
            </div>
            @if ($donneesVide)
        <div class="alert alert-warning mt-3 text-center">
            Données Introuvable.
        </div>
        @endif
    </div>

        </div>
    </div>
    @foreach($clients as $client)
    <div class="bento-container">
    
    <!-- Part 1 -->
    <div class="bento-item small">
        <div class="client-header">
        </div>
        <div class="client-details">
            <li><strong>ID client:</strong> {{ $client->id_client }}</li>
            <li><strong>Numéro de compte:</strong> {{ $client->numero_compte }}</li>
            <li><strong>IDP:</strong> {{ $client->idp }}</li>
            <li><strong>Penalisation si Impayer:</strong> {{ $client->penalisation }} %</li>
            
        </div>
    </div>
    <!-- Part 4 -->
    <div class="bento-item large">
        <div class="client-details">
        <form action="{{ route('delete.client', $client->id) }}" method="post">
                @csrf
                @method('DELETE')
                <a href="{{ route('client.edit', ['id' => $client->id]) }}"><i class="fas fa-edit"></i></a>
                <button class="btn-confirm-delete" style="border-width: 0px;background-color: #ffffff;" type="submit"><i class="far fa-trash-alt"></i></button>
            </form>
            <li><span class="lead" style="font-weight: bold; color: rgb(183,31,31);">{{ $client->id_client }}</span></li>
            <li><strong>Mensualité:</strong> {{ $client->mensualite }}</li>
            <li><strong>Montant demandé:</strong> {{ $client->montant_demande }}</li>
            <li><strong>Montant accordé:</strong> {{ $client->montant }}</li>
            <li><strong>Credit en cours:</strong> {{ $client->encours }}</li>
            <li><strong>Date de début d'échéance:</strong> {{ $client->date_debut_echeance }}</li>
            <li><strong>Date de fin d'échéance:</strong> {{ $client->date_fin_echeance }}</li>
            <li><strong>Durée:</strong> {{ $client->duree }}</li>
            <li><strong>Nom et prénom titulaire:</strong> {{ $client->nom_prenom_titulaire }}</li>
            <li><strong>Adresse et contact (titulaire):</strong> {{ $client->adresse_titulaire }}</li>
            <li><strong>Date de naissance:</strong> {{ $client->date_naissance }}</li>
            <li><strong>Nom et prénom caution:</strong> {{ $client->nom_prenom_caution }}</li>
            <li><strong>Adresse et contact (caution):</strong> {{ $client->adresse_caution }}</li>
            
        </div>
</div>


    <!-- Part 2 -->
    <div class="bento-item small">
        <div class="client-details">
            <li><span class="lead" style="font-weight: bold; color: rgb(183,31,31);">Reste: {{ $client->montant_accorde }}</span></li>
            <li><strong>Profession:</strong> {{ $client->profession }}</li>
            <li><strong>Entreprise:</strong> {{ $client->entreprise }}</li>
            <li><strong>Statut:</strong> {{ $client->statut }}</li>
            
            
        </div>
    </div>

    <!-- Part 3 -->
    <div class="bento-item small">
        <div class="client-details">
            <li><strong>Lien avec le débiteur:</strong> {{ $client->lien }}</li>
            <li><strong>Crédit:</strong> {{ $client->credit }}</li>
            <li><strong>Garantie:</strong> {{ $client->garantie }}</li>
            <li><strong>État:</strong> {{ $client->etat }}</li>
            <li><strong>Détail de la garantie:</strong> {{ $client->detail }}</li>
        </div>
    </div>
    <div class="bento-item small">
        <div class="client-details">
        <div class="dates-card ">
            <div class="dates-card-header">
            <h5>Dates pour le client {{ $client->id_client }}</h5>
            </div>
            <select class="form-control">
                @foreach ($client->dates as $date)
                <option value="{{ $date->month_date }}">{{ $date->month_date }}</option>
                @endforeach
            </select>
</div>

        </div>
    </div>

    <!-- Dates Card -->
    <div class="bento-item full-width">
        
            <div class="client-buttons">
            <a href="{{ route('client.update', ['id' => $client->id]) }}" class="btn btn-primary btn-custom month-paid-btn">1 mois payé</a>
            <a href="{{ route('client.anticiper', ['id' => $client->id]) }}" class="btn btn-primary btn-custom anticipate-btn">Anticiper</a>
        </div>
        </div>
        
    </div>
<hr>
    
    </div>
    @endforeach
</div>
</div>
    </div>
</div>
</div>
<script>
    function updateButtonText() {
            var monthPaidBtn = document.getElementById('monthPaidBtn');
            if (window.innerWidth <= 1072) {
                monthPaidBtn.textContent = 'Payer';
            } else {
                monthPaidBtn.textContent = '1 mois payé';
            }
        }

        // Appel de la fonction au chargement de la page et en cas de redimensionnement de l'écran
        window.addEventListener('load', updateButtonText);
        window.addEventListener('resize', updateButtonText);
</script>
<script src="{{ asset('assets/js/calendrier.js') }}"></script>
@endsection