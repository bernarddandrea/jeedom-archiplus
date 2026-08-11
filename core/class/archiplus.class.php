<?php
// Last Modified : 2026/08/11 08:20:20

require_once __DIR__  . '/../../../../core/php/core.inc.php';


class archiplus extends history
{

    public static function archive($_cmd_id = '')
    {

        $_cmd_id = str_replace("#", "", $_cmd_id);

        // Vérifie que l'archivage de jeedom n est pas activé
        $cron_archive = cron::byClassAndFunction('history', 'archive');
        if (is_object($cron_archive)) {
            if ($cron_archive->getEnable() == '1') {
                log::add('archiplus', 'error', __('Veuillez désactiver le cron de l\'archivage standard de jeedom', __FILE__));
                return;
            }
        }

        global $JEEDOM_INTERNAL_CONFIG;
        log::add('archiplus', 'info', '-');
        log::add('archiplus', 'info', (($_cmd_id != '') ? '- ' . $_cmd_id . ' - ' : '') . __('Lancement de archiplus::archive', __FILE__));


        if (config::byKey('historyArchivePackage') < 1) {
            config::save('historyArchivePackage', 1);
        }
        if (config::byKey('historyArchiveTime') < 2) {
            config::save('historyArchiveTime', 2);
        }
        if (config::byKey('historyArchivePackage') >= config::byKey('historyArchiveTime')) {
            config::save('historyArchivePackage', config::byKey('historyArchiveTime') - 1);
        }
        if (config::byKey('historyArchivePackage') >= config::byKey('historyArchiveTime')) {
            config::save('historyArchivePackage', config::byKey('historyArchiveTime') - 1);
        }

        log::add('archiplus', 'info', (($_cmd_id != '') ? '- ' . $_cmd_id . ' - ' : '') . __('Parametres généraux:', __FILE__)  . ' historyPurge --> ' . config::byKey('historyPurge')  . ' - historyArchiveTime --> ' . config::byKey('historyArchiveTime') . ' heure(s) - historyArchiveTimeLimit --> ' . config::byKey('historyArchiveTimeLimit', 'archiplus', 'H:i:s')  . '- historyArchivePackage  --> ' . config::byKey('historyArchivePackage') . ' heure(s)' . ' - history2historyArch_only_smooth --> ' . config::byKey('history2historyArch_only_smooth', 'archiplus', '0'));

        // =====================================================================================================================================================================
        // extrait toutes les commandes INFO + toutes les commandes qui ont un historique même les type action et celles qui ne sont pas définies dans la base de données
        // =====================================================================================================================================================================
        $sql = "
select  distinct hist.cmd_id from (
SELECT distinct cmd_id from history
union
SELECT distinct cmd_id from historyArch
union
SELECT distinct id as cmd_id from cmd where type='info') as hist ";
        if ($_cmd_id != '')
            $sql .= " where  hist.cmd_id=:cmd_id  ";
        $sql .= "order by cmd_id";
        $values = array();
        if ($_cmd_id != '')
            $values = array('cmd_id' => $_cmd_id);
        $result_cmd_id =  DB::Prepare($sql, $values, DB::FETCH_TYPE_ALL, PDO::FETCH_ASSOC);

        // ===================================
        // boucle sur les commandes trouvées
        // ===================================

        foreach ($result_cmd_id as $hist_cmd) {
            try {
                $cmd_id = $hist_cmd['cmd_id'];

                // vérifie que la commande existe (il est possible qu'elle n'existe pas si un historique a été chargé avec un mauvais id de commande)
                // on conserve l'historique selon le parametre Delete_Orpheans
                $cmd = cmd::byId($cmd_id);
                if (!$cmd) {
                    log::add('archiplus', 'warning', '- ' . $cmd_id . ' - ' . __('Commande non trouvée', __FILE__));
                    if (config::byKey('Delete_Orpheans', '') == '1') {

                        log::add('archiplus', 'warning', '- ' . $cmd_id . ' - ' . __('Suppression de l historique comme demandé dans la configuration du plugin', __FILE__));
                        $sql = 'DELETE FROM history WHERE cmd_id=:cmd_id';
                        DB::Prepare($sql, $values, DB::FETCH_TYPE_ROW);
                        $sql = 'DELETE FROM historyArch WHERE cmd_id=:cmd_id';
                        DB::Prepare($sql, $values, DB::FETCH_TYPE_ROW);
                        archiplus::history_stats($cmd_id);
                    }
                    continue;
                }

                // ==================================================================================================
                // suppression des historiques pour les commandes de type action (après changement de type) 
                // ou si la commande est passée de historisée à non historisée
                // ==================================================================================================
                $stat = archiplus::history_stats($cmd_id, false, false, false);
                if (isset($stat[0]['historyAll_count']) && $stat[0]['historyAll_count'] > 0) {
                    if ($cmd->getType() != 'info' || $cmd->getIsHistorized() != 1) {
                        log::add('archiplus', 'info', '- ' . $cmd_id . ' - ' .  $cmd->getHumanName() . ' - ' .  __('Suppression de l historique car commande non historisée ou type différent de action', __FILE__));
                        $values = array(
                            'cmd_id' => $cmd_id
                        );
                        $sql = 'DELETE FROM history WHERE cmd_id=:cmd_id';
                        DB::Prepare($sql, $values, DB::FETCH_TYPE_ROW);
                        $sql = 'DELETE FROM historyArch WHERE cmd_id=:cmd_id';
                        DB::Prepare($sql, $values, DB::FETCH_TYPE_ROW);
                        archiplus::history_stats($cmd_id);
                    }
                }

                // ================================================================
                // on ne traite pas les commandes de type action ou non historisées
                // ================================================================
                if ($cmd->getIsHistorized() == false || $cmd->getType() != 'info')
                    continue;

                log::add('archiplus', 'info', '-');
                log::add('archiplus', 'info', '- ' . $cmd_id . ' - ' . __('Archivage de ', __FILE__)  . $cmd->getHumanName());

                // ==================================================================================================
                // CALCUL DE LA DATE DE PURGE ET DATE A PARTIR DE LAQUELLE ON TRANSFERT DE history VERS historyArch
                // ==================================================================================================
                // délai avant archivage en heures
                $historyArchiveTime = trim($cmd->getConfiguration('historyArchiveTime', config::byKey('historyArchiveTime')));
                if ($historyArchiveTime == '' || is_numeric($historyArchiveTime) == false)
                    $historyArchiveTime = 2;
                if ($historyArchiveTime < 0)
                    $historyArchiveTime = 2;

                $historyArchiveTimeLimit = trim($cmd->getConfiguration('historyArchiveTimeLimit', config::byKey('historyArchiveTimeLimit', 'archiplus', 'H:i:s')));
                $archiveDatetime = date('Y-m-d ' . $historyArchiveTimeLimit, strtotime('- ' . $historyArchiveTime . ' hours'));

                // dans le cas d'un regroupement, calcule la date de fin pour tomber sur une période entière
                $historyArchivePackage = '';

                if ($JEEDOM_INTERNAL_CONFIG['cmd']['type']['info']['subtype'][$cmd->getSubType()]['isHistorized']['canBeSmooth'] && $cmd->getConfiguration('historizeMode', 'avg') != 'none') {
                    $historyArchivePackage = trim($cmd->getConfiguration('historyArchivePackage', config::byKey('historyArchivePackage')));
                    if ($historyArchivePackage == '' || is_numeric($historyArchivePackage) == false)
                        $historyArchivePackage = 1;
                    if ($historyArchivePackage < 0)
                        $historyArchivePackage = 1;
                    $historyArchivePackage = round($historyArchivePackage * 60, 0); // on passe en minutes
                    $archiveDatetimeTimestamp = strtotime($archiveDatetime . 'Z'); // on doit se caler sur le temps UTC pour éviter les décallage dus au fuseaux horaires
                    $archiveDatetimeTimestamp = (intval($archiveDatetimeTimestamp / ($historyArchivePackage * 60)) * $historyArchivePackage * 60);  // on se cale sur une fin de période
                    $archiveDatetime = gmdate('Y-m-d ' . $historyArchiveTimeLimit, $archiveDatetimeTimestamp);
                }

                $purgeTime = false;
                if ($cmd->getConfiguration('historyPurge', '') != 'never') {
                    if ($cmd->getConfiguration('historyPurge', '') != '') {
                        $purgeTime = date('Y-m-d ' . $historyArchiveTimeLimit, strtotime($cmd->getConfiguration('historyPurge', '')));
                    } else if (config::byKey('historyPurge') != '' && config::byKey('historyPurge') != 'never') {
                        $purgeTime = date('Y-m-d ' . $historyArchiveTimeLimit, strtotime(config::byKey('historyPurge')));
                    }

                    if ($archiveDatetime < $purgeTime)
                        $purgeTime = $archiveDatetime;
                }

                $round = $cmd->getConfiguration('historizeArchRound', 'historizeRound');
                $round = (is_numeric($round)) ? intval($round) : 2;
                if ($round < 0 || $round > 12) {
                    $round = 2;
                }

                log::add('archiplus', 'info', '- ' . $cmd_id . ' - ' . __('Parametres', __FILE__)   . ': historyArchiveTime --> ' . $historyArchiveTime . ' heure(s)  - historyArchiveTimeLimit --> ' . str_replace(':i:', '_i_', $historyArchiveTimeLimit) . ' - archiveDatetime --> ' . $archiveDatetime);
                log::add('archiplus', 'info', '- ' . $cmd_id . ' - ' .   __('Parametres', __FILE__)  . ': historyPurge --> ' . $cmd->getConfiguration('historyPurge', config::byKey('historyPurge')) . ' - historyArchiveTimeLimit --> ' . str_replace(':i:', '_i_', $historyArchiveTimeLimit) .  ' - archiveDatetime --> ' . $archiveDatetime . ' - purgeTime --> ' .  $purgeTime . ' - Round --> ' . $round);
                if ($JEEDOM_INTERNAL_CONFIG['cmd']['type']['info']['subtype'][$cmd->getSubType()]['isHistorized']['canBeSmooth'])
                    log::add('archiplus', 'info', '- ' . $cmd_id . ' - ' .   __('Parametres', __FILE__)  .  ': historizeMode --> ' .  $cmd->getConfiguration('historizeMode', 'avg')  . ($cmd->getConfiguration('historizeMode', 'avg') == 'none' ? '' : ' - historyArchivePackage --> ' . $historyArchivePackage . ' ' . __('minutes', __FILE__)));

                // ======================================
                // SUPPRESSION DES VALEURS NULLES
                // ======================================
                log::add('archiplus', 'info', '- ' . $cmd_id . ' - ' . __('Suppression des valeurs nulles si il y en a', __FILE__));
                $values = array('cmd_id' => $cmd_id);
                $sql = 'DELETE FROM history WHERE `value` IS NULL';
                $sql .= ' and cmd_id=:cmd_id';
                DB::Prepare($sql, $values);
                $sql = 'DELETE FROM historyArch WHERE `value` IS NULL';
                $sql .= ' and cmd_id=:cmd_id';
                DB::Prepare($sql, $values);

                $stat = archiplus::history_stats($cmd_id); //met à jour les stats avant le processus complet d'archivage

                // =================================================================
                // PURGE DES ENTREES DANS history et historyArch JUSQUE $purgeTime
                // =================================================================
                if ($purgeTime !== false) {
                    if (!isset($stat[0]['historyAll_count']) || $stat[0]['historyAll_count'] == 0) {
                        log::add('archiplus', 'info', '- ' . $cmd_id . ' - ' . __('Pas d\'historique à purger', __FILE__));
                    } else {
                        $values = array(
                            'cmd_id' => $cmd->getId(),
                            'datetime' => $purgeTime,
                        );
                        $sql = 'DELETE FROM historyArch WHERE cmd_id=:cmd_id AND `datetime` < :datetime';
                        DB::Prepare($sql, $values, DB::FETCH_TYPE_ROW);
                        $historyArch_deleted = self::row_count();
                        $sql = 'DELETE FROM history WHERE cmd_id=:cmd_id AND `datetime` < :datetime';
                        DB::Prepare($sql, $values, DB::FETCH_TYPE_ROW);
                        $history_deleted = self::row_count();
                        log::add('archiplus', 'info', '- ' . $cmd_id . ' - ' . __('Purge l historique jusque', __FILE__)   . ' ' . $purgeTime . ' ' . __('Suppression', __FILE__)    . ' history: ' . $history_deleted . ' historyArch: ' . $historyArch_deleted);
                    }
                } else {
                    log::add('archiplus', 'info', '- ' . $cmd_id . ' - ' . __('Pas de purge définie', __FILE__));
                }

                // =====================================================================
                // AJOUT D UNE ENTREE SI PAS D HISTORIQUE ET HistoryKeepLastValue=true
                // =====================================================================
                $stat = archiplus::history_stats($cmd_id); //met à jour les stats après la purge
                if (!isset($stat[0]['historyAll_count']) || $stat[0]['historyAll_count'] == 0) {
                    if ($cmd->getConfiguration('HistoryKeepLastValue') == '1') {
                        if ($cmd->getValueDate() != '') {
                            $cmd->addHistoryValue($cmd->execCmd(), $cmd->getValueDate());
                            log::add('archiplus', 'info', '- ' . $cmd_id . ' - ' . __('Ajout d\'une entrée dans l\'historique pour', __FILE__) . ' ' . $cmd->getHumanName() . ' : '  . $cmd->execCmd() . '  - '  . $cmd->getValueDate());
                        }
                    }
                    log::add('archiplus', 'info', '- ' . $cmd_id . ' - ' . __('Pas d\'historique à traiter', __FILE__));
                    continue;
                }
                // ===============================================================
                // TRANSFERT DE history VERS historyArch JUSQU'A $archiveDatetime
                // ===============================================================
                $delete_history = true;
                if (!$JEEDOM_INTERNAL_CONFIG['cmd']['type']['info']['subtype'][$cmd->getSubType()]['isHistorized']['canBeSmooth'] || $cmd->getConfiguration('historizeMode', 'avg') == 'none') {
                    // --------------
                    // PAS DE LISSAGE
                    // --------------
                    if (config::byKey('history2historyArch_only_smooth', 'archiplus', '0') == '1') {
                        $delete_history = false;
                        log::add('archiplus', 'info', '- ' . $cmd_id . ' - ' . __('Pas de lissage et pas de transfert de history vers historyArch', __FILE__));
                    } else {
                        log::add('archiplus', 'info', '- ' . $cmd_id . ' - ' . __('Pas de lissage : transfert de history vers historyArch jusqu au ', __FILE__)  . ' ' . $archiveDatetime);
                        $values = array(
                            'cmd_id' => $cmd_id,
                            'archiveTime' => $archiveDatetime
                        );
                        $sql = 'SELECT ' . DB::buildField(__CLASS__) . '
                    FROM history
                    WHERE `datetime` < :archiveTime
                    AND cmd_id=:cmd_id 
                    AND `value` IS NOT NULL
                    ORDER BY `datetime` ASC';
                        $history = DB::Prepare($sql, $values, DB::FETCH_TYPE_ALL, PDO::FETCH_CLASS, __CLASS__);
                        $countHistory = count($history);

                        if ($countHistory > 0) {
                            if ($cmd->getConfiguration('historizeMode', 'avg') == 'none') {  // pas de lissage (valeur numerique)
                                for ($i = 0; $i < $countHistory; $i++) {
                                    $history[$i]->setTableName('historyArch');
                                    if (is_numeric($history[$i]->getValue()))
                                        $history[$i]->setValue(round($history[$i]->getValue(), $round));
                                    $history[$i]->save();
                                }
                            } else { // élimine les valeurs qui se répétent
                                if ($countHistory > 1) {
                                    for ($i = 1; $i < $countHistory; $i++) {
                                        if ($history[$i]->getValue() != $history[$i - 1]->getValue()) {
                                            $history[$i]->setTableName('historyArch');
                                            if (is_numeric($history[$i]->getValue()))
                                                $history[$i]->setValue(round($history[$i]->getValue(), $round));
                                            $history[$i]->save();
                                        }
                                    }
                                }
                                // sauvegarde dans tous les cas la premiere entree
                                $i = 0;
                                $history[$i]->setTableName('historyArch');
                                if (is_numeric($history[$i]->getValue()))
                                    $history[$i]->setValue(round($history[$i]->getValue(), $round));
                                $history[$i]->save();
                            }
                        }
                    }
                } else {
                    // --------------------------
                    // LISSAGE ( avg, min ou max)
                    // --------------------------
                    $mode = $cmd->getConfiguration('historizeMode', 'avg');
                    if (!in_array($mode, array('avg', 'min', 'max'))) {
                        $mode = 'avg';
                    }
                    $SmoothTemporal = $cmd->getConfiguration('SmoothTemporal', '0');

                    log::add('archiplus', 'info', '- ' . $cmd_id . ' - ' . __('Lissage ', __FILE__) . ' ' . $mode . ($SmoothTemporal == '1' ? ' ' . __('(avec pondération)', __FILE__) : '') . ' : ' . __('transfert de history vers historyArch avec regroupement jusqu au', __FILE__)  . ' ' . $archiveDatetime . ' ' . __('par intervalles de', __FILE__)  . ' ' . $historyArchivePackage . ' ' . __('minutes', __FILE__));

                    $values = array(
                        'cmd_id' => $cmd_id,
                        'archivePackage' => $historyArchivePackage * 60, //  passé en minute
                        'archiveTime' => $archiveDatetime
                    );

                    if ($SmoothTemporal != '1') {
                        // --------------------------
                        // Lissage standard de jeedom
                        // --------------------------

                        $sql = "SET time_zone = '+00:00';"; // on doit se caler sur la date UTC pour éviter les décalages dus aux fuseaux horaires et date été/hiver
                        $sql .= 'REPLACE INTO historyArch(cmd_id,`datetime`,value) 
                    SELECT cmd_id,FROM_UNIXTIME((UNIX_TIMESTAMP(`datetime`) DIV :archivePackage ' . ') * :archivePackage),' . ' round(' . $mode . '(value),' . $round . ') as value
                FROM history
                WHERE `datetime` < :archiveTime
                AND cmd_id=:cmd_id
                AND `value` IS NOT NULL
                GROUP BY cmd_id,UNIX_TIMESTAMP(`datetime`) DIV :archivePackage';
                        try {
                            DB::Prepare($sql, $values, DB::FETCH_TYPE_ROW);
                        } catch (Exception $e) {
                            log::add('archiplus', 'error', __('Erreur l\'archivage des historiques :', __FILE__) . ' ' . json_encode($values) . '  => ' . $e->getMessage());
                            continue;
                        }
                    } else {
                        // ------------------------------------
                        // Lissage avec  ponderation temporelle
                        // ------------------------------------

                        $sql = "SET time_zone = '+00:00'"; // on doit se caler sur la date UTC pour éviter les décalages dus aux fuseaux horaires et date été/hiver
                        DB::Prepare($sql, array(), DB::FETCH_TYPE_ROW);

                        //découpage selon l intervalle demandé
                        $sql = '
                    SELECT cmd_id,FROM_UNIXTIME((UNIX_TIMESTAMP(`datetime`) DIV :archivePackage ) * :archivePackage , "%Y-%m-%d %H:%i:%s") as datetime
                FROM history
                WHERE `datetime` < :archiveTime
                AND cmd_id=:cmd_id
                AND `value` IS NOT NULL
                GROUP BY cmd_id,UNIX_TIMESTAMP(`datetime`) DIV :archivePackage
                order by datetime';

                        $result_entry =  DB::Prepare($sql, $values, DB::FETCH_TYPE_ALL, PDO::FETCH_ASSOC);

                        // boucle sur les périodes trouvées et met à jour la valeur
                        foreach ($result_entry as $hist_entry) {
                            $startTime = $hist_entry['datetime'];
                            $endTime = strtotime($startTime) + ($historyArchivePackage * 60) - 1;
                            $endTime = date("Y-m-d H:i:s", strtotime($startTime) + ($historyArchivePackage * 60));
                            $TemporalValue = round(archiplus::getTemporalValue($hist_entry['cmd_id'], $startTime, $endTime, $mode), $round);

                            // insere l entree dans historyArch
                            $values = array(
                                'cmd_id' => $cmd_id,
                                'datetime' => $startTime,
                                'value' => $TemporalValue
                            );
                            $sql = 'REPLACE INTO `historyArch` (`cmd_id`,`datetime`,`value`) values(:cmd_id,:datetime,:value)';
                            DB::Prepare($sql, $values, DB::FETCH_TYPE_ROW);
                        }

                        // ajoute dans l historique la valeur de la fin de la dernière période afin de la prendre comme valeur de départ lors du prochain archivage 
                        // recherche si il y a dèjà une valeur enregistrée pour la fin de la période
                        $values = array(
                            'cmd_id' => $cmd_id,
                            'datetime' => $archiveDatetime,
                        );

                        $sql = 'SELECT * 
                            FROM history
                            WHERE cmd_id=:cmd_id
                            AND `datetime`<=:datetime
                            order by datetime desc
                            limit 1';
                        $result = DB::Prepare($sql, $values, DB::FETCH_TYPE_ALL, PDO::FETCH_ASSOC);

                        if (count($result) == 1) {
                            // recupere la valeur dernière valeur
                            $lastHistoryValue = $result[0]['value'];
                            // et l'insère dans history
                            $values = array(
                                'cmd_id' => $cmd_id,
                                'datetime' => $archiveDatetime,
                                'value' => $lastHistoryValue
                            );
                            $sql = 'REPLACE INTO `history` (`cmd_id`,`datetime`,`value`) values(:cmd_id,:datetime,:value)';
                            DB::Prepare($sql, $values, DB::FETCH_TYPE_ROW);
                        }
                    }
                }

                // ===========================================================================
                // SUPPRESSION DES ENREGISTREMENTS TRANSFERES DE history VERS historyArch
                // ===========================================================================
                if ($delete_history == true) {
                    $values = array(
                        'cmd_id' => $cmd_id,
                        'archiveTime' => $archiveDatetime
                    );
                    $sql = 'DELETE FROM history
                WHERE `datetime` < :archiveTime
                AND cmd_id=:cmd_id';
                    DB::Prepare($sql, $values, DB::FETCH_TYPE_ROW);

                    archiplus::history_stats($cmd_id);
                }
                // ===========================================================================
                // SUPPRESSION DANS historyArch DES VALEURS CONSECUTIVES IDENTIQUES 
                // ===========================================================================
                if ($cmd->getConfiguration('historyArchNoDuplicate', '0') == '1') {
                    log::add('archiplus', 'info', '- ' . $cmd_id . ' - ' . __('Suppression des valeurs consécutives identiques dans historyArch', __FILE__));
                    $values = array(
                        'cmd_id' => $cmd_id
                    );
                    $sql = '
DELETE h FROM historyArch h
JOIN (
    SELECT 
        cmd_id, 
        datetime,
        LAG(value) OVER (PARTITION BY cmd_id ORDER BY datetime) as prev_value,
        value
    FROM historyArch where historyArch.cmd_id=:cmd_id
) as check_table 
ON h.cmd_id = check_table.cmd_id 
AND h.datetime = check_table.datetime
WHERE h.value = check_table.prev_value and h.cmd_id=:cmd_id
';
                    DB::Prepare($sql, $values, DB::FETCH_TYPE_ROW);

                    $row_count = self::row_count();
                    if ($row_count > 0)
                        log::add('archiplus', 'info', '- ' . $cmd_id . ' - ' .  (string) $row_count . ' historyArch ' . __('supprimés', __FILE__));
                    archiplus::history_stats($cmd_id);
                }

                // ===========================================================================
                // SUPPRESSION DANS history DES VALEURS CONSECUTIVES IDENTIQUES
                // SI IL N Y A PAS DE TRANSFERT VERS history_arch
                // ===========================================================================
                if ($cmd->getConfiguration('historyArchNoDuplicate', '0') == '1' && $delete_history == false) {
                    log::add('archiplus', 'info', '- ' . $cmd_id . ' - ' . __('Suppression des valeurs consécutives identiques dans history', __FILE__));
                    $values = array(
                        'cmd_id' => $cmd_id
                    );
                    $sql = '
DELETE h FROM history h
JOIN (
    SELECT 
        cmd_id, 
        datetime,
        LAG(value) OVER (PARTITION BY cmd_id ORDER BY datetime) as prev_value,
        value
    FROM history where history.cmd_id=:cmd_id
) as check_table 
ON h.cmd_id = check_table.cmd_id 
AND h.datetime = check_table.datetime
WHERE h.value = check_table.prev_value and h.cmd_id=:cmd_id
';
                    DB::Prepare($sql, $values, DB::FETCH_TYPE_ROW);

                    $row_count = self::row_count();
                    if ($row_count > 0)
                        log::add('archiplus', 'info', '- ' . $cmd_id . ' - ' .  (string) $row_count . ' history ' . __('supprimés', __FILE__));
                    archiplus::history_stats($cmd_id);
                }
            } catch (\Exception $e) {
                log::add('archiplus', 'error', __('Erreur lors de l\'archivage des historiques :', __FILE__) .  '  => ' . $e->getMessage());
            }
        }

        log::add('archiplus', 'info', '-');
        log::add('archiplus', 'info', (($_cmd_id != '') ? '- ' . $_cmd_id . ' - ' : '') . __('Fin de archiplus::archive', __FILE__));
    }

