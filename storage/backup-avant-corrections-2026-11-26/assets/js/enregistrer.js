// Fonction pour afficher la boîte de dialogue de confirmation et gérer les actions
function confirmerSuppression(event) {
    // Empêcher le comportement par défaut du bouton de soumission
    event.preventDefault();

    // Afficher l'overlay et la boîte de dialogue de confirmation
    document.getElementById('confirmation-overlay').style.display = 'block';
    document.getElementById('confirmation-dialog').style.display = 'block';

    // Gérer le clic sur le bouton de confirmation
    document.getElementById('confirm-delete').addEventListener('click', function() {
        // Soumettre le formulaire
        event.target.closest('form').submit();
        // Masquer l'overlay et la boîte de dialogue de confirmation
        document.getElementById('confirmation-overlay').style.display = 'none';
        document.getElementById('confirmation-dialog').style.display = 'none';
    });

    // Gérer le clic sur le bouton d'annulation
    document.getElementById('cancel-delete').addEventListener('click', function() {
        // Masquer l'overlay et la boîte de dialogue de confirmation
        document.getElementById('confirmation-overlay').style.display = 'none';
        document.getElementById('confirmation-dialog').style.display = 'none';
    });
}

// Ajouter un écouteur d'événements à tous les boutons de suppression
document.querySelectorAll('.btn-confirm-enregistrer').forEach(button => {
    button.addEventListener('click', confirmerSuppression);
});
