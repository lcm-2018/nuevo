var tabla;
(function ($) {
	//Superponer modales
	$(document).on("show.bs.modal", ".modal", function () {
		var zIndex = 1040 + 10 * $(".modal:visible").length;
		$(this).css("z-index", zIndex);
		setTimeout(function () {
			$(".modal-backdrop")
				.not(".modal-stack")
				.css("z-index", zIndex - 1)
				.addClass("modal-stack");
		}, 0);
	});
	var showError = function (id) {
		$("#" + id).focus();
		$("#e" + id).show();
		setTimeout(function () {
			$("#e" + id).fadeOut(600);
		}, 800);
		return false;
	};
	var bordeError = function (p) {
		$("#" + p).css("border", "2px solid #F5B7B1");
		$("#" + p).css("box-shadow", "0 0 4px 3px pink");
		return false;
	};

	var reloadtable = function (nom) {
		$(document).ready(function () {
			var table = $("#" + nom).DataTable();
			table.ajax.reload();
		});
	};

	window.reloadtableKeepPosition = function (nom, callback) {
		var $table = $("#" + nom);
		if (!$table.length || !$.fn.DataTable.isDataTable($table)) {
			return;
		}
		var table = $table.DataTable();
		var $wrapper = $table.closest(".dataTables_wrapper");
		var $overflow = $table.closest(".overflow");
		var $scrollBody = $wrapper.find(".dataTables_scrollBody");
		var currentPage = table.page();
		var overflowScrollTop = $overflow.length ? $overflow.scrollTop() : 0;
		var scrollBodyScrollTop = $scrollBody.length ? $scrollBody.scrollTop() : 0;
		var windowScrollTop = $(window).scrollTop();

		var restorePosition = function () {
			if ($overflow.length) {
				$overflow.scrollTop(overflowScrollTop);
			}
			if ($scrollBody.length) {
				$scrollBody.scrollTop(scrollBodyScrollTop);
			}
			if (table.page.info().page !== currentPage) {
				table.page(currentPage).draw(false);
			}
			$(window).scrollTop(windowScrollTop);
		};

		var restorePositionSafely = function () {
			restorePosition();
			if (window.requestAnimationFrame) {
				window.requestAnimationFrame(restorePosition);
			}
			setTimeout(restorePosition, 50);
		};

		$table.one("draw.dt.keepPosition", function () {
			restorePositionSafely();
		});

		table.ajax.reload(function (json) {
			restorePositionSafely();
			if (typeof callback === "function") {
				callback(json, table);
			}
		}, false);
	};

	var confdel = function (i, t) {
		$.ajax({
			type: "POST",
			dataType: "json",
			url: "../nomina/empleados/eliminar/confirdel.php",
			data: { id: i, tip: t },
		}).done(function (res) {
			$("#divModalConfDel").modal("show");
			$("#divMsgConfdel").html(res.msg);
			$("#divBtnsModalDel").html(res.btns);
		});
		return false;
	};


	GetFormDocCtb = function (id_doc, id_var, id_detalle) {
		mostrarOverlay();
		$.post("form_doc_pago.php", { id_tipo: id_doc, id_var: id_var, id_detalle: id_detalle }, function (he) {
			$("#divTamModalForms").removeClass("modal-xl");
			$("#divTamModalForms").removeClass("modal-sm");
			$("#divTamModalForms").addClass("modal-lg");
			$("#divModalForms").modal("show");
			$("#divForms").html(he);
		}).always(() => { ocultarOverlay(); });
	}
	GetFormDocCaja = function (id_doc, id_var, id_detalle) {
		mostrarOverlay();
		$.post("form_doc_caja.php", { id_tipo: id_doc, id_var: id_var, id_detalle: id_detalle }, function (he) {
			$("#divTamModalForms").removeClass("modal-xl");
			$("#divTamModalForms").removeClass("modal-sm");
			$("#divTamModalForms").addClass("modal-lg");
			$("#divModalForms").modal("show");
			$("#divForms").html(he);
		}).always(() => { ocultarOverlay(); });
	}
	FormCuentasBanco = function (id_tes_cuenta) {
		mostrarOverlay();
		$.post("form_cuenta_nueva.php", { id_tes_cuenta: id_tes_cuenta }, function (he) {
			$("#divTamModalForms").removeClass("modal-xl");
			$("#divTamModalForms").removeClass("modal-sm");
			$("#divTamModalForms").addClass("modal-lg");
			$("#divModalForms").modal("show");
			$("#divForms").html(he);
		}).always(() => { ocultarOverlay(); });
	}
	//================================================================================ DATA TABLES ========================================
	$(document).ready(function () {
		//dataTable de movimientos contables
		let id_ejec = 0;
		let id_doc = $("#id_ctb_tipo").val();
		let id_var = $("#var_tip").val();
		// obtener el value de id_ctb_tipo
		var tbMvtoTes;
		if (id_doc == 13) {
			tbMvtoTes = $("#tableMvtoTesoreriaPagos").DataTable({
				dom: setdom,
				buttons: $('#peReg').val() == 1 ? [
					{
						text: '<span class="fa-solid fa-plus "></span>',
						className: 'btn btn-success btn-sm shadow',
						action: function (e, dt, node, config) {
							GetFormDocCaja(id_doc, id_var, 0);
						},
					},
				] : [],
				language: dataTable_es,
				serverSide: true,
				processing: true,
				searching: false,
				ajax: {
					url: "datos/listar/datos_mvto_caja.php",
					data: function (d) {
						d.id_doc = id_doc;
						d.anulados = $('#verAnulados').is(':checked') ? 1 : 0;
						return d;
					},
					type: "POST",
					dataType: "json",
				},
				columns: [
					{ data: "acto" },
					{ data: "num_acto" },
					{ data: "nombre_caja" },
					{ data: "fecha_ini" },
					{ data: "fecha_acto" },
					{ data: "valor_total" },
					{ data: "valor_minimo" },
					{ data: "num_poliza" },
					{ data: "porcentaje" },
					{ data: "estado" },
					{ data: "botones" },

				],
				columnDefs: [
					{ class: 'text-wrap', targets: [3] },
					{ orderable: false, targets: 10 },
				],
				order: [[0, "desc"]],
			});
		} else {
			tbMvtoTes = $("#tableMvtoTesoreriaPagos").DataTable({
				dom: setdom,
				buttons: $('#peReg').val() == 1 ? [
					{
						text: '<span class="fa-solid fa-plus "></span>',
						className: 'btn btn-success btn-sm shadow',
						action: function (e, dt, node, config) {
							GetFormDocCtb(id_doc, id_var, 0);
						},
					},
				] : [],
				language: dataTable_es,
				serverSide: true,
				processing: true,
				searching: false,
				ajax: {
					url: "datos/listar/datos_mvto_tesoreria.php",
					data: function (d) {
						d.id_manu = $('#txt_idmanu_filtro').val();
						d.option = $('#txt_bandera_filtro').is(':checked') ? 1 : 0;
						d.fec_ini = $('#txt_fecini_filtro').val();
						d.fec_fin = $('#txt_fecfin_filtro').val();
						d.causacion = $('#txt_causacion_filtro').val();
						d.ccnit = $('#txt_ccnit_filtro').val();
						d.tercero = $('#txt_tercero_filtro').val();
						d.valor = $('#txt_valor_filtro').val();
						d.estado = $('#sl_estado_filtro').val();

						if ($('#sl_estado_filtro').val() == "0") {
							d.estado = "-1";
						}
						if ($('#sl_estado_filtro').val() == "3") {
							d.estado = "0";
						}

						d.id_doc = id_doc;
						d.anulados = $('#verAnulados').is(':checked') ? 1 : 0;
						return d;
					},
					type: "POST",
					dataType: "json",
				},
				columns: [
					{ data: "numero" },
					{ data: "causacion" },
					{ data: "fecha" },
					{ data: "ccnit" },
					{ data: "tercero" },
					{ data: "ref" },
					{ data: "valor" },
					{ data: "botones" }
				],
				columnDefs: [
					{ class: 'text-wrap', targets: [1, 4] },
					{ orderable: false, targets: 5 },
					{ visible: $('#id_ctb_tipo').val() == '4', targets: 1 }
				],
				order: [[0, "desc"]],
			});
		}
		$('#tableMvtoTesoreriaPagos_filter input').unbind(); // Desvinculamos el evento por defecto
		$('#tableMvtoTesoreriaPagos_filter input').bind('keypress', function (e) {
			if (e.keyCode == 13) { // Si se presiona Enter (código 13)
				tbMvtoTes.search(this.value).draw(); // Realiza la búsqueda y actualiza la tabla
			}
		});
		$("#tableMvtoTesoreriaPagos").wrap('<div class="overflow" />');
		// dataTable de movimientos contables

		$("#tableMvtoContableDetallePag").DataTable({
			search: "false",
			language: dataTable_es,
			processing: true,
			ajax: {
				url: "datos/listar/datos_mvto_contabilidad_detalle.php",
				data: function (d) {
					d.id_doc = $("#id_ctb_doc").val();
				},
				type: "POST",
				dataType: "json",
			},
			columns: [
				{ data: "cuenta" },
				{ data: "tercero" },
				{ data: "debito" },
				{ data: "credito" },
				{ data: "botones" }
			],
			order: [],
			lengthMenu: [
				[10, 25, 50, -1],
				[10, 25, 50, 'TODOS'],
			],
			initComplete: function () {
				var api = this.api();
				// Obtener los datos del tfoot de la DataTable
				var tfootData = api.ajax.json().tfoot;
				// Construir el tfoot de la DataTable
				var tfootHtml = '<tfoot><tr>';
				$.each(tfootData, function (index, value) {
					tfootHtml += '<th>' + value + '</th>';
				});
				tfootHtml += '</tr></tfoot>';
				// Agregar el tfoot a la tabla
				$(this).append(tfootHtml);
			}
		});
		$("#tableMvtoContableDetallePag").wrap('<div class="overflow" />');
		// Lista de chequeras creadas en el sistema
		$("#tableFinChequeras").DataTable({
			dom: setdom,
			buttons: $('#peReg').val() == 1 ? [
				{
					text: '<span class="fa-solid fa-plus "></span>',
					className: 'btn btn-success btn-sm shadow',
					action: function (e, dt, node, config) {
						mostrarOverlay();
						$.post("form_chequera_nueva.php", function (he) {
							$("#divTamModalForms").removeClass("modal-xl");
							$("#divTamModalForms").removeClass("modal-sm");
							$("#divTamModalForms").addClass("modal-lg");
							$("#divModalForms").modal("show");
							$("#divForms").html(he);
						}).always(() => { ocultarOverlay(); });
					},
				},
			] : [],
			language: dataTable_es,
			ajax: {
				url: "datos/listar/datos_chequeras_list.php",
				data: function (d) {
					d.id_doc = id_doc;
				},
				type: "POST",
				dataType: "json",
			},
			columns: [{ data: "fecha" }, { data: "banco" }, { data: "cuenta" }, { data: "numero" }, { data: "inicial" }, { data: "en_uso" }, { data: "botones" }],
			order: [[0, "desc"]],
		});
		$("#tableFinChequeras").wrap('<div class="overflow" />');

		// Lista de cuentas de tesorería
		$("#tableCuentasBanco").DataTable({
			dom: setdom,
			buttons: $('#peReg').val() == 1 ? [
				{
					text: '<span class="fa-solid fa-plus "></span>',
					className: 'btn btn-success btn-sm shadow',
					action: function (e, dt, node, config) {
						FormCuentasBanco(0);
					},
				},
			] : [],
			language: dataTable_es,
			ajax: {
				url: "datos/listar/datos_cuentas_list.php",
				data: function (d) {
					d.id_doc = id_doc;
				},
				type: "POST",
				dataType: "json",
			},
			columns: [{ data: "banco" }, { data: "tipo" }, { data: "nombre" }, { data: "sia" }, { data: "fuente" }, { data: "numero" }, { data: "cuenta" }, { data: "estado" }, { data: "botones" }],
			order: [[0, "desc"]],
			"pageLength": 10,
			columnDefs: [{
				class: 'text-wrap',
				targets: [2]
			}],
		});
		$("#tableCuentasBanco").wrap('<div class="overflow" />');

		$("#tableConcBancaria").DataTable({
			language: dataTable_es,
			ajax: {
				url: "datos/listar/cuentas_conciliar.php",
				data: function (d) {
					d.mes = $("#slcMesConcBanc").length ? $("#slcMesConcBanc").val() : '00';
				},
				type: "POST",
				dataType: "json",
			},
			columns: [
				{ data: "banco" },
				{ data: "tipo" },
				{ data: "nombre" },
				{ data: "numero" },
				{ data: "saldo" },
				{ data: "estado" },
				{ data: "botones" }
			],
			order: [[0, "desc"]],
			"pageLength": 10,
			columnDefs: [{
				class: 'text-wrap',
				targets: [2]
			}],
			processing: true,
			footerCallback: function () {
				var api = this.api();
				var rows = api.rows({ search: 'applied' }).data().toArray();
				var totalDebito = rows.reduce(function (total, row) {
					return total + (parseFloat(row.debito_valor) || 0);
				}, 0);
				var totalCredito = rows.reduce(function (total, row) {
					return total + (parseFloat(row.credito_valor) || 0);
				}, 0);
				$(api.column(3).footer()).html('Totales');
				$(api.column(4).footer()).html('Débito: ' + pesos(totalDebito, 2));
				$(api.column(5).footer()).html('Crédito: ' + pesos(totalCredito, 2));
			},
		});
		$("#tableConcBancaria").wrap('<div class="overflow" />');
		if ($("#slcMesConcBanc").length) {
			$(".dt-button").addClass("p-0 border-0");
			$(".dt-button").attr('disabled', true)
		}
		var tbDetConciliacion = $("#tableDetConciliacion").DataTable({
			dom: setdom,
			language: dataTable_es,
			ajax: {
				url: "datos/listar/datos_detalles_conciliacion.php",
				data: function (d) {
					d.id_cuenta = $("#id_cuenta").val();
					d.mes = $('#cod_mes').val();
				},
				type: "POST",
				dataType: "json",
			},
			columns: [
				{ data: "fecha" },
				{ data: "no_comprobante" },
				{ data: "tercero" },
				{ data: "documento" },
				{ data: "debito" },
				{ data: "credito" },
				{ data: "estado" },
				{ data: "accion" }
			],
			order: [[0, "desc"]],
			lengthMenu: [
				[10, 25, 50, 100, -1],
				[10, 25, 50, 100, 'TODO'],
			],
			pageLength: -1,
			orderCellsTop: false,
			columnDefs: [{
				class: 'text-wrap',
				targets: [2]
			}],
			footerCallback: function () {
				var api = this.api();
				var rows = api.rows({ search: 'applied' }).data().toArray();
				var totalDebito = rows.reduce(function (total, row) {
					return total + (parseFloat(row.debito_valor) || 0);
				}, 0);
				var totalCredito = rows.reduce(function (total, row) {
					return total + (parseFloat(row.credito_valor) || 0);
				}, 0);
				$(api.column(3).footer()).html('Totales');
				$(api.column(4).footer()).html('Débito: ' + pesos(totalDebito, 2));
				$(api.column(5).footer()).html('Crédito: ' + pesos(totalCredito, 2));
			},
		});
		$('#tableDetConciliacion thead .fila-filtros-det-conc th').on('click mousedown', function (e) {
			e.stopPropagation();
		});
		$('#tableDetConciliacion thead').on('click', 'input, select', function (e) {
			e.stopPropagation();
		});
		$('#tableDetConciliacion thead').on('keyup change', '.filtro-det-conc', function () {
			var columna = parseInt($(this).data('columna'), 10);
			var valor = $(this).val();
			if (columna === 6) {
				var filtroEstado = '';
				if (valor === 'Pendiente' || valor === 'Conciliado' || valor === 'Marcado') {
					filtroEstado = '^' + $.fn.dataTable.util.escapeRegex(valor) + '$';
				}
				tbDetConciliacion.column(columna).search(filtroEstado, true, false).draw();
			} else {
				tbDetConciliacion.column(columna).search(valor).draw();
			}
		});
		$('#tableDetConciliacion thead .filtro-det-conc[data-columna="6"]').trigger('change');
		$("#tableDetConciliacion").wrap('<div class="overflow" />');
		//Fin dataTable
	});

	//--------------------------------
	//--------------informes internos
	$('#sl_libros_aux_tesoreria').on("click", function () {
		mostrarOverlay();
		$.post("php/informes/frm_libros_aux_tesoreria.php", {}, function (he) {
			$('#divTamModalForms').removeClass('modal-lg');
			$('#divTamModalForms').removeClass('modal-sm');
			$('#divTamModalForms').addClass('modal-lg');
			$('#divModalForms').modal('show');
			$("#divForms").html(he);
		}).always(() => { ocultarOverlay(); });
	});

	//--------------informes bancos
	$('#sl_libros_aux_bancos').on("click", function () {
		mostrarOverlay();
		$.post("php/informes_bancos/frm_libros_aux_bancos.php", {}, function (he) {
			$('#divTamModalForms').removeClass('modal-lg');
			$('#divTamModalForms').removeClass('modal-sm');
			$('#divTamModalForms').addClass('modal-lg');
			//(modal-sm, modal-lg, modal-xl) - pequeño,mediano,grande
			$('#divModalForms').modal('show');
			$("#divForms").html(he);
		}).always(() => { ocultarOverlay(); });
	});

	//--------------- boton cargar presupuesto
	$('#btn_cargar_presupuesto').click(function () {
		var id_ctb_fuente = $('#tipodato').val();  //ej 7- nota bancaria
		var id_ctb_referencia = $('#ref_mov').val(); // ej 1 - rendimientos financieros propios
		var accion_pto = $('#hd_accion_pto').val(); // 1 o 2
		var fecha = $('#fecha').val();
		var id_tercero_api = $('#id_tercero').val();
		var tercero = $('#tercero').val();
		var objeto = $('#objeto').val();
		var id_ctb_doc = $('#id_ctb_doc').val();

		if (accion_pto > 0) {
			mostrarOverlay();
			$.post(ValueInput('host') + "/src/tesoreria/php/afectacion_presupuestal/frm_afectacion_presupuestal.php", { id_ctb_fuente: id_ctb_fuente, id_ctb_referencia: id_ctb_referencia, accion_pto: accion_pto, fecha: fecha, id_tercero_api: id_tercero_api, tercero: tercero, objeto: objeto, id_ctb_doc: id_ctb_doc }, function (he) {
				$('#divTamModalReg').removeClass('modal-xl');
				$('#divTamModalReg').removeClass('modal-sm');
				$('#divTamModalReg').addClass('modal-lg');
				$("#divFormsReg").html(he);
				$.getScript(ValueInput('host') + '/src/tesoreria/js/afectacion_presupuestal/afectacion_presupuestal.js?v=' + Date.now())
					.done(function () {
						$('#divModalReg').modal('show');
					})
					.fail(function () {
						mjeError('No fue posible cargar el modulo de afectacion presupuestal');
					});
			}).always(() => { ocultarOverlay(); });
		} else {
			mjeError("La acción no esta habilitada para presupuesto");
		}
	});

	//-------------- historico pagos pendientes a terceros
	$('#sl_historico_pagos_pendientes').on("click", function () {
		mostrarOverlay();
		$.post("php/historico_pagos_pendientes/frm_historico_pagos_pendientes.php", {}, function (he) {
			$('#divTamModalForms').removeClass('modal-lg');
			$('#divTamModalForms').removeClass('modal-sm');
			$('#divTamModalForms').addClass('modal-xl');
			//(modal-sm, modal-lg, modal-xl) - pequeño,mediano,grande
			$('#divModalForms').modal('show');
			$("#divForms").html(he);
		}).always(() => { ocultarOverlay(); });
	});

	//------------------------------
	//Buscar registros de Ingresos
	$('#btn_buscar_filtro').on("click", function () {
		$('.is-invalid').removeClass('is-invalid');
		reloadtable('tableMvtoTesoreriaPagos');
	});

	$('#btn_exportar_excel_Tes').on("click", function () {
		let id_doc = $('#id_ctb_tipo').val() || $('#slcDocFuente').val();
		if (!id_doc || id_doc == '0' || id_doc == '') {
			mjeError('Debe seleccionar un tipo de documento para exportar');
			return;
		}

		let id_manu = $('#txt_idmanu_filtro').val() || '';
		let option = $('#txt_bandera_filtro').is(':checked') ? 1 : 0;
		let fec_ini = $('#txt_fecini_filtro').val() || '';
		let fec_fin = $('#txt_fecfin_filtro').val() || '';
		let causacion = $('#txt_causacion_filtro').val() || '';
		let ccnit = $('#txt_ccnit_filtro').val() || '';
		let tercero = $('#txt_tercero_filtro').val() || '';
		let valor = $('#txt_valor_filtro').val() || '';
		let slc_estado = $('#sl_estado_filtro').val();
		let estado = slc_estado;
		if (slc_estado == "0") {
			estado = "-1";
		} else if (slc_estado == "3") {
			estado = "0";
		}
		let anulados = $('#verAnulados').is(':checked') ? 1 : 0;

		descargarExcelPost('informes/informe_documentos_com_xls.php', {
			id_doc: id_doc,
			id_manu: id_manu,
			option: option,
			fec_ini: fec_ini,
			fec_fin: fec_fin,
			causacion: causacion,
			ccnit: ccnit,
			tercero: tercero,
			valor: valor,
			estado: estado,
			anulados: anulados
		});
	});

	$('#btn_buscar_filtro_Invoice').on("click", function () {
		$('.is-invalid').removeClass('is-invalid');
		reloadtable('tableMvtCtbInvoice');
	});

	$('.filtro').keypress(function (e) {
		if (e.keyCode == 13) {
			reloadtable('tableMvtoTesoreriaPagos');
			reloadtable('tableMvtCtbInvoice');
		}
	});
})(jQuery);
/*========================================================================== Utilitarios ========================================*/
//Recargar consiliación bancaria
function recargarConciliacion() {
	$('#tableConcBancaria').DataTable().ajax.reload(null, false);
};
// Cargar lista de registros para obligar en contabilidad de
let CargaObligaPago = function (boton) {
	let id_tipo = $("#id_ctb_tipo").val();
	mostrarOverlay();
	$.post("lista_causacion_obligaciones.php", { id_tipo: id_tipo }, function (he) {
		$("#divTamModalForms").removeClass("modal-sm");
		$("#divTamModalForms").removeClass("modal-lg");
		$("#divTamModalForms").addClass("modal-xl");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
		ocultarOverlay();
	});
};
//--- EGRESO Tesoreria nómina
function CegresoNomina(boton) {
	mostrarOverlay();
	$.post("lista_causacion_registros.php", {}, function (he) {
		$("#divTamModalForms").removeClass("modal-sm");
		$("#divTamModalForms").removeClass("modal-lg");
		$("#divTamModalForms").addClass("modal-xl");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
	}).always(() => { ocultarOverlay(); });
}
function CausaCENomina(boton) {
	var fila = boton.parentNode.parentNode;
	var fecha = fila.querySelector("input[name='fec_doc[]']").value;
	if (fecha == "") {
		mjeError("La fecha no puede estar vacia");
		return false;
	}
	var cant = document.getElementById("total");
	var valor = Number(cant.value);
	var data = atob(boton.getAttribute("text")) + "|" + fecha;
	data = data.split("|");
	var tipo = data[1];
	var ruta = "";
	if (tipo == "PL") {
		ruta = "procesar/causacion_planilla.php";
	} else {
		ruta = "procesar/causacion_nomina.php";
	}
	Swal.fire({
		title: "¿Confirma Causación de Nómina?",
		icon: "warning",
		showCancelButton: true,
		confirmButtonColor: "#00994C",
		cancelButtonColor: "#d33",
		confirmButtonText: "Si!",
		cancelButtonText: "NO",
	}).then((result) => {
		if (result.isConfirmed) {
			fetch(ruta, {
				method: "POST",
				body: data.join(','),
			})
				.then((response) => response.text())
				.then((response) => {
					if (response == "ok") {
						cant.value = valor - 1;
						document.getElementById("totalCausa").innerHTML = valor - 1;
						$('#tableMvtoTesoreriaPagos').DataTable().ajax.reload(null, false);
						$("#divModalForms").modal("hide");
						mje("Registro exitoso");
					} else {
						mjeError("Error: " + response);
					}
				})
				.catch((error) => {
					console.error("Error:", error);
				})
				.finally(() => {
					ocultarOverlay();
				});
		}
	});
}
// Carga el listado de arqeuo de caja para realizar consignación
let CargaArqueoCaja = function (dato) {
	mostrarOverlay();
	$.post("lista_consignacion_arqueo_caja.php", {}, function (he) {
		$("#divTamModalForms").removeClass("modal-sm");
		$("#divTamModalForms").removeClass("modal-lg");
		$("#divTamModalForms").addClass("modal-xl");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
	}).always(() => { ocultarOverlay(); });
};

