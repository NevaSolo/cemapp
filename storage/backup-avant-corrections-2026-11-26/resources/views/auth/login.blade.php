
@extends('assets')
@section('content')
<section class="py-4 py-xl-5">
        <div class="container">
            <div class="row mb-5">
                <div class="col-md-8 col-xl-6 text-center mx-auto">
                    <h2>Se connecter</h2>
                    <p>Connexion de votre application</p>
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
                            <form method="POST" action="{{ route('login') }}">
                            @csrf
                                <div class="mb-3"><input id="email" class="form-control" type="email" name="email" placeholder="Email" :value="old('email')" required autofocus autocomplete="username"></div>
                <div class="mb-3">
                <input id="password" class="form-control" type="password" name="password" placeholder="Password" required autocomplete="current-password">
            </div>
            <div class="block mt-4">
                <label for="remember_me" class="flex items-center">
                    <x-checkbox id="remember_me" name="remember" />
                    <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
                </label>
            </div>
                                <div class="mb-3"><button class="btn btn-primary d-block w-100" type="submit" style="background: rgb(183,31,31);border-color: rgb(183,31,31);border-radius: 54px;">{{ __('Se connecter') }}</button></div>
                                <div class="flex items-center justify-end mt-4">
                @if (Route::has('password.request'))
                    <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('password.request') }}"style="display:none;">
                        {{ __('Forgot your password?') }}
                    </a>
                @endif
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection