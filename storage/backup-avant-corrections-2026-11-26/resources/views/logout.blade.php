<style>
#confirmation-overlay1 {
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

#confirmation-dialog1 {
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
#confirmation-dialog1 p {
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
<div id="confirmation-overlay1">
    <div id="confirmation-dialog1">
        <p>Êtes-vous sûr de vouloir vous déconnecter ?</p>
        <div class="buttons-container">
            <button id="confirm-delete1" class="btn confirm-btn">Confirmer</button>
            <button id="cancel-delete1" class="btn cancel-btn">Annuler</button>
        </div>
    </div>
</div>

<script src="{{ asset('assets/js/logout.js') }}"></script>