// Carga el listado de arqueos YA ASIGNADOS al documento de consignación
let VerListadoArqueoCaja = function (dato) {
	const idCtbDoc = document.getElementById('id_ctb_doc')
		? document.getElementById('id_ctb_doc').value
		: 0;
	if (!idCtbDoc || idCtbDoc <= 0) {
		mjeError('Error', 'No se encontró el documento de consignación.');
		return;
	}
	mostrarOverlay();
	$.post("lista_asignados_arqueo_caja.php", { id_ctb_doc: idCtbDoc }, function (he) {
		$("#divTamModalForms").removeClass("modal-sm");
		$("#divTamModalForms").removeClass("modal-lg");
		$("#divTamModalForms").addClass("modal-xl");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
	}).always(() => { ocultarOverlay(); });
};

let CargaListaRads = function () {
	mostrarOverlay();
	$.post("lista_obligacion_rads.php", {}, function (he) {
		$("#divTamModalForms").removeClass("modal-sm");
		$("#divTamModalForms").removeClass("modal-lg");
		$("#divTamModalForms").addClass("modal-xl");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
	}).always(() => { ocultarOverlay(); });
};
let CargaArqueoCajaTes = function (id, detalle) {
	var fecha = $("#fecha").val();
	var id_facturador = $("#id_facturador").length ? $("#id_facturador").val() : 0;
	var fecha1 = $("#fecha_arqueo_ini").length ? $("#fecha_arqueo_ini").val() : new Date().toISOString().split("T")[0];
	var fecha2 = $("#fecha_arqueo_fin").length ? $("#fecha_arqueo_fin").val() : new Date().toISOString().split("T")[0];
	var valor = $("#valor_fact").length ? $("#valor_fact").val() : 0;
	mostrarOverlay();
	$.post("lista_causacion_arqueo.php", { id_doc: id, id_detalle: detalle, fecha: fecha, id_facturador: id_facturador, fecha1: fecha1, fecha2: fecha2, valor: valor }, function (he) {
		$("#divTamModalForms").removeClass("modal-sm");
		$("#divTamModalForms").removeClass("modal-lg");
		$("#divTamModalForms").addClass("modal-xl");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
	}).always(() => { ocultarOverlay(); });
};
// Carga el listado de imputación presupuestal para ingresos
let cargaPresupuestoIng = function (dato) {

	/*
	let id_pto_do = id_ctb_doc.value;
	$.post("lista_causacion_presupuesto.php", { id_doc: id_pto_do }, function (he) {
		$("#divTamModalForms").removeClass("modal-sm");
		$("#divTamModalForms").removeClass("modal-lg");
		$("#divTamModalForms").addClass("modal-xl");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
	});*/
};
$('#modificartableMvtoTesoreriaPagos').on('click', '.modificar', function () {
	var id_detalle = $(this).attr('text');
	let id_doc = $("#id_ctb_tipo").val();
	let id_var = $("#var_tip").val();
	GetFormDocCtb(id_doc, id_var, id_detalle);
});
$('#modificartableMvtoTesoreriaPagos').on('click', '.editarCaja', function () {
	var id_detalle = $(this).attr('text');
	let id_doc = $("#id_ctb_tipo").val();
	let id_var = $("#var_tip").val();
	GetFormDocCaja(id_doc, id_var, id_detalle);
});
// Carga el listado de imputación presupuestal para ingresos
let cargaLegalizacionCajaMenor = function (dato) {
	let id_pto_do = id_ctb_doc.value;
	mostrarOverlay();
	$.post("lista_caja_menor_legalizacion.php", { id_doc: id_pto_do }, function (he) {
		$("#divTamModalForms").removeClass("modal-lg");
		$("#divTamModalForms").removeClass("modal-sm");
		$("#divTamModalForms").addClass("modal-xl");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
	}).always(() => { ocultarOverlay(); });
};

// Cargar lista de causaciones para adicionar al pago del tercero
let cargaListaCausaciones = function (boton) {
	let id_cop = $('#id_cop_pag').val();
	let id_tercero = $("#id_tercero").val();
	var id_doc_rad = $("#id_doc_rad").length ? $("#id_doc_rad").val() : 0;
	var data, url;
	if (id_doc_rad > 0) {
		data = { id_rad: id_doc_rad, id_tercero: id_tercero };
		url = "lista_causacion_rads.php";
	} else {
		data = { id_cop: id_cop, id_tercero: id_tercero };
		url = "lista_causacion_listas_ter.php";
	}
	mostrarOverlay();
	$.post(url, data, function (he) {
		$("#divTamModalForms").removeClass("modal-sm");
		$("#divTamModalForms").removeClass("modal-lg");
		$("#divTamModalForms").addClass("modal-xl");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
	}).always(() => { ocultarOverlay(); });
};

// Cargar lista de causaciones para adicionar al pago del tercero
let cargaListaInputaciones = function (dato) {
	// obtener el id del id_ctb_cop
	let id_ctb_d = id_ctb_doc.value;
	mostrarOverlay();
	$.post("lista_causacion_rubros_consultar.php", { id_doc: id_ctb_d }, function (he) {
		$("#divTamModalForms").removeClass("modal-sm");
		$("#divTamModalForms").removeClass("modal-lg");
		$("#divTamModalForms").addClass("modal-xl");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
	}).always(() => { ocultarOverlay(); });
};

// Cargar lista de obligaciones para pagar
function cargarListaDetallePago(id_cop, id_doc) {
	let tipo_dato = $("#id_ctb_tipo").val();
	let tipo_movi = $("#var_tip").val();
	$('<form action="lista_documentos_pag.php" method="post">' +
		'<input type="hidden" name="id_cop" value="' + id_cop + '" />' +
		'<input type="hidden" name="id_doc" value="' + id_doc + '" />' +
		'<input type="hidden" name="tipo_dato" value="' + tipo_dato + '" />' +
		'<input type="hidden" name="tipo_var" value="' + tipo_movi + '" />' +
		'</form>').appendTo("body").submit();
}

function ListarDetallePago2(id_cop, id_doc, tipo_dato, tipo_movi) {
	$('<form action="lista_documentos_pag.php" method="post">' +
		'<input type="hidden" name="id_cop" value="' + id_cop + '" />' +
		'<input type="hidden" name="id_doc" value="' + id_doc + '" />' +
		'<input type="hidden" name="tipo_dato" value="' + tipo_dato + '" />' +
		'<input type="hidden" name="tipo_var" value="' + tipo_movi + '" />' +
		'</form>').appendTo("body").submit();
}
// Cargar lista de obligaciones para pagar
function cargarListaArqueoConsignacion(id_doc) {
	let tipo_dato = $("#id_ctb_tipo").val();
	let tipo_movi = $("#var_tip").val();
	console.log(id_doc);
	$(
		'<form action="lista_documentos_pag.php" method="post"><input type="hidden" name="id_arq" value="' +
		id_doc +
		'" /><input type="hidden" name="tipo_dato" value="' +
		tipo_dato +
		'" /><input type="hidden" name="tipo_var" value="' +
		tipo_movi +
		'" />/n</form>'
	)
		.appendTo("body")
		.submit();
}

function cargarListaObligacionRads(id_doc_rad) {
	let tipo_dato = $("#id_ctb_tipo").val();
	let tipo_movi = $("#var_tip").val();
	$(
		'<form action="lista_documentos_pag.php" method="post">' +
		'<input type="hidden" name="id_doc" value="0" />' +
		'<input type="hidden" name="tipo_dato" value="' + tipo_dato + '" />' +
		'<input type="hidden" name="tipo_var" value="' + tipo_movi + '" />' +
		'<input type="hidden" name="id_doc_rad" value="' + id_doc_rad + '" />' +
		'</form>'
	)
		.appendTo("body")
		.submit();
}

