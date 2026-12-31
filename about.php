<?php
/*
* Projet : Okovision - Supervision chaudiere OeKofen
* Auteur : Stawen Dronek
* Utilisation commerciale interdite sans mon accord
*/

require_once __DIR__.'/_include/chemins.php';

if (!oko_installed()) {
    header('Location: setup.php');
} else {
    include_once 'config.php';
    include_once '_templates/header.php';
    include_once '_templates/menu.php';
}

?>   

<div class="container theme-showcase" role="main">

	<div class="page-header">
		<h2><?php echo session::getInstance()->getLabel('lang.text.page.about.title'); ?></h2> <div id="version"><?php echo file_get_contents('_include/version.json'); ?></div>
	</div>
	<div class="well">
		<img style='float:left;width:130px;height:130px; margin-right:20px;' src="css/images/stawen.png" alt="stawen" class="img-circle">

		<?php echo session::getInstance()->getLabel('lang.text.page.about.information'); ?>

		<p style="clear:both; padding-top:10px;">
			V4 firmware support initially ported from
			<a href="https://github.com/skydarc/okovision_v2" target="_blank" rel="noopener">skydarc/okovision_v2</a>
			(may 2022). Current fork :
			<a href="https://github.com/nicouchot/okovision-ha-api" target="_blank" rel="noopener">nicouchot/okovision-ha-api</a>.
		</p>
	</div>
	<div>TOKEN API : <?php echo substr(TOKEN, 0, 12); ?></div>
	<div class="page-header">
		<h2><?php echo session::getInstance()->getLabel('lang.text.page.about.update'); ?></h2>
		<div id="inwork-checkupdate">
			<br/>
			<br/><span class="glyphicon glyphicon-refresh glyphicon-spin"></span>
			<?php echo session::getInstance()->getLabel('lang.text.page.about.update.check'); ?>
		</div>
		<p>
			<div id="informations"></div>
		</p>
	</div>
		

<?php
include __DIR__.'/_templates/footer.php';
?>
<!--appel des scripts personnels de la page -->
	<script src="<?php echo asset('js/about.js'); ?>"></script>
	</body>
</html>
