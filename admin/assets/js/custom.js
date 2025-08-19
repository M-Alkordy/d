//alert('hi');
let row_id =1;


function add_edit()
{

	$(('#edit_')).before('\
			<div class="form-group row">\
				<label class="col-form-label col-sm-3">execution </label>\
				<div class="col-sm-9">\
					<input type="text" name="execution_'+row_id+'" required="" class="form-control" placeholder="Title">\
				</div>\
			</div>\
			<div class="form-group row">\
				<label class="col-form-label col-sm-3">period </label>\
				<div class="col-sm-9">\
					<input type="text" name="period_'+row_id+'" required="" class="form-control" placeholder="Title">\
				</div>\
			</div>\
			');
	row_id++;
}