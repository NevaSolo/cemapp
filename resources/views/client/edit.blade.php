@extends('main') <!-- Assurez-vous d'ajuster le nom du layout selon votre configuration -->

@section('content')
@extends('logout')
<style>
    .hidden {
    display: none;
    opacity: 0;
    transition: opacity 0.5s ease-out;
}

.slide-out-left {
    transform: translateX(-100%);
    opacity: 0;
    transition: transform 0.5s ease-out, opacity 0.5s ease-out;
}
.slide-out-left2 {
    transform: translateY(-100%); /* Placez l'élément en dehors de l'écran en haut */
    opacity: 1; /* Configurez l'opacité à 0 pour qu'il soit invisible au départ */
    transition: transform 0.5s ease-out, opacity 0.5s ease-out; /* Ajoutez une transition pour l'animation */
}
#confirmation-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5); /* Couleur de fond semi-transparente */
    z-index: 999; /* Assure que l'overlay est au-dessus de tout le contenu */
}

#confirmation-dialog {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background-color: white;
    padding: 20px;
    border-radius: 5px;
    text-align: center;
}
#confirmation-dialog p {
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
<div class="main-content">
<div id="confirmation-overlay">
    <div id="confirmation-dialog">
        <p>Êtes-vous sûr de vouloir enregistrer ?</p>
        <button id="confirm-delete" class="btn confirm-btn">Confirmer</button>
        <button id="cancel-delete" class="btn cancel-btn">Annuler</button>
    </div>
</div>

