// <div crm-waiver-asks="dob">...</div>: the element is on the form only
// when the waiver asks for that detail ("dob", "phone" or "emergency"; its
// ask_* setting), so one form serves waivers that ask for different things.
// It works like ng-if, adding and removing the element rather than hiding
// it: a hidden field stays in the form's validation, and a contact's phone
// is always required, so a waiver that asks no phone could never be signed.
// The server checks the waiver's settings whatever the form shows.
(function(angular, $, _) {
  angular.module('afWaivers').directive('crmWaiverAsks', function(crmWaiverState) {
    return {
      restrict: 'A',
      // As ng-if: take the element out, and compile its directives
      // (af-join, af-field) only when it goes back in.
      transclude: 'element',
      priority: 600,
      terminal: true,
      require: '^^afForm',
      link: function(scope, $element, attrs, afForm, transclude) {
        var state = crmWaiverState(afForm, attrs.waiver),
          block = null,
          blockScope = null;
        scope.$watch(function() {
          return !!(state.text && state.text['ask_' + attrs.crmWaiverAsks]);
        }, function(asks) {
          if (asks && !block) {
            transclude(function(clone, newScope) {
              blockScope = newScope;
              block = clone;
              $element.after(clone);
            });
          }
          else if (!asks && block) {
            block.remove();
            blockScope.$destroy();
            block = blockScope = null;
          }
        });
      }
    };
  });
})(angular, CRM.$, CRM._);