    public static function history_stats($_cmd_id = '', $_onlyHistorized = false, $_onlyInfo = true, $_log = true)
    {

        $_cmd_id = str_replace("#", "", $_cmd_id);

        $dataStore = new archiplusdataStore();
        $sql = "
select cmd.id as cmd_id, sum(hist.history_count) as history_count , sum(hist.historyArch_count) as historyArch_count,sum(hist.historyAll_count) as historyAll_count,min(hist.history_oldest) as history_oldest,UTC_TIMESTAMP() as history_stat_date from (
SELECT cmd_id,count(*) as history_count, 0 as historyArch_count,count(*) as historyAll_count,min(datetime) as history_oldest from history group by cmd_id
union
SELECT cmd_id,0 as history_count, count(*) as historyArch_count,count(*) as historyAll_count,min(datetime) as history_oldest from historyArch group by cmd_id) as hist 
join cmd on hist.cmd_id = cmd.id
where 1=1 
";
        if ($_onlyHistorized)
            $sql .= " and cmd.isHistorized='1'  ";
        if ($_cmd_id != '')
            $sql .= " and cmd.id=:cmd_id  ";
        if ($_onlyInfo)
            $sql .= " and cmd.type='info' ";
        $sql .= "
group by cmd.id
";
        $values = array();
        if ($_cmd_id != '')
            $values = array('cmd_id' => $_cmd_id);

        $result =  DB::Prepare($sql, $values, DB::FETCH_TYPE_ALL, PDO::FETCH_ASSOC);

        // supprime les entrees dans le datastore
        $key = 'archiplus';
        $values = array(
            'key' => $key
        );
        $sql = 'delete FROM dataStore WHERE `key`=:key ';
        if ($_cmd_id != '') {
            $values['link_id'] = $_cmd_id;
            $sql .= " and `link_id`=:link_id  ";
        }
        DB::Prepare($sql, $values, DB::FETCH_TYPE_ROW);

        $fuseau_horaire_courant = date_default_timezone_get();
        foreach ($result as $stat) {
            $cmd_id = $stat['cmd_id'];
            // on est obligé de passer par la date UTC, car suivant le contexte, on recupere dans now() la date UTC ou la date locale
            $stat['history_stat_date'] = self::getLocalDateTime($stat['history_stat_date'], $fuseau_horaire_courant);
            if ($stat['historyAll_count'] > 0)
                if ($_log)
                    log::add('archiplus', 'info', '- ' . $cmd_id . ' - ' .  'stats : history_count ' .  $stat['history_count'] . ' - historyArch_count ' .  $stat['historyArch_count'] . ' - historyAll_count ' .  $stat['historyAll_count'] . ' - oldest ' .  $stat['history_oldest'] . ' - date ' .  $stat['history_stat_date'], $fuseau_horaire_courant);

            $type = 'cmd';
            $linkId = $cmd_id;
            $key = 'archiplus';

            $dataStore = new archiplusdataStore();
            $dataStore->setKey($key);
            $dataStore->setType($type);
            $dataStore->setLink_id($linkId);
            $statvalue = '';
            $statvalue = utils::setJsonAttr($statvalue, 'history_count', $stat['history_count']);
            $statvalue = utils::setJsonAttr($statvalue, 'historyArch_count', $stat['historyArch_count']);
            $statvalue = utils::setJsonAttr($statvalue, 'historyAll_count', $stat['historyAll_count']);
            $statvalue = utils::setJsonAttr($statvalue, 'history_oldest', $stat['history_oldest']);
            $statvalue = utils::setJsonAttr($statvalue, 'history_stat_date', $stat['history_stat_date']);
            $dataStore->setValue($statvalue);
            $dataStore->save();
        }

        return $result;
    }

