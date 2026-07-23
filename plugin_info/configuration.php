<?php

// Last Modified : 2026/04/06 11:43:57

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

require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';
include_file('core', 'authentification', 'php');
if (!isConnect()) {
  include_file('desktop', '404', 'php');
  die();
}
?>
<form class="form-horizontal">
  <fieldset>
    <div class=" form-group">
      <label class="col-sm-3 control-label">{{Activer l'archivage par archiplus}}</label>
      <div class="col-sm-3">
        <select style="width: 150px;" id="sel_ActivateArchiplus" class="configKey form-control" data-l1key="ActivateArchiplus">
          <option value="">{{Non}}</option>
          <option value="1">{{Oui}}</option>
        </select>
      </div>
    </div>

    <div class=" form-group">
      <label class="col-sm-3 control-label">{{Supprimer historique des commandes orphelines}}</label>
      <div class="col-sm-3">
        <select style="width: 150px;" id="sel_Delete_Orpheans" class="configKey form-control" data-l1key="Delete_Orpheans">
          <option value="">{{Non}}</option>
          <option value="1">{{Oui}}</option>
        </select>
      </div>
    </div>

    <div class=" form-group">
      <label class="col-sm-3 control-label">{{Ne pas copier history vers historyArch si il n'y a pas de lissage}}</label>
      <div class="col-sm-3">
        <select style="width: 150px;" id="sel_history2historyArch_only_smooth" class="configKey form-control" data-l1key="history2historyArch_only_smooth">
          <option value="">{{Non}}</option>
          <option value="1">{{Oui}}</option>
        </select>
      </div>
    </div>

    <div class=" form-group">
      <label class="col-sm-3 control-label">{{Format export}}</label>
      <div class="col-sm-3">
        <select style="width: 150px;" id="sel_ExportFormat" class="configKey form-control" data-l1key="ExportFormat">
          <option value="">{{Excel}}</option>
          <option value="csv">{{CSV}}</option>
          <option value="json">{{JSON}}</option>
          <option value="html">{{HTML}}</option>
        </select>
      </div>
    </div>

    <div class=" form-group">
      <label class="col-sm-3 control-label">{{Cadrage}}</label>
      <div class="col-sm-3">
        <select style="width: 150px;" id="sel_ExportFormat" class="configKey form-control" data-l1key="historyArchiveTimeLimit">
          <option value="">{{Aucun}}</option>
          <option value="H:i:00">{{la dernière minute}}</option>
          <option value="H:00:00">{{la dernière heure}}</option>
          <option value="00:00:00">{{le dernier jour}}</option>
        </select>
      </div>
    </div>

  </fieldset>
</form>
<script>
  document.getElementById('bt_savePluginConfig').addEventListener('click', function(event) {
    event.preventDefault();

    const selectElement = document.getElementById('sel_ActivateArchiplus');
    const selectedValue = selectElement.value;
    var paramsAJAX = {
      url: 'plugins/archiplus/core/ajax/archiplus.ajax.php',
      data: {
        action: 'enable_cron',
        enable: selectedValue
      },
      dataType: 'json',
      success: function(data) {},
      error: function(request, status, error) {
        handleAjaxError(request, status, error);
      }
    }
    domUtils.ajax(paramsAJAX);

  });
</script>
