<?php
// Last Modified : 2026/02/14 11:54:44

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

if (!isConnect('admin')) {
  throw new Exception('{{401 - Accès non autorisé}}');
}
?>

<?php

sendVarToJS('ExportFormat', config::byKey('ExportFormat', 'xlsx'));

require_once dirname(__FILE__) . '/../../core/class/archiplus.class.php';

$cmds = archiplus::all_history_cmds();
$data = 'var tableData = [';
$count = 0;
foreach ($cmds as $cmd) {
  if ($count != 0) {
    $data .= ',';
  }
  $count++;

  $data .= '{';
  $data .= 'cmd_id: "' . $cmd['cmd_id'] . '",';
  $data .= 'HumanName: "' . $cmd['HumanName'] . '",';
  $data .= 'object_name: "' . $cmd['object_name'] . '",';
  $data .= 'eqLogic_name: "' . $cmd['eqLogic_name'] . '",';
  $data .= 'eqLogic_enable: "' . $cmd['eqLogic_enable'] . '",';
  $data .= 'cmd_name: "' . $cmd['cmd_name'] . '",';
  $data .= 'plugin: "' . $cmd['plugin'] . '",';
  $data .= 'subType: "' . $cmd['subType'] . '",';
  $data .= 'IsHistorized: "' . $cmd['IsHistorized'] . '",';
  $data .= 'historyArchiveTime: "' . $cmd['historyArchiveTime'] . '",';
  $data .= 'historyArchiveTimeLimit: "' . $cmd['historyArchiveTimeLimit'] . '",';
  $data .= 'historizeMode: "' . $cmd['historizeMode']  . '",';
  $data .= 'SmoothTemporal: "' . $cmd['SmoothTemporal'] . '",';
  $data .= 'historyArchivePackage: "' . $cmd['historyArchivePackage'] . '",';
  $data .= 'historyPurge: "' . $cmd['historyPurge'] . '",';
  $data .= 'HistoryKeepLastValue: "' . $cmd['HistoryKeepLastValue'] . '",';
  $data .= 'repeatEventManagement: "' . $cmd['repeatEventManagement'] . '",';
  $data .= 'history__smooth: "' . $cmd['history__smooth']  . '",';
  $data .= 'historyArchNoDuplicate: "' . $cmd['historyArchNoDuplicate'] . '",';

  $data .= 'calculValueOffset: "' . $cmd['calculValueOffset']  . '",';
  $data .= 'historizeRound: "' . $cmd['historizeRound']  . '",';
  $data .= 'historizeArchRound: "' . $cmd['historizeArchRound']  . '",';
  $data .= 'denyValues: "' . $cmd['denyValues'] . '",';
  $data .= 'returnState: "' . $cmd['returnState'] . '",';
  $data .= 'returnStateTime: "' . $cmd['returnStateTime'] . '",';
  $data .= 'groupingType: "' . $cmd['groupingType'] . '",';
  $data .= 'graphType: "' . $cmd['graphType'] . '",';
  $data .= 'graphDerive: "' . $cmd['graphDerive'] . '",';
  $data .= 'graphStep: "' . $cmd['graphStep'] . '",';
  $data .= 'history_count: "' . $cmd['history_count'] . '",';
  $data .= 'historyArch_count: "' . $cmd['historyArch_count'] . '",';
  $data .= 'historyAll_count: "' . $cmd['historyAll_count'] . '",';
  $data .= 'history_oldest: "' . $cmd['history_oldest'] . '",';
  $data .= 'history_stat_date: "' . $cmd['history_stat_date'] . '"';
  $data .= '}';
}

$data .= '];';
$plugins = archiplus::all_plugins();
$plugins_data = "var plugins_list = {'':'{{Tous}}'";
foreach ($plugins as $plugin) {
  $plugins_data .= ',"' . $plugin['plugin_name'] . '" : "' . $plugin['plugin_name'] . '"';
}
$plugins_data .= '};';

$objects = archiplus::all_objects();
$objects_data = "var objects_list = {'':'{{Tous}}'";
foreach ($objects as $object) {
  $objects_data .= ',"' . $object['object_name'] . '" : "' . $object['object_name'] . '"';
}
$objects_data .= '};';

?>
<!DOCTYPE html>
<html lang="en">
<link rel="stylesheet" href="../../plugins/archiplus/3rdparty/tabulator-tables/dist/css/tabulator.min.css">
<link
  rel="stylesheet"
  href="plugins/archiplus/desktop/css/archiplus.css" />
<br>

<a class="btn btn-success btn-xs pull-right" id="bt_monitor_Apply"><i class="fas fa-check"></i> {{Valider}}</a>
<a class="btn btn-success btn-xs pull-right" id="bt_monitor_Stat"><i class="fas fa-sync"></i> {{Stats}}</a>

<a class="btn-home btn-xs pull-right" id="bt_archiplus"><i class="fas fa-home" title='{{Retour à la configuration du plugin archiplus}}'></i></a>

<a class="btn-export btn-xs pull-right" id="bt_monitor_Export"><i class="fas fa-file-export"></i>{{Export}} </a>
<a class="btn-export btn-xs pull-right" id="bt_monitor_archiData"><i class="fas fa-file-export"></i>{{Data}} </a>

<a class="btn-sort btn-xs pull-right" id="bt_monitor_Sort"><i class="fas fa-sort"></i>{{Tri initial}}</a>
<a class="btn-filter btn-xs pull-right" id="bt_monitor_Filter"><i class="fas fa-filter"></i><span id="bt_monitor_FilterText">{{Tout}}</span></a>
<a class="btn-filter btn-xs pull-right" id="bt_monitor_FilterUpdated"><i class="fas fa-filter"></i>{{Mises à Jour}}</a>
<a class="btn-filter btn-xs pull-right" id="bt_monitor_ResetHeaderFilter"><i class="fas fa-filter"></i>{{Reset}}</a>

<a class="btn-arrow btn-xs pull-right" id="bt_monitor_top"><i class="fas fa-angle-double-up"></i></a>
<a class="btn-arrow btn-xs pull-right" id="bt_monitor_bottom"><i class="fas fa-angle-double-down"></i></a>


<a class="btn-log btn-xs pull-right" id="bt_view_log"><i class="fas fa-file"></i>{{Log}}</a>

<a class="btn-vue btn-xs pull-right bt_monitor_display" data-typedata='{{Stats}}'><i class="icon far fa-eye">{{Stats}}</i></a>
<a class="btn-vue btn-xs pull-right bt_monitor_display" data-typedata='{{Affichage}}'><i class="icon far fa-eye">{{Affichage}}</i></a>
<a class="btn-vue btn-xs pull-right bt_monitor_display" data-typedata='{{Valeurs}}'><i class="icon far fa-eye">{{Valeurs}}</i></a>
<a class="btn-vue btn-xs pull-right bt_monitor_display" data-typedata='{{Calculs}}'><i class="icon far fa-eye">{{Calculs}}</i></a>
<a class="btn-vue btn-xs pull-right bt_monitor_display" data-typedata='{{Configuration}}'><i class="icon far fa-eye">{{Configuration}}</i></a>


<br><br>
<div id="table_monitor"></div>
<script type="text/javascript" src="../../plugins/archiplus/3rdparty/tabulator-tables/dist/js/tabulator.js"></script>
<script type="text/javascript" src="../../plugins/archiplus/3rdparty/xlsx/xlsx.mini.min.js"></script>
<script type="text/javascript" src="plugins/archiplus/3rdparty/FileSaver/dist/js/FileSaver.js"> </script>
<?php include_file('desktop', 'utility', 'js', 'archiplus'); ?>