    public static function historyArch2history($_cmd_id, $_date_start = '', $_date_end = '')
    {
        $_cmd_id = str_replace("#", "", $_cmd_id);

        $cmd = cmd::byId($_cmd_id);
        if (isset($cmd)) {
            log::add('archiplus', 'info', ' - ');

            log::add('archiplus', 'info', '- ' . $_cmd_id . ' - ' . __('Réintégration des archives dans l historique courant pour', __FILE__) . ' ' . $cmd->getHumanName());
            $values = array(
                'cmd_id' => $cmd->getId(),
            );
            if ($_date_end != '') {
                $values['date_end'] = $_date_end;
            }
            if ($_date_start != '') {
                $values['date_start'] = $_date_start;
            }
            $sql = 'SELECT ' . DB::buildField(__CLASS__) . '
                    FROM historyArch
                    WHERE  `cmd_id` = :cmd_id
                    AND `value` IS NOT NULL';
            if ($_date_start != '')
                $sql .= ' AND `datetime` <= :date_start';
            if ($_date_end != '')
                $sql .= ' AND `datetime` <= :date_end';
            $sql .= ' ORDER BY `datetime` ASC';
            $historyArch = DB::Prepare($sql, $values, DB::FETCH_TYPE_ALL, PDO::FETCH_CLASS, __CLASS__);
            $countHistoryArch = count($historyArch);

            if ($countHistoryArch > 0) {
                for ($i = 0; $i < $countHistoryArch; $i++) {

                    $values = array(
                        'cmd_id' => $_cmd_id,
                        'datetime' => $historyArch[$i]->datetime,
                        'value' => $historyArch[$i]->value
                    );
                    $sql = 'INSERT INTO `history` (`cmd_id`,`datetime`,`value`)
                            values(:cmd_id,:datetime,:value)';

                    DB::beginTransaction();
                    try {
                        DB::Prepare($sql, $values, DB::FETCH_TYPE_ROW);
                    } catch (Exception $e) {
                        DB::rollBack();
                        log::add('archiplus', 'error', __('Erreur copie history :', __FILE__) . ' ' . json_encode($values) . '  => ' . $e->getMessage());
                        continue;
                    }
                    $values = array(
                        'cmd_id' => $_cmd_id,
                        'datetime' => $historyArch[$i]->datetime
                    );
                    $sql = 'DELETE  FROM `historyArch`
                            WHERE cmd_id=:cmd_id and datetime=:datetime';
                    try {
                        DB::Prepare($sql, $values, DB::FETCH_TYPE_ROW);
                    } catch (Exception $e) {
                        DB::rollBack();
                        log::add('archiplus', 'error', __('Erreur Suppression historyArch :', __FILE__) . ' ' . json_encode($values) . '  => ' . $e->getMessage());
                        continue;
                    }
                    DB::commit();
                }
            }

            log::add('archiplus', 'info',  '- ' . $_cmd_id . ' - ' .  (string) $countHistoryArch . ' ' . __('enregistrements réintégrés pour', __FILE__)  . ' ' . $cmd->getHumanName());
        }
    }

