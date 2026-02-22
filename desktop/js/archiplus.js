/* This file is part of Jeedom.
*
// Last Modified : 2026/02/22 18:25:08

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


// Fonction utilitaire pour gérer la redirection
const redirectTo = (url) => {
    window.location.href = url;
};

// Configuration des boutons et de leurs destinations
const navigationMap = {
    'bt_globalconfig': 'index.php?v=d&p=administration#eqlogictab',
    'bt_archiMonitor': 'index.php?v=d&m=archiplus&p=archiMonitor',
    'bt_archiImport':  'index.php?v=d&m=archiplus&p=archiImport',
    'bt_archiIRestore': 'index.php?v=d&m=archiplus&p=archiRestore',
    'bt_archiplus':    'index.php?v=d&m=archiplus&p=archiplus'
};

// Application des écouteurs d'événements
Object.entries(navigationMap).forEach(([id, url]) => {
    const element = document.getElementById(id);
    if (element) {
        element.addEventListener('click', () => redirectTo(url));
    }
});


