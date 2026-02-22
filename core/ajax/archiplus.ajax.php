<?php

// Last Modified : 2026/02/22 18:22:24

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

try {
    require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';
    include_file('core', 'authentification', 'php');

    if (!isConnect('admin')) {
        throw new Exception(__('401 - Accès non autorisé', __FILE__));
    }

    ajax::init();

    if (init('action') == 'history_stats') {
        $result = archiplus::history_stats(init('cmd_id'), init('onlyHistorized'));
        ajax::success($result);
    }

    if (init('action') == 'get_info') {
        $result = archiplus::all_history_cmds(init('cmd_id'));
        ajax::success($result);
    }

    if (init('action') == 'archive') {
        $result = archiplus::archive(init('cmd_id'));
        ajax::success($result);
    }

    if (init('action') == 'historyArch2history') {
        $result = archiplus::historyArch2history(init('cmd_id'));
        ajax::success($result);
    }

    if (init('action') == 'log_updates') {
        archiplus::log_updates(init('updates'));
        ajax::success();
    }

    if (init('action') == 'History_purge') {
        archiplus::History_purge(init('id'), init('date'));
        ajax::success();
    }

    if (init('action') == 'updateHistory') {
        archiplus::histoUpdate(init('id'), init('datetime'), init('value'), init('Arch'));
        ajax::success();
    }


    if (init('action') == 'enable_cron') {
        archiplus::enable_cron(init('enable'));
        ajax::success();
    }

    if (init('action') == 'histoImport') {
        archiplus::histoImport(init('histoImport'));
        ajax::success();
    }


    if (init('action') == 'histoDelete') {
        archiplus::histoDelete(init('histoDelete'));
        ajax::success();
    }

    throw new Exception(__('Aucune méthode correspondante à', __FILE__) . ' : ' . init('action'));
    /*     * *********Catch exeption*************** */
} catch (Exception $e) {
    ajax::error(displayException($e), $e->getCode());
}
