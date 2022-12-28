(function ($) {
	'use strict';

	function fieldsControl() {
		this.init = function () {
			this.fields = ['discount_type_field', 'coupon_amount_field', 'customer_email_field'];
			this.detectType();
		}

		this.detectType = function () {
			var parent = this;
			jQuery("#discount_type").on('change', function () {
				var type = jQuery(this).val();
				if (type == 'pi_store_credit') {
					parent.hideFields();
				} else {
					parent.showFields();
				}
			});
			jQuery("#discount_type").trigger('change');
		}

		this.hideFields = function () {
			var parent = this;
			jQuery("#coupon_options .form-field").each(function () {
				var element_class = jQuery(this).attr('class');
				var element = this;
				if (!parent.classPresent(element_class)) {
					jQuery(element).fadeOut();
				}
			})
		}

		this.showFields = function () {
			jQuery("#coupon_options .form-field").fadeIn();
		}

		this.classPresent = function (classname) {
			var present = false;
			jQuery.each(this.fields, function (index, val) {
				if (classname.includes(val)) {
					present = true;
				}
			});
			return present;
		}
	}

	jQuery(function ($) {
		var fieldsControlObj = new fieldsControl();
		fieldsControlObj.init();
	});

})(jQuery);
