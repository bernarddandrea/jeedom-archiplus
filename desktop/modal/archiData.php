<?php
require_once dirname(__FILE__) . '/../../core/class/archiplus.class.php';
// Last Modified : 2026/02/09 18:17:32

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


?>
<!DOCTYPE html>
<html lang="en">


<a class="btn btn-success btn-xs pull-right" id="bt_data_export"><i class="fas fa-file-export"></i>{{Export}} </a>
<a class="btn btn-success btn-xs pull-right" id="bt_data_delete"><i class="fas fa-delete"></i>{{Supprimer}} </a>

<a class="btn-sort btn-xs pull-right" id="bt_data_sort"><i class="fas fa-sort"></i>{{Tri initial}}</a>>
<a class="btn-filter btn-xs pull-right" id="bt_data_ResetHeaderFilter"><i class="fas fa-filter"></i>{{Reset}}</a>
<a class="btn-arrow btn-xs pull-right" id="bt_data_top"><i class="fas fa-angle-double-up"></i></a>
<a class="btn-arrow btn-xs pull-right" id="bt_data_bottom"><i class="fas fa-angle-double-down"></i></a>

<a class="btn-log btn-xs pull-right" id="bt_view_log_data"><i class="fas fa-file"></i>{{Log}}</a>

<br><br>
<div id="table_data"></div>
<script>
  <?php
  $cmd_id = init('cmd_id');
  $source = init('source');
  echo ";var source = '" . $source . "';";
  // si source = archive , tableData est initialisé par le programme appelant 
  if ($source != 'archive') {
    $history = archiplus::all_history_data(init('cmd_id'));

    $data = 'var tableData = [';
    $count = 0;
    foreach ($history as $hist) {
      if ($count != 0) {
        $data .= ',';
      }
      $count++;

      $data .= '{';
      $data .= 'cmd_id: "' . $hist['cmd_id'] . '",';
      $data .= 'plugin: "' . $hist['plugin'] . '",';
      $data .= 'object_name: "' . $hist['object_name'] . '",';
      $data .= 'eqLogic_name: "' . $hist['eqLogic_name'] . '",';
      $data .= 'cmd_name: "' . $hist['cmd_name'] . '",';
      $data .= 'subType: "' . $hist['subType'] . '",';
      $data .= 'datetime: "' . $hist['datetime'] . '",';
      $data .= 'value: "' . $hist['value'] . '",';
      $data .= 'arch: "' . $hist['arch'] . '",';
      $data .= '}';
    }
    $data .= '];';
    echo  $data;
  }
  ?>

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

  var rowMenuData = [{
      label: '{{Modifier la valeur}}',
      action: function(e, cell) {
        let row = cell.getRow();
        var rowData = row.getData();
        var currentValue = rowData.value
        jeeDialog.prompt({
            message: '{{Nouvelle valeur}}',
            value: currentValue
          },
          function(value) {
            if (value === null)
              return
            if (typeof value != 'number') {
              value = value.trim()
              if (value == '') {
                return
              }
            }

            var error_msg = ''
            if (rowData.subType == 'binary') {
              if (value != '0' && value != '1') {
                error = '{{Value différent de 0 et 1}}'
              }
            }
            if (rowData.subType == 'numeric') {
              if (isNumeric(value) == false) {
                error_msg = '{{Value non numérique}}'
              }
            }
            if (error_msg != '') {
              jeeDialog.alert(error_msg, '{{Entrée incorrecte}}');
              return
            }
            row.update({
              value: value
            });
            if (source != 'archive') {
              var paramsAJAX = {
                type: "POST",
                url: 'plugins/archiplus/core/ajax/archiplus.ajax.php',
                data: {
                  action: "updateHistory",
                  id: rowData.cmd_id,
                  datetime: rowData.datetime,
                  value: value,
                  arch: rowData.arch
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
                  jeedomUtils.showAlert({
                    message: '{{Mise à jour effectuée avec succès}}',
                    level: 'success'
                  })
                }
              }
              domUtils.ajax(paramsAJAX);
            }
          })
      }
    },
    {
      label: '{{Supprimer la ligne}}',
      action: function(e, cell) {
        let row = cell.getRow();
        var rowData = row.getData();

        jeeDialog.confirm({
          title: '{{Confirmation de la suppression}}',
          message: '{{Voulez-vous vraiment supprimer la ligne ?}}',
          callback: function(result) {
            if (result) {
              row.delete();
              if (source != 'archive') {
                var histo = []
                histo.push({
                  cmd_id: rowData.cmd_id,
                  datetime: rowData.datetime,
                  arch: rowData.arch,
                })
                var paramsAJAX = {
                  url: 'plugins/archiplus/core/ajax/archiplus.ajax.php',
                  data: {
                    action: 'histoDelete',
                    histoDelete: JSON.stringify(histo)
                  },
                  dataType: 'json',
                  success: function(data) {
                    jeedomUtils.showAlert({
                      title: '{{Suppression historique}}',
                      message: '{{Suppression effectuée: veuillez vérifier les logs}}',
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
          }
        });
      }
    }
  ]

  var ContextMenuData = function(e, cell) {
    return rowMenuData
  }


  var table_data_Y = document.getElementById('table_data').getBoundingClientRect().top;
  var tableDataInitialized = false;
  var table_data = new Tabulator("#table_data", {

    data: tableData,
    height: document.documentElement.clientHeight - table_data_Y - 10, // document.documentElement.clientHeight - table_data_Y - 10,
    selectableRows: true,
    layout: "fitColumns",
    columnDefaults: {
      resizable: true,
      headerSortTristate: true
    },
    selectableRows: true,
    columnDefaults: {
      resizable: true,
      headerSortTristate: true,
      contextMenu: ContextMenuData
    },
    // initialFilter: initialFilter,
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
          if (tableDataInitialized) {
            var selectedRowsData = table_data.getSelectedData();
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
      },
      {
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
        formatterParams: subType_list
      },
      {
        title: 'datetime',
        field: "datetime",
        width: 200,
        headerHozAlign: "left",
        headerFilter: "input",
        hozAlign: "left",
        headerFilter: minMaxFilterEditor, // Utilise l'UI personnalisée
        headerFilterFunc: minMaxFilterFunction, // Utilise la logique personnalisée
        headerFilterLiveFilter: false // Optionnel : évite de filtrer à chaque touche
      },
      {
        title: "value",
        field: "value",
        widthGrow: 4,
        headerFilter: "input",
        hozAlign: "left"
      },
      {
        title: 'Arch',
        field: "arch",
        width: 60,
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
        }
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

  table_data.on("tableBuilt", function() {
    tableDataInitialized = true;
  });

  table_data.on("rowSelectionChanged", function(data, rows) {
    table_data.recalc();
  });

  var lastRow_data = null;
  table_data.on("rowClick", function(e, row) {
    let rows = table_data.getRows();

    if (e.shiftKey && lastRow_data) {
      let start = rows.indexOf(lastRow_data);
      let end = rows.indexOf(row);
      if (start > end)[start, end] = [end, start];
      for (let i = start; i <= end; i++) {
        rows[i].select();
      }
      lastRow_data = null;
    } else if (e.ctrlKey || e.metaKey) {
      row.toggleSelect();
    } else {
      row.select();
    }
    lastRow_data = row;
  });

  document.getElementById('bt_data_sort').addEventListener('click', function(event) {
    event.preventDefault();
    table_data.clearSort();
  });

  document.getElementById('bt_data_ResetHeaderFilter').addEventListener('click', function(event) {
    event.preventDefault();
    table_data.clearHeaderFilter();
  });



  document.getElementById("bt_data_top").addEventListener("click", function() {
    let rows = table_data.getRows("active"); // lignes visibles
    if (rows.length > 0) {
      table_data.scrollToRow(rows[0], "top", true);
    }
  });

  document.getElementById("bt_data_bottom").addEventListener("click", function() {
    let rows = table_data.getRows("active");
    if (rows.length > 0) {
      table_data.scrollToRow(rows[rows.length - 1], "bottom", true);
    }
  });

  document.getElementById('bt_data_export').addEventListener('click', function(event) {
    event.preventDefault();

    table_data.download(ExportFormat, {
      style: true
    });
  });

  // valider
  document.getElementById('bt_data_delete').addEventListener('click', function(event) {
    event.preventDefault();

    var selectedRows = table_data.getSelectedRows();
    if (count(selectedRows) == 0) {
      jeeDialog.alert({
        title: '{{Suppression}}',
        message: '{{Veuillez sélectionner les lignes à supprimer}}',
        callback: function(result) {}
      });
      return
    }

    if (source == 'archive') {
      selectedRows.forEach(function(row) {
        row.delete();
      })
      return
    }

    var histo = []
    selectedRows.forEach(function(row) {
      var rowData = row.getData();
      histo.push({
        cmd_id: rowData.cmd_id,
        datetime: rowData.datetime,
        arch: rowData.arch,
      })
    });


    jeeDialog.confirm({
      title: '{{Confirmation de la suppression}}',
      message: '{{Voulez-vous vraiment supprimer les }}' + histo.length + '{{ lignes sélectionnées ?}}', // Message de la question (requis)
      callback: function(result) {
        // tri par cmd_id et datetime
        histo.sort((a, b) => {
          const diff = a.cmd_id.localeCompare(b.cmd_id);
          if (diff !== 0) return diff;
          return a.datetime.localeCompare(b.datetime);
        });
        if (result) {
          var paramsAJAX = {
            url: 'plugins/archiplus/core/ajax/archiplus.ajax.php',
            data: {
              action: 'histoDelete',
              histoDelete: JSON.stringify(histo)
            },
            dataType: 'json',
            success: function(data) {
              selectedRows.forEach(function(row) {
                row.delete();
              });
              jeedomUtils.showAlert({
                title: '{{Suppression historique}}',
                message: '{{Suppression effectuée: veuillez vérifier les logs}}',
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

  document.getElementById('bt_view_log_data').addEventListener('click', function(event) {
    event.preventDefault();

    var logfile = 'archiplus';
    jeeDialog.dialog({
      id: 'jee_modal2',
      title: '{{Log}}',
      contentUrl: 'index.php?v=d&modal=log.display&log=' + logfile
    })
  });
</script>