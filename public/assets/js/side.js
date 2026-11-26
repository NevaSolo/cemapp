document.addEventListener('DOMContentLoaded', function() {
    const firstSection = document.querySelector('.first-section'); // Sélectionnez la première structure du formulaire
    const secondSection = document.querySelector('.second-section'); // Sélectionnez la deuxième structure du formulaire
    const suivantButton = document.querySelector('.btn-suivant'); // Sélectionnez le bouton Suivant

    // Ajoutez un écouteur d'événement au clic sur le bouton Suivant
    suivantButton.addEventListener('click', function() {
        firstSection.classList.add('hidden'); // Ajoutez la classe cachée à la première structure
        secondSection.classList.remove('hidden'); // Assurez-vous que la deuxième structure est visible
    });
});