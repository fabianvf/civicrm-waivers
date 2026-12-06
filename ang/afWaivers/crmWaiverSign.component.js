// <crm-waiver-sign signer="Individual1">: everything after the signer's
// details: confirming their age (when the waiver doesn't ask a date of
// birth), an emergency contact, the children they sign for with the
// guardian clauses, the typed signature and "I agree". The signer's name,
// email, date of birth and phone are the form's own contact fields.
(function(angular, $, _) {
  angular.module('afWaivers').component('crmWaiverSign', {
    templateUrl: '~/afWaivers/crmWaiverSign.html',
    bindings: {
      waiver: '@',
      signer: '@',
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

      this.toggleChildren = function() {
        if (ctrl.state.signingForChildren && !ctrl.state.data.children.length) {
          ctrl.addChild();
        }
        ctrl.state.updateHash();
      };

      this.addChild = function() {
        ctrl.state.data.children.push({name: '', dob: ''});
      };

      this.children = function() {
        return ctrl.state.signingForChildren ? ctrl.state.data.children : [];
      };

      // What is sent: no children, or their initials, unless signing for them.
      this.$doCheck = function() {
        var state = ctrl.state;
        if (!state || !state.text) {
          return;
        }
        if (!state.signingForChildren) {
          state.data.children = [];
          state.text.guardian_clauses.forEach(function(c) {
            delete state.data.initials[c.number];
          });
        }
        state.updateHash();
      };
    }
  });
})(angular, CRM.$, CRM._);
