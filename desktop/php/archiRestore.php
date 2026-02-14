<?php
require_once dirname(__FILE__) . '/../../core/class/archiplus.class.php';
// Last Modified : 2026/02/14 11:49:52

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

?>
<!DOCTYPE html>
<html lang="en">
<link rel="stylesheet" href="../../plugins/archiplus/3rdparty/tabulator-tables/dist/css/tabulator.min.css">
<link
  rel="stylesheet"
  href="plugins/archiplus/desktop/css/archiplus.css" />
<br>

<input class="btn btn-primary btn-xs pull-left" type="file" id="file-input" accept=".tar, .gz" />
<div id="display-area"></div>

<a class="btn btn-success btn-xs pull-right" id="bt_restore_archiData"><i class="fas fa-check"></i> {{Export history/Arch}}</a>

<a class="btn-home btn-xs pull-right" id="bt_archiplus"><i class="fas fa-home" title='{{Retour à la configuration du plugin archiplus}}'></i></a>

<a class="btn-export btn-xs pull-right" id="bt_restore_export"><i class="fas fa-file-export"></i>{{Export}} </a>
<a class="btn-export btn-xs pull-right" id="bt_restore_Data"><i class="fas fa-file-export"></i>{{Data}} </a>

<a class="btn-sort btn-xs pull-right" id="bt_restore_sort"><i class="fas fa-sort"></i>{{Tri initial}}</a>>
<a class="btn-filter btn-xs pull-right" id="bt_restore_reset_filter"><i class="fas fa-filter"></i>{{Reset}}</a>

<a class="btn-arrow btn-xs pull-right" id="bt_restore_top"><i class="fas fa-angle-double-up"></i></a>
<a class="btn-arrow btn-xs pull-right" id="bt_restore_bottom"><i class="fas fa-angle-double-down"></i></a>

<a class="btn-log btn-xs pull-right" id="bt_view_log"><i class="fas fa-file"></i>{{Log}}</a>

<br><br>
<div id="table_cmdConfigureHistory"></div>
<script type="text/javascript" src="../../plugins/archiplus/3rdparty/tabulator-tables/dist/js/tabulator.js"></script>
<script type="text/javascript" src="../../plugins/archiplus/3rdparty/xlsx/xlsx.mini.min.js"></script>
<script type="text/javascript" src="../../plugins/archiplus/3rdparty/FileSaver/dist/js/FileSaver.js"> </script>
<script type="text/javascript" src="../../plugins/archiplus/3rdparty/fflate/fflate.js"> </script>
<script type="text/javascript" src="../../plugins/archiplus/3rdparty/PapaParse/papaparse.min.js"> </script>

<?php include_file('desktop', 'utility', 'js', 'archiplus'); ?>


<div id="table_archiImport"></div>

<script>
  <?php
  $ExportFormat = config::byKey('ExportFormat', 'archiplus', 'xlsx');
  echo 'var ExportFormat="' .  $ExportFormat . '";';
  ?>

  var plugins_list = {}
  var objects_list = {};

  var subType_list = {
    "": '{{Tous}}',
    "numeric": '{{Numérique}}',
    "string": '{{Autre}}',
    "binary": '{{Binaire}}',
    "undefined": ''
  }
</script>

