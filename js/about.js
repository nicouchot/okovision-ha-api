/*****************************************************
 * Projet : Okovision - Supervision chaudiere OeKofen
 * Auteur : Stawen Dronek
 * Utilisation commerciale interdite sans mon accord
 ******************************************************/
/* global lang, $ */
$(document).ready(function() {

    // Vérification en lecture seule : la mise à jour se fait par « git pull » sur le serveur.
    $.api('GET', 'admin.checkUpdate').done(function(json) {

        $("#inwork-checkupdate").hide();

        if (json.newVersion) {
            $.each(json.list, function(key, val) {
                // textes insérés avec .text() : jamais de HTML venant d'un serveur distant
                var panel = $('<div class="panel panel-default"></div>');
                var head  = $('<div class="panel-heading"></div>').text(val.version)
                    .append('<br/>').append($('<small></small>').text(val.date));
                var body  = $('<div class="panel-body" style="white-space: pre-wrap;"></div>').text(val.changelog);
                $('#informations').append(panel.append(head, body));
            });
        }
        else {
            $('#informations').text(json.information);
        }
    });

});
