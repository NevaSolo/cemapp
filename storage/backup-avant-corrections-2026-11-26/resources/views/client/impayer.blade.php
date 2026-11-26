@extends('main') <!-- Assurez-vous d'ajuster le nom du layout selon votre configuration -->
@section('content')
@extends('logout')
<div class="main-content">
<section class="py-5 mt-5" style="font-family: Alatsi, sans-serif;">
        <div class="container py-4 py-xl-5">
            <div class="row mb-5">
                <div class="col">
                <div class="bg-light border rounded border-0 border-light d-flex flex-column justify-content-between flex-lg-row p-4 p-md-5">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID-Client</th>
                                        <th>Nom titulaire client</th>
                                        <th>Date d'observation</th>
                                        <th>Pourcentage pénalisation</th>
                                        <th>Pénalisation totale</th>
                                        <th>Situation</th>
                                        <th>Nombre de retards</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                    $clientsDisplayed = [];
                                    @endphp
                                    @foreach($latestPenalisations as $penalisation)
                                    @if (!in_array($penalisation->client_id, $clientsDisplayed))
                                    <tr>
                                        <td>{{ $penalisation->client->id_client }}</td>
                                        <td>{{ $penalisation->client->nom_prenom_titulaire }}</td>
                                        <td>{{ $penalisation->latest_date_observation }}</td>
                                        <td>{{ $penalisation->pourcentage_penalisation }}</td>
                                        <td>{{ $penalisation->penalisation }}</td>
                                        <td>{{ $penalisation->situation }}</td>
                                        <td>{{ $penalisation->retard }}</td>
                                    </tr>
                                    @php
                                    $clientsDisplayed[] = $penalisation->client_id;
                                    @endphp
                                    @endif
                                    @endforeach
                                </tbody>

                            </table>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>