@extends('assets')
@section('content')
<section class="py-4 py-xl-5">
        <div class="container">
            <div class="row mb-5">
                <div class="col-md-8 col-xl-6 text-center mx-auto">
                    <h2>Log in</h2>
                    <p>{{ __('Forgot your password? No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.') }}</p>
                </div>
            </div>
            <div class="row d-flex justify-content-center">
                <div class="col-md-6 col-xl-4">
                    <div class="card mb-5" style="border-radius: 41px;box-shadow: 3px 3px 20px 20px rgb(214,214,214);">
                        <div class="card-body d-flex flex-column align-items-center">
                            <div class="bs-icon-xl bs-icon-circle bs-icon-primary bs-icon my-4" style="background: rgb(255,255,255);"><img class="img-fluid" src="assets/img/Logo.png"></div>
                            <x-validation-errors class="mb-4" />

        @if (session('status'))
            <div class="mb-4 font-medium text-sm text-green-600">
                {{ session('status') }}
            </div>
        @endif
                            <form method="POST" action="{{ route('password.email') }}">
                            @csrf
                                <div class="mb-3"><input id="email" class="form-control" type="email" name="email" :value="old('email')" required autofocus autocomplete="username"placeholder="Email"></div>
                                <div class="mb-3"><button class="btn btn-primary d-block w-100" type="submit" style="background: rgb(183,31,31);border-color: rgb(183,31,31);border-radius: 54px;">{{('Email Password Reset') }}</button></div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    @endsection
