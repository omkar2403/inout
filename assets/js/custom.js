var showNotification = function(from, align, message, color) {
  $.notify({
    icon: "add_alert",
    message: message
  }, {
    type: color,
    delay: 3500,
    placement: { from: from, align: align }
  });
};

var confirmFormSubmit = function(formEl, titleText, bodyText, confirmLabel, submitBtn) {
  if (typeof swal !== 'function') {
    return window.confirm(bodyText || titleText || 'Are you sure?');
  }
  swal({
    title: titleText || 'Are you sure?',
    text: bodyText || '',
    type: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e91e63',
    cancelButtonColor: '#9e9e9e',
    confirmButtonText: confirmLabel || 'Yes, proceed'
  }).then(function(result) {
    if (result && (result.value || result === true)) {
      if (submitBtn && submitBtn.name) {
        var hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = submitBtn.name;
        hidden.value = submitBtn.value || '1';
        formEl.appendChild(hidden);
      }
      formEl.dataset.confirmed = '1';
      formEl.submit();
    }
  });
  return false;
};

document.addEventListener('submit', function(e) {
  var form = e.target;
  if (!form || !form.dataset || !form.dataset.confirmTitle) return;
  if (form.dataset.confirmed === '1') return;
  e.preventDefault();
  var submitBtn = e.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
  confirmFormSubmit(form, form.dataset.confirmTitle, form.dataset.confirmText || '', form.dataset.confirmBtn || 'Confirm', submitBtn);
});
