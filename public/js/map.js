// On initialise la latitude et la longitude du centre de la carte
var lat = 48.852969;
var lon = 2.349903;
var macarte = null;

// Déclaration des constantes et attributions Leaflet et OSM
var mbAttr = 'Map data &copy; <a href="https://www.openstreetmap.org/">OpenStreetMap</a> contributors, ' +
        '<a href="https://creativecommons.org/licenses/by-sa/2.0/">CC-BY-SA</a>, ' +
        'Imagery © <a href="https://www.mapbox.com/">Mapbox</a>',
        mbUrl = 'https://api.mapbox.com/styles/v1/{id}/tiles/{z}/{x}/{y}?access_token=pk.eyJ1Ijoicmlwc3R5eCIsImEiOiJja2RvbDJncGQwMGV0MnFtc2ZnaTZpZzdxIn0.-hP88dgkMtKClw2X77nD0Q';

// Déclaration des couches de fonds de plan de base (BaseLayers)
var MBlight = L.tileLayer(mbUrl, {id: 'mapbox/light-v10', tileSize: 512, zoomOffset: -1, attribution: mbAttr}),
MBdark = L.tileLayer(mbUrl, {id: 'mapbox/dark-v10', tileSize: 512, zoomOffset: -1, attribution: mbAttr}),
MBstreets = L.tileLayer(mbUrl, {id: 'mapbox/streets-v11', tileSize: 512, zoomOffset: -1, attribution: mbAttr}),
MBsatellite = L.tileLayer(mbUrl, {id: 'mapbox/satellite-v9', tileSize: 512, zoomOffset: -1, attribution: mbAttr}),
MBsatellite_streets = L.tileLayer(mbUrl, {id: 'mapbox/satellite-streets-v11', tileSize: 512, zoomOffset: -1, attribution: mbAttr}),
MBoutdoors = L.tileLayer(mbUrl, {id: 'mapbox/outdoors-v11', tileSize: 512, zoomOffset: -1, attribution: mbAttr});

// Déclaration du contrôle de sélection des couches
var baseLayers = {
"Outdoors": MBoutdoors,
"Light": MBlight,
"Dark": MBdark,
"Streets": MBstreets,
"Satellite": MBsatellite,
"Satellite-Streets": MBsatellite_streets
};

// Déclaration de la symbologie des POIs en fonction du score de géocodage
var iconVert = new L.Icon({
    iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-green.png',
    iconSize: [20, 30]
});

var iconBleu = new L.Icon({
    iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-blue.png',
    iconSize: [20, 30]
});

var iconJaune = new L.Icon({
    iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-yellow.png',
    iconSize: [20, 30]
});

// Fonction d'initialisation de la carte
function initMap() {

    // Déclaration des paramètres de la carte par défaut (avant géocodage)
    macarte = L.map('map', {
    center: [lat, lon],
    zoom: 11,
    layers: [MBoutdoors]
    });

    L.control.layers(baseLayers).addTo(macarte);

}

window.onload = function(){
    // Fonction d'initialisation qui s'exécute lorsque le DOM est chargé
    initMap();
};


