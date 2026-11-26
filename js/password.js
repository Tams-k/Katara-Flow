// Shows a live checklist under any password box marked with data-password-check.
// The server enforces the full rules (common words, personal details) as well.
(function () {
  var inputs = document.querySelectorAll('input[data-password-check]');
  Array.prototype.forEach.call(inputs, function (input) {
    var box = document.createElement('ul');
    box.className = 'form-text list-unstyled mb-0 small';
    input.parentNode.appendChild(box);
    var rules = [
      ['At least 10 characters', function (v) { return v.length >= 10; }],
      ['A lowercase letter', function (v) { return /[a-z]/.test(v); }],
      ['An uppercase letter', function (v) { return /[A-Z]/.test(v); }],
      ['A number', function (v) { return /[0-9]/.test(v); }],
      ['A symbol such as # or !', function (v) { return /[^A-Za-z0-9]/.test(v); }]
    ];
    function update() {
      box.innerHTML = '';
      rules.forEach(function (rule) {
        var ok = rule[1](input.value);
        var li = document.createElement('li');
        li.textContent = (ok ? '\u2713 ' : '\u2717 ') + rule[0];
        li.className = ok ? 'text-success' : 'text-danger';
        box.appendChild(li);
      });
    }
    input.addEventListener('input', update);
    update();
  });
})();
