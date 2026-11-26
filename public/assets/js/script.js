document.addEventListener("DOMContentLoaded", function() {
    // Données fictives pour le graphique
    const creditData = {
        labels: ["Jan", "Fev", "Mar", "Avr", "Mai", "Jun", "Jul", "Aou", "Sep", "Oct", "Nov", "Dec"],
        creditCounts: [10, 15, 20, 25, 30, 35, 40, 45, 50, 55, 60, 65] // Remplacez ces données par les vôtres
    };

    // Récupération du contexte du graphique
    const ctx = document.getElementById('creditChart').getContext('2d');

    // Création du graphique
    const creditChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: creditData.labels,
            datasets: [{
                label: 'Nombre de Crédits',
                data: creditData.creditCounts,
                backgroundColor: 'rgba(78, 115, 223, 0.5)',
                borderColor: 'rgba(78, 115, 223, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
});