// Cargar lista de obligaciones para pagar
function cargarListaDetallePagoEdit(id_doc) {
	let tipo_dato = $("#id_ctb_tipo").val(); // tiene el id_doc_fuente ej  7 - nota bancaria
	let tipo_movi = $("#var_tip").val();
	let url;
	if (tipo_dato == '14') {
		url = 'lista_documentos_caja.php';
	} else {
		url = 'lista_documentos_pag.php';

	}

	$('<form action="' + url + '" method="post"><input type="hidden" name="id_doc" value="' +
		id_doc +
		'" /><input type="hidden" name="tipo_dato" value="' +
		tipo_dato +
		'" /><input type="hidden" name="tipo_var" value="' +
		tipo_movi +
		'" />/n</form>'
	)
		.appendTo("body")
		.submit();
}
// Terminar de registrar movimientos de detalle  verificando sumas sumas iguales
let terminarDetalleTes = function (dato, tipo) {
	let dif = $("#total").val();
	if (dif != 0) {
		mjeError("Las sumas deben ser iguales..", "Puede usar doble click en la casilla para verificar");
	} else {
		cambiaListadoTesoreria(dato, tipo);
	}
};
// Recargar a la tabla de documento contable  por acciones en el select
function cambiaListadoTesoreria(dato, tipo) {
	$('<form action="lista_documentos_com.php" method="post">' +
		'<input type="hidden" name="id_tipo_doc" value="' + dato + '" />' +
		'<input type="hidden" name="var" value="' + tipo + '" />' +
		'</form>').appendTo("body").submit();
}
let buscarConsecutivoTeso = function (doc) {
	let fecha = $("#fecha").val();
	// verificar si ya exite numero de id_ctb_doc.value
	if (id_ctb_doc.value < 1) {
		mostrarOverlay();
		fetch("datos/consultar/consulta_consecutivo_conta.php", {
			method: "POST",
			body: JSON.stringify({ fecha: fecha, documento: doc }),
		})
			.then((response) => response.json())
			.then((response) => {
				console.log(response);
				console.log("respuesta");
				$("#numDoc").val(response[0].numero);
			})
			.catch((error) => {
				console.log("Error:");
			})
			.finally(() => {
				ocultarOverlay();
			});
	}
};
// Cargar lista de rubros para realizar el pago del valor
let cargaRubrosPago = function (dato, boton) {
	let id_doc = id_ctb_doc.value;
	if (id_doc == 0) {
		mjeError("Seleccione un documento contable", "Verifique");
		return false;
	} else {
		mostrarOverlay();
		$.post("lista_causacion_obligacion_rubros.php", { id_cop: dato, id_doc: id_doc }, function (he) {
			$("#divTamModalForms").removeClass("modal-sm");
			$("#divTamModalForms").removeClass("modal-3x");
			$("#divTamModalForms").removeClass("modal-lg");
			$("#divTamModalForms").addClass("modal-xl");
			$("#divModalForms").modal("show");
			$("#divForms").html(he);
		}).always(() => { ocultarOverlay(); });
	}
};

let cargaRubroPagInvoice = function (dato, boton, factura) {
	let id_doc = id_ctb_doc.value;
	let fecha = $("#fecha").val();
	let obj = $("#objeto").val();
	if (id_doc == 0) {
		mjeError("Seleccione un documento contable", "Verifique");
		return false;
	} else {
		mostrarOverlay();
		$.post("lista_causacion_obligacion_rads.php", { id_cop: dato, id_doc: id_doc, fecha: fecha, objeto: obj, factura: factura }, function (he) {
			$("#divTamModalForms").removeClass("modal-sm");
			$("#divTamModalForms").removeClass("modal-3x");
			$("#divTamModalForms").removeClass("modal-lg");
			$("#divTamModalForms").addClass("modal-xl");
			$("#divModalForms").modal("show");
			$("#divForms").html(he);
		}).always(() => { ocultarOverlay(); });
	}
};
// Guardar los rubros y el valor de la afectación presupuestal asociada a la cuenta por pagar
let rubrosaPagar = function (boton, opc = 0) {
	var max = 0;
	var bandera = true;
	var valor;
	$('.is-invalid').removeClass('is-invalid');
	//recorrer las input con clases detalle-pag 
	$.each($('.detalle-pag'), function () {
		max = $(this).attr('max');
		//quitar las comas y convertir a numero
		valor = $(this).val().replace(/\,/g, "", "");
		if (Number(valor) < 0 || Number(valor) > max) {
			$(this).addClass('is-invalid');
			$(this).focus();
			mjeError('El valor no puede ser menor a cero o mayor al saldo', '');
			bandera = false;
		}
	});
	if (bandera) {
		var data = $('#rubrosPagar').serialize();
		var url = "datos/registrar/registrar_mvto_pago.php";
		if (opc == 1) {
			url = "datos/registrar/registrar_mvto_recaudo.php";
		}
		mostrarOverlay();
		$.ajax({
			type: 'POST',
			url: url,
			data: data,
			dataType: 'json',
			success: function (r) {
				if (r.status == 'ok') {
					valor = r.valor;
					$('#valor').val(valor.toLocaleString('es-MX'));
					mje('Proceso realizado correctamente', 'Exito');
				} else {
					mjeError('Error: ' + r.msg);
				}
			}
		}).always(function () {
			ocultarOverlay();
		});
	}
	return false;
};
function GuardaDocPag(id) {
	$('.is-invalid').removeClass('is-invalid');
	if ($('#fecha').val() == '') {
		$('#fecha').addClass('is-invalid');
		$('#fecha').focus();
		mjeError('La fecha no puede estar vacia');
	} else if ($('#fec_cierre').val() >= $("#fecha").val()) {
		$("#fecha").focus();
		$("#fecha").addClass('is-invalid');
		mjeError("Fecha debe ser mayor a la fecha de cierre de Tesorería:<br> <b>" + $('#fec_cierre').val()) + "</b>";
	} else if (Number($('#numDoc').val()) <= 0) {
		$('#numDoc').addClass('is-invalid');
		$('#numDoc').focus();
		mjeError('El número de documento debe ser mayor a cero');
	} else if ($('#id_tercero').val() == '0') {
		$('#terceromov').addClass('is-invalid');
		$('#terceromov').focus();
		mjeError('El tercero no puede estar vacio');
	} else if ($('#objeto').val() == '') {
		$('#objeto').addClass('is-invalid');
		$('#objeto').focus();
		mjeError('El objeto no puede estar vacio');
	} else {
		var band = true;
		if ($('#id_caja').length) {
			if ($('#id_caja').val() == '0') {
				$('#id_caja').addClass('is-invalid');
				$('#id_caja').focus();
				mjeError('La caja no puede estar vacia');
				band = false;
			}
		}
		if (band) {
			var datos = $('#formGetMvtoTes').serialize() + '&id=' + id;
			url = "datos/registrar/registrar_mvto_contable_doc_pag.php";
			mostrarOverlay();
			$.ajax({
				type: 'POST',
				url: url,
				data: datos,
				dataType: 'json',
				success: function (r) {
					if (r.status == 'ok') {
						$('#divModalForms').modal('hide');
						mje('Proceso realizado correctamente');
						if ($('#tableMvtoTesoreriaPagos').length) {
							$('#tableMvtoTesoreriaPagos').DataTable().ajax.reload(null, false);
						}
						if ($('#tableMvtoContableDetallePag').length) {
							setTimeout(function () {
								ListarDetallePago2(0, r.id, $('#tipodato').val(), $('#tipo_var').val());
							}, 400);
						}
					} else {
						mjeError('Error:', r.msg);
					}

				}
			}).always(() => {
				ocultarOverlay();
			});
		}
	}
}
// 
function GuardaDocPagInvoice(id) {
	$('.is-invalid').removeClass('is-invalid');
	if ($('#fecha').val() == '') {
		$('#fecha').addClass('is-invalid');
		$('#fecha').focus();
		mjeError('La fecha no puede estar vacia');
	} else if ($('#fec_cierre').val() >= $("#fecha").val()) {
		$("#fecha").focus();
		$("#fecha").addClass('is-invalid');
		mjeError("Fecha debe ser mayor a la fecha de cierre de Tesorería:<br> <b>" + $('#fec_cierre').val()) + "</b>";
	} else if (Number($('#numDoc').val()) <= 0) {
		$('#numDoc').addClass('is-invalid');
		$('#numDoc').focus();
		mjeError('El número de documento debe ser mayor a cero');
	} else if ($('#id_tercero').val() == '0') {
		$('#terceromov').addClass('is-invalid');
		$('#terceromov').focus();
		mjeError('El tercero no puede estar vacio');
	} else if ($('#objeto').val() == '') {
		$('#objeto').addClass('is-invalid');
		$('#objeto').focus();
		mjeError('El objeto no puede estar vacio');
	} else {
		var datos = $('#formGetMvtoTes').serialize() + '&id=' + id;
		url = "datos/registrar/registrar_mvto_contable_doc_pag.php";
		mostrarOverlay();
		$.ajax({
			type: 'POST',
			url: url,
			data: datos,
			dataType: 'json',
			success: function (r) {
				if (r.status == 'ok') {
					$('#divModalForms').modal('hide');
					mje('Proceso realizado correctamente');
					$('#tableMvtoTesoreriaPagos').DataTable().ajax.reload(null, false);
					if ($('#tableMvtoContableDetallePag').length) {
						setTimeout(function () {
							ListarDetallePago2(0, r.id, $('#tipodato').val(), 1);
						}, 400);
					}
				} else {
					mjeError('Error:', r.msg);
				}

			}
		}).always(() => {
			ocultarOverlay();
		});
	}
}
// Procesar causación de cuentas por pagar con boton guardar
$('#divModalForms').on('click', '.relPagos', function () {
	var id = $(this).attr('text');
	GuardaDocPag(id);
});

$('#divModalForms').on('click', '#gestionarMvtoCtbPag', function () {
	/*
	var id = $(this).attr('text');
	$('<form action="lista_documentos_pag.php" method="post">' +
		'<input type="hidden" name="id_doc" value="' + id + '" />' +
		'</form>').appendTo("body").submit();
	*/
	var id = $(this).attr('text');
	GuardaDocPag(id);
});
$('#GuardaDocMvtoPag').on('click', function () {
	var id = $(this).attr('text');
	GuardaDocPag(id);
});

$('#divModalForms').on('click', '#gestionarMvtoCtbCaja', function () {
	var id = $(this).attr('text');
	$('.is-invalid').removeClass('is-invalid');
	if ($('#slcTipActo').val() == '0') {
		$('#slcTipActo').addClass('is-invalid');
		$('#slcTipActo').focus();
		mjeError('El tipo de acto no puede estar vacio');
	} else if ($('#numActo').val() == '') {
		$('#numActo').addClass('is-invalid');
		$('#numActo').focus();
		mjeError('El número de acto no puede estar vacio');
	} else if ($('#txtNomCaja').val() == '') {
		$('#txtNomCaja').addClass('is-invalid');
		$('#txtNomCaja').focus();
		mjeError('El nombre de la caja no puede estar vacio');
	} else if ($('#fecIniciaCaja').val() == '') {
		$('#fecIniciaCaja').addClass('is-invalid');
		$('#fecIniciaCaja').focus();
		mjeError('La fecha de inicio no puede estar vacia');
	} else if ($('#fecActoDc').val() == '') {
		$('#fecActoDc').addClass('is-invalid');
		$('#fecActoDc').focus();
		mjeError('La fecha del acto no puede estar vacia');
	} else if ($('#txtPoliza').val() == '') {
		$('#txtPoliza').addClass('is-invalid');
		$('#txtPoliza').focus();
		mjeError('La poliza no puede estar vacia');
	} else if (Number($('#valTotal').val()) <= 0) {
		$('#valTotal').addClass('is-invalid');
		$('#valTotal').focus();
		mjeError('El valor total debe ser mayor a cero');
	} else if (Number($('#valMinimo').val()) <= 0) {
		$('#valMinimo').addClass('is-invalid');
		$('#valMinimo').focus();
		mjeError('El valor minimo debe ser mayor a cero');
	} else if (Number($('#porcentajeCs').val()) <= 0) {
		$('#porcentajeCs').addClass('is-invalid');
		$('#porcentajeCs').focus();
		mjeError('El porcentaje de caja menor debe ser mayor a cero');
	} else {
		var datos = $('#formGetMvtoCaja').serialize() + '&id=' + id;
		url = "datos/registrar/registrar_mvto_contable_caja.php";
		mostrarOverlay();
		$.ajax({
			type: 'POST',
			url: url,
			data: datos,
			success: function (r) {
				if (r == 'ok') {
					$('#divModalForms').modal('hide');
					mje('Proceso realizado correctamente');
					$('#tableMvtoTesoreriaPagos').DataTable().ajax.reload(null, false);
				} else {
					mjeError('Error:', r);
				}

			}
		}).always(() => {
			ocultarOverlay();
		});
	}
	return false;

});
/*
const procesaCausacionPago = (id) => {
	let formEnvio = new FormData(formAddDetallePag);
	for (var pair of formEnvio.entries()) {
		console.log(pair[0] + ", " + pair[1]);
		// Espacio para validaciones
		if (formEnvio.get("fechaDoc") == "") {
			document.querySelector("#fechaDoc").focus();
			mjeError("Debe digitar un valor valido para el documento ", "");
			return false;
		}
		// verificar que el valor de la fecha no sea menor a min
		let fecha = formEnvio.get("fecha");
		// consulto el valor de min del input fecha
		let min = document.querySelector("#fecha").min;
		if (fecha < min) {
			document.querySelector("#fecha").focus();
			mjeError("La fecha no puede ser menor a la fecha de cierre ", "Fecha abierta " + min);
			return false;
		}
		if (formEnvio.get("valor_pagar") == "") {
			document.querySelector("#valor").focus();
			mjeError("Debe digitar un valor valido para el documento ", "");
			return false;
		}
		// Validar campo tercero id_tercero
		if (formEnvio.get("id_tercero") == "") {
			document.querySelector("#id_tercero").focus();
			mjeError("Debe seleccionar un tercero ", "");
			return false;
		}
	}
	fetch("datos/registrar/registrar_mvto_contable_doc_pag.php", {
		method: "POST",
		body: formEnvio,
	})
		.then((response) => response.json())
		.then((response) => {
			console.log(response);
			if (response[0].value == "ok" || response[0].value == "mod") {
				id_ctb_doc.value = response[0].id;
				mje("Registro guardado");
			} else {
				mjeError("Error al guardar");
			}
		})
		.catch((error) => {
			console.log("Error:");
		});
};*/
//Enviar nómina (Soporte electrónico)
const EnviarNomina = (boton) => {
	let id = boton.value;
	let url = ValueInput('host') + "/src/nomina/electronica/php/controladores/enviar_nomina.php";
	mostrarOverlay();
	fetch(url, {
		method: "POST",
		body: JSON.stringify({ id: id }),
	})
		.then((response) => response.json())
		.then((response) => {
			console.log(response);
			if (response.value == "ok") {
				$('#tableMvtoTesoreriaPagos').DataTable().ajax.reload(null, false);
				let mensaje = response.msg;
				if (response.incorrectos > 0) {
					let listaErrores = response.errores.map(e => '<li>' + e + '</li>').join('');
					mensaje += '<br><br><b>' + response.incorrectos + ' empleado(s) con error:</b><ul>' + listaErrores + '</ul>';
				}
				mje(mensaje);
			} else {
				mjeError(response.msg);
			}
		})
		.catch((error) => {
			console.log("Error al enviar nómina:", error);
			mjeError("Error de conexión al enviar nómina electrónica");
		})
		.finally(() => {
			ocultarOverlay();
		});
};