    public static function History_purge($_cmd_id, $_date = '')
    {
        $_cmd_id = str_replace("#", "", $_cmd_id);

        log::add('archiplus', 'info',  '- ' . $_cmd_id . ' - Purge History ' . (($_date == '') ? '' : ' ' . __('jusqu à', __FILE__)  . ' ' . $_date));
        return history::emptyHistory($_cmd_id, $_date);
    }


    public static function all_history_cmds($_cmd_id = '')
    {

        $sql = "
SELECT t_cmd.id as cmd_id,CONCAT('[',COALESCE(t_object.name , 'Aucun'),'][',t_eqLogic.name,'][',t_cmd.name,']') as HumanName,t_eqLogic.eqType_name as plugin,t_eqLogic.name as eqLogic,
t_cmd.subType as subType,
t_cmd.IsHistorized as IsHistorized,
COALESCE(JSON_UNQUOTE(JSON_EXTRACT(t_cmd.configuration,'$.historyArchiveTime')),'') AS historyArchiveTime, 
COALESCE(JSON_UNQUOTE(JSON_EXTRACT(t_cmd.configuration,'$.historyArchiveTimeLimit')),'') AS historyArchiveTimeLimit, 
IF(t_cmd.subType='numeric',COALESCE(JSON_UNQUOTE(JSON_EXTRACT(t_cmd.configuration,'$.historizeMode')),'none'),'') AS historizeMode, 
IF(t_cmd.subType='numeric',COALESCE(JSON_UNQUOTE(JSON_EXTRACT(t_cmd.configuration,'$.SmoothTemporal')),'0'),'') AS SmoothTemporal, 
IF(t_cmd.subType='numeric',COALESCE(JSON_UNQUOTE(JSON_EXTRACT(t_cmd.configuration,'$.historyArchivePackage')),''),'') AS historyArchivePackage, 
COALESCE(JSON_UNQUOTE(JSON_EXTRACT(t_cmd.configuration,'$.historyPurge')),'') AS historyPurge, 
COALESCE(JSON_UNQUOTE(JSON_EXTRACT(t_cmd.configuration,'$.HistoryKeepLastValue')),'0') AS HistoryKeepLastValue, 
COALESCE(JSON_UNQUOTE(JSON_EXTRACT(t_cmd.configuration,'$.repeatEventManagement')),'never') AS repeatEventManagement, 
IF(t_cmd.subType='numeric',COALESCE(JSON_UNQUOTE(JSON_EXTRACT(t_cmd.configuration,'$.history::smooth')),'-1'),'') AS 'history__smooth', 
COALESCE(JSON_UNQUOTE(JSON_EXTRACT(t_cmd.configuration,'$.historyArchNoDuplicate')),'0') AS historyArchNoDuplicate, 

COALESCE(JSON_UNQUOTE(JSON_EXTRACT(t_cmd.configuration,'$.calculValueOffset')),'') AS calculValueOffset, 
COALESCE(JSON_UNQUOTE(JSON_EXTRACT(t_cmd.configuration,'$.historizeRound')),'') AS historizeRound, 
COALESCE(JSON_UNQUOTE(JSON_EXTRACT(t_cmd.configuration,'$.historizeArchRound')),'') AS historizeArchRound, 

COALESCE(JSON_UNQUOTE(JSON_EXTRACT(t_cmd.configuration,'$.denyValues')),'') AS denyValues, 
COALESCE(JSON_UNQUOTE(JSON_EXTRACT(t_cmd.configuration,'$.returnState')),'') AS returnState, 
COALESCE(JSON_UNQUOTE(JSON_EXTRACT(t_cmd.configuration,'$.returnStateTime')),'') AS returnStateTime, 

COALESCE(JSON_UNQUOTE(JSON_EXTRACT(t_cmd.display,'$.groupingType')),'') AS groupingType, 
COALESCE(JSON_UNQUOTE(JSON_EXTRACT(t_cmd.display,'$.graphType')),'') AS graphType, 
COALESCE(JSON_UNQUOTE(JSON_EXTRACT(t_cmd.display,'$.graphDerive')),'0') AS graphDerive, 
COALESCE(JSON_UNQUOTE(JSON_EXTRACT(t_cmd.display,'$.graphStep')),'0') AS graphStep, 

JSON_UNQUOTE(JSON_EXTRACT(t_dataStore.value,'$.history_count')) AS history_count, 
JSON_UNQUOTE(JSON_EXTRACT(t_dataStore.value,'$.historyArch_count')) AS historyArch_count,
JSON_UNQUOTE(JSON_EXTRACT(t_dataStore.value,'$.historyAll_count')) AS historyAll_count,
JSON_UNQUOTE(JSON_EXTRACT(t_dataStore.value,'$.history_oldest')) AS history_oldest,
JSON_UNQUOTE(JSON_EXTRACT(t_dataStore.value,'$.history_stat_date')) AS history_stat_date,

t_eqLogic.id as eqLogic_id,t_eqLogic.name as eqLogic_name,COALESCE(t_object.name,'Aucun') as object_name,t_cmd.name as cmd_name,t_eqLogic.isEnable as eqLogic_enable
FROM 
cmd AS t_cmd
JOIN 
eqLogic AS t_eqLogic ON t_cmd.eqLogic_id = t_eqLogic.id  
Left JOIN
object as t_object On t_eqLogic.object_id = t_object.id
left join
dataStore as t_dataStore ON t_cmd.id = t_dataStore.link_id and t_dataStore.type='cmd' and t_dataStore.key='archiplus' 
where t_cmd.type='info' 
";
        if ($_cmd_id != '')
            $sql .= " and t_cmd.id=:cmd_id ";
        $sql .= " 
order by plugin,object_name,eqLogic_name,cmd_name
";
        $values = array();
        if ($_cmd_id != '')
            $values = array('cmd_id' => $_cmd_id);
        return DB::Prepare($sql, $values, DB::FETCH_TYPE_ALL, PDO::FETCH_ASSOC);
    }




