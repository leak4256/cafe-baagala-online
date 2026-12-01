/* Checkout: show address fields only for delivery, and refresh totals when the delivery choice or area changes. */
jQuery(function ($) {
	function sync() {
		var mode = $('input[name="cb_fulfillment"]:checked').val() || 'delivery';
		$('.cb-delivery-only').toggle(mode === 'delivery');
		$('.cb-seg label').each(function () { $(this).toggleClass('on', $(this).find('input').is(':checked')); });
	}
	$(document.body).on('change', 'input[name="cb_fulfillment"], #cb_area', function () { sync(); $(document.body).trigger('update_checkout'); });
	$(document.body).on('change', '#cb_event_time', function () {
		var v = this.value, min = this.min, max = this.max;
		$(this).closest('.form-row').toggleClass('woocommerce-invalid', !!v && (v < min || v > max));
	});
	sync();
});
