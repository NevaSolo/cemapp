<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <title>Caisse d'epargne</title>
    <link rel="stylesheet" href="{{ asset('assets/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Raleway:300italic,400italic,600italic,700italic,800italic,400,300,600,700,800&amp;display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Anonymous+Pro&amp;display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Rambla&amp;display=swap">
    <link rel="stylesheet" href="{{asset('assets/css/Login-Form-Basic-icons.css') }}">
    
    <script src="{{ asset('assets/bootstrap/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('assets/js/startup-modern.js') }}"></script>
    
    <script src="https://cdn.jsdelivr.net/npm/moment@2.29.1/min/moment.min.js"></script>
    
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>

    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <style>
    body {
            font-family: Alatsi, sans-serif;
            background-color: #f8f9fa;
            padding: 20px;
        }
      
        .bento-container {
            display: grid;
            grid-template-columns: repeat(12, 1fr);
            grid-gap: 10px;
            max-width: 1200px;
            margin: auto;
        }
        .bento-item {
            background-color: #ffffff;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        .bento-item.large {
            grid-column: span 6;
            grid-row: span 2;
        }
        .bento-item.small {
            grid-column: span 3;
            grid-row: span 1;
        }
        .bento-item.full-width {
            grid-column: span 12;
            grid-row: span 1;
        }
        .client-header {
            display: flex;
            justify-content: space-between;
            width: 100%;
        }
        .client-header a, .client-header button {
            color: black;
            margin-left: 10px;
        }
        .client-details {
            width: 100%;
            list-style-type: none;
            padding-left: 0;
            text-align: left;
        }
        .client-details li {
            margin-bottom: 10px;
        }
        .client-buttons {
            width: 100%;
            text-align: center;
            margin-top: 20px;
        }
        .client-buttons a {
            background: rgb(183,31,31);
            color: #fff;
            border-radius: 20px;
            border-width: 0px;
            margin-right: 10px;
            text-align: center;
            padding: 10px 20px;
        }
        .dates-card-header {
            background: rgb(183,31,31);
            color: #fff;
            border-top-left-radius: 10px;
            border-top-right-radius: 10px;
            padding: 10px;
        }
        .dates-card select {
            width: 100%;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #ced4da;
            appearance: none;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-caret-down-fill" viewBox="0 0 16 16"><path d="M7.247 11.14l-4.796-5.481c-.566-.648-.106-1.659.753-1.659h9.592c.86 0 1.32 1.011.753 1.659l-4.796 5.48c-.347.396-.96.396-1.307 0z"/></svg>') no-repeat right 10px center;
            background-size: 16px 16px;
            cursor: pointer;
        }
        .dates-card select:focus {
            border-color: #80bdff;
            outline: 0;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }


    .btn-custom {
            background: rgb(183,31,31);
            color: #fff;
            border-radius: 20px;
            border-width: 0px;
        }
        .btn-custom + .btn-custom {
            margin-left: 10px;
        }
     #confirmation-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5); /* Couleur de fond semi-transparente */
    z-index: 999; /* Assure que l'overlay est au-dessus de tout le contenu */
}

#confirmation-dialog {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background-color: white;
    padding: 20px;
    border-radius: 5px;
    text-align: center;
}
#confirmation-dialog p {
    margin-bottom: 20px;
}

.buttons-container {
    display: flex;
    justify-content: center;
}

.btn {
    padding: 10px 20px;
    margin: 0 10px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 16px;
    font-weight: bold;
}

.confirm-btn {
    background-color: #4CAF50;
    color: white;
}

.cancel-btn {
    background-color: #f44336;
    color: white;
}

</style>