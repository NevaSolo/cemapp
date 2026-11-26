<style>
     @keyframes pulse {
        0% {
            transform: scale(1);
        }
        50% {
            transform: scale(1.1);
        }
        100% {
            transform: scale(1);
        }
    }

    .btn-ajout:hover {
        animation: pulse 0.5s infinite;
    }
    .btn-custom {
            background-color: transparent;
            border: none;
            color: currentColor;
        }
        .btn-custom:hover, .btn-custom:focus {
            background-color: red;
            color: white;
        }
</style>
<header class="main-content">
    
<nav class="navbar navbar-expand-lg navbar-light bg-light">
    
        <div class="container-fluid">
            <div class="col">
                <div class="row">
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
            <div class="col-md-3">
                <form class="form-inline my-2 my-lg-0" action="{{ route('client.filtrage') }}" method="GET">
                    <input class="form-control mr-sm-2" type="search" placeholder="Id client/ Idp/ nom prenom client/ numero de compte" name="search" aria-label="Search">
                    </div>
                    <div class="col-md-3">
                    <button class="btn btn-custom my-2 my-sm-0" type="submit"style="">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icon-tabler-search">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                            <circle cx="10" cy="10" r="7"></circle>
                            <line x1="21" y1="21" x2="15" y2="15"></line>
                        </svg>
                    </button>
                    <button id="toggleButton"class="btn btn-primary" type="button" style="background: transparent;border-width: 0px;border-color: rgb(183,31,31);border-radius: 70px;transform: translate(0px);"><i id="notification-icon"class="fas fa-bell"style="color: black;"></i><strong style="color:  rgb(183,31,31)">@if($notificationCount > 0)
            {{ $notificationCount }}
        @else
            0
        @endif</strong></button>
                    </div>
                </form>
                <div class="col-md-3 ml-auto">
                
                </div>
                
                <div class="col-md-3 ml-auto">
                    @if(Auth::check())
                        <span class="navbar-text">
                            Bonjour, {{ Auth::user()->name }}
                        </span>
                    @else
                        <a class="btn btn-outline-primary" href="{{ route('login') }}">Connexion</a>
                        <a class="btn btn-outline-secondary" href="{{ route('register') }}">Inscription</a>
                    @endif
                </div>
                
            </div>
            </div>
            </div>
        </div>
    </nav>
    <script src="{{ asset('assets/js/notif.js') }}"></script>
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

    </header>
    
