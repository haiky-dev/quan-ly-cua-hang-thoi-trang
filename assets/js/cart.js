// AJAX giỏ hàng: thêm (trang chi tiết) + cập nhật/xóa (trang giỏ hàng)
(function () {
  'use strict';

  var ENDPOINT = (window.BASE_URL || '') + '/cart_action.php';

  /* ---------- Thông báo nổi (toast) ---------- */
  function toast(msg, type) {
    var box = document.getElementById('toast-box');
    if (!box) {
      box = document.createElement('div');
      box.id = 'toast-box';
      document.body.appendChild(box);
    }
    var t = document.createElement('div');
    t.className = 'toast ' + (type || 'ok');
    t.textContent = msg;
    box.appendChild(t);
    setTimeout(function () { t.classList.add('hide'); }, 3200);
    setTimeout(function () { t.remove(); }, 3600);
  }

  /* ---------- Gọi server ---------- */
  function post(data) {
    var fd = new FormData();
    Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    return fetch(ENDPOINT, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (res) { return res.json(); })
      .then(function (json) {
        if (json.need_login) {
          toast(json.message, 'err');
          setTimeout(function () { window.location.href = (window.BASE_URL || '') + '/login.php'; }, 1200);
        }
        return json;
      })
      .catch(function () {
        toast('Có lỗi kết nối, vui lòng thử lại.', 'err');
        return { ok: false, network: true };
      });
  }

  function setBadge(n) {
    var b = document.getElementById('cart-badge');
    if (!b) return;
    b.textContent = n;
    b.hidden = !(n > 0);
    b.classList.remove('pop');
    void b.offsetWidth;            // chạy lại animation
    b.classList.add('pop');
  }

  /* ---------- Nút + / − dùng chung ---------- */
  function stepInput(input, step) {
    var min = parseInt(input.min, 10) || 1;
    var max = parseInt(input.max, 10) || Infinity;
    var v = (parseInt(input.value, 10) || min) + step;
    v = Math.max(min, Math.min(max, v));
    input.value = v;
    return v;
  }

  /* ================= TRANG CHI TIẾT: THÊM VÀO GIỎ ================= */
  var addForm = document.getElementById('add-form');
  if (addForm) {
    var qtyInput = document.getElementById('add-qty');
    var stock = parseInt(addForm.dataset.stock, 10) || 0;
    qtyInput.max = stock;       // ô số lượng chỉ cho nhập tới tồn kho (vẫn kiểm tra lại ở server)

    addForm.querySelectorAll('.qty-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        // cho phép bấm + vượt tồn kho? Không: chặn ở max, nhưng người dùng gõ tay vẫn bị server báo lỗi
        stepInput(qtyInput, parseInt(btn.dataset.step, 10));
      });
    });

    addForm.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var btn = document.getElementById('add-btn');
      var size = addForm.querySelector('input[name="size"]:checked');
      var color = addForm.querySelector('input[name="color"]:checked');

      btn.disabled = true;
      post({
        action: 'add',
        product_id: addForm.dataset.product,
        size: size ? size.value : '',
        color: color ? color.value : '',
        qty: qtyInput.value
      }).then(function (json) {
        btn.disabled = false;
        if (json.network) return;
        if (json.ok) {
          toast('✔ ' + json.message, 'ok');
          setBadge(json.count);
        } else if (!json.need_login) {
          toast(json.message, 'err');   // TC_42_02: báo không đủ số lượng
        }
      });
    });
  }

  /* ================= TRANG GIỎ HÀNG: CẬP NHẬT / XÓA ================= */
  var list = document.getElementById('cart-list');
  if (list) {
    function updateRow(row, input) {
      var qty = parseInt(input.value, 10);
      if (!qty || qty < 1) {
        qty = 1;
        input.value = 1;
      }
      post({ action: 'update', key: row.dataset.key, qty: qty }).then(function (json) {
        if (json.network) return;
        if (json.ok) {
          input.value = json.qty;
          row.querySelector('.line-total').textContent = json.line_fmt;
          document.getElementById('cart-total').textContent = json.total_fmt;
          var warn = row.querySelector('.cart-warn');
          if (warn) warn.remove();
          setBadge(json.count);
        } else {
          if (json.qty) input.value = json.qty;   // trả về số lượng cũ
          toast(json.message, 'err');
          if (json.reload) setTimeout(function () { location.reload(); }, 1200);
        }
      });
    }

    list.addEventListener('click', function (ev) {
      var row = ev.target.closest('.cart-row');
      if (!row) return;

      var stepBtn = ev.target.closest('.qty-btn');
      if (stepBtn) {
        var input = row.querySelector('.qty-input');
        var before = parseInt(input.value, 10);
        var after = stepInput(input, parseInt(stepBtn.dataset.step, 10));
        if (after !== before) {
          updateRow(row, input);
        } else if (stepBtn.dataset.step === '1') {
          toast('Đã đạt số lượng tối đa trong kho.', 'err');
        }
        return;
      }

      if (ev.target.closest('.cart-remove')) {
        if (!confirm('Xóa sản phẩm này khỏi giỏ hàng?')) return;
        post({ action: 'remove', key: row.dataset.key }).then(function (json) {
          if (json.network || !json.ok) return;
          setBadge(json.count);
          if (json.empty) {
            location.reload();          // hiện giao diện "giỏ hàng trống"
            return;
          }
          row.remove();
          document.getElementById('cart-total').textContent = json.total_fmt;
          toast(json.message, 'ok');
        });
      }
    });

    // Gõ tay số lượng rồi Enter / rời ô
    list.addEventListener('change', function (ev) {
      if (!ev.target.classList.contains('qty-input')) return;
      updateRow(ev.target.closest('.cart-row'), ev.target);
    });
  }
})();
