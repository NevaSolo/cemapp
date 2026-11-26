@extends('main')
@extends('logout')
@section('content')
    <section style="font-family: Alatsi, sans-serif;">
    
        
            
    <nav class="navbar navbar-expand-lg navbar-light bg-light main-content">
        <div class="container">
            <a class="navbar-brand display-6 fw-bold">Observation</a>
            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <span class="nav-link">Impayés: {{ $observationsCount['impayes'] }}</span>
                    </li>
                    <li class="nav-item">
                        <span class="nav-link">Anticiper: {{ $observationsCount['anticipations'] }}</span>
                    </li>
                    <li class="nav-item">
                        <span class="nav-link">Paiement effectué: {{ $observationsCount['payer'] }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="main-content" >
            <div class="col">
                <div class="row ">
                    <div class="col-md-3">
                    <form class="" action="{{ route('client.filter') }}" method="POST">
                        @csrf
                        <p style="font-weight: bold;"><input type="text" class="form-control" placeholder="Id_client/Date de naissance/Numero compte/Nom prenom titulaire" name="search"></p>
                        </div>
                        <div class="col-md-3">
                        <p style="font-weight: bold;"><select name="situation" class="form-control">
                                        <option value="">Sélectionner une situation</option>
                                        <option value="Payement effectuer">Payement effectuer</option>
                                        <option value="impayer">Impayer</option>
                                        <option value="anticiper">Anticiper</option>
                                    </select>
                        </div>
                        <div class="col-md-3">
                        <p style="font-weight: bold;"><input type="date" class="form-control" placeholder="Date" name="date"></div>
                        <div class="col-md-3">
                        <button class="btn btn-primary" type="submit"style="background: var(--bs-btn-hover-color);border-radius: 48px;color: rgb(0,0,0);box-shadow: 0px 0px rgb(255,255,255);border-width: 0px;border-color: var(--bs-white);"><svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icon-tabler-search">
                                    <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                    <circle cx="10" cy="10" r="7"></circle>
                                    <line x1="21" y1="21" x2="15" y2="15"></line>
                                </svg></button></p>
                                </div>
                                </form>
                                
                            </div>
                        <div>
                            
                    </div>
                </div>
                </div>
                
                
                <div class="col-12 col-lg-10 mx-auto main-content" style="max-width: 1000px;transform: translate(100px)">
                @if ($donneesVide)
        <div class="alert alert-warning mt-3 text-center">
            Pas d'observation pour cet opération.
        </div>
        @endif
    <div class="text-center position-relative" style="max-width: 1000px;">
        <div class="container">
            <div class="row">
                @foreach($observations as $observation)
                <div class="col-md-6 mb-3">
                    <div class="card shadow rounded">
                        <div class="card-body" style="transform-style: preserve-3d; perspective: 1000px;">
                            <p class="card-text text-start" style="font-weight: bold;">ID client : {{ $observation->client->id_client }}</p>
                            <p class="card-text text-start">Nom du client: {{ $observation->client->nom_prenom_titulaire }}</p>
                            <p class="card-text text-start">Date d'observation: {{ $observation->date_observation }}</p>
                            <p class="card-text text-start">Pourcentage de pénalisation: {{ $observation->pourcentage_penalisation }} %</p>
                            <p class="card-text text-start">Pénalisation: {{ $observation->penalisation }}</p>
                            <p class="card-text text-start">Situation: {{ $observation->situation }}</p>
                            <p class="card-text text-start">Nombre de retard: {{ $observation->nb_retard }}</p>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

            </div>
        </div>
    </section>
@endsection
