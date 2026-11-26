<head>
<script scr="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.min.js"></script>
</head>
<script>
         // Récupérer les données JSON des crédits par mois
var creditCounts = {!! json_encode($creditCounts) !!};

// Extraire les années et les mois des données pour les crédits par mois
var labels = [];
var counts = [];
var avotraCounts = [];
var safidyCounts = [];
var totalAmounts = [];

creditCounts.forEach(function(item) {
    labels.push(item.year + '-' + item.month);
    counts.push(item.total_count);
    avotraCounts.push(item.avotra_count);
    safidyCounts.push(item.safidy_count);
    totalAmounts.push(item.total_amount); // Ajoutez le montant total ici
});

// Créer le graphique pour les crédits par mois
var ctx = document.getElementById('graph1').getContext('2d');
var creditChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: labels,
        datasets: [{
            label: 'Nombre total de crédits',
            data: counts,
            backgroundColor: 'rgba(78, 115, 223, 0.05)',
            borderColor: 'rgba(78, 115, 223, 1)',
            borderWidth: 1
        }, {
            label: 'Crédits Avotra',
            data: avotraCounts,
            backgroundColor: 'rgba(255, 99, 132, 0.2)',
            borderColor: 'rgba(255, 99, 132, 1)',
            borderWidth: 1
        }, {
            label: 'Crédits Safidy',
            data: safidyCounts,
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            borderColor: 'rgba(75, 192, 192, 1)',
            borderWidth: 1
        }, {
            label: 'Montant total',
            data: totalAmounts,
            backgroundColor: 'rgba(255, 205, 86, 0.2)',
            borderColor: 'rgba(255, 205, 86, 1)',
            borderWidth: 1
        }]
    },
    options: {
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});


    </script>