document.addEventListener("keyup", (e) => {
	if (e.target.id == "codigoCta") {
		$("#codigoCta").autocomplete({
			source: function (request, response) {
				$.ajax({
					url: "datos/consultar/consultaPgcp.php",
					type: "post",
					dataType: "json",
					data: {
						search: request.term,
					},
					success: function (data) {
						response(data);
					},
				});
			},
			select: function (event, ui) {
				$("#codigoCta").val(ui.item.label);
				$("#id_codigoCta").val(ui.item.id);
				$("#tipoDato").val(ui.item.tipo_dato);
				return false;
			},
		});
	}
});
// Funcion para agregar o editar registros contables en el libro auxiliar
function GestMvtoDetallePag(elemento) {
	$('.is-invalid').removeClass('is-invalid');
	var opc = elemento.getAttribute('text');
	var fila = elemento.closest('tr');
	var tipoDato = fila.querySelector('input[name="tipoDato"]');
	var codigoCta = fila.querySelector('input[name="codigoCta"]');
	var idTercero = fila.querySelector('input[name="idTercero"]');
	var bTercero = fila.querySelector('input[name="bTercero"]');
	var valorDebito = fila.querySelector('input[name="valorDebito"]');
	var valorCredito = fila.querySelector('input[name="valorCredito"]');
	var id_codigoCta = fila.querySelector('input[name="id_codigoCta"]');
	if (tipoDato.value == 'M' || tipoDato.value == '0') {
		codigoCta.focus();
		mjeError('La cuenta seleccionada no es de tipo detalle', '');
		codigoCta.classList.add('is-invalid');
	} else if (idTercero.value == '0') {
		bTercero.focus();
		mjeError('El tercero no puede estar vacio', '');
		bTercero.classList.add('is-invalid');
	} else if (Number(valorDebito.value) == 0 && Number(valorCredito.value) == 0 || (Number(valorDebito.value) > 0 && Number(valorCredito.value) > 0)) {
		valorDebito.focus();
		mjeError('El valor del debito o credito debe ser mayor a cero', '');
		valorDebito.classList.add('is-invalid');
		valorCredito.classList.add('is-invalid');
	} else {
		var datos = new FormData();
		datos.append('id_ctb_doc', $('#id_ctb_doc').val());
		datos.append('idTercero', idTercero.value);
		datos.append('id_crpp', $('#id_crpp').val());
		datos.append('id_codigoCta', id_codigoCta.value);
		datos.append('valorDebito', valorDebito.value);
		datos.append('valorCredito', valorCredito.value);
		datos.append('opcion', opc);
		var url = 'datos/registrar/registrar_mvto_contable_det.php';
		mostrarOverlay();
		fetch(url, {
			method: "POST",
			body: datos,
		})
			.then((response) => response.text())
			.then((response) => {
				if (response == "ok") {
					if (opc == '0') {
						$('#codigoCta').val('');
						$('#id_codigoCta').val('0');
						$('#tipoDato').val('0');
						$('#bTercero').val('');
						$('#idTercero').val('');
						$('#valorDebito').val('0');
						$('#valorCredito').val('0');
						$('#tipoDato').val('');
					}
					$('#tableMvtoContableDetallePag').DataTable().ajax.reload(function (json) {
						// Obtener los datos del tfoot de la DataTable
						var tfootData = json.tfoot;
						// Construir el tfoot de la DataTable
						var tfootHtml = '<tfoot><tr>';
						$.each(tfootData, function (index, value) {
							tfootHtml += '<th>' + value + '</th>';
						});
						tfootHtml += '</tr></tfoot>';
						// Reemplazar el tfoot existente en la tabla
						$('#tableMvtoContableDetallePag').find('tfoot').remove();
						$('#tableMvtoContableDetallePag').append(tfootHtml);
					});
					mje('Registro exitoso');
				} else {
					mjeError('Error:', response);
				}
			}).catch((error) => {
				console.error('Error:', error);
			}).finally(() => {
				ocultarOverlay();
			});
	}
	return false;
};
// Eliminar un registro de detalles
const eliminarRegistroDetalletesPag = (id) => {
	// mensaje de confirmación
	Swal.fire({
		title: "¿Está seguro de eliminar el registro?",
		text: "No podrá revertir esta acción",
		icon: "warning",
		showCancelButton: true,
		confirmButtonColor: "#3085d6",
		cancelButtonColor: "#d33",
		confirmButtonText: "Si, eliminar",
		cancelButtonText: "Cancelar",
	}).then((result) => {
		if (result.isConfirmed) {
			fetch("datos/eliminar/eliminar_mvto_libaux.php", {
				method: "POST",
				body: JSON.stringify({ id: id }),
			})
				.then((response) => response.json())
				.then((response) => {
					if (response.status == "ok") {
						$('#tableMvtoContableDetallePag').DataTable().ajax.reload(function (data) {
							// Obtener los datos del tfoot de la DataTable
							var tfootData = data.tfoot;
							// Construir el tfoot de la DataTable
							var tfootHtml = '<tfoot><tr>';
							$.each(tfootData, function (index, value) {
								tfootHtml += '<th>' + value + '</th>';
							});
							tfootHtml += '</tr></tfoot>';
							// Reemplazar el tfoot existente en la tabla
							$('#tableMvtoContableDetallePag').find('tfoot').remove();
							$('#tableMvtoContableDetallePag').append(tfootHtml);
						});
						mje("Registro eliminado");
					} else {
						mjeError("Error: " + response.msg);
					}
				})
				.catch((error) => {
					console.log("Error:");
				});
		}
	});
};
$("#modificartableMvtoContableDetallePag").on('click', '.modificar', function () {
	var id = $(this).attr("text");
	var fila = $(this).parent().parent().parent();
	mostrarOverlay();
	$.ajax({
		type: "POST",
		url: "datos/consultar/modifica_detalle_libaux.php",
		data: { id: id },
		dataType: "json",
		success: function (res) {
			if (res.status == "ok") {
				var celdas = fila.find('td');
				var pos = 1;
				celdas.each(function () {
					$(this).html(res[pos]);
					pos++;
				});
			} else {
				mjeError(res.msg, "Error en la consulta");
			}
		},
	}).always(() => {
		ocultarOverlay();
	});
});
$("#tableMvtoContableDetallePag").on("input", ".bTercero", function () {
	var fila = $(this).closest("tr");
	var idTercero = fila.find("input[name='idTercero']");
	$(this).autocomplete({
		source: function (request, response) {
			mostrarOverlay();
			$.ajax({
				url: ValueInput('host') + "/src/presupuesto/datos/consultar/buscar_terceros.php",
				type: "post",
				dataType: "json",
				data: {
					term: request.term
				},
				success: function (data) {
					response(data);
				}
			}).always(() => {
				ocultarOverlay();
			});
		},
		minLength: 2,
		select: function (event, ui) {
			idTercero.val(ui.item.id);
		}
	});
});
// Eliminar documento contable ctb_doc
const eliminarRegistroTec = (id) => {
	// mensaje de confirmación
	Swal.fire({
		title: "¿Está seguro de eliminar el registro?",
		text: "No podrá revertir esta acción",
		icon: "warning",
		showCancelButton: true,
		confirmButtonColor: "#3085d6",
		cancelButtonColor: "#d33",
		confirmButtonText: "Si, eliminar",
		cancelButtonText: "Cancelar",
	}).then((result) => {
		if (result.isConfirmed) {
			mostrarOverlay();
			fetch("datos/eliminar/eliminar_mvto_doc.php", {
				method: "POST",
				body: JSON.stringify({ id: id }),
			})
				.then((response) => response.json())
				.then((response) => {
					if (response.status == "ok") {
						mje("Registro eliminado");
						$('#tableMvtoTesoreriaPagos').DataTable().ajax.reload(null, false);
					} else {
						mjeError("Error al eliminar: " + response.msg);
					}
				})
				.catch((error) => {
					console.error("Error:", error);
				})
				.finally(() => {
					ocultarOverlay();
				});
		}
	});
};
const eliminarRegistroCaja = (id) => {
	// mensaje de confirmación
	Swal.fire({
		title: "¿Está seguro de eliminar el registro?",
		text: "No podrá revertir esta acción",
		icon: "warning",
		showCancelButton: true,
		confirmButtonColor: "#3085d6",
		cancelButtonColor: "#d33",
		confirmButtonText: "Si, eliminar",
		cancelButtonText: "Cancelar",
	}).then((result) => {
		if (result.isConfirmed) {
			mostrarOverlay();
			fetch("datos/eliminar/eliminar_mvto_caja.php", {
				method: "POST",
				body: JSON.stringify({ id: id }),
			})
				.then((response) => response.json())
				.then((response) => {
					if (response.status == "ok") {
						mje("Registro eliminado");
						$('#tableMvtoTesoreriaPagos').DataTable().ajax.reload(null, false);
					} else {
						mjeError("Error al eliminar: " + response.msg);
					}
				})
				.catch((error) => {
					console.error("Error:", error);
				})
				.finally(() => {
					ocultarOverlay();
				});
		}
	});
};

function cargarResponsableCaja(id_caja, id_detalle) {
	mostrarOverlay();
	$.post("lista_caja_menor_responsable.php", { id_caja: id_caja, id_detalle: id_detalle }, function (he) {
		$("#divTamModalForms").removeClass("modal-sm");
		$("#divTamModalForms").removeClass("modal-lg");
		$("#divTamModalForms").addClass("modal-xl");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
		ocultarOverlay();
	});
}

document.addEventListener("keyup", (e) => {
	if (e.target.id == "tercerocrp") {
		$("#tercerocrp").autocomplete({
			source: function (request, response) {
				mostrarOverlay();
				$.ajax({
					url: "datos/consultar/buscar_terceros.php",
					type: "post",
					dataType: "json",
					data: {
						term: request.term
					},
					success: function (data) {
						response(data);
					}
				}).always(function () {
					ocultarOverlay();
				});
			},
			minLength: 2,
			select: function (event, ui) {
				$('#id_tercero').val(ui.item.id);
			}
		});
	}
});

function cargarListaDetallePag(id_doc) {
	/* $('<form action="lista_documentos_det.php" method="post"><input type="hidden" name="id_doc" value="' + id_doc + '" /></form>')
	  .appendTo("body")
	  .submit();
	  */
	let ruta = {
		url: "lista_documentos_pag.php",
		name1: "id_doc",
		valor1: id_doc,
		name2: "tipo_dato",
		valor2: "NCXP",
	};
	redireccionar2(ruta);
}
function GuardaRespCaja() {
	var id = $('#id_caja').val();
	$('.is-invalid').removeClass('is-invalid');
	if ($('#id_tercero').val() == '0') {
		$('#tercerocrp').addClass('is-invalid');
		$('#tercerocrp').focus();
		mjeError('El responsable no puede estar vacio');
	} else if ($('#fecha_ini').val() == '') {
		$('#fecha_ini').addClass('is-invalid');
		$('#fecha_ini').focus();
		mjeError('La fecha de inicio no puede estar vacia');
	} else if ($('#fecha_fin').val() == '') {
		$('#fecha_fin').addClass('is-invalid');
		$('#fecha_fin').focus();
		mjeError('La fecha de fin no puede estar vacia');
	} else if ($('#fecha_ini').val() > $('#fecha_fin').val()) {
		$('#fecha_ini').addClass('is-invalid');
		$('#fecha_ini').focus();
		mjeError('La fecha de inicio no puede ser mayor a la fecha de fin');
	} else if (Number($('#reg').val()) == 1 && Number($('#id_detalle').val()) == 0) {
		mjeError('Esta caja ya tiene un usuario activo responsable', 'Desactive los usuarios anteriores');
	} else {
		var data = $('#formAddResponsableCaja').serialize();
		mostrarOverlay();
		$.ajax({
			type: 'POST',
			url: 'datos/registrar/guarda_resposable.php',
			data: data,
			dataType: 'json',
			success: function (r) {
				if (r.status == 'ok') {
					cargarResponsableCaja(id, 0);
					mje('Proceso realizado correctamente', 'Exito');
				} else {
					mjeError('Error: ' + r.msg);
				}
			}
		}).always(() => {
			ocultarOverlay();
		});
	}
}

document.addEventListener("keyup", (e) => {
	if (e.target.id == "rubroCod") {
		$("#rubroCod").autocomplete({
			source: function (request, response) {
				mostrarOverlay();
				$.ajax({
					url: ValueInput('host') + '/src/presupuesto/datos/consultar/consultaRubrosMod.php',
					type: "post",
					dataType: "json",
					data: {
						search: request.term,
						id_pto: $('#id_pto_movto').val(),
					},
					success: function (data) {
						response(data);
					},
				}).always(function () {
					ocultarOverlay();
				});
			},
			select: function (event, ui) {
				$("#rubroCod").val(ui.item.label);
				$("#id_rubroCod").val(ui.item.value);
				$("#tipoRubro").val(ui.item.tipo);
				return false;
			},
			focus: function (event, ui) {
				$("#rubroCod").val(ui.item.label);
				$("#id_rubroCod").val(ui.item.value);
				$("#tipoRubro").val(ui.item.tipo);
				return false;
			},
		});
	}
});

function GuardarRubrosCaja() {
	var id = $('#id_caja').val();
	$('.is-invalid').removeClass('is-invalid');
	if ($('#slcConcepto').val() == '0') {
		$('#slcConcepto').addClass('is-invalid');
		$('#slcConcepto').focus();
		mjeError('Debe seleccionar un tipo de gasto');
	} else if (Number($('#numValor').val()) <= 0) {
		$('#numValor').addClass('is-invalid');
		$('#numValor').focus();
		mjeError('El valor no puede ser menor o igual a cero');
	} else if (Number($('#numValor').val()) > Number($('#numValor').attr('max'))) {
		$('#numValor').addClass('is-invalid');
		$('#numValor').focus();
		mjeError('El valor no puede ser mayor al saldo ' + $('#numValor').attr('max'));
	} else if ($('#id_rubroCod').val() == '0') {
		$('#rubroCod').addClass('is-invalid');
		$('#rubroCod').focus();
		mjeError('Debe seleccionar un tipo de rubro');
	} else if ($('#tipoRubro').val() == '0') {
		$('#rubroCod').addClass('is-invalid');
		$('#rubroCod').focus();
		mjeError('El rubro no es un detalle', 'Seleccione un rubro de detalle');
	} else if ($('#id_codigoCta').val() == '0') {
		$('#codigoCta').addClass('is-invalid');
		$('#codigoCta').focus();
		mjeError('Debe seleccionar una cuenta contable');
	} else if ($('#tipoDato').val() != 'D') {
		$('#codigoCta').addClass('is-invalid');
		$('#codigoCta').focus();
		mjeError('La cuenta seleccionada no es de tipo detalle', 'Seleccione una cuenta de detalle');
	} else {
		var data = $('#formAddRubrosCaja').serialize();
		mostrarOverlay();
		$.ajax({
			type: 'POST',
			url: 'datos/registrar/guarda_rubros.php',
			data: data,
			dataType: 'json',
			success: function (r) {
				if (r.status == 'ok') {
					cargarRubrosCaja(id, 0);
					mje('Proceso realizado correctamente', 'Exito');
				} else {
					mjeError('Error: ' + r.msg);
				}
			}
		}).always(() => {
			ocultarOverlay();
		});
	}
}
var DetalleImputacionCajaMenor = function () {
	var band = true;
	var valor = 0;
	var min, max;
	$('.is-invalid').removeClass('is-invalid');
	$('.ValImputacion').each(function () {
		valor = $(this).val();
		min = Number($(this).attr('min'));
		max = Number($(this).attr('max'));
		valor = Number(valor.replace(/\,/g, "", ""));
		if (valor < min || valor > max) {
			$(this).addClass('is-invalid');
			$(this).focus();
			mjeError('El valor debe estar entre ' + min.toLocaleString("es-MX") + ' y ' + max.toLocaleString("es-MX"));
			band = false;
			return false;
		}
	});
	if (band) {
		var id_ctb_doc = $('#id_ctb_doc').val();
		var data = $('#formImputacion').serialize() + '&id_ctb_doc=' + id_ctb_doc;
		mostrarOverlay();
		$.ajax({
			type: 'POST',
			dataType: 'json',
			url: 'datos/registrar/registrar_mvto_caja.php',
			data: data,
			success: function (r) {
				if (r.status == 'ok') {
					$('#valor').val(r.acumulado);
					mje('Proceso realizado correctamente');
				} else {
					mjeError('Error:', r.msg);
				}
			}
		}).always(() => {
			ocultarOverlay();
		});
	}
};
function EditResponsableCaja(detalle) {
	let id = $('#id_caja').val();
	cargarResponsableCaja(id, detalle);
	$('#tercerocrp').focus();
}
function EditRubroCaja(detalle) {
	let id = $('#id_caja').val();
	cargarRubrosCaja(id, detalle);
	$('#slcConcepto').focus();
}
function EliminarRubroCaja(id) {
	let id_caja = $('#id_caja').val();
	Swal.fire({
		title: '¿Está seguro de eliminar este rubro?',
		text: "¡No podrá revertir esta acción!",
		icon: 'warning',
		showCancelButton: true,
		confirmButtonColor: '#3085d6',
		cancelButtonColor: '#d33',
		confirmButtonText: 'Sí, eliminar',
		cancelButtonText: 'Cancelar'
	}).then((result) => {
		if (result.isConfirmed) {
			mostrarOverlay();
			$.post("datos/eliminar/eliminar_rubro_caja.php", { id: id }, function (res) {
				if (res.status == 'ok') {
					cargarRubrosCaja(id_caja, 0);
					mje('Rubro eliminado correctamente');
				} else {
					mjeError(res.msg);
				}
			}, 'json').always(() => { ocultarOverlay(); });
		}
	});
}
function ModEstadoResposableCaja(id, estado) {
	let id_caja = $('#id_caja').val();
	mostrarOverlay();
	$.ajax({
		type: 'POST',
		url: 'datos/registrar/mod_estado_responsable_caja.php',
		data: { id: id, estado: estado },
		success: function (r) {
			cargarResponsableCaja(id_caja, 0);
		}
	}).always(() => {
		ocultarOverlay();
	});
	return false;
}

function cargarRubrosCaja(id_caja, id_detalle) {
	mostrarOverlay();
	$.post("lista_caja_menor_rubros.php", { id_caja: id_caja, id_detalle: id_detalle }, function (he) {
		$("#divTamModalForms").removeClass("modal-sm");
		$("#divTamModalForms").removeClass("modal-lg");
		$("#divTamModalForms").addClass("modal-xl");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
	}).always(() => { ocultarOverlay(); });
}
//============================================  FORMA DE PAGO ============================================*/

let editarFormaPago = (id_fp) => {
	cargaFormaPago(0, id_fp, null);
};

// Cargar lista de centros de costo para realizar la causación del valor
let cargaFormaPago = (cop, detalle, boton) => {
	let valor_pago = 0;
	let id_docu = id_ctb_doc.value;
	let id_cop = id_cop_pag.value;
	if (id_cop == 0) {
		valor_pago = 1;
	} else {
		valor_pago = $('#valor').length ? parseFloat(valor.value.replace(/\,/g, "", "")) : 0;
	}

	if (id_docu > 0) {
		if (valor_pago != "" || opPtoJS == '0') {
			mostrarOverlay();
			$.post("lista_causacion_formapago.php", { id_doc: id_docu, id_cop: id_cop, valor: valor_pago, id_fp: detalle }, function (he) {
				$("#divTamModalForms").removeClass("modal-sm");
				$("#divTamModalForms").removeClass("modal-lg");
				$("#divTamModalForms").removeClass("modal-3x");
				$("#divTamModalForms").addClass("modal-xl");
				$("#divModalForms").modal("show");
				$("#divForms").html(he);
			}).always(() => { ocultarOverlay(); });
		} else {
			//document.querySelector("#valor").focus();
			mjeError("No ha seleccionado un valor de la obligación");
		}
	} else {
		mjeError("No puede causar centros de costo", "Primero guarde el documento");
	}
};