<header class="pt-5">
        <div class="container pt-4 pt-xl-5">
            <div class="row pt-5">
                <div class="col-xxl-12">
                    <p></p>
                    <p class="lead text-center">Ajouts des informationn du client</p>
                </div>
            </div>
        </div>
    </header>
            <div class="col-12 col-lg-10 d-flex align-self-center mx-auto" style="width: 1000px;">
                <div class="text-center position-relative" style="width: 1000px;">
                    <hr style="height: 0px;color: rgb(255,255,255);">
                    <form action="{{ route('client.modifier', ['id' => $client->id]) }}" method="post">
                    @csrf
                    @method('PUT')
                    <div class="container first-section">
                    <div class="container">
                        <div class="row">
                            <div class="col-md-4 text-start"><input type="text" name="id_client" placeholder="ID client" class="form-control"></div>
                            <div class="col-md-4"><input type="text" name="idp" placeholder="IDP" class="form-control"></div>
                            <div class="col-md-4 text-end"><input type="text" name="numero_compte" placeholder="Numero de compte" class="form-control"></div>
                        </div>
                    </div>
                    <hr style="height: 0px;color: rgb(255,255,255);">
                    <div class="container">
                        <div class="row">
                            <div class="col-md-4 text-start"><input type="text" name="nom_prenom_titulaire" placeholder="Nom et prenom titulaire" class="form-control"></div>
                            <div class="col-md-4"><input type="text" name="nom_prenom_caution" placeholder="Nom et prenom caution" class="form-control"></div>
                            <div class="col-md-4 text-end"><input type="text" name="credit"  placeholder="Credit" class="form-control"></div>
                        </div>
                    </div>
                    <hr style="height: 0px;color: rgb(255,255,255);">
                    <div class="container">
                        <div class="row">
                            <div class="col-md-4" style="text-align: left;"><input type="text" name="adresse_titulaire" placeholder="Adresse et contact Titulaire" class="form-control"></div>
                            <div class="col-md-4"><input type="date" name="date_naissance" placeholder="Date de naissance" class="form-control"></div>
                            <div class="col-md-4 text-end"><input type="text" name="adresse_caution"  placeholder="Adresse et contact caution" class="form-control"></div>
                        </div>
                    </div>
                    <hr style="height: 0px;color: rgb(255,255,255);">
                    <div class="container">
                        <div class="row">
                            <div class="col-md-6 text-start"><input type="text" name="montant_demande" placeholder="Montant Demander" class="form-control"></div>
                            <div class="col-md-6 text-end"><input type="text" name="montant_accorde" placeholder="Montant Accorder" class="form-control"></div>
                            
                        </div>
                    </div>
                    <hr style="height: 0px;color: rgb(255,255,255);">
                    <div class="container">
                        <div class="row">
                            <div class="col-md-4 text-start"><input type="date" name="date_debut_echeance" placeholder="Date du debut d'echeance" class="form-control"></div>
                            <div class="col-md-4"><input type="text" name="duree" placeholder="Duree" class="form-control"></div>
                            <div class="col-md-4 text-end"><input type="text" name="mensualite" placeholder="Mensualite" class="form-control"></div>
                        </div>
                    </div>
                    <hr style="height: 0px;color: rgb(255,255,255);">
                    <div class="container text-end" style="margin: 32px;"><button type="button" class="btn btn-primary shadow btn-suivant" style="background: rgb(183,31,31);border-radius: 48px;border-width: 0px;">Suivant</button>
                    </div>
                    </div>
                    <div class="container second-section hidden">
                    <hr style="height: 0px;color: rgb(255,255,255);">
                    <div class="container">
                        <div class="row">
                            <div class="col-md-4 text-start"><input type="text" name="profession" placeholder="Profession" class="form-control"required></div>
                            <div class="col-md-4"><input type="text" name="entreprise" placeholder="Entreprise" class="form-control"></div>
                            <div class="col-md-4 text-end"><select name="statut" placeholder="statut" class="form-control">
                                    <option value="">Statut</option>
                                    <option value="prive">Prive</option>
                                    <option value="fonctionnaire">Fonctionnaire</option>
                                    </select>
                                </div>
                        </div>
                    </div>
                    <hr style="height: 0px;color: rgb(255,255,255);">
                    <div class="container">
                        <div class="row">
                        <div class="col-md-4 text-start"><input type="text" name="anciennete" placeholder="Anciennete" class="form-control"></div>
                            <div class="col-md-4"><select name="encours" placeholder="Encours" class="form-control">
                                <option value="">Banque en cours</option>
                                <option value="CEM">CEM</option>
                                <option value="SGM">SGM</option>
                                <option value="BOA">BOA</option>
                                <option value="Acces Banque">Acces Banque</option>
                                <option value="SMMEC">SMMEC</option>
                                </select>
                            </div>
                            <div class="col-md-4"><input type="text" name="penalisation" placeholder="Penalisation" class="form-control"></div>
                        </div>
                    </div>
                    <hr style="height: 0px;color: rgb(255,255,255);">
                    <div class="container text-end" style="margin: 32px;"><button type="button" class="btn btn-primary shadow btn-suivant2" style="background: rgb(183,31,31);border-radius: 48px;border-width: 0px;">Suivant</button></div>
                    </div>
                    <div class="container third-section hidden">
                    <hr style="height: 0px;color: rgb(255,255,255);">
                    <div class="container">
                        <div class="row">
                            <div class="col-md-6 text-start"><input type="text" name="garantie" placeholder="Garantie" class="form-control"></div>
                            <div class="col-md-6"><input type="radio" name="etat" value="Bonne etat">bonne etat
                            <input type="radio" name="etat" value="moyenne_etat">moyenne etat
                            <input type="radio" name="etat" value="mauvaise_etat" >mauvaise etat
                        </div>
                            
                        </div>
                    </div>
                    <hr style="height: 0px;color: rgb(255,255,255);">
                    <div class="container">
                        <div class="row">
                            <div class="col-md-6 text-start"><textarea name="detail" placeholder="detail de la garantie"class="form-control" style="width: 1000.8px;height: 200px;"></textarea></div>
                        </div>
                    </div>
                    <hr style="height: 0px;color: rgb(255,255,255);">
                    <div class="container text-end" style="margin: 32px;"><button class="btn btn-primary shadow btn-confirm-enregistrer" role="button" type="submit" style="background: rgb(183,31,31);border-radius: 48px;border-width: 0px;">Enregistrer</button></div>
                    </div>
                </form>
                </div>
            </div>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const firstSection = document.querySelector('.first-section');
                    const secondSection = document.querySelector('.second-section');
                    const thirdSection = document.querySelector('.third-section');
                    const suivantButton = document.querySelector('.btn-suivant');
                    const suivantButton2 = document.querySelector('.btn-suivant2');

                    suivantButton.addEventListener('click', function() {
                        firstSection.classList.add('slide-out-left'); // Ajoutez la classe pour faire sortir à gauche
                        setTimeout(function() {
                            firstSection.classList.add('hidden');
                            secondSection.classList.remove('hidden');
                             // Assurez-vous que la section est cachée après l'animation
                        }, 500); // Attendre la fin de l'animation (0.5s)
                    });
                    suivantButton2.addEventListener('click', function() {
                        secondSection.classList.add('slide-out-left'); // Ajoutez la classe pour faire sortir à gauche
                        setTimeout(function() {
                            secondSection.classList.add('hidden');
                            thirdSection.classList.remove('hidden');
                             // Assurez-vous que la section est cachée après l'animation
                        }, 500); // Attendre la fin de l'animation (0.5s)
                    });
                });
            </script>

    @endsection