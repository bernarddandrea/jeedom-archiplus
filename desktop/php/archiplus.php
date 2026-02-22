<?php

// Last Modified : 2026/02/22 18:27:46

if (!isConnect('admin')) {
	throw new Exception('{{401 - Accès non autorisé}}');
}
// Déclaration des variables obligatoires
$plugin = plugin::byId('archiplus');
sendVarToJS('eqType', $plugin->getId());
$eqLogics = eqLogic::byType($plugin->getId());
?>

<div class="row row-overflow">
	<!-- Page d'accueil du plugin -->
	<div class="col-xs-12 eqLogicThumbnailDisplay">
		<legend><i class="fas fa-cog"></i> {{Gestion}}</legend>
		<!-- Boutons de gestion du plugin -->
		<div class="eqLogicThumbnailContainer">

			<div class="cursor eqLogicAction logoSecondary" data-action="gotoPluginConf">
				<img src="plugins/archiplus/core/img/Archive-outline.svg" height="30" width="0" style="font-size : 5em;color:#a15bf7;" title="{{Configuration du plugin}}" />
				<br>
				<span>{{Configuration Plugin}}</span>
			</div>
			<div class="cursor logoSecondary" id="bt_globalconfig">
				<img src="plugins/archiplus/core/img/logo-jeedom.svg" height="30" width="0" style="font-size : 5em;color:#a15bf7;" title="{{Lien vers la configuration globale de l'archivage}}" />
				<br>
				<span>{{Configuration Globale Archivage}}</span>
			</div>
			<div class="cursor logoSecondary" id="bt_archiMonitor">
				<img src="plugins/archiplus/core/img/Archive-outline-monitor.svg" height="30" width="0" style="font-size : 5em;color:#a15bf7;" title="{{Moniteur de l'historique des commandes infos}}" />
				<br>
				<span>{{Moniteur}}</span>
			</div>
			<div class="cursor logoSecondary" id="bt_archiImport">
				<img src="plugins/archiplus/core/img/Archive-outline-import.svg" height="30" width="0" style="font-size : 5em;color:#a15bf7;" title="{{Import de l'historique à partir d'un fichier}}" />
				<br>
				<span>{{Import}}</span>
			</div>
			<div class="cursor logoSecondary" id="bt_archiIRestore">
				<img src="plugins/archiplus/core/img/Archive-outline-restore.svg" height="30" width="0" style="font-size : 5em;color:#a15bf7;" title="{{Extraction de l'historique à partir d'une sauvegarde Jeedom}}" />
				<br>
				<span>{{Restore}}</span>
			</div>

		</div>
	</div>

</div> <!-- /.eqLogicThumbnailDisplay -->

</div><!-- /.row row-overflow -->

<?php include_file('desktop', 'archiplus', 'js', 'archiplus'); ?>
<!-- Inclusion du fichier javascript du core - NE PAS MODIFIER NI SUPPRIMER -->
<?php include_file('core', 'plugin.template', 'js'); ?>