// <crm-waiver-text>: the waiver in force, with a box to initial each clause.
(function(angular, $, _) {
  angular.module('afWaivers').component('crmWaiverText', {
    templateUrl: '~/afWaivers/crmWaiverText.html',
    bindings: {
      waiver: '@',
    },
    require: {
      afForm: '^^',
    },
    controller: function(crmWaiverState) {
      var ctrl = this;
      this.ts = CRM.ts('waivers');

      this.$onInit = function() {
        ctrl.state = crmWaiverState(ctrl.afForm, ctrl.waiver);
      };
    }
  });
})(angular, CRM.$, CRM._);
