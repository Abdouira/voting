<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Login | نظام التصويت</title>
  <?php include('./header.php'); ?>
</head>
<style>
	body{
		width: 100%;
	    height: calc(100%);
	    /*background: #007bff;*/
	}
	main#main{
		width:100%;
		height: calc(100%);
		background:white;
	}
	#login-right{
		position: absolute;
		right:0;
		width:40%;
		height: calc(100%);
		background:white;
		display: flex;
		align-items: center;
	}
	#login-left{
		position: absolute;
		left:10%;
		width:60%;
		height: calc(100%);
		background:white;
		display: flex;
		align-items: right;
	}
	#login-right .card{
		margin: auto
	}
	.logo {
    margin: auto;
    font-size: 8rem;
    /*background: #00000061;*/
    /*padding: .5em 0.8em;*/
    /*border-radius: 50% 50%;*/
    color: #000000b3;
}
</style>
<body>
  <main id="main" class=" alert-info">
  	<div id="login-left">
  		<div class="logo">
  			<h1>نظام تصويت المؤتمر الوطني</h1>
  			<img src="asm.png" alt="..." width="70%">
  		</div>
  	</div>
  	<div id="login-right" class="bg-warning">
  		<div class="card col-md-8">
  			<div class="card-body">
  				<form id="login-form">
  					<div class="form-group">
  						<label for="رمز المؤتمر" class="control-label">رمز المؤتمر</label>
  						<input type="text" id="username" name="username" class="form-control">
  					</div>
  					<div class="form-group">
  						<label for="password" class="control-label">كلمة المرور</label>
  						<input type="password" id="password" name="password" class="form-control">
  					</div>
  					<center><button class="btn-sm btn-block btn-wave col-md-4 btn-primary">تسجيل الدخول</button></center>
  				</form>
  			</div>
  		</div>
  	</div>
  </main>
  <a href="#" class="back-to-top"><i class="icofont-simple-up"></i></a>
</body>
<script>
	// Déconnexion automatique après une minute d'inactivité
	var timer;
	function resetTimer() {
		clearTimeout(timer);
		timer = setTimeout(function() {
			// Appeler la fonction de déconnexion ici
			console.log("Déconnexion automatique...");
		}, 60000); // une minute = 60 000 ms
	}
	$(document).on("mousemove keypress", function() {
		resetTimer();
	});

	
