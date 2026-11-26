@extends('layouts.cem')

@section('title', 'Nouveau client')
@section('subtitle', 'Choisissez le type de crédit')

@section('content')
    <div class="row g-4 justify-content-center" style="max-width: 900px; margin: 2rem auto 0;">
        <div class="col-md-6">
            <a href="{{ route('client.choixSafidy') }}" class="card choice-card h-100 p-4 text-center">
                <img src="{{ asset('assets/img/Safidy.png') }}" alt="Safidy" class="mx-auto mb-3">
                <h2 class="h5 fw-bold">Crédit Safidy</h2>
                <p class="text-muted mb-0">Pour les clients salariés (secteur privé ou fonctionnaires).</p>
            </a>
        </div>
        <div class="col-md-6">
            <a href="{{ route('client.choixAvotra') }}" class="card choice-card h-100 p-4 text-center">
                <img src="{{ asset('assets/img/Avotra_titre_web.png') }}" alt="Avotra" class="mx-auto mb-3">
                <h2 class="h5 fw-bold">Crédit Avotra</h2>
                <p class="text-muted mb-0">Pour les entrepreneurs, avec garantie.</p>
            </a>
        </div>
    </div>
@endsection
