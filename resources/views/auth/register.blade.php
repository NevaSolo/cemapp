@extends('assets')
@section('content')
<section class="py-4 py-xl-5">
        <div class="container">
            <div class="row mb-5">
                <div class="col-md-8 col-xl-6 text-center mx-auto">
                    <h2>Enregistrement</h2>
                    <p>S'inscrie pour utiliser l'application</p>
                </div>
            </div>
            <div class="row d-flex justify-content-center">
                <div class="col-md-6 col-xl-4">
                    <div class="card mb-5" style="border-radius: 41px;box-shadow: 3px 3px 20px 20px rgb(214,214,214);">
                        <div class="card-body d-flex flex-column align-items-center">
                            <div class="bs-icon-xl bs-icon-circle bs-icon-primary bs-icon my-4" style="background: rgb(255,255,255);"><img class="img-fluid" src="assets/img/Logo.png"></div>
                            <x-validation-errors class="mb-4" />
                            <form class="text-center" method="post" action="{{ route('register') }}">
                            @csrf
                                <div class="mb-3"><input class="form-control" id="name" type="text" name="name" placeholder="Name" :value="old('name')" required autofocus autocomplete="name"></div>
                                <div class="mb-3"><input class="form-control" id="email" type="email" name="email" placeholder="Email" :value="old('email')" required autocomplete="username"></div>
                                <div class="mb-3"><input class="form-control" id="password" type="password" name="password" placeholder="Password" required autocomplete="new-password"></div>
                                <div class="mb-3"><input class="form-control" id="password_confirmation"type="password" name="password_confirmation" placeholder="Confirmation password" required autocomplete="new-password"></div>
                                <div class="mb-3"><button class="btn btn-primary d-block w-100" type="submit" style="background: rgb(183,31,31);border-color: rgb(183,31,31);border-radius: 54px;">Enregistrer</button></div>
                                <hr>
                                <div class="flex items-center justify-end mt-4">
                                <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('login') }}">
                                {{ __('Already registered?') }}
                                </a>
                            </form>
                        </div>
                        
                    </div>
                </div>
            </div>
        </div>
    </section>