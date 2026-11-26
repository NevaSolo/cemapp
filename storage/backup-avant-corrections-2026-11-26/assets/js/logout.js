// Fonction pour afficher la boîte de dialogue de confirmation et gérer les actions
function confirmerSuppression(event) {
    // Empêcher le comportement par défaut du lien
    event.preventDefault();

    // Afficher l'overlay et la boîte de dialogue de confirmation
    document.getElementById('confirmation-overlay1').style.display = 'block';
    document.getElementById('confirmation-dialog1').style.display = 'block';

    // Gérer le clic sur le bouton de confirmation
    document.getElementById('confirm-delete1').addEventListener('click', function() {
        // Soumettre le formulaire form1
        document.getElementById('form1').submit();
        // Masquer l'overlay et la boîte de dialogue de confirmation
        document.getElementById('confirmation-overlay1').style.display = 'none';
        document.getElementById('confirmation-dialog1').style.display = 'none';
    });

    // Gérer le clic sur le bouton d'annulation
    document.getElementById('cancel-delete1').addEventListener('click', function() {
        // Masquer l'overlay et la boîte de dialogue de confirmation
        document.getElementById('confirmation-overlay1').style.display = 'none';
        document.getElementById('confirmation-dialog1').style.display = 'none';
    });
}

// Ajouter un écouteur d'événements à tous les liens de confirmation de déconnexion
document.querySelectorAll('.btn-confirm-logout').forEach(button => {
    button.addEventListener('click', confirmerSuppression);
});
