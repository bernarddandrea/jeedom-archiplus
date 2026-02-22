<?php

// Last Modified : 2026/02/22 18:29:05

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



function archiplus_remove()
{

    // supprime les entrees dans le datastore
    $key = 'archiplus';
    $values = array(
        'key' => $key
    );
    $sql = 'delete FROM dataStore WHERE `key`=:key ';
    DB::Prepare($sql, $values, DB::FETCH_TYPE_ROW);
    
}
