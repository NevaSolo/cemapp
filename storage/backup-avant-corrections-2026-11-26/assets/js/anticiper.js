document.addEventListener('DOMContentLoaded', function() {
    // Script pour gérer l'anticipation
    const anticipateButtons = document.querySelectorAll('.anticipate-btn');
    anticipateButtons.forEach(button => {
        const clientId = button.getAttribute('data-client-id');
        const buttonClicked = localStorage.getItem(`client_${clientId}_anticipate_clicked`);
        const impayerButton = document.querySelector(`#client_${clientId} .impayer-btn`);
        const monthPaidButton = document.querySelector(`#client_${clientId} .month-paid-btn`);

        if (buttonClicked) {
            const clientContainer = document.querySelector(`#client_${clientId}`);
            clientContainer.style.backgroundColor = 'rgb(180,250,200)';
            if (impayerButton) impayerButton.style.display = 'none';
            if (monthPaidButton) monthPaidButton.style.display = 'none';
            
        }

        button.addEventListener('click', function() {
            const clientId = this.getAttribute('data-client-id');
            const clientContainer = document.querySelector(`#client_${clientId}`);
            clientContainer.style.backgroundColor = 'rgb(180,250,200)';
            localStorage.setItem(`client_${clientId}_anticipate_clicked`, true);
            if (impayerButton) impayerButton.style.display = 'none';
            if (monthPaidButton) monthPaidButton.style.display = 'none';

            // Réinitialiser le bouton impayer
            const impayerContainer = document.querySelector(`#client_${clientId}`);
            impayerContainer.style.backgroundColor = 'rgb(255,255,255)';
            localStorage.removeItem(`client_${clientId}_impayer_clicked`);

            // Émettre un événement personnalisé pour indiquer que l'anticipation a été cliquée
            const event = new CustomEvent('anticipateClicked', { detail: { clientId } });
            document.dispatchEvent(event);
        });
    });

    

    // Écouter l'événement personnalisé 'anticipateClicked'
    document.addEventListener('anticipateClicked', function(event) {
        const clientId = event.detail.clientId;
        const clientContainer = document.querySelector(`#client_${clientId}`);
        clientContainer.style.backgroundColor = 'lightgreen';

        // Masquer le bouton "1 mois payer"
        const monthPaidButton = document.querySelector(`#client_${clientId} .month-paid-btn`);
        if (monthPaidButton) {
            monthPaidButton.style.display = 'none';
        }
    });

    // Script pour gérer le bouton "1 mois payer"
const monthPaidButtons = document.querySelectorAll('.month-paid-btn');
monthPaidButtons.forEach(button => {
    const clientId = button.getAttribute('data-client-id');
    button.addEventListener('click', function() {
        const clientContainer = document.querySelector(`#client_${clientId}`);
        clientContainer.style.backgroundColor = 'rgb(255,255,255)';
        
        // Émettre un événement personnalisé pour indiquer que "1 mois payer" a été cliqué
        const event = new CustomEvent('monthPaidClicked', { detail: { clientId } });
        document.dispatchEvent(event);
    });
});

// Écouter l'événement personnalisé 'monthPaidClicked'
document.addEventListener('monthPaidClicked', function(event) {
    const clientId = event.detail.clientId;
    const clientContainer = document.querySelector(`#client_${clientId}`);
    clientContainer.style.backgroundColor = 'rgb(255,255,255)'; // Rouge pour indiquer que le mois est payé
});
    
});