// Imprimir descuentos
let imprDctosTes = (id_ctb_doc) => {
	let form = $('<form action="soportes/imprimir_formato_dctos.php" method="post" target="_blank">' +
		'<input type="hidden" name="id_ctb_doc" value="' + id_ctb_doc + '" />' +
		'</form>');
	$('body').append(form);
	form.submit();
	form.remove();
}

// ==========================================================  ARQUEO DE CAJA ============================================*/

// Calcular copagos por cajero
const calcularCopagos2 = (postData) => {
	CargaArqueoCajaTes($('#id_ctb_doc').val(), 0);
};

const SincronizarCheckAllArqueos = () => {
	const chkAll = document.getElementById('chkAllArqueos');
	if (!chkAll) return;
	let $checks;
	if ($.fn.DataTable.isDataTable('#tableArqueos')) {
		const dt = $('#tableArqueos').DataTable();
		$checks = $(dt.rows({ search: 'applied' }).nodes()).find('input[name^="arqueo"]:not(:disabled)');
	} else {
		$checks = $('input[name^="arqueo"]:not(:disabled)');
	}
	const total = $checks.length;
	const marcados = $checks.filter(':checked').length;
	chkAll.checked = total > 0 && marcados === total;
	chkAll.indeterminate = marcados > 0 && marcados < total;
};

const ToggleCheckAllArqueos = (checkAll) => {
	const isChecked = checkAll.checked;
	if ($.fn.DataTable.isDataTable('#tableArqueos')) {
		const dt = $('#tableArqueos').DataTable();
		// Selecciona o deselecciona solo los registros filtrados, incluyendo páginas ocultas
		$(dt.rows({ search: 'applied' }).nodes())
			.find('input[name^="arqueo"]:not(:disabled)')
			.prop('checked', isChecked);
	} else {
		$('input[name^="arqueo"]:not(:disabled)').prop('checked', isChecked);
	}
	SumarArqueos();
};

const SumarArqueos = () => {
	let total = 0;
	if ($.fn.DataTable.isDataTable('#tableArqueos')) {
		const dt = $('#tableArqueos').DataTable();
		$(dt.rows().nodes()).find('input[name^="arqueo"]:checked').each(function () {
			total += parseFloat($(this).val()) || 0;
		});
	} else {
		$('input[name^="arqueo"]:checked').each(function () {
			total += parseFloat($(this).val()) || 0;
		});
	}
	$('#valor_fact').val(Math.round(total * 100) / 100);
	SincronizarCheckAllArqueos();
};
// validar diferencia de arqueo a consignación
let validarDiferencia = () => {
	let valor_facturado = parseFloat(valor_fact.value.replace(/\,/g, "", ""));
	let valor_arqueo = parseFloat(valor_arq.value.replace(/\,/g, "", ""));
	let diferencia = valor_arqueo - valor_facturado;
	// validar si observacion es diferente de cero
	if (diferencia > 0) {
		observaciones.value = "MAYOR VALOR RECAUDADO " + diferencia;
	}
	if (diferencia < 0) {
		observaciones.value = "MENOR VALOR RECAUDADO " + diferencia;
	}
};

// copiar el valor de valor_fact a valor_arq
let copiarValor = function () {
	valor_arq.value = valor_fact.value;
};

//Guarda el arqueo de caja
function GuardaMvtoDetalle(id, op, boton) {
	$('.is-invalid').removeClass('is-invalid');
	if ($('#id_facturador').val() == '0') {
		$('#id_facturador').addClass('is-invalid');
		$('#id_facturador').focus();
		mjeError('Debe seleccionar un facturador');
	} else if (Number($('#valor_fact').val()) < 0) {
		$('#valor_fact').addClass('is-invalid');
		$('#valor_fact').focus();
		mjeError('El valor facturado no puede ser cero');
	} else if (Number($('#valor_arq').val()) < 0) {
		$('#valor_arq').addClass('is-invalid');
		$('#valor_arq').focus();
		mjeError('El valor del arqueo debe ser mayor a cero');
	} else {
		var data;
		if ($.fn.DataTable.isDataTable('#tableArqueos')) {
			const dt = $('#tableArqueos').DataTable();
			const formBase = $('#formAddFacturador').find(':input').not('#tableArqueos :input').serialize();
			const arqueosChecked = $(dt.rows().nodes()).find('input[name^="arqueo"]:checked').serialize();
			data = formBase + (arqueosChecked ? (formBase ? '&' : '') + arqueosChecked : '') + '&id=' + id + '&op=' + op;
		} else {
			data = $('#formAddFacturador').serialize() + '&id=' + id + '&op=' + op;
		}
		mostrarOverlay();
		$.ajax({
			type: 'POST',
			url: 'datos/registrar/registrar_mvto_arqueo_caja.php',
			data: data,
			dataType: 'json',
			success: function (r) {
				if (r.status == 'ok') {
					$('#arqueo_caja').val(r.valor);
					CargaArqueoCajaTes($('#id_ctb_doc').val(), 0);
					mje('Proceso realizado correctamente');
				} else {
					mjeError('Error:', r.msg);
				}
			}
		}).always(function () {
			ocultarOverlay();
		});
	}
}
document.addEventListener("submit", async (e) => {
	e.preventDefault();
	if (e.target.id == "formAddFacturador") {
		// Valida que descuento sea mayor a cero
		let valor = parseFloat(valor_arq.value.replace(/\,/g, "", ""));
		if (valor > 0) {
			let formEnvio = new FormData(formAddFacturador);
			for (var pair of formEnvio.entries()) {
				console.log(pair[0] + ", " + pair[1]);
				// validar que el campo id_facturador sea mayor a cero
				if (pair[0] == "id_facturador") {
					if (pair[1] == 0) {
						mjeError("No ha seleccionado un facturador");
						return false;
					}
				}
			}
			try {
				const response = await fetch("datos/registrar/registrar_mvto_arqueo_caja.php", {
					method: "POST",
					body: formEnvio,
				});

				// verificar que data existe
				if (response.ok) {
					const data = await response.text();
					valor_fact.value = 0;
					valor_arq.value = 0;
					// consultar el valor total recaudado
					const recaudado = await fetch("datos/consultar/consulta_total_recaudado.php", {
						method: "POST",
						body: JSON.stringify({ doc: id_ctb_doc.value }),
					});
					const data2 = await recaudado.json();
					arqueo_caja.value = parseFloat(data2[0].total.replace(/\,/g, "", ""));
					$("#id_facturador").val("0");
					observaciones.value = "";
					$("#tableCausacionArqueo>tbody").prepend(data);
				}
			} catch (error) {
				console.error(error);
			}
		} else {
			mjeError("El valor debe ser mayor a cero");
		}
	}
});
//Eliminar arqueo de caja en la tabla tes_causa_arqueo
let eliminarRecaduoArqeuo = (id) => {
	Swal.fire({
		title: "¿Confirma Causación de Nómina?",
		icon: "warning",
		showCancelButton: true,
		confirmButtonColor: "#00994C",
		cancelButtonColor: "#d33",
		confirmButtonText: "Si!",
		cancelButtonText: "NO",
	}).then((result) => {
		if (result.isConfirmed) {
			let ruta = "datos/eliminar/eliminar_causa_arqueo.php";
			let data = new FormData();
			data.append("id", id);
			fetch(ruta, {
				method: "POST",
				body: data,
			})
				.then((response) => response.json())
				.then((response) => {
					if (response.status == "ok") {
						mje("Registro eliminado");
						CargaArqueoCajaTes($('#id_ctb_doc').val(), 0);
					} else {
						mjeError("No se pudo eliminar el registro");
					}
				});
		}
	});
};

//=====================================================================================================================*/
// Eliminar imputacion presupuestal de ingresos
let eliminaRubroIng = async (id) => {
	try {
		const response = await fetch("datos/eliminar/eliminar_imputacion_ing.php", {
			method: "POST",
			body: JSON.stringify({ id: id }),
		});
		const data = await response.json();
		if (data[0].value == "ok") {
			mje("Registro eliminado");
			// recargar tabla tableCausacionArqueo
			$("#" + data[0].id).remove();
			valor_fact.value = 0;
		} else {
			mjeError("No se pudo eliminar el registro");
		}
	} catch (error) {
		console.error(error);
	}
};
//

// Mostrar sedes por municipio
let mostrarCuentas = function (dato) {
	let id_banco = banco.value;
	mostrarOverlay();
	fetch("datos/consultar/consulta_tes_cuentas.php", {
		method: "POST",
		body: JSON.stringify({ id: id_banco }),
	})
		.then((response) => response.text())
		.then((response) => {
			divBanco.innerHTML = response;
			if (documento) {
				documento.value = "";
			}
			forma_pago.selectedIndex = 0;
		})
		.catch((error) => {
			console.error("Error:", error);
		})
		.finally(() => {
			ocultarOverlay();
		});
};

// Mostrar cuentas pendientes de relacionar en tesoreria
let mostrarCuentasPendiente = function (dato) {
	let id_banco = banco.value;
	fetch("datos/consultar/consulta_tes_cuentas_pendiente.php", {
		method: "POST",
		body: JSON.stringify({ id: id_banco }),
	})
		.then((response) => response.text())
		.then((response) => {
			divBanco.innerHTML = response;
			if (documento) {
				documento.value = "";
			}
			forma_pago.selectedIndex = 0;
		})
		.catch((error) => {
			console.log("Error:");
		});
};

// Guarda cuenta bancaria, forma de pago y valor
var GuardaFormaPago = function (boton) {
	$('.is-invalid').removeClass('is-invalid');
	if ($('#banco').val() == '0') {
		$('#banco').addClass('is-invalid');
		$('#banco').focus();
		mjeError('Debe seleccionar un banco');
	} else if ($('#cuentas').val() == '0') {
		$('#cuentas').addClass('is-invalid');
		$('#cuentas').focus();
		mjeError('Debe seleccionar una cuenta');
	} else if ($('#forma_pago_det').val() == '0') {
		$('#forma_pago_det').addClass('is-invalid');
		$('#forma_pago_det').focus();
		mjeError('Debe seleccionar una forma de pago');
	} else if ($('#documento').val() == '') {
		$('#documento').addClass('is-invalid');
		$('#documento').focus();
		mjeError('Debe digitar un número de documento');
	} else if (Number($('#valor_pag').val()) < 0) {
		$('#valor_pag').addClass('is-invalid');
		$('#valor_pag').focus();
		mjeError('El valor debe ser mayor a cero');
	} else {
		var datos = $('#formAddFormaPago').serialize();
		var url = "datos/registrar/registrar_mvto_registrar_forma_pago.php";
		mostrarOverlay();
		$.ajax({
			type: 'POST',
			dataType: 'json',
			url: url,
			data: datos,
			success: function (r) {
				if (r.status == 'ok') {
					let value = r.valor;
					$('#forma_pago').val(value.toLocaleString('es-MX'));
					mje('Proceso realizado correctamente');
					cargaFormaPago(0, 0, boton);
				} else {
					mjeError('Error:', r.msg);
				}

			}
		}).always(function () {
			ocultarOverlay();
		});

	}
};

function DetalleArqueoCaja(id, boton) {
	mostrarOverlay();
	$.post("datos/listar/datos_detalle_facturador.php", { id: id }, function (he) {
		$("#divTamModalReg").removeClass("modal-sm");
		$("#divTamModalReg").removeClass("modal-lg");
		$("#divTamModalReg").addClass("modal-xl");
		$("#divModalReg").modal("show");
		$("#divFormsReg").html(he);
		ocultarOverlay();
	});
};
document.addEventListener("submit", (e) => {
	e.preventDefault();
	if (e.target.id == "formAddFormaPago") {
		// Valida que descuento sea mayor a cero
		let id_ctb_doc = id_doc.value;
		let data = [id_ctb_doc, 0];
		let valor = parseFloat(valor_pag.value.replace(/\,/g, "", ""));
		if (valor > 0) {
			let formEnvio = new FormData(formAddFormaPago);
			for (var pair of formEnvio.entries()) {
				console.log(pair[0] + ", " + pair[1]);
			}
			fetch("datos/registrar/registrar_mvto_registrar_forma_pago.php", {
				method: "POST",
				body: formEnvio,
			})
				.then((response) => response.text())
				.then((response) => {
					let valorpagado = valorRegPagos("datos/consultar/consulta_pagos_valor.php", data);
					valorpagado.then((respuesta) => {
						let valorret = parseFloat(respuesta[0].valor_pag);
						console.log("respnse 2 " + valorret);
					});
					console.log("respnse 1 " + response);
					//id_reteformAddRetencioness.reset();
					$("#tableCausacionPagos>tbody").prepend(response);
				})
				.catch((error) => {
					console.log("Error llegada:");
				});
		} else {
			mjeError("El descuento debe ser mayor a cero");
		}
	}
});

const valorRegPagos = async (url, datos) => {
	return await fetch(url, {
		method: "POST",
		body: JSON.stringify({ id: datos }),
	})
		.then((response) => response.json())
		.then((response) => {
			return response;
		});
};

// Eliminar centro de costo asignado a una causación
const eliminarFormaPago = (dato) => {
	let id_ctb_doc = id_doc.value;
	let data = [id_ctb_doc, 0];
	fetch("datos/eliminar/eliminar_forma_pago.php", {
		method: "POST",
		body: JSON.stringify({ id: dato }),
	})
		.then((response) => response.json())
		.then((response) => {
			if (response[0].value == "ok") {
				mje("Registro eliminado exitosamente");
				// Eliminar la fila de la tabla
				$("#" + dato).remove();
				let data = [id_docu, 0];
				let registrado = valorRegPagos("datos/consultar/consulta_pagos_valor.php", data);
				registrado.then((response) => {
					let valor_reg = parseFloat(response[0].valor_pag);
					valor_pag.value = total.toLocaleString("es-MX");
				});
			} else {
				mjeError("Error al eliminar");
			}
		})
		.catch((error) => {
			console.log("Error:");
		});
};

// Genera movimiento cuando se hace procesamiento automatico del documento cxp
const generaMovimientoPag = (boton) => {
	if ($('#valor').length && (Number($('#valor').val()) === 0 || Number($('#forma_pago').val()) === 0)) {
		mjeError('El valor no puede ser cero o vacío');
		return;
	}
	let id = id_ctb_doc.value;
	let id_cop = id_cop_pag.value;
	let tipo = $('#tipodato').val();
	// verificar si los tres valores son iguales
	let id_crp = $('#id_crp').length ? $('#id_crp').val() : 0;
	var url = "datos/registrar/registrar_mvto_libaux_auto_pag.php";
	let bodyData = { id: id, id_crp: id_crp, id_cop: id_cop, tipo: tipo };
	if ($('#id_doc_rad').length && Number($('#id_doc_rad').val()) > 0) {
		url = "datos/registrar/registrar_mvto_libaux_auto_rad.php";
	}
	if ($('#cod_doc').val() == 'CMLG') {
		url = "datos/registrar/registrar_mvto_libaux_auto_leg_caja.php";
		bodyData.fecIniTraslado = $('#fecIniTraslado').val();
		bodyData.fecFinTraslado = $('#fecFinTraslado').val();
		bodyData.caja_menor = $('#caja_menor').val();
	}
	mostrarOverlay();
	fetch(url, {
		method: "POST",
		body: JSON.stringify(bodyData),
	})
		.then((response) => response.json())
		.then((response) => {
			console.log(response);
			if (response.status == "ok") {
				mje("Movimiento generado con éxito ");
				$('#tableMvtoContableDetallePag').DataTable().ajax.reload(function (json) {
					// Obtener los datos del tfoot de la DataTable
					var tfootData = json.tfoot;
					// Construir el tfoot de la DataTable
					var tfootHtml = '<tfoot><tr>';
					$.each(tfootData, function (index, value) {
						tfootHtml += '<th>' + value + '</th>';
					});
					tfootHtml += '</tr></tfoot>';
					// Reemplazar el tfoot existente en la tabla
					$('#tableMvtoContableDetallePag').find('tfoot').remove();
					$('#tableMvtoContableDetallePag').append(tfootHtml);
				});
			} else {
				mjeError("Error: " + response.msg);
			}
		})
		.catch((error) => {
			console.log("Error:");
		})
		.finally(() => {
			ocultarOverlay();
		});
};
const generaMovimientoCaja = () => {
	let id = id_ctb_doc.value;
	let id_cop = id_cop_pag.value;
	let tipo = $('#tipodato').val();
	// verificar si los tres valores son iguales
	let id_crp = $('#id_crp').length ? $('#id_crp').val() : 0;
	mostrarOverlay();
	fetch("datos/registrar/registrar_mvto_libaux_auto_caja.php", {
		method: "POST",
		body: JSON.stringify({ id: id, id_crp: id_crp, id_cop: id_cop, tipo: tipo }),
	})
		.then((response) => response.json())
		.then((response) => {
			console.log(response);
			if (response.status == "ok") {
				mje("Movimiento generado con éxito ");
				$('#tableMvtoContableDetallePag').DataTable().ajax.reload(function (json) {
					// Obtener los datos del tfoot de la DataTable
					var tfootData = json.tfoot;
					// Construir el tfoot de la DataTable
					var tfootHtml = '<tfoot><tr>';
					$.each(tfootData, function (index, value) {
						tfootHtml += '<th>' + value + '</th>';
					});
					tfootHtml += '</tr></tfoot>';
					// Reemplazar el tfoot existente en la tabla
					$('#tableMvtoContableDetallePag').find('tfoot').remove();
					$('#tableMvtoContableDetallePag').append(tfootHtml);
				});
			} else {
				mjeError("Error: " + response.msg);
			}
		})
		.catch((error) => {
			console.error("Error:", error);
		})
		.finally(() => {
			ocultarOverlay();
		});
};

