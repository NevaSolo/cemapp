@extends('main') <!-- Assurez-vous d'ajuster le nom du layout selon votre configuration -->
@extends('logout')
@section('content')
<div class="main-content">
<section class="py-5 mt-5">
        <div class="container py-5">
            <div class="row">
                <div class="col-md-8 col-xl-6 text-center mx-auto">
                    <h2 class="display-6 fw-bold mb-4">Choisir le type de credit</h2>
                    <p class="text-muted">Safidy est faite pour les client salaire dans le domaine privee , Avotra est consacrer pour les entrepreneur</p>
                </div>
            </div>
            <div class="row d-flex justify-content-center">
                <div class="col-md-6 text-center">
                    <div><a class="btn btn-primary" role="button" style="background: rgb(183,31,31);border-radius: 64px;border-width: 5px;border-color: rgb(183,31,31);transform: translate(-50px);box-shadow: 0px 0px 0px;" href="{{ route('client.choixSafidy') }}">Safidy</a><a class="btn btn-primary" role="button" style="border-radius: 64px;transform: translate(50px);background: rgb(255,255,255);border-width: 5px;border-color: rgb(255,255,255);color: rgb(0,0,0);box-shadow: 0px 0px 20px;" href="{{ route('client.choixAvotra') }}">Avotra</a></div>
                </div>
            </div>
        </div>
    </section>
    @endsection