    public static function all_objects()
    {
        $sql = "
SELECT DISTINCT COALESCE(t4.name,'Aucun') as object_name
FROM 
cmd AS t2  
JOIN 
eqLogic AS t3 ON t2.eqLogic_id = t3.id  
Left JOIN
object as t4 On t3.object_id = t4.id
where t2.type='info'
order by t4.name
";
        $values = array();
        return DB::Prepare($sql, $values, DB::FETCH_TYPE_ALL, PDO::FETCH_ASSOC);
    }

    public static function all_plugins()
    {
        $sql = "
SELECT DISTINCT t3.eqType_name as plugin_name
FROM 
cmd AS t2  
JOIN 
eqLogic AS t3 ON t2.eqLogic_id = t3.id  
Left JOIN
object as t4 On t3.object_id = t4.id
where t2.type='info'
order by t3.eqType_name
";
        $values = array();
        return DB::Prepare($sql, $values, DB::FETCH_TYPE_ALL, PDO::FETCH_ASSOC);
    }

    public static function all_history_data($_cmd_ids)
    {
        $_cmd_id_array = preg_split('/[;:]/', $_cmd_ids); //is_array($_cmd_id) ? $_cmd_id : [$_cmd_id];

        // 1. Créer un tableau de placeholders nommés, par exemple : [':cmd_id_0', ':cmd_id_1', ':cmd_id_2']
        $placeholders = [];
        $values_for_in = [];
        foreach ($_cmd_id_array as $index => $id) {
            $placeholder = ':cmd_id_' . $index;
            $placeholders[] = $placeholder;
            // Stocker la valeur avec son placeholder correspondant pour le binding
            $values_for_in[$placeholder] = $id;
        }

        // 2. Joindre les placeholders pour la clause IN
        $in_clause = implode(', ', $placeholders);

        $sql = "
select cmd_id,COALESCE(object.name,'Aucun') as object_name,eqLogic.eqType_name as plugin,eqLogic.name as eqLogic_name,cmd.name as cmd_name,cmd.subType as subType,datetime,hist.value as value, arch from (
SELECT cmd_id,datetime,value,'0' as arch from history where cmd_id IN ($in_clause)
union all
SELECT cmd_id,datetime,value,'1' as arch from historyArch where cmd_id IN ($in_clause)) as hist 
left join
cmd on cmd.id = hist.cmd_id
Left JOIN 
eqLogic ON cmd.eqLogic_id = eqLogic.id  
Left JOIN
object On eqLogic.object_id = object.id
order by object_name,eqLogic_name,cmd_name,datetime desc
";

        //   $values = array('cmd_id' => $_cmd_id);
        $result =  DB::Prepare($sql, $values_for_in, DB::FETCH_TYPE_ALL, PDO::FETCH_ASSOC);
        return $result;
    }