const ImputacionCtasCajas = (id) => {
	let url = "lista_imputacion_caja.php";
	mostrarOverlay();
	$.post(url, { id: id }, function (he) {
		$("#divTamModalForms").removeClass("modal-sm");
		$("#divTamModalForms").removeClass("modal-xl");
		$("#divTamModalForms").addClass("modal-lg");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
	}).always(() => { ocultarOverlay(); });
};
/*=================================   IMPRESION DE FORMATOS =====================================*/
const imprimirFormatoTes = (id) => {
	if (id === "") {
		id = { id: id_ctb_doc.value };
	} else if (id === 0) {
		$('.is-invalid').removeClass('is-invalid');
		if ($('#docInicia').val() == '') {
			$('#docInicia').addClass('is-invalid');
			$('#docInicia').focus();
			mjeError('El campo no puede estar vacio');
			return false;
		} else if ($('#docTermina').val() == '') {
			$('#docTermina').addClass('is-invalid');
			$('#docTermina').focus();
			mjeError('El campo no puede estar vacio');
			return false;
		} else if ($('#docInicia').val() > $('#docTermina').val()) {
			mjeError('El campo no puede ser mayor al campo final');
			return false;
		}
		id = { id: id, docInicia: $('#docInicia').val(), docTermina: $('#docTermina').val() };
	} else {
		id = { id: id };
	}
	let tipo = $("#id_ctb_tipo").length ? $("#id_ctb_tipo").val() : $('#tipodato').val();
	let url = "soportes/imprimir_formato_pag.php";
	mostrarOverlay();
	$.post(url, { id: id, tipo: tipo }, function (he) {
		$("#divTamModalForms").removeClass("modal-sm");
		$("#divTamModalForms").removeClass("modal-xl");
		$("#divTamModalForms").addClass("modal-lg");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
	}).always(() => { ocultarOverlay(); });
};

const ImpConcBanc = (id) => {
	let mes = $("#slcMesConcBanc").length ? $("#slcMesConcBanc").val() : $('#cod_mes').val();
	let url = "soportes/imprimir_formato_conc.php";
	mostrarOverlay();
	$.post(url, { id: id, mes: mes }, function (he) {
		$("#divTamModalForms").removeClass("modal-sm");
		$("#divTamModalForms").removeClass("modal-xl");
		$("#divTamModalForms").addClass("modal-lg");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
	}).always(() => { ocultarOverlay(); });
};
// Cerrar documento contable
let cerrarDocumentoCtbTes = function (dato) {
	mostrarOverlay();
	fetch("datos/consultar/consultaCerrar.php", {
		method: "POST",
		body: dato,
	})
		.then((response) => response.json())
		.then((response) => {
			if (response.status == "ok") {
				$('#tableMvtoTesoreriaPagos').DataTable().ajax.reload(null, false);
				mje("Documento cerrado");
			} else {
				mjeError("Documento no cerrado", "Verifique información ingresada" + response.msg);
			}
		})
		.catch((error) => {
			console.error("Error:", error);
		})
		.finally(() => {
			ocultarOverlay();
		});
};
const imprSelecTes = (nombre, id) => {
	var base;
	if (id.indexOf("|") > -1) {
		let data = id.split("|");
		base = data[0];
	} else {
		base = id;
	}
	if (base > 0) {
		cerrarDocumentoCtbTes(id);
	}
	var ficha = document.getElementById(nombre);
	var ventimp = window.open(" ", "popimpr");
	ventimp.document.write(ficha.innerHTML);
	ventimp.document.close();
	ventimp.print();
	ventimp.close();
};
const ConciliacionBancaria = (id) => {
	let mes = document.getElementById("slcMesConcBanc").value;
	$('<form action="detalle_conciliacion_bancaria.php" method="post">' +
		'<input type="hidden" name="id_cuenta" value="' + id + '" />' +
		'<input type="hidden" name="mes" value="' + mes + '" />' +
		'</form>').appendTo("body").submit();

};
var valoresid = [];
//=========================================== scrip para seleccion de varias casuaciones ===========================================
let cargarIdCAsuaciones = (id) => {
	let campo = "checLista_" + id;
	let isChecked = document.getElementById(campo).checked;
	if (isChecked) {
		valoresid.push(id);
	} else {
		let pos = valoresid.indexOf(id);
		valoresid.splice(pos, 1);
	}
	console.log(valoresid);
};

// ========================================= scrip para eliminar imputacion presupuestal del egreso ===============================
const eliminarImputacionPag = (comp) => {
	Swal.fire({
		title: "¿Está seguro de eliminar el registro?",
		text: "No podrá revertir esta acción",
		icon: "warning",
		showCancelButton: true,
		confirmButtonColor: "#3085d6",
		cancelButtonColor: "#d33",
		confirmButtonText: "Si, eliminar",
		cancelButtonText: "Cancelar",
	}).then((result) => {
		if (result.isConfirmed) {
			fetch("datos/eliminar/eliminar_mvto_imputacion_pag.php", {
				method: "POST",
				body: JSON.stringify({ id: comp }),
			})
				.then((response) => response.json())
				.then((response) => {
					console.log(response);
					if (response[0].value == "ok") {
						valor.value = 0;
						mje("Registro eliminado");
					} else {
						mjeError("Error al eliminar");
					}
				})
				.catch((error) => {
					console.log("Error:");
				});
		}
	});
};
// ========================================= scrip para realizar registro del ingreso recaudo =================
const registrarPresupuestoIng = async () => {
	// Datos adicionales
	let id_doc = id_ctb_doc.value;
	// validaciones
	if (tipoRubro.value == 0) {
		mjeError("Debe seleccionar un rubro de detalle");
		return false;
	}
	let formEnvio = new FormData(formAddFormaIng);
	formEnvio.append("id_doc", id_doc);
	formEnvio.append("id_manu", numDoc.value);
	formEnvio.append("fecha", fecha.value);
	formEnvio.append("objeto", objeto.value);

	for (var pair of formEnvio.entries()) {
		console.log(pair[0] + ", " + pair[1]);
	}
	try {
		const response = await fetch("datos/registrar/registrar_mvto_presupuesto.php", {
			method: "POST",
			body: formEnvio,
		});
		const data = await response.json();
		console.log(data);
		// resetera formulario
		formAddFormaIng.reset();
		id_pto_doc.value = data[0].id_pto;
		// recarga tabla

		$("#tableCausacionIng>tbody").prepend(data[0].tabla);
	} catch (error) {
		console.error(error);
	}
};
// ===================================================  SCRIPT PARA ABRIR DOCUMENTO =================================
let abrirDocumentoTes = function (id) {
	mostrarOverlay();
	fetch("datos/consultar/consultaAbrir.php", {
		method: "POST",
		body: id,
	})
		.then((response) => response.text())
		.then((response) => {
			if (response == "ok") {
				mje("Documento abierto");
				$("#tableMvtoTesoreriaPagos").DataTable().ajax.reload(null, false);
			} else {
				mjeError("Error al abrir documento: " + response);
			}
		})
		.catch((error) => {
			console.error("Error:", error);
		})
		.finally(() => {
			ocultarOverlay();
		});
};

// ===================================================  SCRIPT PARA AUTOCOMPLENTE RUBRO INGRESOS =================================
// Autocomplete rubro cdp
document.addEventListener("keyup", (e) => {
	if (e.target.id == "rubroIng") {
		$("#rubroIng").autocomplete({
			source: function (request, response) {
				mostrarOverlay();
				$.ajax({
					url: "datos/consultar/consultaRubrosIng.php",
					type: "post",
					dataType: "json",
					data: {
						search: request.term,
					},
					success: function (data) {
						response(data);
					},
				}).always(() => {
					ocultarOverlay();
				});
			},
			select: function (event, ui) {
				$("#rubroIng").val(ui.item.label);
				$("#id_rubroIng").val(ui.item.value);
				$("#tipoRubro").val(ui.item.tipo);
				return false;
			},
			focus: function (event, ui) {
				$("#rubroIng").val(ui.item.label);
				return false;
			},
		});
	}
});

// ========================================= scrip para buscar el valor de un movimiento  ===============================
const valorMovTeroreria = () => {
	valor_pag.value = valor_teso.value;
	if (arqueo_caja.value > 0) {
		valor_pag.value = arqueo_caja.value;
	}
};
// ========================================= scrip para modificar la fecha inicial del formulario  ===============================
const buscarFechaDoc = () => { };

//================================================ Script para autocompletado de cuentas =================================================
// Autocomplete para la selección del tercero que se asigna al registro presupuestal
document.addEventListener("keyup", (e) => {
	if (e.target.id == "codigocta_ini") {
		let valor = "";
		$("#codigocta_ini").autocomplete({
			source: function (request, response) {
				mostrarOverlay();
				$.ajax({
					url: "datos/consultar/consultaPgcp.php",
					type: "post",
					dataType: "json",
					data: {
						search: request.term,
						valor: valor,
					},
					success: function (data) {
						response(data);
					},
				}).always(() => {
					ocultarOverlay();
				});
			},
			select: function (event, ui) {
				$("#codigocta_ini").val(ui.item.label);
				$("#id_codigoctaini").val(ui.item.value);

				return false;
			},
			focus: function (event, ui) {
				$("#id_codigoctaini").val(ui.item.label);
				return false;
			},
		});
	}
});
// Cuenta final
document.addEventListener("keyup", (e) => {
	if (e.target.id == "codigocta_fin") {
		let valor = "";
		$("#codigocta_fin").autocomplete({
			source: function (request, response) {
				mostrarOverlay();
				$.ajax({
					url: "datos/consultar/consultaPgcp.php",
					type: "post",
					dataType: "json",
					data: {
						search: request.term,
						valor: valor,
					},
					success: function (data) {
						response(data);
					},
				}).always(() => {
					ocultarOverlay();
				});
			},
			select: function (event, ui) {
				$("#codigocta_fin").val(ui.item.label);
				$("#id_codigoctafin").val(ui.item.value);

				return false;
			},
			focus: function (event, ui) {
				$("#id_codigocta_fin").val(ui.item.label);
				return false;
			},
		});
	}
});
// ================================== ANULACION DE DCUMENTOS CONTABLES ======================================
const anularDocumentoTes = (id) => {
	let url = "form_fecha_anulacion.php";
	mostrarOverlay();
	$.post(url, { id: id }, function (he) {
		$("#divTamModalForms").removeClass("modal-sm");
		$("#divTamModalForms").removeClass("modal-xl");
		$("#divTamModalForms").addClass("modal-lg");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
		ocultarOverlay();
	});
};
function changeEstadoAnulacionTes() {
	$('.is-invalid').removeClass('is-invalid');
	if ($('#fecha').val() == '') {
		$('#fecha').addClass('is-invalid');
		$('#fecha').focus();
		mjeError('Debe seleccionar una fecha');
	} else if ($('#objeto').val() == '') {
		$('#objeto').addClass('is-invalid');
		$('#objeto').focus();
		mjeError('Debe digitar un motivo de anulación');
	} else {
		var datos = $('#formAnulaDocTes').serialize() + '&id_doc=' + $('#id_tipo_doc').val();
		mostrarOverlay();
		$.ajax({
			type: 'POST',
			dataType: 'json',
			url: "datos/registrar/registrar_anulacion_tes.php",
			data: datos,
			success: function (r) {
				if (r.status == 'ok') {
					$('#divModalForms').modal('hide');
					$('#tableMvtoTesoreriaPagos').DataTable().ajax.reload(null, false);
					mje('Documento anulado correctamente');
				} else {
					mjeError('Error: ' + r.msg);
				}
			}
		}).always(() => {
			ocultarOverlay();
		});
	}
}
// ========================================== Gestión de chequeras ======================================================
// Enviar datos para anulacion
//Guardar datos de chequera
const GuardarChequera = (boton) => {
	$('.is-invalid').removeClass('is-invalid');
	if ($('#banco').val() == '0') {
		$('#banco').addClass('is-invalid');
		$('#banco').focus();
		mjeError('Debe seleccionar un banco');
	} else if ($('#cuentas').val() == '0') {
		$('#cuentas').addClass('is-invalid');
		$('#cuentas').focus();
		mjeError('Debe seleccionar una cuenta');
	} else if ($('#num_chequera').val() == '') {
		$('#num_chequera').addClass('is-invalid');
		$('#num_chequera').focus();
		mjeError('Debe digitar un número de chequera');
	} else if ($('#fecha').val() == '') {
		$('#fecha').addClass('is-invalid');
		$('#fecha').focus();
		mjeError('Debe digitar una fecha');
	} else if (Number($('#inicial').val()) <= 0) {
		$('#inicial').addClass('is-invalid');
		$('#inicial').focus();
		mjeError('El valor inicial debe ser mayor a cero');
	} else if (Number($('#maximo').val()) <= 0) {
		$('#maximo').addClass('is-invalid');
		$('#maximo').focus();
		mjeError('El valor máximo debe ser mayor a cero');
	} else if (Number($('#inicial').val()) >= Number($('#maximo').val())) {
		$('#inicial').addClass('is-invalid');
		$('#inicial').focus();
		mjeError('El valor inicial debe ser mayor al valor máximo');
	} else {
		var data = $('#formNuevaChequera').serialize();
		mostrarOverlay();
		$.ajax({
			type: 'POST',
			dataType: 'json',
			url: "datos/registrar/registrar_chequera_nueva.php",
			data: data,
			success: function (r) {
				if (r.status == 'ok') {
					$('#divModalForms').modal('hide');
					$('#tableFinChequeras').DataTable().ajax.reload(null, false);
					mje('Chequera guardada con  éxito...');
				} else {
					mjeError('Error: ' + r.msg);
				}
			}
		}).always(function () {
			ocultarOverlay();
		});
	}
};
const SSguardarChequera = async () => {
	let formEnvio = new FormData(formNuevaChequera);
	for (var pair of formEnvio.entries()) {
		console.log(pair[0] + ", " + pair[1]);
		// validar que el value del campo  fecha no sea menor a fecha_min
		if (formEnvio.get("fecha") == null) {
			mjeError("La fecha no puede estar vaciao", "");
			return false;
		}
	}
	try {
		const response = await fetch("datos/registrar/registrar_chequera_nueva.php", {
			method: "POST",
			body: formEnvio,
		});
		const data = await response.json();
		console.log(data);
		if (data[0].value == "ok") {
			// realizar un case para opciones 1.2.3
			if (data[0].tipo == 1) {
				let tabla = "tableFinChequeras";
				reloadtable(tabla);
				mje("Chequera guardada con  éxito...");
			}
			if (data[0].tipo == 2) {
				let tabla = "tableFinChequeras";
				reloadtable(tabla);
				mje("Datos de la chequera actualizados con  éxito...");
			}
			// cerrar modal
			$("#divModalForms").modal("hide");
		}
	} catch (error) {
		console.error(error);
	}
};

// Abre formulario para edición de datos de chequera
const editarDatosChequera = (id) => {
	let url = "form_chequera_nueva.php";
	mostrarOverlay();
	$.post(url, { id: id }, function (he) {
		$("#divTamModalForms").removeClass("modal-sm");
		$("#divTamModalForms").removeClass("modal-xl");
		$("#divTamModalForms").addClass("modal-lg");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
		ocultarOverlay();
	});
};
// Eliminar chequera
const eliminarChequera = (id) => {
	Swal.fire({
		title: "¿Está seguro de eliminar el registro?",
		text: "No podrá revertir esta acción",
		icon: "warning",
		showCancelButton: true,
		confirmButtonColor: "#3085d6",
		cancelButtonColor: "#d33",
		confirmButtonText: "Si, eliminar",
		cancelButtonText: "Cancelar",
	}).then((result) => {
		if (result.isConfirmed) {
			fetch("datos/eliminar/eliminar_chequera.php", {
				method: "POST",
				body: JSON.stringify({ id: id }),
			})
				.then((response) => response.json())
				.then((response) => {
					console.log(response);
					if (response.status == "ok") {
						$('#tableFinChequeras').DataTable().ajax.reload(null, false);
						mje("Registro eliminado");
					} else {
						mjeError("Error:" + response.msg);
					}
				})
				.catch((error) => {
					console.log("Error:");
				});
		}
	});
};
// Buscar cheque para pago
const buscarCheque = (id) => {
	if (id == 2) {
		let cuenta = cuentas.value;
		let url = "form_buscar_cheque.php";
		// realizar consulta de cheque por fetch
		fetch("datos/consultar/consulta_cheques_uso.php", {
			method: "POST",
			body: JSON.stringify({ id: cuenta }),
		})
			.then((response) => response.json())
			.then((response) => {
				if (response[0].value == "ok") {
					documento.value = response[0].num_cheque;
				}
			})
			.catch((error) => {
				console.log("Error:");
			});
	}
};

