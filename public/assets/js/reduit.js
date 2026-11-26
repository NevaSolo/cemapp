document.getElementById('toggleButton').addEventListener('click', function() {
    var carte = document.getElementById('carte');
    carte.classList.toggle('reduit');
    if (carte.classList.contains('reduit')) {
        carte.style.display = 'hidden';
    } else {
        carte.style.display = 'block';
    }
});
document.getElementById('toggleButton').addEventListener('click', function() {
    var carte = document.getElementById('carte-hier');
    carte.classList.toggle('reduit');
    if (carte.classList.contains('reduit')) {
        carte.style.display = 'hidden';
    } else {
        carte.style.display = 'block';
    }
});