    public static function log_updates($_updates)
    {
        $updates = self::decouperChaineObjetsJson($_updates);
        foreach ($updates as $cle => $update) {
            $update_json = json_decode($update, true);
            $cmd_id = '';
            if ($update_json !== null && isset($update_json['id'])) {
                $cmd_id = $update_json['id'];
            }
            log::add('archiplus', 'debug', '- ' . $cmd_id . ' - update ' . $update);
        }
    }


    public static function addHistoryValue($_cmd_id, $_datetime, $_value)
    {
        $cmd = cmd::byId(str_replace("#", "", $_cmd_id));
        if (!$cmd) {
            log::add('archiplus', 'debug', '- ' . $_cmd_id . ' - addHistoryValue : ' . __('Commande non trouvée', __FILE__));
            return false;
        }
        return $cmd->addHistoryValue($_value, $_datetime);
    }

    public static function histoImport($_histoImport)
    {
        $histo_array = json_decode($_histoImport, true);
        foreach ($histo_array as $index => $histoImport) {
            $cmd_id = $histoImport['cmd_id'];
            if (!$cmd || $cmd->getId() != $cmd_id)
                $cmd = cmd::byId($cmd_id);
            if (!$cmd) {
                log::add('archiplus', 'debug', '- ' . $histoImport['cmd_id'] .  ' - ' . __('Commande non trouvée', __FILE__));
                continue;
            }
            $cmd->addHistoryValue($histoImport['value'], $histoImport['datetime']);
        }
    }