// ========================================== Gestión de cuentas bancarias ================================================
// Enviar datos para anulacion
const guardarCuentaBanco = (boton) => {
	$('.is-invalid').removeClass('is-invalid');
	if ($("#banco").val() == '0') {
		$("#banco").addClass("is-invalid");
		$("#banco").focus();
		mjeError("Debe seleccionar un banco");
	} else if ($("#cuentas").val() == "0") {
		$("#cuentas").addClass("is-invalid");
		$("#cuentas").focus();
		mjeError("Debe seleccionar una cuenta");
	} else if ($("#tipo_cuenta").val() == "0") {
		$("#tipo_cuenta").addClass("is-invalid");
		$("#tipo_cuenta").focus();
		mjeError("Debe seleccionar un tipo de cuenta");
	} else if ($("#numero").val() == "") {
		$("#numero").addClass("is-invalid'");
		$("#numero").focus();
		mjeError("Debe digitar un número de cuenta");
	} else if ($("#codigo_fuente").val() == "0") {
		$("#codigo_fuente").addClass("is-invalid");
		$("#codigo_fuente").focus();
		mjeError("Debe seleccionar una fuente");
	} else {
		var data = $('#formGestionCuenta').serialize();
		mostrarOverlay();
		$.ajax({
			type: 'POST',
			dataType: 'json',
			url: "datos/registrar/registrar_cuenta_nueva.php",
			data: data,
			success: function (r) {
				if (r.status == 'ok') {
					$("#tableCuentasBanco").DataTable().ajax.reload(null, false);
					mje("Proceso realizado con  éxito.");
					$("#divModalForms").modal("hide");
					$("#divModalForms").attr("aria-hidden", "false");
				} else {
					mjeError('Error:', r.msg);
				}

			}
		}).always(function () {
			ocultarOverlay();
		});

	}
};

// Abre formulario para edición de datos de cuenta bancaria
const editarDatosCuenta = (id) => {
	let url = "form_cuenta_nueva.php";
	mostrarOverlay();
	$.post(url, { id_tes_cuenta: id }, function (he) {
		$("#divTamModalForms").removeClass("modal-sm");
		$("#divTamModalForms").removeClass("modal-xl");
		$("#divTamModalForms").addClass("modal-lg");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
	}).always(() => { ocultarOverlay(); });
};

// Eliminar cuenta bancaria
const eliminarCuentaBancaria = (comp) => {
	Swal.fire({
		title: "¿Está seguro de eliminar el registro?",
		text: "No podrá revertir esta acción",
		icon: "warning",
		showCancelButton: true,
		confirmButtonColor: "#3085d6",
		cancelButtonColor: "#d33",
		confirmButtonText: "Si, eliminar",
		cancelButtonText: "Cancelar",
	}).then((result) => {
		if (result.isConfirmed) {
			fetch("datos/eliminar/eliminar_cuenta_banco.php", {
				method: "POST",
				body: JSON.stringify({ id: comp }),
			})
				.then((response) => response.json())
				.then((response) => {
					if (response.status == "ok") {
						$('#tableCuentasBanco').DataTable().ajax.reload(null, false);
						mje("Registro eliminado");
					} else {
						mjeError("Error: ", response.msg);
					}
				})
				.catch((error) => {
					console.log("Error:");
				});
		}
	});
};

// Cerrar cuenta bancaria
let cerrarCuentaBco = function (dato) {
	fetch("datos/consultar/consultaCerrarCuenta.php", {
		method: "POST",
		body: dato,
	})
		.then((response) => response.json())
		.then((response) => {
			if (response[0].value == "ok") {
				//mje("Documento cerrado");
				console.log(response);
				let id = "tableCuentasBanco";
				reloadtable(id);
			} else {
				mjeError("Documento no cerrado", "Verifique sumas iguales y cuentas");
			}
		});
};
// Abrir cuenta bancaria
let abrirCuentaBco = function (dato) {
	//let doc = id_ctb_doc.value;
	fetch("datos/consultar/consultaAbriCuenta.php", {
		method: "POST",
		body: dato,
	})
		.then((response) => response.json())
		.then((response) => {
			if (response[0].value == "ok") {
				mje("Documento activo");
				let id = "tableCuentasBanco";
				reloadtable(id);
			} else {
				mjeError("Documento no abierto", "Tiene pagos asociados");
			}
		});
};

//=========================================== scrip para generar referencia de pago =======================================
const definirReferenciaPago = () => {
	// determinar si el chekbox esta activo
	let isChecked = document.getElementById("checkboxId").checked;
	// Buscar cheque para pago
	if (isChecked) {
		fetch("datos/consultar/consulta_referencia_pago.php", {
			method: "POST",
		})
			.then((response) => response.json())
			.then((response) => {
				if (response[0].value == "ok") {
					referencia.value = response[0].num_ref;
				}
			})
			.catch((error) => {
				console.log("Error:");
			});
	} else {
		referencia.value = "";
	}
};
// Abre lista de referencias de pago
const cargaListaReferenciaPago = (id) => {
	let url = "lista_referencia_pagos.php";
	mostrarOverlay();
	$.post(url, { id: id }, function (he) {
		$("#divTamModalForms").removeClass("modal-sm");
		$("#divTamModalForms").removeClass("modal-xl");
		$("#divTamModalForms").addClass("modal-lg");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
	}).always(() => { ocultarOverlay(); });

};

// Cambio de estado de referencia de pago
const terminarReferenciaPago = (id) => {
	fetch("datos/consultar/consulta_cerrar_referencia.php", {
		method: "POST",
		body: id,
	})
		.then((response) => response.json())
		.then((response) => {
			if (response[0].value == "ok") {
				//mje("Documento cerrado");
				console.log(response);
				//let id = "tableReferenciasPagos";
				//reloadtable(id);
			} else {
				mjeError("Documento no cerrado", "");
			}
		});
};

//=========================================== scrip para generación de informes ===========================================

if (typeof window.descargarExcelPost !== 'function') {
	window.descargarExcelPost = function (url, params) {
		if (typeof mostrarOverlay === 'function') {
			mostrarOverlay();
		}
		let iframeName = 'iframe_download_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
		let iframe = $('<iframe>', {
			name: iframeName,
			id: iframeName,
			style: 'display:none'
		});
		$('body').append(iframe);

		let form = $('<form>', {
			method: 'POST',
			action: url,
			target: iframeName,
			style: 'display:none'
		});

		if (params && typeof params === 'object') {
			Object.keys(params).forEach(function (key) {
				form.append($('<input>', {
					type: 'hidden',
					name: key,
					value: params[key] !== undefined && params[key] !== null ? params[key] : ''
				}));
			});
		}

		$('body').append(form);
		form.submit();
		form.remove();

		setTimeout(function () {
			if (typeof ocultarOverlay === 'function') {
				ocultarOverlay();
			}
		}, 3000);
	};
}

const cargarReporteTesoreria = (id) => {
	let url = "";
	if (id == 1) {
		url = "informes/informe_tesoreria_libros.php";
	}
	if (id == 2) {
		url = "informes/informe_libros_auxiliares_form.php";
	}
	if (id == 3) {
		url = "informes/informe_reporte_terceros_cop_pag_form.php";
	}
	if (id == 4) {
		url = "informes/form_consolida_por_terceros.php";
	}
	if (id == 5) {
		url = "informes/form_relacion_pagos.php";
	}
	if (id == 6) {
		url = "informes/form_relacion_causacion.php";
	}
	if (id == 7) {
		url = "informes/informe_estado_tesoreria_form.php";
	}
	if (id == 8) {
		url = "informes/informe_descuentos_form.php";
	}
	fetch(url, {
		method: "POST",
		body: JSON.stringify({ id: id }),
	})
		.then((response) => response.text())
		.then((response) => {
			areaReporte.innerHTML = response;
			if (id == 5) {
				inicializarFiltrosRelacionPagos();
			}
		})
		.catch((error) => {
			console.log("Error:");
		});
};

// Funcion para generar libros presupuestales
const generarInformeLibrosTesoreria = (id) => {
	let tipo = tipo_libro.value;
	let fecha_corte = fecha.value;
	let archivo = 0;
	if (tipo == 1) {
		archivo = ValueInput('host') + "/src/tesoreria/informes/informe_libro_causaciones_xls.php";
	}
	if (tipo == 2) {
		archivo = ValueInput('host') + "/src/tesoreria/informes/informe_libro_egresoscp_xls.php";
	}
	if (tipo == 3) {
		archivo = ValueInput('host') + "/src/tesoreria/informes/informe_reporte_terceros_cop_pag_form_detallle.php";
	}
	let ruta = {
		url: archivo,
		name: "fecha",
		valor: fecha_corte,
	};
	redireccionar4(ruta);
};

// Funcion para generar archivo de pagos OPS
const imprimirReferenciaPago = (id) => {
	let archivo = ValueInput('host') + "/src/tesoreria/informes/informe_referencias_pago.php";
	descargarExcelPost(archivo, { referencia: id });
};

// Funcion para generar libros presupuestales
const generarReporteTerceros = (id) => {
	let tercero = id_tercero.value;
	let fecha_inicial = fecha_ini.value;
	let fecha_final = fecha_fin.value;
	let archivo = ValueInput('host') + "/src/tesoreria/informes/informe_reporte_terceros_cop_pag_detallle.php";
	descargarExcelPost(archivo, {
		tercero: tercero,
		fecha_ini: fecha_inicial,
		fecha_fin: fecha_final
	});
};

// Funcion para generar el informe de Estado de Situación de Tesorería
const generarEstadoTesoreria = () => {
	let fecha_inicial = document.getElementById('fecha_ini').value;
	let fecha_final = document.getElementById('fecha_fin').value;
	let incluye_cartera = document.getElementById('incluye_cartera').checked ? 1 : 0;
	let archivo = ValueInput('host') + "/src/tesoreria/informes/informe_estado_tesoreria_detalle.php";
	descargarExcelPost(archivo, {
		fecha_inicial: fecha_inicial,
		fecha_final: fecha_final,
		incluye_cartera: incluye_cartera
	});
};
const generarDescuentosTes = () => {
	let fecha_inicial = document.getElementById('fecha_ini').value;
	let fecha_final = document.getElementById('fecha_fin').value;
	let archivo = ValueInput('host') + "/src/tesoreria/informes/informe_descuentos_detalle.php";
	descargarExcelPost(archivo, {
		fecha_inicial: fecha_inicial,
		fecha_final: fecha_final
	});
};


// Funcion para generar libros presupuestales
const generarInfPorTercero = (boton) => {
	let fec_ini = fecha_ini.value;
	let fec_fin = fecha_fin.value;
	let url = ValueInput('host') + "/src/tesoreria/php/informes/consolidado_por_terceros.php";
	mostrarOverlay();
	$.post(url, { fec_ini: fec_ini, fec_fin: fec_fin }, function (he) {
		$("#areaImprimir").html(he);
		ocultarOverlay();
	});
};

const vincularAwesompleteFiltro = (inputElement, endpoint, idTargetSelector, incluirCedula = false, tipoTargetSelector = null) => {
	if (!inputElement || typeof inicializarAwesomplete !== 'function') return;

	inicializarAwesomplete(inputElement, endpoint, idTargetSelector, incluirCedula, tipoTargetSelector);

	const limpiarTargets = () => {
		const idTarget = idTargetSelector ? document.querySelector(idTargetSelector) : null;
		const tipoTarget = tipoTargetSelector ? document.querySelector(tipoTargetSelector) : null;
		if (idTarget) idTarget.value = '';
		if (tipoTarget) tipoTarget.value = '';
	};

	inputElement.addEventListener('awesomplete-selectcomplete', (event) => {
		inputElement.dataset.selectedLabel = event.text ? event.text.label : inputElement.value;
		inputElement.classList.remove('is-invalid');
	});

	inputElement.addEventListener('input', () => {
		inputElement.classList.remove('is-invalid');
		if (inputElement.value.trim() === '' || inputElement.value !== (inputElement.dataset.selectedLabel || '')) {
			limpiarTargets();
		}
	});
};

const inicializarFiltrosRelacionPagos = () => {
	const host = ValueInput('host');
	const inputTercero = document.getElementById('buscaTercero');
	const inputRubro = document.getElementById('buscaRubro');

	vincularAwesompleteFiltro(
		inputTercero,
		host + '/src/common/php/controladores/consultaTercero.php',
		'#id_tercero',
		true
	);

	if (inputRubro) {
		vincularAwesompleteFiltro(
			inputRubro,
			host + '/src/common/php/controladores/consultaRubro.php',
			inputRubro.getAttribute('data-target') || '#id_rubro',
			false,
			inputRubro.getAttribute('data-tipo-target') || '#tipo_rubro'
		);
	}
};

const limpiarFiltroRelacionPagos = (tipo) => {
	const config = tipo === 'tercero'
		? { inputId: 'buscaTercero', hiddenIds: ['id_tercero'] }
		: { inputId: 'buscaRubro', hiddenIds: ['id_rubro', 'tipo_rubro'] };

	const input = document.getElementById(config.inputId);
	if (input) {
		input.value = '';
		input.dataset.selectedLabel = '';
		input.classList.remove('is-invalid');
		input.focus();
	}
	config.hiddenIds.forEach((hiddenId) => {
		const hidden = document.getElementById(hiddenId);
		if (hidden) hidden.value = '';
	});
};

const obtenerFiltrosRelacionPagos = () => {
	LimpiaInvalid();
	const inputTercero = document.getElementById('buscaTercero');
	const inputRubro = document.getElementById('buscaRubro');
	const idTercero = document.getElementById('id_tercero')?.value.trim() || '';
	const idRubro = document.getElementById('id_rubro')?.value.trim() || '';

	if (inputTercero && inputTercero.value.trim() !== '' && idTercero === '') {
		inputTercero.classList.add('is-invalid');
		inputTercero.focus();
		mjeAlert('Filtro incompleto', 'Seleccione un tercero de la lista de autocompletar o limpie el campo.');
		return null;
	}

	if (inputRubro && inputRubro.value.trim() !== '' && idRubro === '') {
		inputRubro.classList.add('is-invalid');
		inputRubro.focus();
		mjeAlert('Filtro incompleto', 'Seleccione un rubro de la lista de autocompletar o limpie el campo.');
		return null;
	}

	return {
		fec_ini: document.getElementById('fecha_ini')?.value || '',
		fec_fin: document.getElementById('fecha_fin')?.value || '',
		pto: document.getElementById('pto')?.checked ? 1 : 0,
		egr_man: document.getElementById('egr_man')?.checked ? 1 : 0,
		desc_det: document.getElementById('desc_det')?.checked ? 1 : 0,
		id_tercero: idTercero,
		id_rubro: idRubro
	};
};

const generarRelacionPagos = (boton) => {
	const params = obtenerFiltrosRelacionPagos();
	if (!params) return;

	let url = ValueInput('host') + "/src/tesoreria/php/informes/relacion_pagos.php";
	mostrarOverlay();
	$.post(url, params, function (he) {
		$("#areaImprimir").html(he);
		ocultarOverlay();
	});
};
const generarRelacionCausacion = (boton) => {
	let fec_ini = fecha_ini.value;
	let fec_fin = fecha_fin.value;
	let url = ValueInput('host') + "/src/tesoreria/php/informes/relacion_causacion.php";
	mostrarOverlay();
	$.post(url, { fec_ini: fec_ini, fec_fin: fec_fin }, function (he) {
		$("#areaImprimir").html(he);
		ocultarOverlay();
	});
};

const CambiaNumResol = (id) => {
	mostrarOverlay();
	$.post('datos/registrar/form_num_resolucion.php', { id: id }, function (he) {
		$("#divTamModalAux").removeClass("modal-lg");
		$("#divTamModalAux").removeClass("modal-xl");
		$("#divTamModalAux").addClass("modal-sm");
		$("#divModalAux").modal("show");
		$("#divFormsAux").html(he);
	}).always(() => { ocultarOverlay(); });
}

