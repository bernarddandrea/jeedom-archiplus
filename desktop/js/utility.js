/* This file is part of Jeedom.
*
// Last Modified : 2026/04/05 08:36:35

* Jeedom is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* Jeedom is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with Jeedom. If not, see <http://www.gnu.org/licenses/>.
*/



  function excelToFormattedDate(excelSerial) {

    const MS_PER_DAY = 24 * 60 * 60 * 1000;
    const EXCEL_EPOCH_DIFF = 25569; // Décalage pour le système de date 1900 d'Excel

    if (typeof excelSerial !== 'number' || isNaN(excelSerial)) {
      return false;
    }

    // 1. Conversion en objet Date
    let milliseconds = (excelSerial - EXCEL_EPOCH_DIFF) * MS_PER_DAY;
    milliseconds=Math.round(milliseconds,0);
    let date = new Date(milliseconds);

    // 2. Correction du bug du 29 février 1900 d'Excel
    if (excelSerial < 61) {
      date = new Date(date.getTime() - MS_PER_DAY);
    }

    // 3. Formatage de la date et de l'heure en utilisant les méthodes getUTC...()

    // Extraction des composants de la date en UTC
    const year = date.getUTCFullYear();
    // getUTCMonth() retourne 0 pour Janvier, donc on ajoute 1
    const month = (date.getUTCMonth() + 1).toString().padStart(2, '0');
    const day = date.getUTCDate().toString().padStart(2, '0');

    // Extraction des composants de l'heure en UTC
    const hours = date.getUTCHours().toString().padStart(2, '0');
    const minutes = date.getUTCMinutes().toString().padStart(2, '0');
    const seconds = date.getUTCSeconds().toString().padStart(2, '0');

    return `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
  }

  function isStrictlyValidDate(dateString) {
    // 1. Vérifie le format exact : YYYY-MM-DD HH:MM:SS
    const regex = /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/;
    if (!regex.test(dateString)) {
      return false;
    }

    // 2. Tente de créer un objet Date
    // Remplacement de l'espace par 'T' pour améliorer la robustesse du parsing 
    // selon la norme ISO 8601, qui est mieux supportée par new Date().
    const dateToParse = dateString.replace(' ', 'T');
    const dateObject = new Date(dateToParse);

    // 3. Vérifie si l'objet Date est valide (NaN indique une date invalide, par exemple, le 01/01/999999)
    if (isNaN(dateObject.getTime())) {
      return false;
    }

    // 4. Vérifie que la date analysée correspond EXACTEMENT à la date d'origine.
    // Cette étape est cruciale pour rejeter les dates invalides comme "2023-02-30",
    // car new Date() peut "déborder" au 2 mars pour le 30 février.

    // Extraction des composants de l'objet Date (locales pour les heures)
    const year = dateObject.getFullYear();
    const month = String(dateObject.getMonth() + 1).padStart(2, '0'); // +1 car les mois vont de 0 à 11
    const day = String(dateObject.getDate()).padStart(2, '0');
    const hours = String(dateObject.getHours()).padStart(2, '0');
    const minutes = String(dateObject.getMinutes()).padStart(2, '0');
    const seconds = String(dateObject.getSeconds()).padStart(2, '0');

    // Reconstitution de la chaîne de date à partir de l'objet Date
    const reconstructedDate = `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;

    // Le test stricte : la chaîne d'entrée doit être identique à la chaîne reconstruite
    return dateString === reconstructedDate;
  }

  function isNumeric(valeur) {
    // Le test `!isNaN(parseFloat(valeur))` est parfois utilisé pour les chaînes
    // mais le simple `!isNaN(valeur)` est suffisant si l'on gère les cas particuliers.
    return isFinite(valeur) && !isNaN(parseFloat(valeur));
  }


  function formaterDateActuelle() {
    const dateActuelle = new Date();

    // Récupérer les composants de la date
    const annee = dateActuelle.getFullYear();
    const mois = String(dateActuelle.getMonth() + 1).padStart(2, '0'); // Ajouter 1 car les mois sont de 0 à 11
    const jour = String(dateActuelle.getDate()).padStart(2, '0');
    const heure = String(dateActuelle.getHours()).padStart(2, '0');
    const minute = String(dateActuelle.getMinutes()).padStart(2, '0');
    const seconde = String(dateActuelle.getSeconds()).padStart(2, '0');

    // Concaténer les composants
    const formatAAAAMMJJHHMMSS = `${annee}${mois}${jour}${heure}${minute}${seconde}`;

    return formatAAAAMMJJHHMMSS;
  }

  
  function differenceEnJours(data) {
    var dateStr = data;
    if (dateStr == '' || dateStr == null)
      return ''
    const dateCible = new Date(dateStr);
    const dateAujourdHui = new Date();
    // Pour ignorer l'heure et la timezone pour un calcul exact des jours complets
    // Il est souvent plus précis de réinitialiser l'heure de début de journée (minuit)
    const utc1 = Date.UTC(dateAujourdHui.getFullYear(), dateAujourdHui.getMonth(), dateAujourdHui.getDate());
    const utc2 = Date.UTC(dateCible.getFullYear(), dateCible.getMonth(), dateCible.getDate());
    const msParJour = 1000 * 60 * 60 * 24;
    // Retourne la différence en jours complets (arrondi vers le bas)
    const jours = Math.floor((utc1 - utc2) / msParJour);
    return jours;
  }


   // Fonction utilitaire de Debounce
  function debounce(func, delay) {
    let timeoutId;
    return function() {
      const context = this;
      const args = arguments;
      clearTimeout(timeoutId);
      timeoutId = setTimeout(() => {
        func.apply(context, args);
      }, delay);
    };
  }

