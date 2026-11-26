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
                                        <th>Pourcentage penalisation</th>
                                        <th>Penalisation</th>
                                        <th>Situation</th>
                                    </tr>
                                </thead>
                                @foreach($observation as $obs)
                                @if(strcasecmp($obs->situation, 'anticiper') === 0)
                                <tbody>
                                    <tr>
                                        <td>{{$obs->client->id_client}}</td>
                                        <td>{{$obs->client->nom_prenom_titulaire}}</td>
                                        <td>{{$obs->date_observation}}</td>
                                        <td>{{$obs->pourcentage_penalisation}}</td>
                                        <td>{{$obs->penalisation}}</td>
                                        <td>{{$obs->situation}}</td>
                                    </tr>
                                    <tr></tr>
                                </tbody>
                                @endif
                            @endforeach
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>