// 1 - Partie Drag & Drop
$(function() {

    // preventing page from redirecting
    $("html").on("dragover", function(e) {
        e.preventDefault();
        e.stopPropagation();
    });
    $("html").on("drop", function(e) { 
        e.preventDefault();
        e.stopPropagation();
    });

    // Drag enter
    $('.upload-area').on('dragenter', function (e) {
        e.stopPropagation();
        e.preventDefault();
        $('#greenzone').css('border', '2px solid #009999');
    });

    // Drag over
    $('.upload-area').on('dragover', function (e) {
        e.stopPropagation();
        e.preventDefault();
    });

    // Drag leave
    $('.upload-area').on('dragleave', function (e) {
        e.stopPropagation();
        e.preventDefault();
        $('#greenzone').css('border', '2px dashed #009999');
    });

    // Drop
    $('.upload-area').on('drop', function (e) {
        e.stopPropagation();
        e.preventDefault();          

        var file = e.originalEvent.dataTransfer.files;
        var fd = new FormData();

        fd.append('file', file[0]);

        //console.log(file[0].size);

        // Augmentation de la limite à 50 Mo
        if (file[0].size > 52428800) {

            $('#bigFileModal').modal('show');

        } else {

            // Choix Agrégation - OBS
            /*if ($('#chkAgregYes').is(':checked') === true) {
                $('#agreg').val('true');

            } else {
                $('#agreg').val('false');
            }
            fd.append("agreg", $('#agreg').val());*/

            // Attente Choix Agrégation avant de tout balancer
            const modal = new Promise(function(resolve, reject){
                $('#agregModal').modal('show');
                $('#agregModal .btn-info').click(function(){
                    resolve("acceptAgreg");                        
                });
                $('#agregModal .btn-secondary').click(function(){
                    resolve("dismissAgreg");
                });
                $('#agregModal .btn-close').click(function(){
                    reject();
                });
            }).then(function(val){
                if (val === "acceptAgreg") {
                    $('#agreg').val('true');
                } else {
                    $('#agreg').val('false');
                }              
                fd.append("agreg", $('#agreg').val());

                $('#agregModal').modal('hide');

                $("#loader").show();
                $("#space").hide();

                // On lance les fonctions de géocodage --> Affichage dans la carte --> Affichage du bouton de téléchargement
                launchGeoc(fd);

            }).catch(function(err){
                console.log("Géocodage annulé !!! : ", err);
            });
               
        }
    });


    // 2 - Partie Sélection du fichier au clic
    $("#uploadfile").click(function(){
        $("#file").click();
        $('#greenzone').css('border', '2px solid #009999');
    });

    // Fichier sélectionné
    $("#file").change(function(){

        var fd = new FormData();

        var files = $('#file')[0].files[0];

        // Augmentation de la limite à 50 Mo
        if (files.size > 52428800) {

            $('#bigFileModal').modal('show');

        } else {

            fd.append('file',files);

            // Choix Agrégation - OBS
            /*if ($('#chkAgregYes').is(':checked') === true) {
                $('#agreg').val('true');

            } else {
                $('#agreg').val('false');
            }
            fd.append("agreg", $('#agreg').val());*/

            // Attente Choix Agrégation avant de tout balancer
            const modal = new Promise(function(resolve, reject){
                $('#agregModal').modal('show');
                $('#agregModal .btn-info').click(function(){
                    resolve("acceptAgreg");                        
                });
                $('#agregModal .btn-secondary').click(function(){
                    resolve("dismissAgreg");
                });
                $('#agregModal .btn-close').click(function(){
                    reject();
                });
            }).then(function(val){
                if (val === "acceptAgreg") {
                    $('#agreg').val('true');
                } else {
                    $('#agreg').val('false');
                }             
                fd.append("agreg", $('#agreg').val());
                $('#agregModal').modal('hide');
                
                $("#loader").show();
                $("#space").hide();

                // On lance les fonctions de géocodage --> Affichage dans la carte --> Affichage du bouton de téléchargement
                launchGeoc(fd);

            }).catch(function(err){
                console.log("Géocodage annulé !!! : ", err);
            });
           
        }
    });
});


async function launchGeoc(formdata) {
    getGeoc(formdata)
    .then((result) => {
        //console.log(result)
        getDownload(result);
        getMap(result);
    })
    .catch((error) => {
        console.log(error)
    })
}

function getGeoc(formdata) {
    return new Promise((resolve, reject) => {
        console.log("Géocodage en cours !!!");

        $.ajax({
            url: window.URLAjaxSendFileMap,
            type: 'post',
            data: formdata,
            contentType: false,
            processData: false,
            dataType: 'json',
            success: function(response){
                //console.log(response);               
                if (response ===1) {
                    document.location.reload();
                    //document.write(reponse);
                    console.log("response ===1 !!!");
                } else {
                    console.log("Géocodage terminé !!!");
                    resolve(response);
                }
            },
            error: function (error) {
                reject(error)
            }
        });
    });
}

function getDownload(result) {
    console.log("Affichage du lien de téléchargement !!!");

    if (result) {
        var uuId = result[0];
        //console.log('resp', uuId);

        if (window.env === 'dev') {
            $('#downloadFile').attr("href", "http://localhost/geocodeur_files/export/Geocodeur_"+uuId+".zip");
        } else {
            $('#downloadFile').attr("href", "https://data.geocodeur.com/export/Geocodeur_"+uuId+".zip");
        }

        $('#downloadFile').css('display', 'block');
        $('#downloadBtn').css('display', 'block');
        $("#loader").hide();
        $("#space").hide();
        $('#greenzone').css('border', '2px dashed #009999');

        // Bootstrap Toast Success
        var toastSuccess = new bootstrap.Toast(toastLiveSuccess);
        toastSuccess.show();

    } else {

        $("#loader").hide();
        $("#space").show();

        // Bootstrap Toast Warning
        var toastWarning = new bootstrap.Toast(toastLiveWarning);
        toastWarning.show();
    }
}

