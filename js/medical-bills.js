(function ($, Drupal) {
  'use strict';

  Drupal.behaviors.medicalBills = {
    attach: function (context, settings) {

      // Auto-calculate amount owed when billed/covered change
      $(context).find('.mb-charge-fieldset').once('mb-auto-calc').each(function () {
        var $fieldset = $(this);

        function recalc() {
          var billed = parseFloat($fieldset.find('input[name*="amount_billed"]').val()) || 0;
          var covered = parseFloat($fieldset.find('input[name*="amount_covered"]').val()) || 0;
          var owed = Math.max(0, billed - covered);
          var $owedField = $fieldset.find('input[name*="amount_owed"]');
          if ($owedField.val() === '' || $owedField.data('auto')) {
            $owedField.val(owed.toFixed(2));
            $owedField.data('auto', true);
          }
        }

        $fieldset.find('input[name*="amount_billed"], input[name*="amount_covered"]').on('input', recalc);
        $fieldset.find('input[name*="amount_owed"]').on('input', function () {
          $(this).data('auto', false);
        });
      });

    }
  };

})(jQuery, Drupal);