const guardarConsecutivoResolucion = (boton) => {
	$('.is-invalid').removeClass('is-invalid');
	if ($('#numResolucion').val() == '') {
		$('#numResolucion').addClass('is-invalid');
		$('#numResolucion').focus();
		mjeError('Debe digitar un número de resolución');
	} else {
		var data = $('#formConsecResol').serialize();
		mostrarOverlay();
		$.ajax({
			type: 'POST',
			dataType: 'json',
			url: "datos/consultar/modifica_num_resolucion.php",
			data: data,
			success: function (r) {
				if (r.status == 'ok') {
					$('#divModalAux').modal('hide');
					imprimirFormatoTes($('#id_ctb_doc').val());
					mje('Número de resolución guardado correctamente');
				} else {
					mjeError('Error:', r.msg);
				}
			}
		}).always(function () {
			ocultarOverlay();
		});
	}
}

const AbrirConciliacion = (id) => {
	var estado = 1;
	CambiarConciliacion(id, estado);
};

const CerrarConciliacion = (id) => {
	var estado = 2;
	CambiarConciliacion(id, estado);
};

const CambiarConciliacion = (id, estado) => {
	var mes = $('#slcMesConcBanc').val();
	Swal.fire({
		title: "¿Está seguro de realizar esta acción?",
		text: "",
		icon: "warning",
		showCancelButton: true,
		confirmButtonColor: "#3085d6",
		cancelButtonColor: "#d33",
		confirmButtonText: "Si",
		cancelButtonText: "No",
	}).then((result) => {
		if (result.isConfirmed) {
			fetch("datos/consultar/cambiaConciliacion.php", {
				method: "POST",
				body: JSON.stringify({ id: id, estado: estado, mes: mes }),
			})
				.then((response) => response.text())
				.then((response) => {
					if (response == "ok") {
						reloadtableKeepPosition('tableConcBancaria');
						mje("Registro Actualizado Correctamente");
					} else {
						mjeError("Error:", response);
					}
				})
				.catch((error) => {
					console.log("Error:");
				});
		}
	});
}

const guardarNumReferencia = (boton) => {
	$('.is-invalid').removeClass('is-invalid');
	if ($('#numRef').val() == '') {
		$('#numRef').addClass('is-invalid');
		$('#numRef').focus();
		mjeError('Debe digitar un número de referencia');
	} else if ($('#banco').val() == '0') {
		$('#banco').addClass('is-invalid');
		$('#banco').focus();
		mjeError('Debe seleccionar una cuenta bancaria');
	} else if ($('#fecha').val() == '') {
		$('#fecha').addClass('is-invalid');
		$('#fecha').focus();
		mjeError('La fecha no puede estar vacía');
	} else {
		var data = $('#formNumReferencia').serialize();
		mostrarOverlay();
		$.ajax({
			type: 'POST',
			dataType: 'json',
			url: "datos/consultar/modifica_num_referencia.php",
			data: data,
			success: function (r) {
				if (r.status == 'ok') {
					$('#divModalAux').modal('hide');
					cargaListaReferenciaPago(2);
					mje('Número de referencia guardado correctamente');
				} else {
					mjeError('Error:', r.msg);
				}
			}
		}).always(function () {
			ocultarOverlay();
		});
	}
}

const eliminarReferenciaPago = (id) => {
	Swal.fire({
		title: "¿Está seguro de eliminar el registro?",
		text: "No podrá revertir esta acción",
		icon: "warning",
		showCancelButton: true,
		confirmButtonColor: "#3085d6",
		cancelButtonColor: "#d33",
		confirmButtonText: "Si, eliminar",
		cancelButtonText: "Cancelar",
	}).then((result) => {
		if (result.isConfirmed) {
			fetch("datos/eliminar/eliminar_referencia_pago.php", {
				method: "POST",
				body: JSON.stringify({ id: id }),
			})
				.then((response) => response.json())
				.then((response) => {
					if (response.status == "ok") {
						cargaListaReferenciaPago(2);
						mje("Registro eliminado");
					} else {
						mjeError("Error:", response.msg);
					}
				})
				.catch((error) => {
					console.log("Error:");
				});
		}
	});
}
const CambiaEstadoReferencia = (id, estado) => {
	mostrarOverlay();
	$.ajax({
		type: 'POST',
		dataType: 'json',
		url: "datos/consultar/modifica_estado_referencia.php",
		data: { id: id, estado: estado },
		success: function (r) {
			if (r.status == 'ok') {
				cargaListaReferenciaPago(2);
			} else {
				mjeError('Error:', r.msg);
			}
		}
	}).always(function () {
		ocultarOverlay();
	});
}

const cargarConsecutivosTes = (id) => {
	mostrarOverlay();
	$.post('datos/consultar/cargar_consecutivos.php', { id: id }, function (he) {
		$("#divTamModalAux").removeClass("modal-lg");
		$("#divTamModalAux").removeClass("modal-xl");
		$("#divTamModalAux").removeClass("modal-sm");
		$("#divModalAux").modal("show");
		$("#divFormsAux").html(he);
	}).always(() => { ocultarOverlay(); });
}

// Funcion para redireccionar la recarga de la pagina
function redireccionar4(ruta) {
	console.log(ruta);
	setTimeout(() => {
		$(
			'<form action="' +
			ruta.url +
			'" method="post">\n\
    <input type="hidden" name="' +
			ruta.name +
			'" value="' +
			ruta.valor +
			'" />\n\
    </form>'
		)
			.appendTo("body")
			.submit();
	}, 100);
}

function redireccionar5(ruta) {
	setTimeout(() => {
		$(
			'<form action="' +
			ruta.url +
			'" method="post"><input type="hidden" name="' +
			ruta.name1 +
			'" value="' +
			ruta.valor1 +
			'" />    <input type="hidden" name="' +
			ruta.name2 +
			'" value="' +
			ruta.valor2 +
			'" />    <input type="hidden" name="' +
			ruta.name3 +
			'" value="' +
			ruta.valor3 +
			'" />    <input type="hidden" name="' +
			ruta.name4 +
			'" value="' +
			ruta.valor4 +
			'" />    <input type="hidden" name="' +
			ruta.name5 +
			'" value="' +
			ruta.valor5 +
			'" />    </form>'
		)
			.appendTo("body")
			.submit();
	}, 100);
}

// Funcion para redireccionar la recarga de la pagina
function redireccionar6(ruta) {
	console.log(ruta);
	$(
		'<form action="' +
		ruta.url +
		'" method="post">\n\
    <input type="hidden" name="' +
		ruta.name +
		'" value="' +
		ruta.valor +
		'" />\n\
    </form>'
	)
		.appendTo("body")
		.submit();
}
function GuardaSaldoExtracto() {
	let id_conciliacion = $('#id_conciliacion').val();
	let id_cuenta = $('#id_cuenta').val();
	let mes = $('#cod_mes').val();
	let saldo = $('#saldoExtracto').val();
	mostrarOverlay();
	$.ajax({
		type: 'POST',
		dataType: 'json',
		url: "datos/registrar/guarda_saldo_extracto.php",
		data: { id_cuenta: id_cuenta, mes: mes, saldo: saldo, id_conciliacion: id_conciliacion },
		success: function (r) {
			if (r.status == 'ok') {
				mje('Proceso realizado correctamente');
				$('#id_conciliacion').val(r.id_conciliacion);
			} else {
				mjeError('Error:', r.msg);
			}

		}
	}).always(() => {
		ocultarOverlay();
	});
}

function GuardaDetalleConciliacion(check) {
	if ($(check).is(':disabled')) {
		return false;
	}
	var id_conciliacion = $('#id_conciliacion').val();
	var id_libaux = check.getAttribute('text');
	var mes = $('#cod_mes').val();
	var id_cuenta = $('#id_cuenta').val();
	if (id_conciliacion == '0') {
		mjeError('Debe guardar el saldo del extracto');
		return false;
	} else {
		var opc = check.checked ? 1 : 0;
		mostrarOverlay();
		$.ajax({
			type: 'POST',
			dataType: 'json',
			url: "datos/registrar/guarda_detalle_conciliacion.php",
			data: { id_conciliacion: id_conciliacion, id_libaux: id_libaux, opc: opc, mes: mes, id_cuenta: id_cuenta },
			success: function (r) {
				if (r.status == 'ok') {
					let salLib = $('#salLib').val();
					let salExt = $('#saldoExtracto').val();
					reloadtableKeepPosition('tableDetConciliacion', function (json) {
						$('#tot_deb').val(json.tot_deb);
						$('#tot_cre').val(json.tot_cre);
						var valor = Number(salLib) + Number(json.tot_deb) - Number(json.tot_cre) - Number(salExt);
						$('#saldoConcilia').val(valor.toLocaleString('es-MX'));
					});
					//mje('Proceso realizado correctamente');
				} else {
					mjeError('Error:', r.msg);
				}

			}
		}).always(() => {
			ocultarOverlay();
		});
	}


}

function MarcarTodoConciliacion(check_all) {
	var id_conciliacion = $('#id_conciliacion').val();
	var mes = $('#cod_mes').val();
	var id_cuenta = $('#id_cuenta').val();
	if (id_conciliacion == '0') {
		mjeError('Debe guardar el saldo del extracto');
		check_all.checked = false;
		return false;
	} else {
		var opc = check_all.checked ? 1 : 0;
		var ids_libaux = [];
		$('input[name="check[]"]:not(:disabled)').each(function () {
			ids_libaux.push($(this).attr('text'));
		});

		if (ids_libaux.length === 0) {
			mje('No hay registros para procesar');
			check_all.checked = false;
			return false;
		}

		mostrarOverlay();
		$.ajax({
			type: 'POST',
			dataType: 'json',
			url: "datos/registrar/guarda_detalle_conciliacion_masivo.php",
			data: { id_conciliacion: id_conciliacion, ids_libaux: ids_libaux, opc: opc, mes: mes, id_cuenta: id_cuenta },
			success: function (r) {
				if (r.status == 'ok') {
					let salLib = $('#salLib').val();
					let salExt = $('#saldoExtracto').val();
					reloadtableKeepPosition('tableDetConciliacion', function (json) {
						$('#tot_deb').val(json.tot_deb);
						$('#tot_cre').val(json.tot_cre);
						var valor = Number(salLib) + Number(json.tot_deb) - Number(json.tot_cre) - Number(salExt);
						$('#saldoConcilia').val(valor.toLocaleString('es-MX'));
					});
				} else {
					mjeError('Error:', r.msg);
					check_all.checked = false;
				}

			}
		}).always(() => {
			ocultarOverlay();
		});
	}
}

function SaldoCuenta(id) {
	mostrarOverlay();
	$.ajax({
		type: 'POST',
		dataType: 'json',
		url: "datos/consultar/consulta_saldo_cuenta.php",
		data: { id: id },
		success: function (r) {
			if (r.status == 'ok') {
				var saldo = r.saldo;
				// poner signo de pesos y separador de miles
				$('#divSaldoDisp').html(pesos(saldo));
				$('#numSaldoDips').val(saldo);
			} else {
				$('#divSaldoDisp').html(pesos(saldo));
				$('#numSaldoDips').val(saldo);
				mjeError('Error:', r.msg);
			}

		}
	}).always(() => {
		ocultarOverlay();
	});
}

function pesos(amount, decimals) {
	amount += ''; // por si pasan un numero en vez de un string
	amount = parseFloat(amount.replace(/[^0-9\.]/g, ''));
	decimals = decimals || 0;
	if (isNaN(amount) || amount === 0) {
		return parseFloat(0).toFixed(decimals);
	}
	amount = '' + amount.toFixed(decimals);
	var amount_parts = amount.split('.'),
		regexp = /(\d+)(\d{3})/;
	while (regexp.test(amount_parts[0]))
		amount_parts[0] = amount_parts[0].replace(regexp, '$1' + '.' + '$2');
	return '$' + amount_parts.join(',');
}

$('#btnImpLotesTes').on('click', function () {
	var tipo = $('#id_ctb_tipo').val();
	mostrarOverlay();
	$.post("datos/registrar/form_rango_imp.php", { tipo: tipo }, function (he) {
		$("#divTamModalForms").removeClass("modal-xl");
		$("#divTamModalForms").removeClass("modal-sm");
		$("#divTamModalForms").removeClass("modal-lg");
		$("#divTamModalForms").addClass("modal-sm");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
	}).always(() => { ocultarOverlay(); });
});

const checkAll = (check) => {
	const isChecked = check.checked;
	$('input[type="checkbox"]').each(function () {
		this.checked = isChecked;
	});
}

const ProcesarLotesPagos = (boton) => {
	var seleccionados = $('input.check-item:checked').length;
	if (seleccionados === 0) {
		mjeError("Debe seleccionar al menos un registro");
	} else {
		var data = $('#formObligacionesPago').serialize();
		mostrarOverlay();
		$.ajax({
			type: 'POST',
			dataType: 'json',
			url: "datos/registrar/registrar_lotes_pagos.php",
			data: data,
			success: function (r) {
				if (r.status == 'ok') {
					$('#divModalForms').modal('hide');
					$('#tableMvtoTesoreriaPagos').DataTable().ajax.reload(null, false);
					mje('Proceso realizado con  éxito.');
				} else {
					mjeError('Error:', r.msg);
				}
			}
		}).always(() => {
			ocultarOverlay();
		});

	}
	return false;
};

document.addEventListener("keyup", (e) => {
	if (e.target.id == "terceromov") {
		$("#terceromov").autocomplete({
			source: function (request, response) {
				mostrarOverlay();
				$.ajax({
					url: "datos/consultar/buscar_terceros.php",
					type: "POST",
					dataType: "json",
					data: {
						term: request.term,
					},
					success: function (data) {
						response(data);
					},
				}).always(() => {
					ocultarOverlay();
				});
			},
			select: function (event, ui) {
				$("#terceromov").val(ui.item.label);
				$("#id_tercero").val(ui.item.id);
				return false;
			},
			focus: function (event, ui) {
				$("#terceromov").val(ui.item.label);
				return false;
			},
		});
	}
});

const EnviaDocumentoSoporteTes = (boton) => {
	let id = boton.value;
	var url = "soportes/equivalente/enviar_factura.php";
	mostrarOverlay();
	$.ajax({
		type: "POST",
		url: url,
		data: { id: id },
		dataType: "json",
		success: function (response) {
			if (response.value == "ok") {
				if ($('#tableMvtoTesoreriaPagos').length) {
					$('#tableMvtoTesoreriaPagos').DataTable().ajax.reload(null, false);
				}
				mje("Documento enviado correctamente");
			} else {
				Swal.fire({
					title: '',
					html: response.msg,
					icon: "error"
				});
			}
		}, error: function (xhr, status, error) {
			console.error("Error en la solicitud AJAX:", error);
		}
	}).always(function () {
		ocultarOverlay();
	});
};


const VerSoporteElectronicoTes = (id) => {
	fetch("soportes/equivalente/ver_html.php", {
		method: "POST",
		body: JSON.stringify({ id: id }),
	})
		.then((response) => response.json())
		.then((response) => {
			console.log(response);
			if (response[0].value == "ok") {
				var url = "https://api.taxxa.co/documentGet.dhtml?hash=" + response[0].msg;
				url = url.replace(/["']/g, "");
				var win = window.open(url, "_blank");
				win.focus();
			} else {
				mjeError(response[0].msg);
			}
		})
		.catch((error) => {
			console.log("Error:");
		});
};

const btnUpTercero = (boton) => {
	let id_ctb_doc = boton.value;
	mostrarOverlay();
	$.post("form_edita_tercero_doc.php", { id_ctb_doc: id_ctb_doc }, function (he) {
		$("#divTamModalForms").removeClass("modal-sm modal-xl").addClass("modal-lg");
		$("#divModalForms").modal("show");
		$("#divForms").html(he);
	}).always(() => {
		ocultarOverlay();
	});
};

const guardarUpTerceroDoc = () => {
	$('.is-invalid').removeClass('is-invalid');
	if ($('#id_tercero').val() == '' || $('#id_tercero').val() == '0' || $('#terceromov').val().trim() == '') {
		$('#terceromov').addClass('is-invalid');
		$('#terceromov').focus();
		mjeError('Debe seleccionar un tercero válido');
		return false;
	}
	if ($('#motivo_edita').val().trim() == '') {
		$('#motivo_edita').addClass('is-invalid');
		$('#motivo_edita').focus();
		mjeError('El motivo de la modificación es obligatorio');
		return false;
	}

	var datos = $('#formEditaTerceroDoc').serialize();
	mostrarOverlay();
	$.ajax({
		type: 'POST',
		url: 'datos/registrar/modifica_tercero_doc.php',
		data: datos,
		dataType: 'json',
		success: function (r) {
			if (r.status == 'ok') {
				$('#divModalForms').modal('hide');
				mje('Tercero actualizado correctamente');
				if ($('#tableMvtoTesoreriaPagos').length) {
					$('#tableMvtoTesoreriaPagos').DataTable().ajax.reload(null, false);
				}
			} else {
				mjeError('Error: ' + r.msg);
			}
		},
		error: function (xhr, status, error) {
			mjeError('Error en la solicitud: ' + error);
		}
	}).always(() => {
		ocultarOverlay();
	});
};