function getMap(result) {
    console.log("Affichage de la carte !!!");

    var villes = result[1];

    macarte.remove();

    // Déclaration des paramètres de la carte par défaut (après géocodage)
    macarte = L.map('map', {
    center: [lat, lon],
    zoom: 11,
    layers: [MBlight/*, pois*/]
    });

    // Déclaration de la couche qui accueillera les POIs géocodés (Overlay)
    var pois = L.layerGroup();

    var overlays = {
        "POIs": pois
    };

    L.control.layers(baseLayers, overlays).addTo(macarte);

    // FullScreen
    // create fullscreen control
    var fsControl = L.control.fullscreen();
    // add fullscreen control to the map
    macarte.addControl(fsControl);

    // detect fullscreen toggling
    macarte.on('enterFullscreen', function () {
        if (window.console)
            window.console.log('enterFullscreen');
    });
    macarte.on('exitFullscreen', function () {
        if (window.console)
            window.console.log('exitFullscreen');
    });

    var markers = new Array(); 
    var markersCluster = new L.MarkerClusterGroup();

    for (var i =0; i < villes.length; i ++) {

        /*if(villes[i].latitude == null){
            console.log("lat null !!!");
        }*/

        if (typeof villes[i].latitude !== 'undefined' || typeof villes[i].longitude !== 'undefined') {
            if (villes[i].latitude !== null || villes[i].longitude !== null) {

                //console.log("lat 1 : " + villes[i].latitude);

                if (villes[i].result_type == 'housenumber') {
                    var iconPOI = iconVert;
                } else if (villes[i].result_type == 'street') {
                    var iconPOI = iconBleu;
                } else {
                    var iconPOI = iconJaune;
                }

                var marker = L.marker([villes[i].latitude, villes[i].longitude], {icon: iconPOI}).bindPopup( 
                        "<span style='color:grey; font-size:1.1em; font-weight:bold; text-decoration:underline;'>" + villes[i].result_adresse + "</span><br><br>" + 
                        "<b>Type de géocodage: </b>" + villes[i].result_type + "<br>" + 
                        "<b>Adresse demandée: </b>" + villes[i].adresse_ + "<br>" +
                        "<b>Adresse trouvée: </b>" + villes[i].result_adresse + "<br>" +                        
                        "<b>Latitude: </b>" + villes[i].latitude + "<br>" +
                        "<b>Longitude: </b>" + villes[i].longitude + "<br>" +                           
                        "<b>Code Postal: </b>" + villes[i].result_postcode + "<br>" +
                        "<b>Ville: </b>" + villes[i].result_city + "<br>" +
                        "<b>Code INSEE: </b>" + villes[i].result_citycode + "<br>" +
                        "<b>Contexte: </b>" + villes[i].result_context + "<br>" +
                        "<b>Score: </b>" + villes[i].result_score
                        ).addTo(pois);

                markers.push(marker);
                markersCluster.addLayer(marker);
            }
        }
    }

    macarte.addLayer(markersCluster);
    var group = new L.featureGroup(markers); 
    macarte.fitBounds(group.getBounds());

    /*Légende*/
    var legend = L.control({position: "bottomleft"});
    legend.onAdd = function (macarte) {
        var div = L.DomUtil.create("div", "legend");
        div.innerHTML += "<h4>Type de géocodage</h4>";
        div.innerHTML += '<i class="icon" style="background-image: url(https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-green.png);background-repeat: no-repeat;"></i><span>Numéro de rue</span><br>';
        div.innerHTML += '<i class="icon" style="background-image: url(https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-blue.png);background-repeat: no-repeat;"></i><span>Rue</span><br>';
        div.innerHTML += '<i class="icon" style="background-image: url(https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-yellow.png);background-repeat: no-repeat;"></i><span>Commune</span><br>';

        return div;
    };
    legend.addTo(macarte);

    // EasyButon - Zoomer sur tous les POIs géocodés
    L.easyButton('<ion-icon name="scan-sharp"></ion-icon>', function (btn, map) {
        macarte.fitBounds(group.getBounds());
    }, 'Voir tous les POIs géocodés').addTo(macarte);
}

function routeBigFile() {
    if (window.env === 'dev') {
        window.location.href = 'http://localhost/geocodeurim/geoc-bigfile/';
    } else {
        window.location.href = '/geoc-bigfile/';
    }
}