    public static function histoDelete($_histoDelete)
    {
        $histo_array = json_decode($_histoDelete, true);
        foreach ($histo_array as $index => $histoDelete) {
            $values = array(
                'cmd_id' => $histoDelete['cmd_id'],
                'date' => $histoDelete['datetime']
            );
            $sql = "DELETE FROM history";
            if ($histoDelete['arch'] == "1")
                $sql .= "Arch";
            $sql .= " WHERE cmd_id=:cmd_id AND `datetime` = :date";
            DB::Prepare($sql, $values, DB::FETCH_TYPE_ROW);
            $row_count = self::row_count();
            if ($row_count != 1)
                log::add('archiplus', 'debug', '- ' . $histoDelete['cmd_id'] . ' - Delete ' . $histoDelete['datetime'] . ' - Arch: ' . $histoDelete['arch'] . ' --> ' . __('Aucun enregistrement supprimé', __FILE__)  . ': ' . (string) $row_count);
        }
    }

    public static function histoUpdate($_cmd_id, $_datetime, $_value, $_arch)
    {
        $values = array(
            'cmd_id' => $_cmd_id,
            'datetime' => $_datetime,
            'value' => $_value
        );
        $sql = "update history";
        if ($_arch == '1')
            $sql .= "Arch";
        $sql .= " set `value` = :value ";
        $sql .= " WHERE cmd_id=:cmd_id AND `datetime` = :datetime";
        try {
            DB::Prepare($sql, $values, DB::FETCH_TYPE_ROW);
        } catch (Exception $e) {
            log::add('archiplus', 'error', __('Erreur Update :', __FILE__) . ' ' . $sql . ' ' . json_encode($values) . '  => ' . $e->getMessage());
            return;
        }
        $row_count = self::row_count();
        if ($row_count != 1)
            log::add('archiplus', 'debug', '- ' . $_cmd_id . ' - Update ' . $_datetime . ' - Arch: ' . $_arch . ' --> ' . __('Aucun enregistrement supprimé', __FILE__)  . ': ' . (string) $row_count);
    }

