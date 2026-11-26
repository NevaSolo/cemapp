<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <title>Caisse d'epargne</title>
    <link rel="stylesheet" href="{{ asset('assets/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{asset('assets/fonts/fontawesome-all.min.css')}}">
    
    <style>
        
        .sidebar {
    position: fixed;
    top: 0;
    left: 0;
    height: 100%;
    width: 250px;
    background-color: white;
    box-shadow: 0 0 100px rgba(0, 0, 0, 0.1);
    z-index: 999;
    transition: transform 0.3s ease-in-out;
    transform: translateX(-100%); /* Masquer la sidebar par défaut */
}

.sidebar.open {
    transform: translateX(0); /* Afficher la sidebar */
}

.sidebar a {
    display: block;
    color: #333;
    padding: 15px 20px;
    text-decoration: none;
}

.sidebar a:hover {
    background-color: #ddd;
}

.sidebar .nav-item .active {
    background-color: #007bff;
    color: #fff;
}

.openbtn {
    font-size: 20px;
    cursor: pointer;
    background-color: #111;
    color: white;
    padding: 10px 15px;
    border: none;
    position: fixed;
    top: 100px;
    left: 20px;
    z-index: 1000;
    transition: 0.3s;
}

.openbtn:hover {
    background-color: #444;
}

.closebtn {
    font-size: 36px;
    position: absolute;
    top: 20px;
    right: 25px;
    color: #333;
    cursor: pointer;
}

.openbtn.hidden {
    display: none;
}
.main-content {
    margin-left: 250px;
    padding: 20px;
    transition: margin-left 0.3s ease-in-out;
}

.main-content.expanded {
    margin-left: 0;
}


        .fixed-top {
            top: auto;
        }
        .carte {
    display: none;
    position: fixed;
    top: 50%;
    left: 80%; /* Centrer horizontalement */
    transform: translateX(-50%); /* Centrer horizontalement */
    background-color: rgba(255, 255, 255, 1); /* Couleur de fond blanc opaque */
    padding: 20px;
    border: 1px solid #ccc;
    border-radius: 5px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    transition: max-height 0.3s ease;
    overflow: hidden;
    max-height: 500px; /* Hauteur maximale lorsque réduite */
    width: 80%; /* Largeur en pourcentage de l'écran */
    max-width: 1000px; /* Largeur maximale */
}



/* Pour les écrans moyens */
@media (min-width: 901px) and (max-width: 1200px) {
    .carte {
        width: 60%; /* Largeur en pourcentage de l'écran */
        max-width: 500px; /* Largeur maximale */
    }
}

/* Pour les grands écrans */
@media (min-width: 1201px) {
    .carte {
        width: 60%; /* Largeur en pourcentage de l'écran */
        max-width: 500px; /* Largeur maximale */
    }
}


.carte-hier {
    position: fixed;
    top: 100px;
    left: 20px;
    background-color: #fff;
    padding: 20px;
    border: none;
    
    border-radius: 5px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    transition: height 0.3s ease;
    overflow: hidden;
    max-height: 500px; /* Hauteur maximale lorsque réduite */
}

.carte.reduit {
    height: 0;
    padding: 0;
    border: none;
    overflow: hidden;
}


#confirmation-overlay {
    display: none;
    position: fixed;
    font-family: Alatsi, sans-serif;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5); /* Couleur de fond semi-transparente */
    z-index: 999; /* Assure que l'overlay est au-dessus de tout le contenu */
}

#confirmation-dialog {
    position: absolute;
    font-family: Alatsi, sans-serif;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background-color: white;
    padding: 20px;
    border-radius: 5px;
    text-align: center;
}


    </style>

</head>

<body>

<!-- Bouton pour ouvrir la sidebar -->
<button id="openBtn" class="btn btn-primary btn-ajout shadow text-start openbtn hidden" style="background: rgb(183,31,31);border-radius: 8px;border-width: 0px;color: white;" onclick="openSidebar()">☰</button>

