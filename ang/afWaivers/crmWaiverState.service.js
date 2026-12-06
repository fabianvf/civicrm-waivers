// What <crm-waiver-text> and <crm-waiver-sign> share on one form: the
// waiver in force (Waiver.text) and what the signer has entered, kept as
// the form's "extra" data so it is submitted with the form. The server
// checks all of it again (Civi\Waivers\AfformSigning).
(function(angular, $, _) {
  angular.module('afWaivers').factory('crmWaiverState', function(crmApi4, $location, $q) {
    var states = {};

    // The waiver's name: the element's `waiver` attribute, else
    // #?name=<waiver> or ?name=<waiver> in the address.
    function waiverName(attr) {
      return attr || $location.search().name || new URLSearchParams(window.location.search).get('name') || '';
    }

    return function(afForm, attr) {
      var name = waiverName(attr),
        extra = afForm.getData('extra');
      if (!states[name]) {
        var state = states[name] = {
          name: name,
          text: null,
          loaded: false,
          data: {name: name, hash: '', initials: {}, children: [], agree: false},
          signingForChildren: false,
        };
        state.ready = (name ? crmApi4('Waiver', 'text', {name: name}) : $q.resolve([])).then(function(result) {
          state.text = result[0] || null;
          state.loaded = true;
          state.updateHash();
        });
        // The hash of the text as it will be signed: with the guardian
        // clauses only when signing for children.
        state.updateHash = function() {
          if (state.text) {
            state.data.hash = state.signingForChildren && state.data.children.some(function(k) { return k.name; }) ?
              state.text.guardian_hash : state.text.hash;
          }
        };
      }
      extra.waiver = states[name].data;
      return states[name];
    };
  });
})(angular, CRM.$, CRM._);
