// The "Waiver clauses" input type: a waiver version's clauses, each a title
// and its text, in order. Stored as a JSON list of {title, text}.
(function(angular, $, _) {
  angular.module('afWaivers').component('afWaiverClauses', {
    templateUrl: '~/afWaivers/afWaiverClauses.html',
    bindings: {
      // The field's getter/setter (afField's getSetValue).
      getSet: '<',
      disabled: '<',
    },
    controller: function() {
      var ts = this.ts = CRM.ts('waivers'),
        ctrl = this;

      this.clauses = function() {
        var value = ctrl.getSet();
        if (!Array.isArray(value)) {
          value = [];
          ctrl.getSet(value);
        }
        return value;
      };

      this.add = function() {
        ctrl.clauses().push({title: '', text: ''});
      };

      this.remove = function(index) {
        ctrl.clauses().splice(index, 1);
      };

      this.move = function(index, by) {
        var list = ctrl.clauses(), to = index + by;
        if (to >= 0 && to < list.length) {
          list.splice(to, 0, list.splice(index, 1)[0]);
        }
      };
    }
  });
})(angular, CRM.$, CRM._);
