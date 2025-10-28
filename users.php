<?php 

?>

<div class="container-fluid">
	
	<div class="row">
		<div class="col-lg-12">
			<div class="d-flex justify-content-between align-items-center">
				<!-- Bouton existant pour créer un nouvel utilisateur -->
				<button class="btn btn-primary float-right btn-sm" id="new_user"><i class="fa fa-plus"></i> مؤتمر جديد</button>
				<!-- Nouveaux boutons pour l'import/export Excel -->
				<div>
					<button class="btn btn-success btn-sm mr-2" id="export_template"><i class="fa fa-download"></i> تحميل قالب Excel</button>
					<label for="import_excel" class="btn btn-info btn-sm"><i class="fa fa-upload"></i> استيراد من Excel</label>
					<input type="file" id="import_excel" accept=".xlsx, .xls" style="display: none;">
				</div>
			</div>
		</div>
	</div>
	<br>
	<div class="row">
		<div class="card col-lg-12">
			<div class="card-body">
				<table class="table-striped table-bordered col-md-12">
					<thead>
						<tr>
							<th class="text-center">#</th>
							<th class="text-center">اسم</th>
							<th class="text-center">اسم المستخدم</th>
							<th class="text-center">تصرف</th>
						</tr>
					</thead>
					<tbody>
						<?php
							include 'db_connect.php';
							$users = $conn->query("SELECT * FROM users ORDER BY name ASC");
							$i = 1;
							while ($row = $users->fetch_assoc()):
						?>
							<tr>
								<td><?php echo $i++; ?></td>
								<td><?php echo htmlspecialchars($row['name']); ?></td>
								<td><?php echo htmlspecialchars($row['username']); ?></td>
								<td>
									<center>
										<div class="btn-group">
											<button type="button" class="btn btn-primary">تصرف</button>
											<button type="button" class="btn btn-primary dropdown-toggle dropdown-toggle-split" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
												<span class="sr-only">Toggle Dropdown</span>
											</button>
											<div class="dropdown-menu">
												<a class="dropdown-item edit_user" href="javascript:void(0)" data-id="<?php echo htmlspecialchars($row['id']); ?>">تعديل</a>
												<div class="dropdown-divider"></div>
												<a class="dropdown-item delete_user" href="javascript:void(0)" data-id="<?php echo htmlspecialchars($row['id']); ?>">حذف</a>
											</div>
										</div>
									</center>
								</td>
							</tr>
						<?php endwhile; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</div>

<script>
	$('#new_user').click(function() {
		uni_modal('New User', 'manage_user.php');
	});

	$('.edit_user').click(function() {
		uni_modal('Edit User', 'manage_user.php?id=' + $(this).attr('data-id'));
	});

	// Bouton pour exporter un template Excel
	$('#export_template').click(function() {
		var templateUrl = 'assets/templates/users_template.xlsx'; // Chemin vers un fichier Excel template (à créer)
		var link = document.createElement('a');
		link.href = templateUrl;
		link.download = 'users_template.xlsx';
		document.body.appendChild(link);
		link.click();
		document.body.removeChild(link);
		alert_toast("تم تحميل قالب Excel بنجاح", "success");
	});

	// Gestion de l'import Excel
	$('#import_excel').change(function(e) {
		var file = e.target.files[0];
		if (file && (file.type === 'application/vnd.ms-excel' || file.type === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')) {
			var formData = new FormData();
			formData.append('excel_file', file);

			$.ajax({
				url: 'ajax.php?action=import_users_excel',
				method: 'POST',
				data: formData,
				processData: false,
				contentType: false,
				beforeSend: function() {
					start_load();
				},
				success: function(resp) {
					if (resp.status === 1) {
						alert_toast("تم استيراد المستخدمين بنجاح", "success");
						setTimeout(function() {
							location.reload();
						}, 1500);
					} else {
						alert_toast("فشل الاستيراد، حاول مرة أخرى: " + resp.message, "danger");
					}
				},
				complete: function() {
					end_load();
				},
				error: function(xhr, status, error) {
					console.error('Erreur AJAX:', error);
					alert_toast('حدث خطأ أثناء الاستيراد، حاول لاحقًا', 'danger');
				}
			});
		} else {
			alert_toast("يرجى اختيار ملف Excel صالح (.xls أو .xlsx)", "warning");
		}
	});

	// Fonctions globales pour les loaders et alertes (définies dans header.php)
	window.start_load = function() {
		$('body').prepend('<div id="preloader" class="position-fixed top-0 start-0 w-100 h-100 bg-white d-flex align-items-center justify-content-center" style="z-index: 9999; opacity: 0.8;"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">جار التحميل...</span></div></div>');
	}

	window.end_load = function() {
		$('#preloader').fadeOut('fast', function() {
			$(this).remove();
		});
	}

	window.alert_toast = function($msg = 'TEST', $bg = 'success') {
		$('#alert_toast').removeClass('bg-success bg-danger bg-info bg-warning').addClass('bg-' + $bg);
		$('#alert_toast .toast-body').html($msg);
		$('#alert_toast').toast({ delay: 3000 }).toast('show');
	}
</script>