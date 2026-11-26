
<style>
        .btn-custom {
            background-color: transparent;
            border: none;
            color: black;
        }
        .btn-custom:hover, .btn-custom:focus {
            background-color: red;
            color: white;
        }

        .navbar-collapse {
            transition: max-height 0.5s ease-out;
            overflow: hidden;
        }
        .navbar-collapse.collapsing {
            max-height: 0;
        }
        .navbar-collapse.show {
            max-height: 500px; /* Adjust this value based on your content */
        }
        .navbar-toggler-icon {
            cursor: pointer;
        }

    </style>

<header class="">
    
<nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container-fluid">
            
            <span class="navbar-brand display-6 fw-bold">Liste des informations</span>
            <button class="navbar-toggler" type="button" id="navbar-toggler">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
            <div class="col">
                <div class="row">
            <div class="col-md-4">
                <ul class="navbar-nav mr-auto">
                    <li class="nav-item">
                        <a class="btn btn-custom navbar-brand display-6" role="button" href="{{ route('client.ancienRegister') }}"><i class="fas fa-user"></i>Ajouter ancien client</a>
                    </li>
                </ul>
                </div>
                <div class="col-md-4">
                <form class="form-inline my-2 my-lg-0" action="{{ route('client.filtrageAncien') }}" method="GET">
                    @csrf
                    
                    <input class="form-control mr-sm-2" style="transform: translate(150px);"type="search" placeholder="Id client ou idp" name="search" aria-label="Search"></div>
                    <div class="col-md-4">
                    <button class="btn btn-custom"style="transform: translate(120px);" type="submit">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icon-tabler-search">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                            <circle cx="10" cy="10" r="7"></circle>
                            <line x1="21" y1="21" x2="15" y2="15"></line>
                        </svg>
                    </button>
                    </div>
                </form>
                </div>
            </div>
            </div>
        </div>
    </nav>
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-12 text-center">
                @if(session('success'))
                <div class="alert alert-success mt-3">
                    {{ session('success') }}
                </div>
                @endif
                @if ($errors->any())
            <div class="alert alert-danger mt-3 text-center">
                <ul>
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
            
            @endif
                @if ($donneesVide)
        <div class="alert alert-warning mt-3 text-center">
            Pas de données sur ce client.
        </div>
        @endif
            </div>
        </div>
    </div>
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggler = document.getElementById('navbar-toggler');
            const navbarNav = document.getElementById('navbarNav');
            toggler.addEventListener('click', function () {
                if (navbarNav.classList.contains('show')) {
                    navbarNav.classList.remove('show');
                    navbarNav.classList.add('collapsing');
                    setTimeout(() => {
                        navbarNav.classList.remove('collapsing');
                    }, 5000); // Same duration as the CSS transition
                } else {
                    navbarNav.classList.add('collapsing');
                    setTimeout(() => {
                        navbarNav.classList.remove('collapsing');
                        navbarNav.classList.add('show');
                    }, 100); // To trigger the CSS transition
                }
            });
        });
    </script>
    </header>
    
