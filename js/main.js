// Opens and closes the "Submit New Report" form on the resident dashboard.
(function () {
  var panel = document.getElementById("report-form-panel");
  var toggle = document.getElementById("toggle-report-form");
  var form = document.getElementById("report-form");
  var cancel = document.getElementById("cancel-report");
  if (!panel || !toggle || !form || !cancel) { return; }

  function setVisible(visible) {
    panel.classList.toggle("d-none", !visible);
    toggle.setAttribute("aria-expanded", String(visible));
    if (visible) {
      panel.scrollIntoView({ behavior: "smooth", block: "start" });
      document.getElementById("report-area").focus({ preventScroll: true });
    }
  }

  toggle.addEventListener("click", function () {
    setVisible(panel.classList.contains("d-none"));
  });
  cancel.addEventListener("click", function () {
    form.reset();
    setVisible(false);
  });
})();
