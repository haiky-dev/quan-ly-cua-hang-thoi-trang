// Gửi form đặt hàng bằng AJAX, hiện lỗi từng ô
(function () {
  'use strict';
  var form = document.getElementById('checkout-form');
  if (!form) return;

  var msg = document.getElementById('checkout-msg');
  var btn = document.getElementById('place-btn');

  function clearErrors() {
    form.querySelectorAll('.field-err').forEach(function (el) { el.textContent = ''; });
    form.querySelectorAll('.invalid').forEach(function (el) { el.classList.remove('invalid'); });
    msg.hidden = true;
    msg.textContent = '';
  }

  function showErrors(errors) {
    Object.keys(errors).forEach(function (k) {
      var el = form.querySelector('[data-err="' + k + '"]');
      if (el) el.textContent = errors[k];
      var inp = form.querySelector('[name="' + k + '"]');
      if (inp && inp.type !== 'radio') inp.classList.add('invalid');
    });
    var first = form.querySelector('.invalid');
    if (first) first.focus();
  }

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    clearErrors();
    btn.disabled = true;
    btn.textContent = 'Đang xử lý...';

    fetch((window.BASE_URL || '') + '/place_order.php', {
      method: 'POST',
      body: new FormData(form),
      credentials: 'same-origin'
    })
      .then(function (res) { return res.json(); })
      .then(function (json) {
        if (json.ok) {
          window.location.href = json.redirect;      // sang trang thông báo thành công
          return;
        }
        if (json.need_login) {
          window.location.href = (window.BASE_URL || '') + '/login.php';
          return;
        }
        if (json.errors) showErrors(json.errors);
        if (json.message) {
          msg.textContent = json.message;
          msg.hidden = false;
        }
        if (json.redirect) {
          setTimeout(function () { window.location.href = json.redirect; }, 1500);
        }
        btn.disabled = false;
        btn.textContent = '✔ Xác nhận đặt hàng';
      })
      .catch(function () {
        msg.textContent = 'Có lỗi kết nối, vui lòng thử lại.';
        msg.hidden = false;
        btn.disabled = false;
        btn.textContent = '✔ Xác nhận đặt hàng';
      });
  });
})();