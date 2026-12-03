<?php
require_once('../inc/config.php');
require_once("inc/check-admin-login.php");
$pageName = "Manage Countries";
$menu = "project";
$submenu = "country";

//change status...
if(isset($_POST['id']) && $_POST['status']){
	$id = mysqli_real_escape_string($conn, ps_secure_string($_POST['id']));
	$status = mysqli_real_escape_string($conn, ps_secure_string($_POST['status']));
	mysqli_query($conn, "UPDATE `".$tblPrefix."countries` SET `status` = $status WHERE `id`=".$id);
	exit();
}

//delete row...
if(isset($_GET['delete-row'])){
	$id = mysqli_real_escape_string($conn, ps_secure_string($_GET['delete-row']));
	if(mysqli_query($conn, "UPDATE `".$tblPrefix."countries` SET `status`=0 WHERE `id`=$id")==true){
		$_SESSION['toast']['msg'] = "Successfully deleted.";
	}else{
		$_SESSION['toast']['msg'] = "Something went wrong, Please try again.";
	}
	header('location:'.basename($_SERVER['PHP_SELF']));
	exit();
}

//get all data...
$dataQ = mysqli_query($conn, "SELECT `id`, `name`, `slug`, `status`, `flag_img` FROM `".$tblPrefix."countries` WHERE `status`>0 ORDER BY `item_order` ASC LIMIT 0, 500");
$dataArr = array();
while($data = mysqli_fetch_assoc($dataQ)){
	$dataArr[] = $data;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<title><?= $pageName.' | '.SITE_NAME;?></title>
	<?php include_once("inc/css.php"); ?>
	<style type="text/css">
		.card-content{
			text-align: justify;
		}
		.card-content p{
			text-align: justify;
		}
		.card-content ul li{
			padding: 25px 10px;
		}
		.cat-img{
			height: 50px;
			box-shadow: 3px 3px 3px rgba(0,0,0,0.1);
			border-radius:3px;
			margin:-20px 15px;
		}
	</style>
</head>
<body>
	<?php include_once("inc/preloader.php");?>
	<div class="mn-content fixed-sidebar">
		<?php include_once("inc/navigation.php");?>
		<main class="mn-inner">
			<div class="row">
				<div class="col s12 m12 l12">
					<div class="card">
						<div class="card-content">
							<span class="card-title"><i class="material-icons notranslate">public</i>&nbsp; <?= $pageName;?></span>
							<div class="divider"></div>
							<ul id="sortable" data-this-val="countries">
								<?php
								$m=0;
								foreach($dataArr as $dataKey => $dataVal){
									$m++;
								?>
								<li style="border-bottom: 1px solid #ccc;" data-item-id="<?= $dataVal['id']?>">
									<i class="material-icons notranslate ps-drag-icon">drag_indicator</i>&nbsp; <a href="<?= SITE_URL.'/'.$dataVal['slug']; ?>" target="_blank"> <?= $m.'.&nbsp;&nbsp;'.ps_show_string($dataVal['name']);?></a>
									<?php if(!empty($dataVal['flag_img'])): ?>
										<img src="../media/img/country-img/<?= $dataVal['flag_img']; ?>" class="cat-img">
									<?php endif; ?>
									<span class="switch tooltipped" data-position="top" data-delay="50" data-tooltip="Active/Inactive">
										<label>
											<input type="checkbox" class="change-status" data-this-id="<?= $dataVal['id'];?>" <?php if($dataVal['status']==2){ echo ' checked';}?>>
											<span class="lever"></span>
										</label>
									</span>
									&nbsp;&nbsp;&nbsp;

									&nbsp;&nbsp;&nbsp;
									<a href="add-country.php?id=<?= $dataVal['id']; ?>" class="btn tooltipped btn-icon member theme-bg" data-position="top" data-delay="50" data-tooltip="Edit"><i class="material-icons">mode_edit</i></a>

									&nbsp;&nbsp;&nbsp;
									<a href="javascript:;" data-this-id="<?= $dataVal['id'];?>" class="btn tooltipped btn-icon member delete-row theme-bg" data-position="top" data-delay="50" data-tooltip="Delete"><i class="material-icons">delete</i></a>
								</li>
								<?php }?>
							</ul>
						</div>
					</div>
				</div>
			</div>
			<?php include_once('inc/footer.php');?>
		</main>
	</div>

	<div class="fixed-action-btn toolbar" style="margin-right: 11px;">
		<a href="add-country.php" class="btn-floating btn-large theme-bg tooltipped" data-position="top" data-delay="50" data-tooltip="Add New Country" data-this-parent="0" data-modal-title="Add New Country">
			<i class="large material-icons">add</i>
		</a>
	</div>
	<?php include_once("inc/js.php");?>
</body>
</html>
