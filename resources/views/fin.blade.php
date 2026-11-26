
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
</style>
<header class="main-content">

<nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container">
            <a class="navbar-brand display-6 fw-bold">Résultats financiers en termes: <strong style="font-size: 20px;">{{ $nombreFinTermes }}</strong></a>
            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
            <div class="col">
                <div class="row">
                    <div class="col-md-4">
                <form class="form-inline my-2 my-lg-0"style="transform: translate(460px);" action="{{ route('clients.filtrage') }}" method="GET">
                    <input class="form-control mr-sm-2" type="search" placeholder="Id client ou idp" name="search" aria-label="Search"></div>
                    <div class="col-md-4">
                    <button class="btn btn-custom my-2 my-sm-0" style="transform: translate(440px);"type="submit">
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
        
    </header>
    
