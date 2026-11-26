@extends('chart')
@extends('main') <!-- Assurez-vous d'ajuster le nom du layout selon votre configuration -->

@section('content')
@extends('logout')

<head>
</head>

<section class="main-content" style="font-family: Alatsi, sans-serif;">
<nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container">
            <h1 class="navbar-brand display-6 fw-bold">Tableau de bord des crédits</h1>
            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <p class="nav-link">Nombre total de crédit: {{ $totalCredits }}</p>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <br>
        <div class="container text-end">
        <form action="{{ route('client.search') }}" method="post">
        @csrf
            <div class="row">
                <div class="col-md-3"></div>
                <div class="col-md-3 text-end"><input type="text" class="form-control" name="annee_mois" pattern="(\d{4}-\d{2})" placeholder="Credit par mois"></div>
                <div class="col-md-3 text-end"><input type="date" class="form-control" name="annee_mois_jours" pattern="(\d{4}-\d{2}-\d{2})" placeholder="YYYY-MM ou YYYY-MM-DD"></div>
                <div class="col-md-3 text-start">
                <button class="btn btn-primary" type="submit" style="background: rgb(255,255,255);border-radius: 48px;color: rgb(0,0,0);box-shadow: 0px 0px rgb(255,255,255);border-width: 0px;border-color: var(--bs-white);">
                <svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icon-tabler-search">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                            <circle cx="10" cy="10" r="7"></circle>
                            <line x1="21" y1="21" x2="15" y2="15"></line>
                        </svg></button></div>
            </div>
            </form>
        </div>
        @if(isset($clients) && $clients->count() > 0)
        
            <div class="container">
                <div class="row">
                    <div class="col">
                        
                        <h3 class="text-center" style="font-weight: bold;">Résultats de la recherche :</h3>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID-client</th>
                                        <th>Num-Compte</th>
                                        <th>Date début échéance</th>
                                        <th>Nom prénom</th>
                                        <th>Adresse</th>
                                        <th>Montant demandé</th>
                                        <th>Montant accordé</th>
                                        <th>Mensualité</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($clients as $client)
                                    <tr>
                                        <td>{{ $client->id_client }}</td>
                                        <td>{{ $client->numero_compte }}</td>
                                        <td>{{ $client->date_debut_echeance }}</td>
                                        <td>{{ $client->nom_prenom_titulaire }}</td>
                                        <td>{{ $client->adresse_contact_titulaire }}</td>
                                        <td>{{ $client->montant_demande }}</td>
                                        <td>{{ $client->montant }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            @else
            @endif
            <div class="container" style="perspective: 1000px;">
    <div class="row">
        <!-- Graphique à gauche -->
        <div class="col-md-6" style="transform-style: preserve-3d;">
            <div class="row">
                <div class="col-md-12">
                    <canvas id="graph1" style="width: 100%; height: 400px;"></canvas>
                </div>
            </div>
        </div>

        <!-- Tableau des crédits à droite -->
        <div class="col-md-6" style="transform-style: preserve-3d;">
            <div class="row">
                <div class="col-md-12">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead style="background-color: #f5f5f5;">
                                <tr>
                                    <th style="padding: 10px;">Crédit</th>
                                    <th style="padding: 10px;">Nombre total de crédits</th>
                                    <th style="padding: 10px;">Montant total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($uniqueCredits as $credit)
                                <tr>
                                    <td>{{ $credit->credit }}</td>
                                    <td>{{ $totalCreditsPerCredit[$credit->credit] }}</td>
                                    <td>{{ $totalMontantPerCredit[$credit->credit] }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead style="background-color: #f5f5f5;">
                                <tr>
                                    <th style="padding: 10px;">Année</th>
                                    <th style="padding: 10px;">Nombre total de crédits</th>
                                    <th style="padding: 10px;">Montant total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($uniqueCreditsYear as $credit)
                                <tr>
                                    <td>{{ $credit->year }}</td>
                                    <td>{{ $totalCreditsPerCredits[$credit->year] }}</td>
                                    <td>{{ $totalMontantPerCredits[$credit->year] }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Diagramme à droite des tableaux -->
            <div class="row">
                <div class="col-md-12">
                    <div class="card shadow mb-4" style="border-radius: 10px;">
                        <div class="card-header d-flex justify-content-between align-items-center" style="background-color: #f5f5f5;">
                            <h6 class="text-primary fw-bold m-0">Diagramme</h6>
                        </div>
                        <div class="card-body">
                            <div class="chart-area">
                                <!-- Diagramme Doughnut -->
                                <canvas data-bss-chart='{
                                    "type": "doughnut",
                                    "data": {
                                        "labels": ["Safidy", "Avotra"],
                                        "datasets": [{
                                            "label": "",
                                            "backgroundColor": ["rgb(183,31,31)", "rgba(78, 115, 223, 1)"],
                                            "borderColor": ["rgb(183,31,31)", "rgba(78, 115, 223, 1)"],
                                            "data": [{{ $totalCreditsAvotra }}, {{ $totalCreditsSafidy }}]
                                        }]
                                    },
                                    "options": {
                                        "maintainAspectRatio": false,
                                        "legend": {
                                            "display": false,
                                            "labels": {
                                                "fontStyle": "normal"
                                            }
                                        },
                                        "title": {
                                            "fontStyle": "normal"
                                        }
                                    }
                                }'></canvas>
                            </div>
                            <div class="text-center small mt-4">
                                <!-- Légende du diagramme -->
                                <span class="me-2" style="color: rgb(183,31,31);"><i class="fas fa-circle" style="border-color: rgb(183,31,31);"></i>&nbsp;Safidy</span>
                                <span class="me-2" style="color: rgba(78, 115, 223, 1);">&nbsp;<i class="fas fa-circle" style="color: rgba(78, 115, 223, 1);"></i>Avotra</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>




        <div class="container py-5 " style="display: none;">
        <div class="row">
            <div class="col">
                <h3 class="text-center" style="font-weight: bold;">Clients classés par semaine</h3>
                @foreach($clientsParJour as $semaine => $clients)
                <div class="card mb-3">
                    <div class="card-header">
                        Semaine {{ $semaine }}
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID-client</th>
                                        <th>Num-Compte</th>
                                        <th>Date début échéance</th>
                                        <th>Nom prénom</th>
                                        <th>Adresse</th>
                                        <th>Montant demandé</th>
                                        <th>Montant accordé</th>
                                        <th>Mensualité</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($clients as $client)
                                    
                                    <tr>
                                        <td>{{ $client->id_client }}</td>
                                        <td>{{ $client->numero_compte }}</td>
                                        <td>{{ $client->date_debut_echeance }}</td>
                                        <td>{{ $client->nom_prenom_titulaire }}</td>
                                        <td>{{ $client->adresse_titulaire }}</td>
                                        <td>{{ $client->montant_demande }}</td>
                                        <td>{{ $client->montant }}</td>
                                        <td>{{ $client->mensualite }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
        
    </body>
    

    
    </section>
    
@endsection