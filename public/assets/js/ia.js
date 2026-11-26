// Fonction pour vérifier les dates dépassées
function verifierDateDepassee() {
    // Récupérer toutes les dates de la table
    var dates = document.getElementsByClassName('date');

    // Date actuelle
    var currentDate = new Date();

    // Parcourir toutes les dates de la table
    for (var i = 0; i < dates.length; i++) {
        // Convertir la date de la table en objet Date
        var dateTable = new Date(dates[i].innerText);

        // Vérifier si la date de la table est dépassée par rapport à la date actuelle
        if (dateTable < currentDate) {
            // Afficher un message
            alert("La date " + dates[i].innerText + " est dépassée !");
        }
    }
}

// Fonction pour exécuter la vérification dès le chargement de la page
function initialiserVerificationDate() {
    // Exécuter la vérification dès le chargement de la page
    verifierDateDepassee();

    // Exécuter la vérification à intervalles réguliers (toutes les 24 heures en millisecondes)
    setInterval(verifierDateDepassee, 24 * 60 * 60 * 1000);
}

// Appeler la fonction d'initialisation dès que la page est chargée
window.onload = initialiserVerificationDate;
