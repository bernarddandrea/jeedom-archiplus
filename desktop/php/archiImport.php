<?php
require_once dirname(__FILE__) . '/../../core/class/archiplus.class.php';
// Last Modified : 2026/02/09 11:27:45

/* This file is part of Jeedom.
*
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

if (!isConnect()) {
  throw new Exception('{{401 - Accès non autorisé}}');
}

sendVarToJS('ExportFormat', config::byKey('ExportFormat', 'xlsx'));

require_once dirname(__FILE__) . '/../../core/class/archiplus.class.php';
$cmds = archiplus::all_history_cmds();
$data = 'var cmds = [';
$count = 0;
foreach ($cmds as $cmd) {
  if ($count != 0) {
    $data .= ',';
  }
  $count++;

  $data .= '{';
  $data .= 'cmd_id: "' . $cmd['cmd_id'] . '",';
  $data .= 'HumanName: "' . $cmd['HumanName'] . '",';
  $data .= 'plugin: "' . $cmd['plugin'] . '",';
  $data .= 'object_name: "' . $cmd['object_name'] . '",';
  $data .= 'eqLogic_name: "' . $cmd['eqLogic_name'] . '",';
  $data .= 'eqLogic_enable: "' . $cmd['eqLogic_enable'] . '",';
  $data .= 'cmd_name: "' . $cmd['cmd_name'] . '",';
  $data .= 'subType: "' . $cmd['subType'] . '",';
  $data .= 'IsHistorized: "' . $cmd['IsHistorized'] . '",';
  $data .= 'repeatEventManagement: "' . $cmd['repeatEventManagement'] . '",';
  $data .= 'history__smooth: "' . $cmd['history__smooth'] . '"';
  $data .= '}';
}
$data .= '];';

$data .= '
const cmdsIndex = cmds.reduce((acc, cmd) => {
  acc[cmd.cmd_id] = cmd;
  return acc;
}, {});
'
?>
<!DOCTYPE html>
<html lang="en">
<link rel="stylesheet" href="../../plugins/archiplus/3rdparty/tabulator-tables/dist/css/tabulator.min.css">
<link
  rel="stylesheet"
  href="plugins/archiplus/desktop/css/archiplus.css" />
<br>

<input class="btn btn-primary btn-xs pull-left" type="file" id="file-input" accept=".csv,.xlsx,.xls" />

<a class="btn btn-success btn-xs pull-right" id="bt_import_apply"><i class="fas fa-check"></i> {{Importer}}</a>
<a class="btn btn-success btn-xs pull-right" id="bt_change_cmd_id"><i class="fas fa-check"></i> {{Changer commande}}</a>

<a class="btn-home btn-xs pull-right" id="bt_archiplus"><i class="fas fa-home" title='{{Retour à la configuration du plugin archiplus}}'></i>{{}} </a>


<a class="btn-export btn-xs pull-right" id="bt_import_export"><i class="fas fa-file-export"></i>{{Export}} </a>

<a class="btn-sort btn-xs pull-right" id="bt_import_sort"><i class="fas fa-sort"></i>{{Tri initial}}</a>>
<a class="btn-filter btn-xs pull-right" id="bt_import_reset_filter"><i class="fas fa-filter"></i>{{Reset}}</a>

<a class="btn-arrow btn-xs pull-right" id="bt_import_top"><i class="fas fa-angle-double-up"></i></a>
<a class="btn-arrow btn-xs pull-right" id="bt_import_bottom"><i class="fas fa-angle-double-down"></i></a>

<a class="btn-log btn-xs pull-right" id="bt_view_log"><i class="fas fa-file"></i>{{Log}}</a>


<br><br>
<div id="table_cmdConfigureHistory"></div>
<script type="text/javascript" src="../../plugins/archiplus/3rdparty/tabulator-tables/dist/js/tabulator.js"></script>
<script type="text/javascript" src="../../plugins/archiplus/3rdparty/xlsx/xlsx.mini.min.js"></script>
<script type="text/javascript" src="plugins/archiplus/3rdparty/FileSaver/dist/js/FileSaver.js"> </script>
<script type="text/javascript" src="plugins/archiplus/3rdparty/PapaParse/papaparse.min.js"> </script>

<?php include_file('desktop', 'utility', 'js', 'archiplus'); ?>

<div id="table_archiImport"></div>

<script>
  <?php
  $ExportFormat = config::byKey('ExportFormat', 'archiplus', 'xlsx');
  echo 'var ExportFormat="' .  $ExportFormat . '";';

  echo  $data;
  ?>

  var subType_list = {
    "": '{{Tous}}',
    "numeric": '{{Numérique}}',
    "string": '{{Autre}}',
    "binary": '{{Binaire}}',
    "undefined": ""
  }

  var historySmooth_list = {
    "": '{{}}',
    "-1": '{{Aucun}}',
    "60": '{{1 min}}',
    "300": '{{5 min}}',
    "600": '{{10 min}}'
  }


  var minMaxFilterEditor = function(cell, onRendered, success, cancel, editorParams) {
    // Création du conteneur forçant la colonne
    var container = document.createElement("div");

    // Le style inline ici est crucial pour écraser les styles par défaut de Tabulator
    container.style.display = "flex";
    container.style.flexDirection = "column";
    container.style.gap = "4px";
    container.style.width = "100%";
    container.style.boxSizing = "border-box";
    container.style.padding = "4px";

    // Style commun pour les champs
    var inputStyle = "width: 100%; display: block; box-sizing: border-box; padding: 2px; border: 1px solid #ccc; border-radius: 3px;";

    // Champ Min
    var start = document.createElement("input");
    start.setAttribute("type", "text");
    start.setAttribute("placeholder", "Min");
    start.style.cssText = inputStyle;

    // Champ Max
    var end = document.createElement("input");
    end.setAttribute("type", "text");
    end.setAttribute("placeholder", "Max");
    end.style.cssText = inputStyle;

    container.appendChild(start);
    container.appendChild(end);

    // Fonction de mise à jour
    function updateValue() {
      success({
        start: start.value,
        end: end.value,
      });
    }

    // Événements
    start.addEventListener("input", updateValue);
    end.addEventListener("input", updateValue);

    // Empêcher le tri de la colonne quand on clique dans un champ
    container.addEventListener("click", function(e) {
      e.stopPropagation();
    });

    return container;
  };

  var minMaxFilterFunction = function(headerValue, rowValue, rowData, filterParams) {
    // headerValue est l'objet {start, end} retourné par l'éditeur ci-dessus
    if (headerValue.start !== "" || headerValue.end !== "") {
      if (headerValue.start.length >= 10 && rowValue < headerValue.start) {
        return false;
      }
      if (headerValue.end.length >= 10 && rowValue > headerValue.end) {
        return false;
      }
    }
    return true;
  };

  var table_import_Y = document.getElementById('table_archiImport').getBoundingClientRect().top;
  let tableInitialized = false;
  var table_import = new Tabulator("#table_archiImport", {

    placeholder: '{{Veuillez charger le fichier contenant les données historique à importer}}'+'<br>' + '{{(Sélecteur de fichier au dessus du tableau à gauche)}}' ,

    height: document.documentElement.clientHeight - table_import_Y - 10, // document.documentElement.clientHeight - table_import_Y - 10,
    selectableRows: true, //make rows selectable
    layout: "fitColumns",
    columnDefaults: {
      resizable: true,
      headerSortTristate: true
    },
    selectableRows: true,
    history: true,
    //   initialFilter: initialFilter,
    keybindings: {},
    // Déclenche le mode édition au simple clic sur la cellule
    editTriggerEvent: "click",
    downloadConfig: {
      columnHeaders: true,
      columnGroups: false,
      rowHeaders: false,
      rowGroups: false,
      columnCalcs: false,
      dataTree: false,
    },
    columns: [{
        formatter: "rowSelection",
        titleFormatter: "rowSelection",
        field: "select",
        titleFormatterParams: {
          rowRange: "active" //only toggle the values of the active filtered rows
        },
        headerSort: false,
        resizable: false,
        frozen: true,
        headerHozAlign: "center",
        hozAlign: "center",
        width: 30,
        cellClick: function(e, cell) {
          cell.getRow().toggleSelect();
        },
        bottomCalc: function(values, data) {
          if (tableInitialized) {
            var selectedRowsData = table_import.getSelectedData();
            var selectedRowCount = selectedRowsData.length;
            return selectedRowCount;
          } else
            return 0
        },
        bottomCalcFormatter: "money",
        bottomCalcFormatterParams: {
          "thousand": " ",
          "precision": 0,
          "symbol": ""
        },
        download: false
      },
      {
        title: "id",
        field: "cmd_id",
        width: 50,
        headerFilter: "input",
        headerFilterFunc: "=",
        hozAlign: "center",
        bottomCalc: "count",
        bottomCalcFormatter: "money",
        bottomCalcFormatterParams: {
          "thousand": " ",
          "precision": 0,
          "symbol": ""
        }
      }, {
        title: "plugin",
        field: "plugin",
        width: 80,
        headerFilter: "input",
        hozAlign: "left"
      },
      {
        title: '{{objet}}',
        field: "object_name",
        widthGrow: 1,
        headerFilter: "input",
        hozAlign: "left",
      },

      {
        title: '{{Equipement}}',
        field: "eqLogic_name",
        widthGrow: 4,
        headerHozAlign: "left",
        headerFilter: "input",
        hozAlign: "left"
      },
      {
        title: '{{Commande}}',
        field: "cmd_name",
        widthGrow: 4,
        headerFilter: "input",
        hozAlign: "left",
      },
      {
        title: '{{Type}}',
        field: "subType",
        width: 80,
        hozAlign: "center",
        headerFilter: "list",
        headerFilterParams: {
          values: subType_list
        },
        formatter: "lookup",
        formatterParams: subType_list,
      }, {
        title: '{{Hist}}',
        field: "IsHistorized",
        width: 50,
        hozAlign: "center",
        formatter: "tickCross",
        formatterParams: {
          tickElement: "<i class='fa fa-check'></i>",
          crossElement: "",
        },
        headerFilter: "tickCross",
        headerFilterParams: {
          "tristate": true
        },
        headerFilterEmptyCheck: function(value) {
          return value === null
        }
      },

      {
        title: '{{Rep}}',
        field: "repeatEventManagement",
        width: 50,
        hozAlign: "center",

        formatter: function(cell, formatterParams, onRender) {
          var value = cell.getValue();
          if (value === "always") {
            return "<i class='fa fa-check'></i>";
          } else {
            return "";
          }
        }
      },
      {
        title: '{{Limiter}}',
        hozAlign: "center",
        field: "history__smooth",
        width: 50,
        formatter: "lookup",
        formatterParams: historySmooth_list,
      },


      {
        title: 'datetime',
        field: "datetime",
        width: 200,
        headerHozAlign: "left",
        headerFilter: minMaxFilterEditor, // Utilise l'UI personnalisée
        headerFilterFunc: minMaxFilterFunction, // Utilise la logique personnalisée
        headerFilterLiveFilter: false, // Optionnel : évite de filtrer à chaque touche
        hozAlign: "left"
      },
      {
        title: "value",
        field: "value",
        widthGrow: 4,
        headerFilter: "input",
        hozAlign: "left",
      },
      {
        title: "Err",
        field: "Err",
        width: 50,
        hozAlign: "center",
        bottomCalc: "sum",
        bottomCalcFormatter: "money",
        bottomCalcFormatterParams: {
          "thousand": " ",
          "precision": 0,
          "symbol": ""
        },
        formatter: "tickCross",
        formatterParams: {
          tickElement: "<i class='fa fa-check'></i>",
          crossElement: "",
        },
        headerFilter: "tickCross",
        headerFilterParams: {
          "tristate": true
        },
        headerFilterEmptyCheck: function(value) {
          return value === null
        }
      },
      {
        title: '{{raison}}',
        field: "reason",
        widthGrow: 4,
        headerFilter: "input",
        hozAlign: "left",
      }
    ],
    downloadEncoder: function(fileContents, mimeType) {

      const blob = new Blob([fileContents], {
        type: mimeType
      })
      var ext = 'txt'
      switch (mimeType) {
        case 'text/csv':
          ext = 'csv'
          break;
        case 'application/octet-stream':
          ext = 'xlsx'
          break;
        case 'application/json':
          ext = 'json'
          break;
        case 'text/html':
          ext = 'html'
          break;
      }
      // on doit utiliser l'extension FileSaver car le traitement standard de tabulator ne fonctionne pas dans l'environnement jeedom
      saveAs(blob, "data_" + formaterDateActuelle() + "." + ext);
      return false // pour demander à Tabulator de ne plus rien faire
    }
  });

  table_import.on("tableBuilt", function() {
    tableInitialized = true;
  });

  var lastRow = null;
  table_import.on("rowClick", function(e, row) {
    let rows = table_import.getRows();

    if (e.shiftKey && lastRow) {
      let start = rows.indexOf(lastRow);
      let end = rows.indexOf(row);
      if (start > end)[start, end] = [end, start];
      for (let i = start; i <= end; i++) {
        rows[i].select();
      }
      lastRow = null;
    } else if (e.ctrlKey || e.metaKey) {
      row.toggleSelect();
    } else {
      row.select();
    }
    lastRow = row;
  });

  // La fonction à exécuter APRÈS la fin du redimensionnement
  function table_resize() {
    var table_height = document.documentElement.clientHeight - table_import_Y - 10
    table_import.setHeight(table_height);
  }

  // Appliquer le Debouncing : exécuter la fonction seulement 250ms après la fin du redimensionnement
  const fonctionDebounced = debounce(table_resize, 250);

  // Attacher la fonction debounced à l'événement 'resize'
  window.addEventListener('resize', fonctionDebounced);

  table_import.on("rowSelectionChanged", function(data, rows) {
    table_import.recalc();
  });

  document.getElementById('bt_import_export').addEventListener('click', function(event) {
    event.preventDefault();

    table_import.download(
      ExportFormat, {
        style: true
      },
    );
  });

  document.getElementById("bt_import_top").addEventListener("click", function() {
    let rows = table_import.getRows("active"); // lignes visibles
    if (rows.length > 0) {
      table_import.scrollToRow(rows[0], "top", true);
    }
  });

  document.getElementById("bt_import_bottom").addEventListener("click", function() {
    let rows = table_import.getRows("active");
    if (rows.length > 0) {
      table_import.scrollToRow(rows[rows.length - 1], "bottom", true);
    }
  });

  document.getElementById('bt_import_reset_filter').addEventListener('click', function(event) {
    event.preventDefault();

    table_import.clearHeaderFilter();
  });

  document.getElementById('bt_import_sort').addEventListener('click', function(event) {
    event.preventDefault();
    table_import.clearSort();
  });

  document.getElementById('bt_view_log').addEventListener('click', function(event) {
    event.preventDefault();

    var logfile = 'archiplus';
    jeeDialog.dialog({
      id: 'jee_modal2',
      title: '{{Log}}',
      contentUrl: 'index.php?v=d&modal=log.display&log=' + logfile
    })
  });


  /********************************************************
   * Import du fichier
   ********************************************************/
  let rawData = []; // données brutes importées
  let fileColumns = []; // colonnes détectées dans le fichier

  document.getElementById("file-input").addEventListener("change", function(evt) {
    const file = evt.target.files[0];
    if (!file) return;

    if (file.name.endsWith(".csv")) loadCSV(file);
    else if (file.name.endsWith(".xlsx")) loadXLSX(file);
  });


  /*******************************************************
   * Lecture CSV
   *******************************************************/
  function loadCSV(file) {
    Papa.parse(file, {
      header: true,
      skipEmptyLines: true,
      delimiter: "", // auto-detect
      newline: "", // auto-detect
      delimitersToGuess: [',', '\t', '|', ';', Papa.RECORD_SEP, Papa.UNIT_SEP],
      complete: (res) => {
        const data = autoMapRows(res.data);
        FillData(data)
        table_import.setData(data);
      }
    });
  }

  /*******************************************************
   * Lecture XLSX
   *******************************************************/
  function loadXLSX(file) {
    const reader = new FileReader();
    reader.onload = (e) => {
      const wb = XLSX.read(e.target.result, {
        type: "binary"
      });
      const sheet = wb.SheetNames[0];
      const json = XLSX.utils.sheet_to_json(wb.Sheets[sheet]);
      const data = autoMapRows(json);
      FillData(data)
      table_import.setData(data);
    };
    reader.readAsBinaryString(file);
  }

  /*******************************************************
   * Mapping automatique
   *******************************************************/
  function autoMapRows(rawRows) {
    const tabColumns = table_import.getColumnDefinitions();

    // 1. Préparer les définitions propres (on ignore les colonnes sans titre ou field)
    const tabDefs = tabColumns
      .filter(c => c.title && c.field)
      .map(c => ({
        field: c.field,
        // On enlève les espaces inutiles et on met en minuscule
        titleNorm: c.title.toString().trim().toLowerCase()
      }));

    return rawRows.map(row => {
      let obj = {};

      for (let fileCol in row) {
        // Nettoyage de la colonne du fichier (trim() est crucial ici)
        const fileNorm = fileCol.toString().trim().toLowerCase();

        // 2. On cherche une correspondance
        // Soit le titre est inclus dans le fichier, soit l'inverse
        const match = tabDefs.find(col =>
          fileNorm.includes(col.titleNorm) || col.titleNorm.includes(fileNorm)
        );

        if (match) {
          obj[match.field] = row[fileCol];
        }
      }

      return obj;
    });
  }

  function FillData(data) {
    for (let i = 0; i < data.length; i++) {

      var cmd = cmdsIndex[data[i]['cmd_id']];

      if (typeof cmd !== 'undefined') {
        data[i]['plugin'] = cmd['plugin']
        data[i]['object_name'] = cmd['object_name']
        data[i]['eqLogic_name'] = cmd['eqLogic_name']
        data[i]['cmd_name'] = cmd['cmd_name']
        data[i]['subType'] = cmd['subType']
        data[i]['IsHistorized'] = cmd['IsHistorized']
        data[i]['repeatEventManagement'] = cmd['repeatEventManagement']
        data[i]['history__smooth'] = cmd['history__smooth']
      }

      datetime = data[i]['datetime']
      if (isStrictlyValidDate(datetime) == false) {
        var formattedDate = excelToFormattedDate(datetime);
        if (isStrictlyValidDate(formattedDate)) {
          data[i]['datetime'] = formattedDate
        }
      }

      data[i]['reason'] = check_input(cmd, data[i]['datetime'], data[i]['value'])

      data[i]['Err'] = (data[i]['reason'] != '') ? '1' : '0'

    }
  }

  function check_input(cmd, datetime, value) {

    if (typeof cmd !== 'undefined') {
      if (cmd['IsHistorized'] != '1') {
        return '{{Commande non historisée}}'
      }
    } else {
      return '{{Commande non trouvée}}'
    }

    if (isStrictlyValidDate(datetime) == false) {
      return '{{Date invalide}}'
    }

    if (typeof value != 'number') {
      value = value.trim()
      if (value == '') {
        return '{{Value vide}}'
      }
    }
    if (typeof cmd !== 'undefined') {
      if (cmd['subType'] == 'binary') {
        if (value != '0' && value != '1') {
          return '{{Value différent de 0 et 1}}'
        }
      }
      if (cmd['subType'] == 'numeric') {
        if (isNumeric(value) == false) {
          return '{{Value non numérique}}'
        }
      }
    }
    return ''

  }

  // valider
  document.getElementById('bt_import_apply').addEventListener('click', function(event) {
    event.preventDefault();

    var selectedRows = table_import.getSelectedRows();
    if (count(selectedRows) == 0) {
      jeeDialog.alert({
        title: '{{Import}}',
        message: '{{Veuillez sélectionner les lignes à importer}}',
        callback: function(result) {}
      });
      return
    }

    var histo = []
    selectedRows.forEach(function(row) {
      var rowData = row.getData();
      if (rowData.Err != '1') {
        histo.push({
          cmd_id: rowData.cmd_id,
          datetime: rowData.datetime,
          value: rowData.value
        })
      }
    });

    if (histo.length == 0) {
      jeeDialog.alert({
        title: '{{Import}}',
        message: '{{Aucune ligne valide sélectionnée}}',
        callback: function(result) {}
      });
      return
    }

    jeeDialog.confirm({
      title: '{{Confirmation de l\'import}}',
      message: '{{Voulez-vous vraiment importer les }}' + histo.length + '{{ lignes valides sélectionnées ?}}', // Message de la question (requis)
      callback: function(result) {
        // tri par cmd_id et datetime
        // pour que les valeurs identiques puissent être supprimées
        histo.sort((a, b) => {
          const diff = String(a.cmd_id).localeCompare(String(b.cmd_id));
          if (diff !== 0) return diff;
          return a.datetime.localeCompare(b.datetime);
        });
        if (result) {
          var paramsAJAX = {
            url: 'plugins/archiplus/core/ajax/archiplus.ajax.php',
            data: {
              action: 'histoImport',
              histoImport: JSON.stringify(histo)
            },
            dataType: 'json',
            success: function(data) {
              table_import.deselectRow();
              jeedomUtils.showAlert({
                title: '{{Import historique}}',
                message: '{{Import effectué: veuillez vérifier les logs}}',
                level: 'info',
                timeOut: 5000
              });
            },
            error: function(request, status, error) {
              handleAjaxError(request, status, error);
            }
          };
          domUtils.ajax(paramsAJAX);
        }
      }
    });


  });

  document.getElementById('bt_change_cmd_id').addEventListener('click', function(event) {
    event.preventDefault();

    var selectedRows = table_import.getSelectedRows();
    if (count(selectedRows) == 0) {
      jeeDialog.alert({
        title: '{{Import}}',
        message: '{{Veuillez sélectionner les lignes à traiter}}',
        callback: function(result) {}
      });
      return
    }

    jeedom.cmd.getSelectModal({
      cmd: {
        type: 'info',
        isHistorized: '1'
      }
    }, function(result) {
      var cmd = cmdsIndex[result.cmd.id];
      if (typeof cmd !== 'undefined') {
        selectedRows.forEach(function(row) {
          var rowData = row.getData();
          var reason = check_input(cmd, rowData.datetime, rowData.value)
          var Err = (reason != '') ? '1' : '0'

          row.update({
            cmd_id: result.cmd.id,
            object_name: cmd['object_name'],
            eqLogic_name: cmd['eqLogic_name'],
            cmd_name: cmd['cmd_name'],
            subType: cmd['subType'],
            IsHistorized: cmd['IsHistorized'],
            repeatEventManagement: cmd['repeatEventManagement'],
            history__smooth: cmd['history__smooth'],
            Err: Err,
            reason: reason
          }, {
            silent: true
          });
        });
      }
    });
  });
</script>

<!-- Inclusion du fichier javascript du plugin (dossier, nom_du_fichier, extension_du_fichier, id_du_plugin) -->
<?php include_file('desktop', 'archiplus', 'js', 'archiplus'); ?>