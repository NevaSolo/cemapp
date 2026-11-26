
<style>
    .btn-custom {
            background-color: transparent;
            border: none;
            color: currentColor;
        }
        .btn-custom:hover, .btn-custom:focus {
            background-color: red;
            color: white;
        }
        .navbar-collapse {
            transition: max-height 0.5s ease-out;
            overflow: hidden;
            max-height: 0;
        }
        .navbar-collapse.show {
            max-height: 500px; /* Ajustez cette valeur en fonction de votre contenu */
        }
        .navbar-toggler-icon {
            cursor: pointer;
        }
</style>
<header class="main-content">

<nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container">
        <div class="col">
        <div class="row">
            
                <div class="col-md-3">
            <a class="navbar-brand display-6 fw-bold">Résultats financiers en termes: <strong style="font-size: 20px;">{{ $nombreFinTermes }}</strong></a>
            </div>
            <div class="col-md-3"></div>
                
                    <div class="col-md-3">
                        <form class="form" action="{{ route('clients.filtrage') }}" method="GET">
                            <input class="form-control" type="search" placeholder="Id client ou idp" name="search" aria-label="Search">
                    </div>
                    <div class="col-md-3">
                            <button class="btn btn-custom my-2 my-sm-0" type="submit">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icon-tabler-search">
                                    <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                    <circle cx="10" cy="10" r="7"></circle>
                                    <line x1="21" y1="21" x2="15" y2="15"></line>
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="row">
            
            <div class="col-md-12">
                @if(session('success'))
                    <div class="alert alert-success mt-3 text-end">
                        {{ session('success') }}
                    </div>
                @endif
                
    
    </div>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggler = document.getElementById('navbar-toggler');
            const navbarNav = document.getElementById('navbarNav');
            toggler.addEventListener('click', function () {
                if (navbarNav.classList.contains('show')) {
                    navbarNav.classList.remove('show');
                } else {
                    navbarNav.classList.add('show');
                }
            });
        });
    </script>