<script type="module">
  import {
    executeSql
  } from '../../plugins/archiplus/3rdparty/sqljs/db-module.js';


  // Attendre que la DB soit initialisée (le Worker l'a fait au chargement de db-module)
  //await new Promise(resolve => setTimeout(resolve, 500)); // Petite attente de sécurité



  async function open_history_data(_in_clause) {

    try {
      window.tableData = await extract_history(_in_clause, 'object')
    } catch (e) {}

    jeeDialog.dialog({
      id: 'jee_modal',
      width: '1200px',
      height: '500 px',
      title: '{{Données historique}}',
      contentUrl: 'index.php?v=d&plugin=archiplus&modal=archiData&source=archive'
    })

  };

  //define row context menu contents
  var rowMenu = [{
    label: '{{Données historique}}',
    action: function(e, row) {
      var rowData = row.getData();

      var in_clause = '(' + rowData.cmd_id + ')'
      open_history_data(in_clause)
    }
  }]

  var ContextMenu = function(e, cell) {
    return rowMenu
  }

  var table_restore_Y = document.getElementById('table_archiImport').getBoundingClientRect().top;
  var tableInitialized = false;
  var table_restore = new Tabulator("#table_archiImport", {

    placeholder: '{{Veuillez indiquer le fichier de sauvegarde utilisé pour restorer l\'historique}}'+'<br>' + '{{(Sélecteur de fichier au dessus du tableau à gauche)}}' ,

    height: document.documentElement.clientHeight - table_restore_Y - 10, // document.documentElement.clientHeight - table_restore_Y - 10,
    selectableRows: true,
    layout: "fitColumns",
    columnDefaults: {
      resizable: true,
      headerSortTristate: true,
      contextMenu: ContextMenu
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
            var selectedRowsData = table_restore.getSelectedData();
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
        title: 'plugin',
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
        widthGrow: 1,
        headerFilter: "list",
        headerFilterParams: {
          values: objects_list
        },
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
      },
      {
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
        bottomCalc: "sum",
        bottomCalcFormatter: "money",
        bottomCalcFormatterParams: {
          "thousand": " ",
          "precision": 0,
          "symbol": ""
        }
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
        bottomCalc: "sum",
        bottomCalcFormatter: "money",
        bottomCalcFormatterParams: {
          "thousand": " ",
          "precision": 0,
          "symbol": ""
        }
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
        bottomCalc: "sum",
        bottomCalcFormatter: "money",
        bottomCalcFormatterParams: {
          "thousand": " ",
          "precision": 0,
          "symbol": ""
        }
      },
      {
        title: '{{De}}',
        hozAlign: "right",
        field: "history_oldest",
        mutator: differenceEnJours,
        sorter: "number",
        sorterParams: {
          alignEmptyValues: "bottom"
        },
        width: 30
      },
      {
        title: '{{A}}',
        hozAlign: "right",
        field: "history_newest",
        mutator: differenceEnJours,
        sorter: "number",
        sorterParams: {
          alignEmptyValues: "bottom"
        },
        width: 30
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

  table_restore.on("tableBuilt", function() {
    tableInitialized = true;
  });

  var lastRow = null;
  table_restore.on("rowClick", function(e, row) {
    let rows = table_restore.getRows();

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
    var table_height = document.documentElement.clientHeight - table_restore_Y - 10
    table_restore.setHeight(table_height);
  }

  // Appliquer le Debouncing : exécuter la fonction seulement 250ms après la fin du redimensionnement
  const fonctionDebounced = debounce(table_resize, 250);

  // Attacher la fonction debounced à l'événement 'resize'
  window.addEventListener('resize', fonctionDebounced);

  table_restore.on("rowSelectionChanged", function(data, rows) {
    table_restore.recalc();
  });

  document.getElementById('bt_restore_export').addEventListener('click', function(event) {
    event.preventDefault();

    table_restore.download(
      ExportFormat, {
        style: true
      },
    );
  });

  document.getElementById("bt_restore_top").addEventListener("click", function() {
    let rows = table_restore.getRows("active"); // lignes visibles
    if (rows.length > 0) {
      table_restore.scrollToRow(rows[0], "top", true);
    }
  });

  document.getElementById("bt_restore_bottom").addEventListener("click", function() {
    let rows = table_restore.getRows("active");
    if (rows.length > 0) {
      table_restore.scrollToRow(rows[rows.length - 1], "bottom", true);
    }
  });

  document.getElementById('bt_restore_reset_filter').addEventListener('click', function(event) {
    event.preventDefault();

    table_restore.clearHeaderFilter();
  });

  document.getElementById('bt_restore_sort').addEventListener('click', function(event) {
    event.preventDefault();
    table_restore.clearSort();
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

  const display = document.getElementById('display-area');


  function parseTar(u8) {
    const files = [];
    const blockSize = 512;
    let offset = 0;
    const len = u8.length;

    const readString = (start, length) => {
      let s = '';
      for (let i = start; i < start + length; i++) {
        const ch = u8[i];
        if (!ch) break;
        s += String.fromCharCode(ch);
      }
      return s.replace(/\0.*$/s, '');
    };

    while (offset + blockSize <= len) {
      const name = readString(offset + 0, 100);

      if (!name) break;

      const sizeStr = readString(offset + 124, 12).trim();
      const size = parseInt(sizeStr, 8) || 0;

      const dataStart = offset + blockSize;
      const dataEnd = dataStart + size;

      const fileData = u8.slice(dataStart, dataEnd);

      // ✅ ON NE GARDE QUE DB_backup.sql
      if (basename(name) === "DB_backup.sql") {
        files.push({
          name,
          data: fileData,
          size
        });
        break; // inutile de continuer à parser
      }

      const padded = Math.ceil(size / blockSize) * blockSize;
      offset = dataStart + padded;
    }

    return files;
  }

  function extractSqlBlock(uint8Data, startMarker, endMarker) {
    // Conversion binaire → texte
    const text = new TextDecoder("utf-8").decode(uint8Data);

    const startIndex = text.indexOf(startMarker);
    const endIndex = text.indexOf(endMarker, startIndex);

    if (startIndex === -1 || endIndex === -1) {
      throw new Error('{{Bloc SQL introuvable entre les marqueurs. }}' + startMarker);
    }


    // Le nouveau départ est juste après la fin du marqueur de début
    const newStartIndex = startIndex + startMarker.length;

    // La nouvelle fin est l'index de début du marqueur de fin (car .substring est exclusif à la fin)
    const newEndIndex = endIndex;

    const extracted = text.substring(
      newStartIndex,
      newEndIndex
    );

    // console.log(extracted)
    return extracted;
  }

  function cleanMySqlToSqlite(sqlContent) {
    let cleanedContent = sqlContent;

    // --- NETTOYAGE GÉNÉRAL ET INCOMPATIBILITÉS ---

    // supprime les contraintes sur history et historyArch
    cleanedContent = cleanedContent.replace("UNIQUE KEY `unique` (`datetime`,`cmd_id`),", '')
    cleanedContent = cleanedContent.replace("UNIQUE KEY `unique` (`cmd_id`,`datetime`)", '')
    const regex = /^.*UNIQUE\ KEY\ \`unique\`.*\r?\n?/gm;
    cleanedContent = cleanedContent.replace(regex, '');

    // Suppression des directives/commentaires MySQL et des commandes SET
    cleanedContent = cleanedContent.replace(/\/\*![\s\S]*?\*\//g, '')
      .replace(/SET @saved_cs_client = @character_set_client;/g, '')
      .replace(/SET character_set_client = utf8mb4;/g, '');

    // Suppression des blocs LOCK TABLES ... UNLOCK TABLES (inclut ALTER TABLE ... KEYS)
    cleanedContent = cleanedContent.replace(
      /LOCK TABLES `[^`]+` WRITE;[\s\S]*?ENGINE=/g,
      ''
    );

    // Transformation de la définition de la clé primaire avec AUTO_INCREMENT
    cleanedContent = cleanedContent.replace(
      /`id`\s+int\s*\(11\)\s+NOT NULL\s+AUTO_INCREMENT/,
      '`id` INTEGER PRIMARY KEY'
    );

    // Suppression des clauses de moteur et de jeu de caractères (ENGINE, CHARSET, COLLATE)
    // Cible: ) ENGINE=InnoDB AUTO_INCREMENT=... DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    cleanedContent = cleanedContent.replace(
      /\)\s+ENGINE=[^;]+;/g,
      ');'
    );

    // Suppression des clés primaires redondantes après la définition des colonnes (conservé ici car fait partie d'une étape de nettoyage séparée)
    cleanedContent = cleanedContent.replace(/,\s*PRIMARY KEY\s*\(`id`\)/g, '');

    // Suppression des INDEX/KEY secondaires dans la définition de table (ex: KEY `...` (...))
    // cleanedContent = cleanedContent.replace(/,\s*KEY\s*`[^`]+`\s*\([^)]+\)/g, '');
    cleanedContent = cleanedContent
      .replace(/^\s*KEY\s.*$/gm, "") // Supprime les lignes KEY
      .replace(/,\s*(?=\))/g, ""); // Supprime la virgule si elle est suivie d'une parenthèse fermante

    // Suppression des index FULLTEXT (Incompatible avec CREATE TABLE de SQLite)
    cleanedContent = cleanedContent.replace(/,\s*FULLTEXT KEY\s*`[^`]+`\s*\([^)]+\)/g, '');

    // Remplacement du mot-clé réservé 'order' par 'sort_order' et simplification du type
    cleanedContent = cleanedContent.replace(
      /`order`\s+int\s*\(11\)\s+DEFAULT\s+1|`order`\s+int\s*\(11\)\s+DEFAULT\s+NULL/g,
      '`sort_order` INTEGER DEFAULT NULL'
    );

    // Remplacement du type MySQL 'mediumtext' par 'TEXT'
    cleanedContent = cleanedContent.replace(/mediumtext/g, 'TEXT');

    // CORRECTION DE LA CONTRAINTE UNIQUE COMPOSITE (UNIQUE KEY -> UNIQUE)
    cleanedContent = cleanedContent.replace(
      /,\s*UNIQUE KEY\s*`[^`]+`\s*\(([^)]+)\)/g,
      ',\n  UNIQUE ($1)'
    );

    // Nettoyage final des lignes vides excessives et des ; superflus
    cleanedContent = cleanedContent.replace(/(\s*\n){2,}/g, '\n\n');
    cleanedContent = cleanedContent.replace(/;(\s*;\s*)/g, ';');

    //  \" devient "
    cleanedContent = cleanedContent.replace(/\\"/g, '"');

    //  \' devient \''
    cleanedContent = cleanedContent.replace(/\\'/g, "\\''");

    // supprime ; si c est le premier caractere
    const separateur = '\n;';
    if (cleanedContent.startsWith(separateur)) {
      cleanedContent = cleanedContent.slice(2);
    }

    return cleanedContent.trim() + '\n\n';;
  }


  function Result2Object(result) {
    var colonnes = result[0]['columns']
    var donnees = result[0]['values']
    var tableObject = donnees.map(ligne =>
      Object.fromEntries(ligne.map((v, i) => [colonnes[i], v]))
    );
    return tableObject
  }


  function basename(path) {
    const idx = path.replace(/\/+$/, '').lastIndexOf('/');
    return idx === -1 ? path : path.slice(idx + 1);
  }

  async function execSql(sqlBlock) {
    var stmts = sqlBlock.split(/;\s*\n/).map(s => s.trim()).filter(Boolean);
    var result

    for (const s of stmts) {
      try {
        result = await executeSql(s + ';');
      } catch (e) {
        console.log("Sql Error : " + s + ";")
        console.warn('stmt failed', e);
      }
    }

    return result

  }

  async function execSql2List(sql, initial_value = {}) {

    var returnList = initial_value

    var result = await executeSql(sql)
    if (result.length > 0) {
      const columns = result[0].columns;
      var values = result[0].values;

      var objectArrayConcise = values.map(row => {
        // 'row' est le tableau de valeurs pour la ligne actuelle
        return columns.reduce((obj, colName, index) => {
          // 'obj' est l'accumulateur (le nouvel objet que nous construisons)
          obj[row[index]] = row[index];
          returnList[row[index]] = row[index] // ajoute l entrée dans returnList
          return '';
        }, {});
      });

      return returnList
    }
  }

  async function ConsoleCount(table) {
    var result = await executeSql("SELECT COUNT(*) FROM " + table);
    console.log("table " + table + ": " + result[0]['values'][0])
  }

  function display_message(msg) {
    display.textContent = msg
    setTimeout(() => {}, 100);
  }


  // On encapsule tout dans une fonction async
  async function handleFile(file) {
    try {
      display_message('{{Ouverture de l\'archive}}')
      const buffer = await file.arrayBuffer();

      display_message('{{Décompression GZIP}}')
      const tarBytes = fflate.gunzipSync(new Uint8Array(buffer));

      display_message('{{Extraction de DB_backup.sql}}')
      const files = parseTar(tarBytes);

      if (!files.length) {
        display_message('{{DB_backup.sql introuvable}}')
        return;
      }

      const fileExtracted = files[0];

      var sqlblob = ''

      display_message('{{Suppression des tables}}')
      var sqlBlock = 'PRAGMA foreign_keys = OFF;\n'
      // sqlblob += sqlBlock;
      try {
        await execSql(sqlBlock)
      } catch (e) {}
      sqlBlock = "DROP TABLE IF EXISTS `" + "history" + "`;\n"
      // sqlblob += sqlBlock;
      try {
        await execSql(sqlBlock)
      } catch (e) {}
      sqlBlock = "DROP TABLE IF EXISTS `" + "historyArch" + "`;\n"
      // sqlblob += sqlBlock;
      try {
        await execSql(sqlBlock)
      } catch (e) {}
      sqlBlock = "DROP TABLE IF EXISTS `" + "cmd" + "`;\n"
      // sqlblob += sqlBlock;
      try {
        await execSql(sqlBlock)
      } catch (e) {}
      sqlBlock = "DROP TABLE IF EXISTS `" + "eqLogic" + "`;\n"
      // sqlblob += sqlBlock;
      try {
        await execSql(sqlBlock)
      } catch (e) {}
      sqlBlock = "DROP TABLE IF EXISTS `" + "object" + "`;\n"
      // sqlblob += sqlBlock;
      try {
        await execSql(sqlBlock)
      } catch (e) {}

      display_message('{{Création des tables}}')
      sqlBlock = cleanMySqlToSqlite(extractSqlBlock(fileExtracted.data, "DROP TABLE IF EXISTS `" + "object" + "`;", "ENGINE="));
      // sqlblob += sqlBlock;
      try {
        await execSql(sqlBlock)
      } catch (e) {}
      sqlBlock = cleanMySqlToSqlite(extractSqlBlock(fileExtracted.data, "DROP TABLE IF EXISTS `" + "eqLogic" + "`;", "ENGINE="));
      // sqlblob += sqlBlock;
      try {
        await execSql(sqlBlock)
      } catch (e) {}
      sqlBlock = cleanMySqlToSqlite(extractSqlBlock(fileExtracted.data, "DROP TABLE IF EXISTS `" + "cmd" + "`;", "ENGINE="));
      // sqlblob += sqlBlock;
      try {
        await execSql(sqlBlock)
      } catch (e) {}
      sqlBlock = "CREATE TABLE `history` (`cmd_id` int(11) NOT NULL, `datetime` datetime NOT NULL, `value`  varchar(127) DEFAULT NULL);\n"
      // sqlblob += sqlBlock;
      try {
        await execSql(sqlBlock)
      } catch (e) {}
      sqlBlock = "CREATE TABLE `historyArch` (`cmd_id` int(11) NOT NULL, `datetime` datetime NOT NULL, `value`  varchar(127) DEFAULT NULL);\n"
      // sqlblob += sqlBlock;
      try {
        await execSql(sqlBlock)
      } catch (e) {}

      display_message('{{Chargement de la table objet}}')
      sqlBlock = cleanMySqlToSqlite(extractSqlBlock(fileExtracted.data, "/*!40000 ALTER TABLE `" + "object" + "` DISABLE KEYS */;", "/*!40000 ALTER TABLE `" + "object" + "` ENABLE KEYS */;"));
      // sqlblob += sqlBlock;
      try {
        await execSql(sqlBlock)
      } catch (e) {}
      try {
        await ConsoleCount('object')
      } catch (e) {}
      display_message('{{Chargement de la table eqLogic}}')
      sqlBlock = cleanMySqlToSqlite(extractSqlBlock(fileExtracted.data, "/*!40000 ALTER TABLE `" + "eqLogic" + "` DISABLE KEYS */;", "/*!40000 ALTER TABLE `" + "eqLogic" + "` ENABLE KEYS */;"));
      // sqlblob += sqlBlock;
      try {
        await execSql(sqlBlock)
      } catch (e) {}
      try {
        await ConsoleCount('eqLogic')
      } catch (e) {}
      display_message('{{Chargement de la table cmd}}')
      sqlBlock = cleanMySqlToSqlite(extractSqlBlock(fileExtracted.data, "/*!40000 ALTER TABLE `" + "cmd" + "` DISABLE KEYS */;", "/*!40000 ALTER TABLE `" + "cmd" + "` ENABLE KEYS */;"));
      // sqlblob += sqlBlock;
      try {
        await execSql(sqlBlock)
      } catch (e) {}
      try {
        await ConsoleCount('cmd')
      } catch (e) {}
      display_message('{{Chargement de la table history}}')
      sqlBlock = cleanMySqlToSqlite(extractSqlBlock(fileExtracted.data, "/*!40000 ALTER TABLE `" + "history" + "` DISABLE KEYS */;", "/*!40000 ALTER TABLE `" + "history" + "` ENABLE KEYS */;"));
      // sqlblob += sqlBlock;
      try {
        await execSql(sqlBlock)
      } catch (e) {}
      try {
        await ConsoleCount('history')
      } catch (e) {}
      display_message('{{Chargement de la table historyArch}}')
      sqlBlock = cleanMySqlToSqlite(extractSqlBlock(fileExtracted.data, "/*!40000 ALTER TABLE `" + "historyArch" + "` DISABLE KEYS */;", "/*!40000 ALTER TABLE `" + "historyArch" + "` ENABLE KEYS */;"));
      // sqlblob += sqlBlock;
      try {
        await execSql(sqlBlock)
      } catch (e) {}
      try {
        await ConsoleCount('historyArch')
      } catch (e) {}

      // téléchargement du fichier sql pour debug
      if (sqlblob != '') {
        var blob = new Blob([sqlblob], {
          type: "text/plain"
        });
        saveAs(blob, "archive_sql_" + formaterDateActuelle() + ".sql");
      }

      display_message('{{Préparation de l\'affichage des données chargées}}')

      var sql = ''
      sql = "select cmd_id as cmd_id, eqLogic.eqType_name as plugin, object.name as object_name, eqLogic.name as eqLogic_name, cmd.name as cmd_name, cmd.subType as subType,sum(hist.history_count) as history_count, sum(hist.historyArch_count) as historyArch_count, sum(hist.historyAll_count) as historyAll_count, min(hist.oldest) as history_oldest, max(hist.newest) as history_newest "
      sql += "from ( "
      sql += "SELECT cmd_id, count(*) as history_count, 0 as historyArch_count, count(*) as historyAll_count, min(datetime) as oldest, max(datetime) as newest from history group by cmd_id "
      sql += "union "
      sql += "SELECT cmd_id, 0 as history_count, count(*) as historyArch_count, count(*) as historyAll_count, min(datetime) as oldest, max(datetime) as newest from historyArch group by cmd_id) "
      sql += "as hist "
      sql += "left join cmd on hist.cmd_id = cmd.id "
      sql += "left join eqLogic on eqLogic.id = cmd.eqLogic_id "
      sql += "left join object on object.id = eqLogic.object_id "
      sql += "group by cmd_id "
      sql += "order by plugin, object.name, eqlogic.name, cmd.name "

      var result
      try {
        result = await execSql(sql)
      } catch (e) {}
      var tableData = Result2Object(result)
      sql = " select distinct eqLogic.eqType_name "
      sql += "from "
      sql += "(SELECT cmd_id from history  union SELECT cmd_id from historyArch ) as hist "
      sql += "join cmd on hist.cmd_id = cmd.id "
      sql += "join eqLogic on eqLogic.id = cmd.eqLogic_id "
      sql += "order by eqLogic.eqType_name"

      var plugins_list
      try {
        plugins_list = execSql2List(sql, {
          "": '{{Tous}}'
        })
      } catch (e) {}

      var column = table_restore.getColumn("plugin");
      column.updateDefinition({
        headerFilterParams: {
          values: plugins_list
        }
      });

      sql = " select distinct object.name "
      sql += "from "
      sql += "(SELECT cmd_id from history  union SELECT cmd_id from historyArch ) as hist "
      sql += "join cmd on hist.cmd_id = cmd.id "
      sql += "join eqLogic on eqLogic.id = cmd.eqLogic_id "
      sql += "join object on object.id = eqLogic.object_id "
      sql += "order by object.name"

      var objects_list
      try {
        objects_list = execSql2List(sql, {
          "": '{{Tous}}'
        })
      } catch (e) {}

      var column = table_restore.getColumn("object_name");
      column.updateDefinition({
        headerFilterParams: {
          values: objects_list
        }
      });

      var column = table_restore.getColumn("subType");
      column.updateDefinition({
        headerFilterParams: {
          values: subType_list
        }
      });
      display_message('{{Données extraites}}')

      table_restore.setData(tableData)


      display_message('{{Chargement de l\'archive terminé}}')

    } catch (err) {
      console.error(err);
      display_message('{{Erreur lors du chargement}}' + ' ' + err.message)
    }
  }

  // Événement sur le input
  document.getElementById("file-input").addEventListener("change", function(e) {

    const file = e.target.files[0];
    if (file) handleFile(file); // on appelle la fonction async
  });


  function convertToHTML(parsedData) {
    const data = parsedData.data;
    const headers = parsedData.meta.fields;

    let html = '<table border="1" style="border-collapse: collapse; width: 100%;">';

    // En-tête
    html += '<tr style="background: #eee;">';
    headers.forEach(h => html += `<th style="padding: 8px;">${h}</th>`);
    html += '</tr>';

    // Lignes de données
    data.forEach(row => {
      html += '<tr>';
      headers.forEach(h => html += `<td style="padding: 8px;">${row[h]}</td>`);
      html += '</tr>';
    });

    html += '</table>';
    return html;
  }

  async function extract_history(_in_clause, format = 'xlsx') {

    var sql = "select cmd_id,eqLogic.eqType_name as plugin,COALESCE(object.name,'Aucun') as object_name,eqLogic.name as eqLogic_name,cmd.name as cmd_name,cmd.subType as subType,datetime,hist.value as value, arch from ( "
    sql += "SELECT cmd_id,datetime,value,'0' as arch from history where cmd_id IN " + _in_clause + " "
    sql += "union all "
    sql += "SELECT cmd_id,datetime,value,'1' as arch from historyArch where cmd_id IN " + _in_clause + " "
    sql += ") as hist  "
    sql += "left join "
    sql += "cmd on cmd.id = hist.cmd_id "
    sql += "Left JOIN  "
    sql += "eqLogic ON cmd.eqLogic_id = eqLogic.id   "
    sql += "Left JOIN "
    sql += "object On eqLogic.object_id = object.id "
    sql += "order by object_name,eqLogic_name,cmd_name,datetime desc "
    var result
    try {
      result = await execSql(sql)
    } catch (e) {}

    if (format == '')
      return result

    var tableData = Result2Object(result)

    if (format == 'object')
      return tableData

    if (format == 'json') {
      const tableJSON = JSON.stringify(tableData, null, 2);
      const blob = new Blob([tableJSON], {
        type: 'application/json'
      })
      saveAs(blob, "archive_data_" + formaterDateActuelle() + ".json");
      return
    }

    if (format == 'csv') {
      var csv = Papa.unparse(tableData);
      const blob = new Blob([csv], {
        type: 'text/csv'
      })
      saveAs(blob, "archive_data_" + formaterDateActuelle() + ".csv");
      return
    }

    if (format == 'html') {
      var csv = Papa.unparse(tableData);
      var results = Papa.parse(csv, {
        header: true, // Utilise la première ligne comme clés d'objets
        skipEmptyLines: true
      });
      const tableHTML = convertToHTML(results);
      const blob = new Blob([tableHTML], {
        type: 'text/html'
      })
      saveAs(blob, "archive_data_" + formaterDateActuelle() + ".html");
      return
    }

    if (format == 'xlsx') {
      const worksheet = XLSX.utils.json_to_sheet(tableData);
      const workbook = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(workbook, worksheet, "archive_data");

      const excelData = XLSX.write(workbook, {
        bookType: 'xlsx',
        type: 'array'
      });

      const blob = new Blob([excelData], {
        type: 'application/octet-stream'
      })
      saveAs(blob, "archive_data_" + formaterDateActuelle() + ".xlsx");
    }

  }

  document.getElementById('bt_restore_archiData').addEventListener('click', function(event) {
    event.preventDefault();

    var selectedRows = table_restore.getSelectedRows();
    if (count(selectedRows) == 0) {
      jeeDialog.alert({
        title: '{{Restore}}',
        message: '{{Aucune ligne sélectionnée}}',
        callback: function(result) {}
      });
      return
    }

    var cmd_ids = ''
    selectedRows.forEach(function(row) {
      var rowData = row.getData();
      if (cmd_ids != '')
        cmd_ids += ','
      cmd_ids += rowData.cmd_id
    })
    var in_clause = '(' + cmd_ids + ")"

    var tableData = extract_history(in_clause, ExportFormat)

  });

  document.getElementById('bt_restore_Data').addEventListener('click', function(event) {
    event.preventDefault();

    var selectedRows = table_restore.getSelectedRows();
    if (selectedRows.length == 0) {
      jeeDialog.alert({
        title: '{{Restore}}',
        message: '{{Aucune ligne sélectionnée}}',
        callback: function(result) {}
      });
      return
    }


    var cmd_ids = ''
    selectedRows.forEach(function(row) {
      var rowData = row.getData();
      if (cmd_ids != '')
        cmd_ids += ','
      cmd_ids += rowData.cmd_id
    })
    var in_clause = '(' + cmd_ids + ")"

    open_history_data(in_clause)

  });
</script>
<!-- Inclusion du fichier javascript du plugin (dossier, nom_du_fichier, extension_du_fichier, id_du_plugin) -->
<?php include_file('desktop', 'archiplus', 'js', 'archiplus'); ?>