    public static function enable_cron($_enable)
    {
        $cron_archiplus = cron::byClassAndFunction('archiplus', 'archive');
        $cron_archive = cron::byClassAndFunction('history', 'archive');
        $schedule = '00 5 * * *';
        if ($_enable == '1') {
            log::add('archiplus', 'debug', __('Activation du cron de archiplus', __FILE__));
            if (is_object($cron_archive)) {
                $schedule = $cron_archive->getSchedule();
                $cron_archive->setEnable(0);
                $cron_archive->save();
            }
            if (!is_object($cron_archiplus)) {
                $cron_archiplus = new cron();
                $cron_archiplus->setClass('archiplus');
                $cron_archiplus->setFunction('archive');
                $cron_archiplus->setEnable(1);
                $cron_archiplus->setDeamon(0);
                $cron_archiplus->setSchedule($schedule);
                $cron_archiplus->setTimeout(240);
            } else {
                $cron_archiplus->setEnable(1);
            }
            $cron_archiplus->save();
        } else {
            log::add('archiplus', 'debug', __('Désactivation du cron de archiplus', __FILE__));
            if (is_object($cron_archiplus)) {
                $cron_archiplus->remove();
            }
            if (!is_object($cron_archive)) {
                $cron_archive = new cron();
                $cron_archive->setClass('archiplus');
                $cron_archive->setFunction('archive');
                $cron_archive->setEnable(1);
                $cron_archive->setDeamon(0);
                $cron_archive->setSchedule($schedule);
                $cron_archive->setTimeout(240);
            } else {
                $cron_archive->setEnable(1);
            }
            $cron_archive->save();
        }
    }

    public static function getTemporalValue($_cmd_id, $_startTime, $_endTime, $_function)
    {

        // récupère toutes les entrées de history dans la période indiquée
        $values = array(
            'cmd_id' => $_cmd_id,
            'startTime' => $_startTime,
            'endTime' => $_endTime
        );
        $sql = "SELECT " . DB::buildField(__CLASS__) . " from history where  value is not null AND `cmd_id`=:cmd_id AND `datetime`>=:startTime  AND `datetime`<=:endTime order by `cmd_id`,`datetime`";
        $histories = DB::Prepare($sql, $values, DB::FETCH_TYPE_ALL, PDO::FETCH_CLASS, __CLASS__);

        // ajoute si nécessaire l'entrée correspondant au départ de la période
        if (count($histories) > 0) {
            if ($histories[0]->getDatetime() != $_startTime) {
                $startHistory = self::byCmdIdAtDatetime($_cmd_id, $_startTime);
                if (is_object($startHistory))
                    $histories = array_merge(array($startHistory), $histories);
            }
        }

        if (count($histories) == 0)
            return null;

        if (count($histories) == 1)
            return $histories[0]->getValue();

        if ($_function == 'max')
            return max(array_column($histories, 'value'));

        if ($_function == 'min')
            return min(array_column($histories, 'value'));

        // $_function == 'avg'
        // -------------------

        $cValue = $histories[0]->getValue();
        $cTime = strtotime($_startTime);
        $sum = 0;
        foreach ($histories as $history) {
            $sum += $cValue * (strtotime($history->getDatetime()) - $cTime);
            $cValue = $history->getValue();
            $cTime = strtotime($history->getDatetime());
        }

        // cumule la derniere entree jusqu'à la fin de la période
        if (strtotime($_endTime) > $cTime) {
            $sum += ($cValue * (strtotime($_endTime) - $cTime));
        }

        return $sum / (strtotime($_endTime) - strtotime($_startTime));
    }

    public static function getLocalDateTime(string $utcDate, string $timezone): string
    {
        $date = new DateTime($utcDate, new DateTimeZone('UTC'));
        $date->setTimezone(new DateTimeZone($timezone));
        return $date->format('Y/m/d H:i:s');
    }
    public static function row_count(): string
    {
        $sql = "SELECT row_count() as row_count";
        $return = DB::Prepare($sql, array(), DB::FETCH_TYPE_ALL, PDO::FETCH_ASSOC);
        return $return[0]['row_count'];
    }

    public static function convert_utc_to_tz(string $utc_time, string $target_tz = 'Europe/Paris', string $format = 'Y-m-d H:i:s'): string
    {
        try {
            $date = new DateTime($utc_time, new DateTimeZone('UTC'));
            $date->setTimezone(new DateTimeZone($target_tz));
            return $date->format($format);
        } catch (Exception $e) {
            // Gérer les erreurs de format de date ou de fuseau horaire invalide
            return "Erreur de conversion : " . $e->getMessage();
        }
    }
    public static function decouperChaineObjetsJson(string $chaine_json): array
    {
        // Utiliser '},{' comme séparateur pour découper la chaîne
        $fragments = explode('},{', $chaine_json);
        $elements_json = [];
        $nombre_fragments = count($fragments);

        // Reconstruire chaque fragment pour en faire une chaîne JSON complète et valide
        foreach ($fragments as $index => $fragment) {

            if (strlen($fragment) > 0 && substr($fragment, 0, 1) === '[')
                $fragment = substr($fragment, 1);  // retire [ au début
            $longueur = strlen($fragment);
            if ($longueur > 0 && $fragment[$longueur - 1] === ']')
                $fragment = substr($fragment, 0, -1);  // retire ] à la fin

            // un seul fragment
            if ($nombre_fragments == 1)
                $elements_json[] = $fragment;
            elseif ($index === 0) {
                // Premier fragment: ajouter la '}' fermante
                $elements_json[] = $fragment . '}';
            } elseif ($index === $nombre_fragments - 1) {
                // Dernier fragment: ajouter le '{' ouvrant
                $elements_json[] = '{' .  $fragment;
            } else {
                // Fragments intermédiaires: ajouter '{' ouvrant et '}' fermante
                $elements_json[] = '{' . $fragment . '}';
            }
        }

        return $elements_json;
    }
}


// superseed de datastore pour eviter le traitement postsave qui ne concerne que les variables des scénarios
class archiplusdataStore extends dataStore
{
    public function postSave() {}

    public function getTableName()
    {
        return 'dataStore';
    }
}