<script>
  <?php
  $ExportFormat = config::byKey('ExportFormat', 'archiplus', 'xlsx');
  echo 'var ExportFormat="' .  $ExportFormat . '";';

  echo  $data;
  echo  $plugins_data;
  echo  $objects_data;
  ?>
  var subType_list = {
    "": '{{Tous}}',
    "binary": '{{Binaire}}',
    "numeric": '{{Numérique}}',
    "string": '{{Autre}}'
  }

  var historyArchiveTimeLimit_list = {
    "": '{{Défaut}}',
    "H:i:00": '{{la dernière minute}}',
    "H:00:00": '{{la dernière heure}}',
    "00:00:00": '{{le dernier jour}}'
  }

  var historyArchiveTimeLimit_header_list = {
    "": '{{Tous}}',
    "H:i:00": '{{la dernière minute}}',
    "H:00:00": '{{la dernière heure}}',
    "00:00:00": '{{le dernier jour}}'
  }

  var historizeMode_list = {
    "": "",
    "avg": '{{Moyenne}}',
    "min": '{{Minimum}}',
    "max": '{{Maximum}}',
    "none": '{{Aucun}}'
  }


  var historizeMode_header_list = {
    "": '{{Tous}}',
    "avg": '{{Moyenne}}',
    "min": '{{Minimum}}',
    "max": '{{Maximum}}',
    "none": '{{Aucun}}'
  }

  var historyPurge_list = {
    "": '{{Défaut}}',
    "-1 day": '{{1 jour}}',
    "-7 days": '{{7 jours}}',
    "-1 month": '{{1 mois}}',
    "-3 month": '{{3 mois}}',
    "-6 month": '{{6 mois}}',
    "-1 year": '{{1 an}}',
    "-2 years": '{{2 ans}}',
    "-3 years": '{{3 ans}}',
    "never": '{{Jamais}}'
  }

  var historyPurge_header_list = {
    "": '{{Tous}}',
    "-1 day": '{{1 jour}}',
    "-7 days": '{{7 jours}}',
    "-1 month": '{{1 mois}}',
    "-3 month": '{{3 mois}}',
    "-6 month": '{{6 mois}}',
    "-1 year": '{{1 an}}',
    "-2 years": '{{2 ans}}',
    "-3 years": '{{3 ans}}',
    "never": '{{Jamais}}'
  }


  var historySmooth_select = [{
      value: "-1",
      label: '{{Aucun}}'
    },
    {
      value: "60",
      label: '{{1 min}}'
    },
    {
      value: "300",
      label: '{{5 min}}'
    },
    {
      value: "600",
      label: '{{10 min}}'
    }
  ]

  var historySmooth_list = {
    "-1": '',
    "60": '{{1 min}}',
    "300": '{{5 min}}',
    "600": '{{10 min}}'
  }

  var historySmooth_header_list = [{
      value: "",
      label: '{{Tous}}'
    }, {
      value: "-1",
      label: '{{Aucun}}'
    },
    {
      value: "60",
      label: '{{1 min}}'
    },
    {
      value: "300",
      label: '{{5 min}}'
    },
    {
      value: "600",
      label: '{{10 min}}'
    }
  ]

  var graphType_list = {
    "": "",
    "line": '{{Ligne}}',
    "area": '{{Aire}}',
    "column": '{{Barre}}'
  }

  var graphType_header_list = {
    "": '{{Tous}}',
    "line": '{{Ligne}}',
    "area": '{{Aire}}',
    "column": '{{Barre}}'
  }

  var groupingType_list = {
    "": '{{Aucun groupement}}',
    "sum::hour": '{{Somme par heure}}',
    "average::hour": '{{Moyenne par heure}}',
    "low::hour": '{{Minimum par heure}}',
    "high::hour": '{{Maximum par heure}}',
    "sum::day": '{{Somme par jour}}',
    "average::day": '{{Moyenne par jour}}',
    "low::day": '{{Minimum par jour}}',
    "high::day": '{{Maximum par jour}}',
    "sum::week": '{{Somme par semaine}}',
    "average::week": '{{Moyenne par semaine}}',
    "low::week": '{{Minimum par semaine}}',
    "high::week": '{{Maximum par semaine}}',
    "sum::month": '{{Somme par mois}}',
    "average::month": '{{Moyenne par mois}}',
    "low::month": '{{Minimum par mois}}',
    "high::month": '{{Maximum par mois}}',
    "sum::year": '{{Somme par année}}',
    "average::year": '{{Moyenne par année}}',
    "low::year": '{{Minimum par année}}',
    "high::year": '{{Maximum par année}}'
  }

  var groupingType_header_list = {
    "": '{{Tous}}',
    "sum::hour": '{{Somme par heure}}',
    "average::hour": '{{Moyenne par heure}}',
    "low::hour": '{{Minimum par heure}}',
    "high::hour": '{{Maximum par heure}}',
    "sum::day": '{{Somme par jour}}',
    "average::day": '{{Moyenne par jour}}',
    "low::day": '{{Minimum par jour}}',
    "high::day": '{{Maximum par jour}}',
    "sum::week": '{{Somme par semaine}}',
    "average::week": '{{Moyenne par semaine}}',
    "low::week": '{{Minimum par semaine}}',
    "high::week": '{{Maximum par semaine}}',
    "sum::month": '{{Somme par mois}}',
    "average::month": '{{Moyenne par mois}}',
    "low::month": '{{Minimum par mois}}',
    "high::month": '{{Maximum par mois}}',
    "sum::year": '{{Somme par année}}',
    "average::year": '{{Moyenne par année}}',
    "low::year": '{{Minimum par année}}',
    "high::year": '{{Maximum par année}}'
  }

  var formatter_numeric = function(cell, formatterParams, onRender) {
    const rowData = cell.getRow().getData();
    if (rowData.subType == 'numeric') {
      return formatterParams[cell.getValue()]
    } else {
      return ""
    }
  }

  var editable_numeric = function(cell) {
    var rowData = cell.getRow().getData();
    if (rowData.subType != 'numeric') {
      return false;
    }
    return true;
  }

  var formatter_historyArchiveTime = function(cell, formatterParams, onRender) {
    var rowData = cell.getRow().getData();
    value = cell.getValue()
    if (!value || value == '')
      return '{{Défaut}}'
    else
      return value + 'h'
  }

  var crossFilterEditor_package = function(cell, onRendered, success, cancel, editorParams) {

    var isChecked = false;

    // Création du conteneur (la boîte grise)
    var container = document.createElement("div");
    container.style.width = "15px";
    container.style.height = "15px";
    container.style.borderRadius = "2px";
    container.style.margin = "0 auto";
    container.style.display = "flex";
    container.style.alignItems = "center";
    container.style.justifyContent = "center";
    container.style.cursor = "pointer";
    container.style.backgroundColor = "var(--el-defaultColor)"; //"#ececec"; // Fond grisé permanent

    container.style.transform = "translateY(6px)";

    var tickSVG = `
        <svg viewBox="0 0 24 24" style="fill: #333; width: 90%; height: 90%; display: none; stroke: #333; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round;">
            <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"></path>
        </svg>`;

    container.innerHTML = tickSVG;
    var svgElement = container.querySelector("svg");

    container.addEventListener("click", function(e) {
      e.stopPropagation();
      isChecked = !isChecked;

      if (isChecked) {
        svgElement.style.display = "block";
        success(">0");
      } else {
        svgElement.style.display = "none";
        success("");
      }
    });

    return container;

  };

  var crossFilterFunc_package = function(headerValue, rowValue, rowData, filterParams) {
    // Si le filtre est actif (valeur ">0")
    if (headerValue === ">0") {
      return rowValue > 0;
    }
    // Si pas de filtre, on laisse tout passer
    return true;
  };

  var input_package = function(cell, onRendered, success, cancel, editorParams) {

    var editor = document.createElement("input");

    editor.style.padding = "3px";
    editor.style.width = "100%";
    editor.style.boxSizing = "border-box";

    value = cell.getValue()
    if (!value || value == '' || value == '0')
      initial_value = ''
    if (value < 1) {
      result = 60 * value
      initial_value = result.toFixed(0) + 'm'
    } else
      initial_value = value

    editor.value = initial_value

    onRendered(function() {
      editor.focus();
      editor.select();
      editor.style.css = "100%";
    });

    function successFunc() {
      success(editor.value);
    }

    editor.addEventListener("change", successFunc);
    editor.addEventListener("blur", successFunc);

    //return the editor element
    return editor;
  };


  var formatter_package = function(cell, formatterParams, onRender) {
    var rowData = cell.getRow().getData();
    if (rowData.subType != 'numeric') {
      return ''
    } else {
      value = cell.getValue()
      if (!value || value == '' || value == '0')
        return '{{Défaut}}'
      if (value < 1) {
        result = 60 * value
        return result.toFixed(0) + 'm'
      } else
        return value + 'h'
    }
  }

  var validate_package = function(cell, value, parameter) {

    if (value.length === 0) {
      return true;
    }
    const dernierCaractere = value.at(-1) || value[value.length - 1];
    if (dernierCaractere.toLowerCase() === 'm' || dernierCaractere.toLowerCase() === 'h')
      value = value.slice(0, -1);
    const nombreEntier = parseInt(value, 10);
    if (!Number.isInteger(nombreEntier) || !Number.isFinite(nombreEntier)) {
      return false;
    }
    if (dernierCaractere.toLowerCase() === 'm') {
      if (nombreEntier < 1 || nombreEntier > 59)
        return false;
    } else {
      if (nombreEntier < 1 || nombreEntier > 24)
        return false;
    }
    return true
  }

  var MutatorEdit_package = function(value, data, type, params, component) {

    if (!value)
      value = ''

    value = value + "/"; // stratageme pour eviter que la variable value soit undefined dans certains cas. pourquoi ?
    value = value.slice(0, -1); // ajoute et supprime un caractee

    value = value.trim()
    if (value.length == 0)
      return ""

    if (isNumeric(value) && value < 1) { // entrée sous forme décimale (en cas de duplication de valeur)
      value = value * 60
      value = value.toFixed(0) + "m"
    }

    const dernierCaractere = value.at(-1) || value[value.length - 1];
    if (dernierCaractere.toLowerCase() === 'm' || dernierCaractere.toLowerCase() === 'h')
      value = value.slice(0, -1);

    const nombreEntier = parseInt(value, 10);
    if (dernierCaractere.toLowerCase() === 'm') {
      var result = nombreEntier / 60
      return result.toFixed(5)
    } else {
      return nombreEntier;
    }
  }

  var stats_tooltip = function(e, cell, onRendered) {

    var rowData = cell.getRow().getData();
    return rowData.history_stat_date;
  }


  var minFilterEditor = function(cell, onRendered, success, cancel, editorParams) {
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
    var inputStyle = "height: 24px;width: 100%; display: block; box-sizing: border-box; padding: 2px; border: 1px solid #ccc; border-radius: 3px;";

    // Champ Min
    var start = document.createElement("input");
    start.setAttribute("type", "text");
    start.setAttribute("placeholder", "Min");
    start.style.cssText = inputStyle;


    container.appendChild(start);

    // Fonction de mise à jour
    function updateValue() {
      success({
        start: start.value
      });
    }

    // Événements
    start.addEventListener("input", updateValue);

    // Empêcher le tri de la colonne quand on clique dans un champ
    container.addEventListener("click", function(e) {
      e.stopPropagation();
    });

    return container;
  };

  var minFilterFunction = function(headerValue, rowValue, rowData, filterParams) {
    if (parseInt(headerValue.start, 10) > 0) {
      if (rowValue == '')
        return
      if (parseInt(rowValue, 10) < parseInt(headerValue.start, 10)) {
        return false;
      }
    }
    return true;
  };

  //define row context menu contents
  var rowMenu = [{
      label: '{{Configuration de la commande}}',
      action: function(e, row) {
        var rowData = row.getData();
        jeeDialog.dialog({
          id: 'jee_modal2',
          title: '{{Configuration de la commande}}',
          contentUrl: 'index.php?v=d&modal=cmd.configure&cmd_id=' + rowData.cmd_id,
          height: 930,
          onClose: function(result) {
            var paramsAJAX = {
              url: 'plugins/archiplus/core/ajax/archiplus.ajax.php',
              data: {
                action: 'get_info',
                cmd_id: rowData.cmd_id
              },
              dataType: 'json',
              success: function(data) {
                rowDataFrom = data.result[0]
                rowTo = table_monitor.getRow(rowData.cmd_id)
                var fieldList = table_monitor.getColumns().map(function(columnComponent) {
                  return columnComponent.getField();
                });
                fieldList.forEach(function(fieldNameLast, index) {
                  fieldNameLast = fieldNameLast.replace('cmd_', '')
                  if (fieldNameLast.endsWith('_last')) {
                    var fieldName = fieldNameLast.replace('_last', '')
                    var cell_last = rowTo.getCell(fieldNameLast)
                    var cell_value = rowDataFrom[fieldName]
                    cell_last.setValue(cell_value)
                    cell = rowTo.getCell(fieldName)
                    cell.setValue(cell_value)
                    set_cell_edited_style(cell)
                  }
                });
              },
              error: function(request, status, error) {
                handleAjaxError(request, status, error);
              }
            };
            domUtils.ajax(paramsAJAX);
          }
        })
      }
    },
    {
      separator: true,
    },

    {
      label: '{{Afficher l\'historique}}',
      action: function(e, row) {
        var rowData = row.getData();
        jeeDialog.dialog({
          id: 'jee_modal2',
          title: '{{Historique}}',
          contentUrl: 'index.php?v=d&modal=cmd.history&id=' + rowData.cmd_id
        })
      }
    },
    {
      label: '{{Données historique}}',
      action: function(e, row) {
        var rowData = row.getData();
        jeeDialog.dialog({
          id: 'jee_modal',
          width: '1200px',
          height: '500 px',
          title: '{{Données historique}}',
          contentUrl: 'index.php?v=d&plugin=archiplus&modal=archiData&cmd_id=' + rowData.cmd_id
        })
      }
    },
    {
      label: '{{Purger l\'historique}}',
      action: function(e, row) {
        var rowData = row.getData();
        jeedomUtils.hideAlert()

        jeeDialog.prompt({
            placeholder: 'yyyy-mm-dd hh:mm:ss',
            value: '-1',
            message: '{{Veuillez indiquer la date (Y-m-d H:m:s) avant laquelle il faut supprimer l\'historique de}}' + ' <span style="font-weight: bold ;"> #' + rowData.HumanName + '# ?</span><br>(' + '{{Laisser -1 pour tout supprimer}}' + ')'
          },
          function(result) {
            if (result === null)
              return
            if (result == '-1')
              result = ''
            var paramsAJAX = {
              type: "POST",
              url: 'plugins/archiplus/core/ajax/archiplus.ajax.php',
              data: {
                action: "History_purge",
                id: rowData.cmd_id,
                date: result
              },
              dataType: 'json',
              error: function(request, status, error) {
                handleAjaxError(request, status, error)
              },
              success: function(data) {
                if (data.state != 'ok') {
                  jeedomUtils.showAlert({
                    message: data.result,
                    level: 'danger'
                  })
                  return
                }
                updateStats(rowData.cmd_id);
                jeedomUtils.showAlert({
                  message: '{{Historique supprimé avec succès}}',
                  level: 'success'
                })
              }
            }
            domUtils.ajax(paramsAJAX);
            updateStats(rowData.cmd_id)
          })

      }
    },
    {
      label: '{{Exporter l\'historique (export standard jeedom CSV)}}',
      action: function(e, row) {
        var rowData = row.getData();
        window.open('core/php/export.php?type=cmdHistory&id=' + rowData.cmd_id, "_blank", null)
      }
    },
    {
      label: '{{Mettre à jour les statistiques}}',
      action: function(e, row) {
        var rowData = row.getData();
        updateStats(rowData.cmd_id)
      }
    },
    {
      separator: true,
    },

    {
      separator: true,
    },
    {
      label: '{{Copier la configuration sur les lignes sélectionnées}}',
      action: function(e, rowFrom) {
        var rowDataFrom = rowFrom.getData();
        var selectedRows = table_monitor.getSelectedRows();
        var fieldList = table_monitor.getColumns().map(function(columnComponent) {
          return columnComponent.getField();
        });
        selectedRows.forEach(function(rowTo) {
          var rowDataTo = rowTo.getData();
          fieldList.forEach(function(fieldNameLast, index) {
            if (fieldNameLast.endsWith('_last')) {
              var fieldName = fieldNameLast.replace('_last', '')
              var do_update = true
              if (rowDataTo['subType'] != 'numeric') {
                var column = table_monitor.getColumn(fieldName);
                var definition = column.getDefinition();
                if (typeof definition.editable === "function")
                  if (definition.editable.name == 'editable_numeric')
                    do_update = false
              }
              if (do_update) {
                var cell = rowTo.getCell(fieldName)
                cell.setValue(rowDataFrom[fieldName])
                set_cell_edited_style(cell)
              }
            }
          })
        })
      },
      disabled: function(cell) {
        var selectedRows = table_monitor.getSelectedRows();
        var count = selectedRows.length;
        return (count == 0)
      }
    },
    {
      label: '{{Copier la valeur sur les lignes sélectionnées}}',
      last: true,
      action: function(e, cell) {
        fieldName = cell.getField()
        if (!table_monitor.getColumn(fieldName + '_last'))
          return

        const rowData = cell.getRow().getData();
        let value = cell.getValue()

        var selectedRows = table_monitor.getSelectedRows();
        selectedRows.forEach(function(rowTo) {
          var rowDataTo = rowTo.getData();
          var cellTo = rowTo.getCell(fieldName)

          var do_update = true
          if (rowDataTo['subType'] != 'numeric') {
            var column = table_monitor.getColumn(fieldName);
            var definition = column.getDefinition();
            if (typeof definition.editable === "function")
              if (definition.editable.name == 'editable_numeric')
                do_update = false
          }
          if (do_update) {
            cellTo.setValue(value)
            set_cell_edited_style(cellTo)
          }
        })
      },
      disabled: function(cell) {
        var selectedRows = table_monitor.getSelectedRows();
        var count = selectedRows.length;
        return (count == 0)
      }
    },
    {
      separator: true,
    },
    {
      label: '{{Lancer l\'archivage}}',
      action: function(e, row) {
        var rowData = row.getData();
        var paramsAJAX = {
          url: 'plugins/archiplus/core/ajax/archiplus.ajax.php',
          data: {
            action: 'archive',
            cmd_id: rowData.cmd_id
          },
          dataType: 'json',
          success: function(data) {
            updateStats(rowData.cmd_id)
            jeedomUtils.showAlert({
              attachTo: jeeDialog.get('#cmdConfigureHistory', 'dialog'),
              message: '{{Archivage effectué (vous pouvez vérifier l\'exécution dans la log}}',
              level: 'success'
            })
          },
          error: function(request, status, error) {
            handleAjaxError(request, status, error);
          }
        };
        domUtils.ajax(paramsAJAX);
      }
    },

    {
      label: '{{Copier historyArch vers history}}',
      action: function(e, row) {
        var rowData = row.getData();
        var paramsAJAX = {
          url: 'plugins/archiplus/core/ajax/archiplus.ajax.php',
          data: {
            action: 'historyArch2history',
            cmd_id: rowData.cmd_id
          },
          dataType: 'json',
          success: function(data) {
            updateStats(rowData.cmd_id)
            jeedomUtils.showAlert({
              attachTo: jeeDialog.get('#cmdConfigureHistory', 'dialog'),
              message: '{{Copie de historyArch vers history effectuée (vous pouvez vérifier l\'exécution dans la log}}',
              level: 'success'
            })
          },
          error: function(request, status, error) {
            handleAjaxError(request, status, error);
          }
        };
        domUtils.ajax(paramsAJAX);
      }
    },
    {
      label: '{{Copier l\'historique vers une autre commande}}',
      action: function(e, row) {

        var rowData = row.getData();
        jeedom.cmd.getSelectModal({
          cmd: {
            type: 'info',
            subType: rowData.subType
          }
        }, function(result) {
          var target_id = result.cmd.id
          var name = result.human
          jeeDialog.confirm('{{Êtes-vous sûr de vouloir copier l\'historique de}} <strong>' + '#' + rowData.HumanName + '#</strong> {{vers}} <strong>' + name + '</strong> ? {{Il est conseillé de vider l\'historique de la commande}} : <strong>' + name + '</strong> {{avant la copie}}', function(result) {
            if (result) {
              jeedom.history.copyHistoryToCmd({
                source_id: rowData.cmd_id,
                target_id: target_id,
                error: function(request, status, error) {
                  handleAjaxError(request, status, error);
                },
                success: function(data) {
                  jeedomUtils.showAlert({
                    attachTo: jeeDialog.get('#cmdConfigureHistory', 'dialog'),
                    message: '{{Historique copié avec succès}}',
                    level: 'success'
                  })
                  updateStats(target_id)
                }
              })
            }
          })
        })


      }
    }
  ]

  var ContextMenu = function(e, cell) {
    let fieldName = cell.getField()
    if (table_monitor.getColumn(fieldName + '_last'))
      return rowMenu
    else
      return rowMenu.filter(objet => objet.last !== true);
  }

  const initialFilter = [{
      field: "eqLogic_enable",
      type: "=",
      value: "1"
    },
    [{
        field: "IsHistorized",
        type: "=",
        value: "1"
      },
      {
        field: "IsHistorized_last",
        type: "=",
        value: "1"
      },
      {
        field: "historyAll_count",
        type: ">",
        value: "0"
      }
    ]
  ]

  var table_monitor_Y = document.getElementById('table_monitor').getBoundingClientRect().top;
  var tableInitialized = false;
  var table_monitor = new Tabulator("#table_monitor", {
    data: tableData,

    height: document.documentElement.clientHeight - table_monitor_Y - 10,

    selectableRows: true,
    selectable: true,
    layout: "fitColumns",
    columnDefaults: {
      resizable: true,
      headerSortTristate: true,
      contextMenu: ContextMenu
    },
    history: false,
    index: "cmd_id",
    initialFilter: initialFilter,
    keybindings: {},
    // Déclenche le mode édition au simple clic sur la cellule
    //    editTriggerEvent: "click",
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
            var selectedRowsData = table_monitor.getSelectedData();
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
        title: '{{Identification}}',
        columns: [{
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
          },
          {
            title: "plugin",
            field: "plugin",
            width: 80,
            headerFilter: "list",
            headerFilterParams: {
              values: plugins_list
            },
            hozAlign: "left"
          },
          {
            title: '{{objet}}',
            field: "object_name",
            headerFilter: "list",
            headerFilterParams: {
              values: objects_list
            },
            hozAlign: "left",
          },
          {
            title: '{{Equipement}}',
            field: "eqLogic_name",
            headerHozAlign: "left",
            headerFilter: "input",
            hozAlign: "left"
          },
          {
            title: '{{Actif}}',
            field: "eqLogic_enable",
            width: 50,
            hozAlign: "center",
            bottomCalc: "sum",
            bottomCalcFormatter: "money",
            bottomCalcFormatterParams: {
              "thousand": " ",
              "precision": 0,
              "symbol": ""
            },
            width: 10,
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
            title: '{{Commande}}',
            field: "cmd_name",
            widthGrow: 4,
            headerFilter: "input",
            hozAlign: "left",
          },
          {
            title: "Type",
            field: "subType",
            width: 80,
            hozAlign: "center",
            headerFilter: "list",
            headerFilterParams: {
              values: subType_list
            },
            formatter: "lookup",
            formatterParams: subType_list,
          },
        ]
      },
      {
        title: '{{Configuration}}',
        columns: [

          {
            title: '{{Hist}}',
            field: "IsHistorized",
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
            },
            mutatorData: function(value, data, type, mutatorParams) {
              data.IsHistorized_last = value;
              return value
            },
            cellClick: function(e, cell) {
              var currentValue = cell.getValue();
              currentValue = currentValue == '1' ? '0' : '1'
              cell.setValue(currentValue);
            }
          },
          {
            title: '{{Purge}}',
            field: "historyPurge",
            width: 60,
            hozAlign: "center",
            formatter: "lookup",
            formatterParams: historyPurge_list,
            editor: "list",
            editorParams: {
              values: historyPurge_list
            },
            headerFilter: "list",
            headerFilterParams: {
              values: historyPurge_header_list
            },
            mutatorData: function(value, data, type, mutatorParams) {
              data.historyPurge_last = value;
              return value;
            }
          },
          {
            title: "KLV",
            field: "HistoryKeepLastValue",
            width: 50,
            hozAlign: "center",

            headerTooltip: '{{Conserve au moins une valeur en historique (Keep Last Value)}}',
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
            },
            mutatorData: function(value, data, type, mutatorParams) {
              data.HistoryKeepLastValue_last = value;
              return value;
            },
            cellClick: function(e, cell) {
              var currentValue = cell.getValue();
              currentValue = currentValue == '1' ? '0' : '1'
              cell.setValue(currentValue);
            }
          },
          {
            title: '{{Uniq}}',
            field: "historyArchNoDuplicate",
            width: 50,
            hozAlign: "center",

            headerTooltip: '{{Elimine les valeurs consécutives identiques dans historyArch}}',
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
            },
            mutatorData: function(value, data, type, mutatorParams) {
              data.historyArchNoDuplicate_last = value;
              return value;
            },
            cellClick: function(e, cell) {
              var currentValue = cell.getValue();
              currentValue = currentValue == '1' ? '0' : '1'
              cell.setValue(currentValue);
            }
          },
          {
            title: '{{Délai}}',
            field: "historyArchiveTime",
            width: 60,
            hozAlign: "center",
            headerTooltip: '{{Délai avant archivage en heure}}',
            formatter: formatter_historyArchiveTime,
            editor: "input",
            editorParams: {
              search: true,
              selectContents: true,
              elementAttributes: {
                maxlength: "3"
              }
            },
            headerFilter: "input",
            mutatorData: function(value, data, type, mutatorParams) {
              data.historyArchiveTime_last = value;
              return value;
            }
          },

          {
            title: '{{Cadrage}}',
            field: "historyArchiveTimeLimit",
            width: 110,
            hozAlign: "center",
            formatter: "lookup",
            formatterParams: historyArchiveTimeLimit_list,
            editor: "list",
            editorParams: {
              values: historyArchiveTimeLimit_list
            },
            headerFilter: "list",
            headerFilterParams: {
              values: historyArchiveTimeLimit_header_list
            },
            mutatorData: function(value, data, type, mutatorParams) {
              data.historyArchiveTimeLimit_last = value;
              return value;
            }
          },

          {
            title: '{{Lissage}}',
            field: "historizeMode",
            width: 70,
            hozAlign: "center",
            editable: editable_numeric,
            formatter: formatter_numeric,
            formatterParams: historizeMode_list,
            editor: "list",
            editorParams: {
              values: historizeMode_list
            },
            headerFilter: "list",
            headerFilterParams: {
              values: historizeMode_header_list
            },
            mutatorData: function(value, data, type, mutatorParams) {
              data.historizeMode_last = value;
              return value;
            }
          },
          {
            title: '{{Pond}}',
            field: "SmoothTemporal",
            headerTooltip: '{{Pondérer le calcul en fonction du temps passé sur chaque valeur}}',
            width: 50,
            hozAlign: "center",
            formatter: "tickCross",
            formatterParams: {
              tickElement: "<i class='fa fa-check'></i>",
              crossElement: "",
            },
            editable: editable_numeric,
            visible: function(data) {
              return data.subType !== 'numeric';
            },
            headerFilter: "tickCross",
            headerFilterParams: {
              "tristate": true
            },
            headerFilterEmptyCheck: function(value) {
              return value === null
            },
            mutatorData: function(value, data, type, mutatorParams) {
              data.SmoothTemporal_last = value;
              return value;
            },
            cellClick: function(e, cell) {
              var rowData = cell.getRow().getData();
              if (rowData.subType != 'numeric')
                return
              var currentValue = cell.getValue();
              currentValue = currentValue == '1' ? '0' : '1'
              cell.setValue(currentValue);
            }
          },
          {
            title: '{{Pack.}}',
            field: "historyArchivePackage",
            width: 50,
            hozAlign: "center",
            editable: editable_numeric,
            visible: function(data) {
              return data.subType !== 'numeric';
            },
            sorter: "number",
            editor: input_package,
            formatter: formatter_package,
            validator: [{
              type: validate_package
            }],
            headerFilter: crossFilterEditor_package,
            headerFilterFunc: crossFilterFunc_package,
            mutatorEdit: MutatorEdit_package,
            mutatorData: function(value, data, type, mutatorParams) {
              data.historyArchivePackage_last = value;
              return value;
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
            },
            cellClick: function(e, cell) {
              let currentValue = cell.getValue();
              if (currentValue === "always") {
                cell.setValue("never");
              } else {
                cell.setValue("always");
              }
            },
            headerFilterEmptyCheck: function(value) {
              return value === null
            },
            headerFilter: "tickCross", // Utilise la croix/coche comme interface
            headerFilterParams: {
              tristate: true, // Active le cycle à 3 états
              indeterminateValue: null, // État quand rien n'est sélectionné
            },
            headerFilterFunc: function(headerValue, rowValue, rowData, filterParams) {
              // 1er clic : Toujours (true) -> On filtre sur "always"
              if (headerValue === true) {
                return rowValue === "always";
              }
              // 2ème clic : Croix (false) -> On filtre sur "never"
              else if (headerValue === false) {
                return rowValue === "never";
              }
              // 3ème clic : Vide (null) -> On affiche TOUT
              else {
                return true;
              }
            },
            mutatorData: function(value, data, type, mutatorParams) {
              data.repeatEventManagement_last = value;
              return value;
            }
          },

          {
            title: '{{Limiter}}',
            hozAlign: "center",
            field: "history__smooth",
            width: 50,
            editable: editable_numeric,
            formatter: formatter_numeric,
            formatterParams: historySmooth_list,
            editor: "list",
            editorParams: {
              values: historySmooth_select
            },
            headerFilter: "list",
            headerFilterParams: {
              values: historySmooth_header_list
            },
            mutatorData: function(value, data, type, mutatorParams) {
              data.history__smooth_last = value;
              return value;
            }
          },

        ]
      },

      {
        title: '{{Calculs}}',

        columns: [{
            title: '{{Formule}}',
            field: "calculValueOffset",
            width: 100,
            headerFilter: "input",
            visible: false,
            hozAlign: "left",
            headerTooltip: '{{#value# = valeur de la commande}}',
            editor: "input",
            mutatorData: function(value, data, type, mutatorParams) {
              data.calculValueOffset_last = value;
              return value;
            }
          },
          {
            title: '{{Arr.}}',
            field: "historizeRound",
            width: 50,
            headerFilter: "input",
            visible: false,
            hozAlign: "center",
            headerTooltip: '{{Nombre de décimales (dans history)}}',
            editor: "input",
            editorParams: {
              mask: "9", // Autorise un seul chiffre
              maskAutoClear: true, // Efface si le format n'est pas respecté
              maskAllowEmpty: true, // Autorise la valeur nulle
            },
            validator: "max:9",
            mutatorData: function(value, data, type, mutatorParams) {
              data.historizeRound_last = value;
              return value;
            }
          },
          {
            title: '{{Arch}}',
            field: "historizeArchRound",
            width: 50,
            headerFilter: "input",
            visible: false,
            hozAlign: "center",
            headerTooltip: '{{Nombre de décimales lors du lissage (dans historyArch)}}',
            editor: "input",
            editorParams: {
              mask: "9", // Autorise un seul chiffre
              maskAutoClear: true, // Efface si le format n'est pas respecté
              maskAllowEmpty: true, // Autorise la valeur nulle
            },
            validator: "max:9",
            mutatorData: function(value, data, type, mutatorParams) {
              data.historizeArchRound_last = value;
              return value;
            }
          }
        ]
      },
      {
        title: '{{Valeurs}}',

        columns: [{
            title: '{{Deny}}',
            field: "denyValues",
            width: 60,
            headerFilter: "input",
            visible: false,
            hozAlign: "left",
            headerTooltip: '{{Valeurs interdites}}',
            editor: "input",
            mutatorData: function(value, data, type, mutatorParams) {
              data.denyValues_last = value;
              return value;
            }
          },

          {
            title: '{{State}}',
            field: "returnState",
            width: 60,
            headerFilter: "input",
            visible: false,
            hozAlign: "left",
            headerTooltip: '{{Valeur retour d\'état}}',
            editor: "input",
            mutatorData: function(value, data, type, mutatorParams) {
              data.returnState_last = value;
              return value;
            }
          },

          {
            title: '{{Time}}',
            field: "returnStateTime",
            width: 60,
            headerFilter: "input",
            visible: false,
            hozAlign: "left",
            headerTooltip: '{{Durée avant retour d\'état}}',
            editor: "input",
            mutatorData: function(value, data, type, mutatorParams) {
              data.returnStateTime_last = value;
              return value;
            }
          },

        ]
      },


      {
        title: '{{Affichage}}',
        columns: [{
            title: '{{Groupement}}',
            field: "groupingType",
            width: 140,
            visible: false,
            hozAlign: "left",
            editable: editable_numeric,
            formatter: formatter_numeric,
            formatterParams: groupingType_list,
            editor: "list",
            editorParams: {
              values: groupingType_list
            },
            headerFilter: "list",
            headerFilterParams: {
              values: groupingType_header_list
            },
            mutatorData: function(value, data, type, mutatorParams) {
              data.groupingType_last = value;
              return value;
            }
          },

          {
            title: '{{Type}}',
            field: "graphType",
            width: 100,
            visible: false,
            hozAlign: "left",
            headerTooltip: '{{Type de graphe}}',

            editable: editable_numeric,
            formatter: formatter_numeric,
            formatterParams: graphType_list,
            editor: "list",
            editorParams: {
              values: graphType_list
            },
            headerFilter: "list",
            headerFilterParams: {
              values: graphType_header_list
            },
            mutatorData: function(value, data, type, mutatorParams) {
              data.graphType_last = value;
              return value;
            }
          },

          {
            title: '{{Var}}',
            field: "graphDerive",
            width: 50,
            visible: false,
            hozAlign: "center",
            headerTooltip: '{{Variation}}',
            formatter: "tickCross",
            formatterParams: {
              tickElement: "<i class='fa fa-check'></i>",
              crossElement: "",
            },
            editable: editable_numeric,
            headerFilter: "tickCross",
            headerFilterParams: {
              "tristate": true
            },
            headerFilterEmptyCheck: function(value) {
              return value === null
            },
            cellClick: function(e, cell) {
              var rowData = cell.getRow().getData();
              if (rowData.subType != 'numeric')
                return
              var currentValue = cell.getValue();
              currentValue = currentValue == '1' ? '0' : '1'
              cell.setValue(currentValue);
            },
            mutatorData: function(value, data, type, mutatorParams) {
              data.graphDerive_last = value;
              return value;
            }
          },

          {
            title: '{{Esc}}',
            field: "graphStep",
            width: 50,
            visible: false,
            hozAlign: "center",
            headerTooltip: '{{Escalier}}',
            formatter: "tickCross",
            formatterParams: {
              tickElement: "<i class='fa fa-check'></i>",
              crossElement: "",
            },
            editable: editable_numeric,
            headerFilter: "tickCross",
            headerFilterParams: {
              "tristate": true
            },
            headerFilterEmptyCheck: function(value) {
              return value === null
            },
            cellClick: function(e, cell) {
              var rowData = cell.getRow().getData();
              if (rowData.subType != 'numeric')
                return
              var currentValue = cell.getValue();
              currentValue = currentValue == '1' ? '0' : '1'
              cell.setValue(currentValue);
            },
            mutatorData: function(value, data, type, mutatorParams) {
              data.graphStep_last = value;
              return value;
            }
          },

        ]
      },

      {
        title: '{{Stats}}',
        columns: [{
            title: "#hist",
            hozAlign: "right",
            field: "history_count",
            formatter: "money",
            formatterParams: {
              "thousand": " ",
              "precision": 0,
              "symbol": ""
            },
            width: 60,
            tooltip: stats_tooltip,
            bottomCalc: "sum",
            bottomCalcFormatter: "money",
            bottomCalcFormatterParams: {
              "thousand": " ",
              "precision": 0,
              "symbol": ""
            },
            headerFilter: minFilterEditor,
            headerFilterFunc: minFilterFunction,
            headerFilterLiveFilter: false
          },
          {
            title: "#Arch",
            hozAlign: "right",
            field: "historyArch_count",
            formatter: "money",
            formatterParams: {
              "thousand": " ",
              "precision": 0,
              "symbol": ""
            },
            width: 60,
            tooltip: stats_tooltip,
            bottomCalc: "sum",
            bottomCalcFormatter: "money",
            bottomCalcFormatterParams: {
              "thousand": " ",
              "precision": 0,
              "symbol": ""
            },
            headerFilter: minFilterEditor,
            headerFilterFunc: minFilterFunction,
            headerFilterLiveFilter: false
          }, {
            title: "#All",
            hozAlign: "right",
            field: "historyAll_count",
            formatter: "money",
            formatterParams: {
              "thousand": " ",
              "precision": 0,
              "symbol": ""
            },
            width: 60,
            tooltip: stats_tooltip,
            bottomCalc: "sum",
            bottomCalcFormatter: "money",
            bottomCalcFormatterParams: {
              "thousand": " ",
              "precision": 0,
              "symbol": ""
            },
            headerFilter: minFilterEditor,
            headerFilterFunc: minFilterFunction,
            headerFilterLiveFilter: false
          },
          {
            title: '{{Age}}',
            hozAlign: "right",
            field: "history_oldest",
            mutator: differenceEnJours,
            sorter: "number",
            sorterParams: {
              alignEmptyValues: "bottom"
            },
            width: 30,
            tooltip: stats_tooltip,
            headerFilter: minFilterEditor,
            headerFilterFunc: minFilterFunction,
            headerFilterLiveFilter: false
          },
        ]
      },
      {
        title: '{{hidden}}',
        columns: [{
            field: "history_stat_date",
            visible: false
          }, {
            field: "IsHistorized_last",
            visible: false
          },
          {
            field: "historyPurge_last",
            visible: false
          },
          {
            field: "HistoryKeepLastValue_last",
            visible: false
          }, {
            field: "historyArchNoDuplicate_last",
            visible: false
          },
          {
            field: "historyArchiveTime_last",
            visible: false
          },
          {
            field: "historyArchiveTimeLimit_last",
            visible: false
          },
          {
            field: "historizeMode_last",
            visible: false
          },
          {
            field: "SmoothTemporal_last",
            visible: false
          },
          {
            field: "historyArchivePackage_last",
            visible: false
          },

          {
            field: "repeatEventManagement_last",
            visible: false
          },
          {
            field: "history__smooth_last",
            visible: false
          },
          {
            field: "calculValueOffset_last",
            visible: false
          }, {
            field: "historizeRound_last",
            visible: false
          }, {
            field: "historizeArchRound_last",
            visible: false
          },
          {
            field: "denyValues_last",
            visible: false
          },
          {
            field: "returnState_last",
            visible: false
          },
          {
            field: "returnStateTime_last",
            visible: false
          },
          {
            field: "groupingType_last",
            visible: false
          },
          {
            field: "graphType_last",
            visible: false
          },
          {
            field: "graphDerive_last",
            visible: false
          },
          {
            field: "graphStep_last",
            visible: false
          }
        ]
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
      saveAs(blob, "archive_" + formaterDateActuelle() + "." + ext);
      return false // pour demander à Tabulator de ne plus rien faire
    }

  });

  table_monitor.on("tableBuilt", function() {
    tableInitialized = true;
  });

  // La fonction à exécuter APRÈS la fin du redimensionnement
  function table_resize() {
    var table_height = document.documentElement.clientHeight - table_monitor_Y - 10
    table_monitor.setHeight(table_height);
  }


  var lastRow = null;
  table_monitor.on("rowClick", function(e, row) {
    let rows = table_monitor.getRows();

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

  // Appliquer le Debouncing : exécuter la fonction seulement 250ms après la fin du redimensionnement
  const fonctionDebounced = debounce(table_resize, 250);

  // Attacher la fonction debounced à l'événement 'resize'
  window.addEventListener('resize', fonctionDebounced);


  table_monitor.on("rowSelectionChanged", function(data, rows) {
    table_monitor.recalc();
  });

  document.getElementById("bt_monitor_top").addEventListener("click", function() {
    let rows = table_monitor.getRows("active"); // lignes visibles
    if (rows.length > 0) {
      table_monitor.scrollToRow(rows[0], "top", true);
    }
  });

  document.getElementById("bt_monitor_bottom").addEventListener("click", function() {
    let rows = table_monitor.getRows("active");
    if (rows.length > 0) {
      table_monitor.scrollToRow(rows[rows.length - 1], "bottom", true);
    }
  });

  table_monitor.on("cellEdited", function(cell) {
    set_cell_edited_style(cell)
  });

  function set_cell_edited_style(cell) {
    var data = cell.getRow().getData();
    var cell_last = cell.getColumn().getField() + '_last'
    if (!cell_last) return
    var value_last = data[cell_last]
    var value = data[cell.getColumn().getField()]
    if (value != value_last)
      cell.getElement().classList.add("cell-updated");
    else
      clearCellModification(cell)
  }

  table_monitor.on("historyUndo", function(action, component, data) {
    if (action === "cellEdit") {
      const cell = component;
      set_cell_edited_style(cell)
    }
  });
  table_monitor.on("historyRedo", function(action, component, data) {
    if (action === "cellEdit") {
      const cell = component;
      set_cell_edited_style(cell)
    }
  });


  // tri
  document.getElementById('bt_monitor_Sort').addEventListener('click', function(event) {
    event.preventDefault();
    table_monitor.clearSort();
  });

  document.getElementById('bt_monitor_Filter').addEventListener('click', function(event) {
    event.preventDefault();

    const texteDuBouton = document.getElementById('bt_monitor_FilterText');
    if (this.classList.contains('all')) {
      this.classList.remove('all');
      texteDuBouton.textContent = '{{Tous}}';
      table_monitor.setFilter(initialFilter);
    } else {
      this.classList.add('all');
      texteDuBouton.textContent = '{{Actifs}}';
      table_monitor.clearFilter();
    }

  });

  function rows_updated_Filter(rowData, filterParams) {

    var condition = false
    var fieldList = table_monitor.getColumns().map(function(columnComponent) {
      return columnComponent.getField();
    });
    for (var index = 0; index < fieldList.length; index++) {
      var fieldNameLast = fieldList[index];
      if (fieldNameLast.endsWith('_last')) {
        var fieldName = fieldNameLast.replace('_last', '')
        condition = (rowData[fieldName] != rowData[fieldNameLast])
        if (condition == true) {
          break
        }
      }
    }
    return condition
  }

  document.getElementById('bt_monitor_FilterUpdated').addEventListener('click', function(event) {
    event.preventDefault();

    const bt_monitor_FilterUpdated = document.getElementById('bt_monitor_FilterUpdated');
    if (this.classList.contains('updated')) {
      this.classList.remove('updated');
      table_monitor.setFilter(initialFilter);
    } else {
      this.classList.add('updated');
      table_monitor.setFilter(rows_updated_Filter);
    }

  });

  document.getElementById('bt_monitor_ResetHeaderFilter').addEventListener('click', function(event) {
    event.preventDefault();

    table_monitor.clearHeaderFilter();
  });

  const bt_monitor_display = document.querySelectorAll('.bt_monitor_display');
  bt_monitor_display.forEach(bouton => {
    bouton.addEventListener('click', SelectDisplay);
  });

  function SelectDisplay(e) {
    event.preventDefault();
    const bouton = e.target;

    const typedata = event.currentTarget.dataset.typedata;
    var cols = table_monitor.getColumns(true)
    table_monitor.blockRedraw();
    for (const column of cols) {
      if (column.getDefinition().title == typedata)
        column.toggle()
    }
    table_monitor.restoreRedraw();
    table_monitor.redraw()
  }

  document.getElementById('bt_view_log').addEventListener('click', function(event) {
    event.preventDefault();

    var logfile = 'archiplus';
    jeeDialog.dialog({
      id: 'jee_modal2',
      title: '{{Log}}',
      contentUrl: 'index.php?v=d&modal=log.display&log=' + logfile
    })
  });

  document.getElementById('bt_monitor_Export').addEventListener('click', function(event) {
    event.preventDefault();

    table_monitor.download(
      ExportFormat, {
        style: true
      },
    );
  });

  document.getElementById('bt_monitor_archiData').addEventListener('click', function(event) {
    event.preventDefault();

    var selectedRows = table_monitor.getSelectedRows();
    if (selectedRows.length == 0) {
      jeeDialog.alert({
        title: '{{Monitor}}',
        message: '{{Aucune ligne sélectionnée}}',
        callback: function(result) {}
      });
      return
    }

    var cmd_ids = ''
    selectedRows.forEach(function(row) {
      var rowData = row.getData();
      if (cmd_ids != '')
        cmd_ids += ';'
      cmd_ids += rowData.cmd_id
    })
    jeeDialog.dialog({
      id: 'jee_modal',
      width: '1200px',
      height: '500 px',
      title: '{{Données historique}}',
      contentUrl: 'index.php?v=d&plugin=archiplus&modal=archiData&cmd_id=' + cmd_ids
    })

  });


  document.getElementById('bt_monitor_Stat').addEventListener('click', function(event) {
    event.preventDefault();
    updateStats();
  });

  function updateStats(cmd_id = '') {
    var paramsAJAX = {
      url: 'plugins/archiplus/core/ajax/archiplus.ajax.php',
      data: {
        action: 'history_stats',
        cmd_id: cmd_id
      },
      dataType: 'json',
      success: function(data) {

        history_stats_data = data.result

        if (cmd_id == '') {
          var rows = table_monitor.getRows();
          let updatePayload = rows.map(row => {
            rowData = row.getData();
            return {
              cmd_id: rowData.cmd_id,
              history_count: "",
              historyArch_count: "",
              historyAll_count: "",
              history_oldest: "",
              history_stat_date: ""
            };
          });


          const majMap = new Map(history_stats_data.map(stat => [Number(stat.cmd_id), stat]));
          const resultat = updatePayload.map(item => {
            if (majMap.has(Number(item.cmd_id))) {
              return {
                ...item,
                ...majMap.get(Number(item.cmd_id))
              };
            }
            return item; // On garde l'original si aucune mise à jour n'existe
          });

          table_monitor.blockRedraw();
          table_monitor.updateData(resultat)
            .then(() => {
              table_monitor.restoreRedraw();
            });

        } else {
          var row = table_monitor.getRow(cmd_id);
          if (row) {
            row.update({
              history_count: (isset(history_stats_data[0]) ? history_stats_data[0]['history_count'] : ""),
              historyArch_count: (isset(history_stats_data[0]) ? history_stats_data[0]['historyArch_count'] : ""),
              historyAll_count: (isset(history_stats_data[0]) ? history_stats_data[0]['historyAll_count'] : ""),
              history_oldest: (isset(history_stats_data[0]) ? history_stats_data[0]['history_oldest'] : ""),
              history_stat_date: (isset(history_stats_data[0]) ? history_stats_data[0]['history_stat_date'] : ""),
            }, {
              silent: true
            });

          }
        }

      },
      error: function(request, status, error) {
        handleAjaxError(request, status, error);
      }
    };
    domUtils.ajax(paramsAJAX);
  }

  // valider
  document.getElementById('bt_monitor_Apply').addEventListener('click', function(event) {
    event.preventDefault();

    var fieldList = table_monitor.getColumns().map(function(columnComponent) {
      return columnComponent.getField();
    });

    var allRows = table_monitor.getRows();

    var rowsFound = allRows.filter(row => {
      const rowData = row.getData();
      var condition = false
      for (var index = 0; index < fieldList.length; index++) {
        var fieldNameLast = fieldList[index];
        if (fieldNameLast.endsWith('_last')) {
          var fieldName = fieldNameLast.replace('_last', '')
          condition = (rowData[fieldName] != rowData[fieldNameLast])
          if (condition == true) break
        }
      }
      return condition
    });
    if (count(rowsFound) == 0) {
      jeeDialog.alert({
        title: '{{Monitor}}',
        message: '{{Aucune ligne modifiée}}',
        callback: function(result) {}
      });
      return
    }


    var cmds = []
    rowsFound.forEach(function(row) {
      var rowData = row.getData();
      cmds.push({
        id: rowData.cmd_id
      })
      var cmd = cmds[cmds.length - 1];
      fieldList.forEach(function(fieldNameLast, index) {
        if (fieldNameLast.endsWith('_last')) {
          var value_last = rowData[fieldNameLast]
          var fieldName = fieldNameLast.replace('_last', '')
          var value = rowData[fieldName]
          if (value != value_last) {
            if (fieldName == 'IsHistorized') {
              cmd['IsHistorized'] = value
            } else {
              if (value == '')
                value = null
              fieldName = fieldName.replace(/_/g, ":") // pour history::smooth
              const displayfield = ["groupingType", "graphType", "graphDerive", "graphStep"];
              if (displayfield.includes(fieldName)) {
                if (!cmd.display)
                  cmd['display'] = {}
                cmd.display[fieldName] = value
              } else {
                if (!cmd.configuration)
                  cmd['configuration'] = {}
                cmd.configuration[fieldName] = value
              }
            }
          }
        }
      })
    })
    //  console.dir(cmds)
    var paramsAJAX = {
      url: 'plugins/archiplus/core/ajax/archiplus.ajax.php',
      data: {
        action: 'log_updates',
        updates: JSON.stringify(cmds)
      },
      dataType: 'json',
      success: function(data) {},
      error: function(request, status, error) {
        handleAjaxError(request, status, error);
      }
    };
    domUtils.ajax(paramsAJAX);

    jeedom.cmd.multiSave({
      cmds: cmds,
      error: function(request, status, error) {
        handleAjaxError(request, status, error);
      },
      success: function(data) {
        rowsFound.forEach(row => {

          var fieldList = table_monitor.getColumns().map(function(columnComponent) {
            return columnComponent.getField();
          });
          fieldList.forEach(function(fieldNameLast, index) {
            if (fieldNameLast.endsWith('_last')) {
              var fieldName = fieldNameLast.replace('_last', '')
              resetCell(row.getCell(fieldName));
            }
          })
        });

        jeedomUtils.showAlert({
          attachTo: jeeDialog.get('#cmdConfigureHistory', 'dialog'),
          message: '{{Modifications sauvegardées avec succès}}',
          level: 'success'
        })
      }

    })

  });

  function clearCellModification(cell) {
    cell.getElement().classList.remove("cell-updated");
    cell.clearEdited();
  }

  function resetCell(cell) {
    clearCellModification(cell)
    var data = cell.getRow().getData();
    data[cell.getColumn().getField() + '_last'] = data[cell.getColumn().getField()]
  }
</script>

<!-- Inclusion du fichier javascript du plugin (dossier, nom_du_fichier, extension_du_fichier, id_du_plugin) -->

<?php include_file('desktop', 'archiplus', 'js', 'archiplus'); ?>