<!-- Sidebar -->
<div id="mySidebar" class="sidebar open">
    <span class="closebtn" onclick="closeSidebar()">×</span>
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="/">
            <picture><img class="img-fluid" src="{{ asset('assets/img/Logo.png') }}" style="width: 200px;"></picture>
        </a>
        <ul class="navbar-nav">
            <li><a class="btn btn-primary btn-ajout shadow text-start" role="button" href="{{ route('registerr') }}" style="background: rgb(183,31,31);border-radius: 8px;border-width: 0px;color: white;"><i class="fas fa-plus" style="color: white;"></i>Nouveau client</a></li>
            <li class="nav-item"><a class="nav-link" href="{{ route('client.create') }}"><i class="fas fa-credit-card"></i>Credit</a></li>
            <li class="nav-item" style="display:none;"><a class="nav-link" href="{{ route('client.safidy') }}">Safidy</a></li>
            <li class="nav-item" style="display:none;"><a class="nav-link" href="{{ route('client.avotra') }}">Avotra</a></li>
            <li class="nav-item"><a class="nav-link" href="{{ route('client.observation') }}"><i class="fas fa-eye"></i>Observation</a></li>
            <li class="nav-item"><a class="nav-link" href="{{ route('clients.fin') }}"><i class="fas fa-calendar-check"></i>Fin Terme</a></li>
            <li class="nav-item"><a class="nav-link" href="{{ route('client.statistique') }}"><i class="fas fa-chart-bar"></i>Statistique</a></li>
            <li class="nav-item"><a class="nav-link" href="{{ route('client.ancien') }}"><i class="fas fa-user"></i>Ancien Client</a></li>
        </ul>
        
        <form id="form1" action="{{ route('logout') }}" method="post" style="position: absolute; bottom: 0px;">
            @csrf
            <button class="btn btn-primary btn-confirm-logout" type="button" style="background: transparent; border: 0; border-radius: 30px; width: 100%;color: black">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -32 576 576" width="1em" height="1em" fill="currentColor" style="transform: translate(0px); color: black;">
                    <path d="M560 448H512V113.5c0-27.25-21.5-49.5-48-49.5L352 64.01V128h96V512h112c8.875 0 16-7.125 16-15.1v-31.1C576 455.1 568.9 448 560 448zM280.3 1.007l-192 49.75C73.1 54.51 64 67.76 64 82.88V448H16c-8.875 0-16 7.125-16 15.1v31.1C0 504.9 7.125 512 16 512H320V33.13C320 11.63 300.5-4.243 280.3 1.007zM232 288c-13.25 0-24-14.37-24-31.1c0-17.62 10.75-31.1 24-31.1S256 238.4 256 256C256 273.6 245.3 288 232 288z"></path>
                </svg>
                Se déconnecter
            </button>
        </form>
        <a href="{{ route('calendrier') }}" style="display:none;transform: translate(100px);"><i class="far fa-calendar-alt"></i></a>
    </div>
</div>



    @yield('content')
    <link rel="stylesheet" href="{{ asset('assets/bootstrap/css/bootstrap.min.css') }}">
    <script src="{{ asset('assets/bootstrap/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('assets/js/startup-modern.js') }}"></script>
    <script src="{{ asset('assets/js/chart.min.js') }}"></script>
    <script src="{{ asset('assets/js/bs-init.js') }}"></script>
    <script src="{{ asset('assets/js/ia.js') }}"></script>
    <script src="{{ asset('assets/js/logout.js') }}"></script>
    <script src="{{ asset('assets/js/reduit.js') }}"></script>
    <script src="{{ asset('assets/js/enregistrer.js') }}"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/5.10.1/main.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<!-- Inclure les fichiers JavaScript de FullCalendar -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.1/moment.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/5.10.1/main.min.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function() {
    // Ouvrir la sidebar automatiquement au chargement de la page
    document.getElementById("mySidebar").classList.add("open");
    document.getElementById("openBtn").classList.add("hidden");
    document.querySelector(".main-content").classList.remove("expanded");
});

function openSidebar() {
    document.getElementById("mySidebar").classList.add("open");
    document.getElementById("openBtn").classList.add("hidden");
    document.querySelector(".main-content").classList.remove("expanded");
}

function closeSidebar() {
    document.getElementById("mySidebar").classList.remove("open");
    document.getElementById("openBtn").classList.remove("hidden");
    document.querySelector(".main-content").classList.add("expanded");
}



</script>
