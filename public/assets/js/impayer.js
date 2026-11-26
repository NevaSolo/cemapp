document.addEventListener('DOMContentLoaded', function() {
    const impayerButtons = document.querySelectorAll('.impayer-btn');
    impayerButtons.forEach(button => {
        const clientId = button.getAttribute('data-client-id');
        const buttonClicked = localStorage.getItem(`client_${clientId}_impayer_clicked`);
        if (buttonClicked) {
            const clientContainer = document.querySelector(`#client_${clientId}`);
            clientContainer.style.backgroundColor = 'rgb(255,207,207)';
        }
        else{
        button.addEventListener('click', function() {
            const clientId = this.getAttribute('data-client-id');
            const clientContainer = document.querySelector(`#client_${clientId}`);
            clientContainer.style.backgroundColor = 'rgb(255,255,255)'; // Réinitialisation de la couleur à blanc
            
            const event = new CustomEvent('impayerClicked', { detail: { clientId } });
            document.dispatchEvent(event);
            
            // Stocker l'état du bouton impayé dans le stockage local
            localStorage.setItem(`client_${clientId}_impayer_clicked`, true);
        });
    }});
});
