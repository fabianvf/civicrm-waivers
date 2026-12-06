// The signing form (templates/CRM/Waivers/Page/Sign.tpl). Waiver.sign
// checks everything again; its messages are shown as they come.
(function () {
  'use strict';
  var form = document.getElementById('crm-waivers-form');
  if (!form) {
    return;
  }
  var vars = CRM.vars.waivers;
  var ts = CRM.ts('waivers');
  var children = document.getElementById('crm-waivers-children');
  var rows = document.getElementById('crm-waivers-child-rows');
  var addChild = document.getElementById('crm-waivers-add-child');
  var message = document.getElementById('crm-waivers-message');
  var field = function (name) {
    var el = form.elements.namedItem(name);
    return el ? (el.type === 'checkbox' ? el.checked : el.value.trim()) : undefined;
  };
  var signingForChildren = function () {
    return children && !children.hidden;
  };

  if (children) {
    var add = function () {
      rows.append(document.getElementById('crm-waivers-child').content.cloneNode(true));
      addChild.hidden = rows.children.length >= vars.maxChildren;
    };
    document.getElementById('crm-waivers-has-children').addEventListener('change', function (e) {
      children.hidden = !e.target.checked;
      if (!children.hidden && !rows.children.length) {
        add();
      }
    });
    addChild.addEventListener('click', add);
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var kids = signingForChildren() ? Array.prototype.map.call(rows.querySelectorAll('.crm-waivers-child'), function (row) {
      return {
        name: row.querySelector('[data-child=name]').value.trim(),
        dob: row.querySelector('[data-child=dob]').value
      };
    }).filter(function (k) { return k.name; }) : [];
    var initials = {};
    form.querySelectorAll('input[data-clause]').forEach(function (input) {
      if (signingForChildren() || !input.hasAttribute('data-guardian')) {
        initials[input.dataset.clause] = input.value.trim();
      }
    });
    var button = document.getElementById('crm-waivers-submit');
    button.disabled = true;
    message.className = '';
    message.textContent = ts('Signing...');
    CRM.api4('Waiver', 'sign', {
      name: vars.name,
      hash: kids.length ? vars.guardianHash : vars.hash,
      initials: initials,
      signer: {
        name: field('name'),
        email: field('email'),
        dob: field('dob'),
        of_age: field('of_age'),
        phone: field('phone'),
        emergency_name: field('emergency_name'),
        emergency_phone: field('emergency_phone')
      },
      children: kids,
      signature: field('signature'),
      agree: field('agree')
    }).then(function (result) {
      var signed = result[0];
      form.hidden = true;
      var done = document.getElementById('crm-waivers-done');
      var p = document.createElement('p');
      p.textContent = signed.expires
        ? ts('Thanks, you have signed. It is good through %1. We emailed you a copy.', {1: new Date(signed.expires + 'T12:00').toLocaleDateString(undefined, {year: 'numeric', month: 'long', day: 'numeric'})})
        : ts('Thanks, you have signed. We emailed you a copy.');
      var link = document.createElement('a');
      link.href = signed.copy_url;
      link.textContent = ts('See your signed copy');
      done.replaceChildren(p, link);
      done.hidden = false;
      done.scrollIntoView({behavior: 'smooth', block: 'center'});
    }, function (error) {
      button.disabled = false;
      message.className = 'messages crm-error';
      message.textContent = error.error_message || ts('Something went wrong. Try again.');
    });
  });
})();
