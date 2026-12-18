// ============================================
// DRIP ZONE — Cart & UI JavaScript
// ============================================

// ── TOAST ──────────────────────────────────
function showToast(message, type = 'success') {
  const existing = document.querySelector('.toast.show');
  if (existing) existing.remove();

  const toast = document.createElement('div');
  toast.className = 'toast';
  toast.textContent = `${type === 'success' ? '✅' : '❌'} ${message}`;
  document.body.appendChild(toast);

  requestAnimationFrame(() => requestAnimationFrame(() => toast.classList.add('show')));
  setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 400); }, 3000);
}

// ── SIZE SELECTOR ───────────────────────────
function initSizeSelector() {
  const btns = document.querySelectorAll('.size-btn');
  if (!btns.length) return;
  btns.forEach(btn => {
    btn.addEventListener('click', () => {
      btns.forEach(b => b.classList.remove('selected'));
      btn.classList.add('selected');
      document.getElementById('selectedSize').value = btn.dataset.size;
    });
  });
}

// ── QUANTITY SELECTOR (product page) ────────
function initQtySelector() {
  const plus    = document.getElementById('qtyPlus');
  const minus   = document.getElementById('qtyMinus');
  const display = document.getElementById('qtyDisplay');
  const hidden  = document.getElementById('selectedQty');
  if (!plus) return;
  let qty = 1;
  plus.addEventListener('click',  () => { if (qty < 10) { qty++; display.value = qty; hidden.value = qty; } });
  minus.addEventListener('click', () => { if (qty > 1)  { qty--; display.value = qty; hidden.value = qty; } });
}

// ── AJAX ADD TO CART ─────────────────────────
function initAddToCart() {
  const form = document.getElementById('addToCartForm');
  if (!form) return;

  form.addEventListener('submit', async function(e) {
    e.preventDefault();

    const size = document.getElementById('selectedSize').value;
    if (!size) {
      showToast('Please select a size!', 'error');
      const sel = document.querySelector('.size-selector');
      sel.scrollIntoView({ behavior: 'smooth', block: 'center' });
      sel.style.outline = '2px solid var(--accent2)';
      setTimeout(() => { sel.style.outline = ''; }, 2000);
      return;
    }

    const productId = form.querySelector('[name="product_id"]').value;
    const qty       = document.getElementById('selectedQty').value;
    const btn       = form.querySelector('.add-to-cart-btn');

    btn.disabled    = true;
    btn.textContent = '⏳ Adding...';

    try {
      const res  = await fetch('cart_action.php', {
        method:  'POST',
        headers: { 'X-CSRF-Token': document.querySelector('meta[name=csrf]').content, 'Content-Type': 'application/x-www-form-urlencoded' },
        body:    `action=add&product_id=${productId}&size=${encodeURIComponent(size)}&quantity=${qty}`
      });
      const data = await res.json();

      if (data.success) {
        updateCartBadge(data.cart_count);
        showToast('🛒 ' + data.message);
        btn.textContent = '✅ ADDED!';
        setTimeout(() => { btn.disabled = false; btn.textContent = '🛒 ADD TO CART'; }, 1500);
      } else {
        showToast(data.message || 'Something went wrong.', 'error');
        btn.disabled = false;
        btn.textContent = '🛒 ADD TO CART';
      }
    } catch (err) {
      showToast('Network error — please try again.', 'error');
      btn.disabled = false;
      btn.textContent = '🛒 ADD TO CART';
    }
  });
}

// ── AJAX REMOVE CART ITEM ────────────────────
function initCartRemove() {
  document.querySelectorAll('.remove-btn').forEach(btn => {
    btn.addEventListener('click', async function() {
      const key = this.dataset.key;
      const row = this.closest('.cart-item');

      row.style.transition = 'opacity 0.3s, transform 0.3s';
      row.style.opacity    = '0';
      row.style.transform  = 'translateX(40px)';

      try {
        const res  = await fetch('cart_action.php', {
          method:  'POST',
          headers: { 'X-CSRF-Token': document.querySelector('meta[name=csrf]').content, 'Content-Type': 'application/x-www-form-urlencoded' },
          body:    `action=remove&item_key=${encodeURIComponent(key)}`
        });
        const data = await res.json();

        if (data.success) {
          updateCartBadge(data.cart_count);
          showToast('🗑️ Item removed');
          setTimeout(() => {
            row.remove();
            if (data.cart_count === 0) location.reload();
            else updateSummaryDisplay(data);
          }, 310);
        } else {
          row.style.opacity = '1'; row.style.transform = 'none';
          showToast('Could not remove item.', 'error');
        }
      } catch {
        row.style.opacity = '1'; row.style.transform = 'none';
        showToast('Network error.', 'error');
      }
    });
  });
}

// ── AJAX UPDATE QTY ──────────────────────────
function initCartQtyUpdate() {
  document.querySelectorAll('.qty-ajax-form').forEach(form => {
    form.querySelectorAll('.qty-btn').forEach(btn => {
      btn.addEventListener('click', async function() {
        const key     = form.dataset.key;
        const delta = this.textContent.trim() === "+" ? 1 : -1;
        const display = form.querySelector('.qty-display');
        const qty = Math.max(1, Math.min(10, Number(display.value) + delta));
        const buttons = form.querySelectorAll('button');
        buttons.forEach(b => b.disabled = true);
        try {
          const res  = await fetch('cart_action.php', {
            method:  'POST',
            headers: { 'X-CSRF-Token': document.querySelector('meta[name=csrf]').content, 'Content-Type': 'application/x-www-form-urlencoded' },
            body:    `action=update_qty&item_key=${encodeURIComponent(key)}&quantity=${qty}`
          });
          const data = await res.json();
          if (data.success) {
            updateCartBadge(data.cart_count);
            updateSummaryDisplay(data);
            display.value = qty;
            const priceEl = form.closest('.cart-item').querySelector('.cart-item-price');
            if (priceEl && data.item_price) priceEl.textContent = data.item_price;
          }
        } catch { showToast('Could not update quantity.', 'error'); }
        finally { buttons.forEach(b => b.disabled = false); }
      });
    });
  });
}

// ── HELPERS ──────────────────────────────────
function updateCartBadge(count) {
  document.querySelectorAll('.cart-count').forEach(el => {
    el.textContent = count;
    el.style.transform = 'scale(1.5)';
    setTimeout(() => { el.style.transform = 'scale(1)'; }, 200);
  });
}

function updateSummaryDisplay(data) {
  const st  = document.querySelector('[data-summary="subtotal"]');
  const tot = document.querySelector('[data-summary="total"]');
  const del = document.querySelector('[data-summary="delivery"]');
  if (st  && data.subtotal_fmt)  st.textContent  = data.subtotal_fmt;
  if (tot && data.total_fmt)     tot.textContent = data.total_fmt;
  const hint = document.querySelector('[data-summary="remaining"]');
  if (hint) hint.textContent = data.remaining || '';
  if (del) del.textContent = data.delivery_fee === 0 ? '✅ FREE' : (data.delivery_fee_fmt || '');
}

// ── CATEGORY FILTER ANIMATION ────────────────
function initCategoryFilter() {
  document.querySelectorAll('.product-card').forEach((card, i) => {
    card.style.opacity   = '0';
    card.style.transform = 'translateY(20px)';
    setTimeout(() => {
      card.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
      card.style.opacity    = '1';
      card.style.transform  = 'translateY(0)';
    }, i * 80);
  });
}

// ── CHECKOUT VALIDATION ──────────────────────
function initCheckoutForm() {
  const form = document.getElementById('checkoutForm');
  if (!form) return;

  form.addEventListener('submit', function(e) {
    let valid = true;

    const name = document.getElementById('customer_name').value.trim();
    if (name.length < 3) {
      showToast('Full name must be at least 3 characters', 'error');
      document.getElementById('customer_name').focus();
      valid = false;
    }

    if (valid) {
      const phone = document.getElementById('customer_phone').value.trim();
      if (!/^[0-9+\s\-()\s]{8,15}$/.test(phone)) {
        showToast('Please enter a valid phone number', 'error');
        document.getElementById('customer_phone').focus();
        valid = false;
      }
    }

    if (!valid) e.preventDefault();
  });
}

// ── AUTH FORM VALIDATION + AJAX CHECKS ───────

function showFieldError(input, message) {
  const existing = input.parentElement.querySelector('.field-error');
  if (existing) existing.remove();
  const ok = input.parentElement.querySelector('.field-ok');
  if (ok) ok.remove();

  input.style.borderColor = 'var(--accent2, #ff3366)';
  input.style.boxShadow   = '0 0 0 3px rgba(255,51,102,0.15)';

  const err = document.createElement('div');
  err.className   = 'field-error';
  err.textContent = '⚠ ' + message;
  err.style.cssText = 'color:var(--accent2,#ff3366);font-size:0.72rem;margin-top:4px;font-family:var(--font-mono,monospace);';
  input.parentElement.appendChild(err);
}

function showFieldOk(input, message) {
  const existing = input.parentElement.querySelector('.field-ok');
  if (existing) existing.remove();
  const err = input.parentElement.querySelector('.field-error');
  if (err) err.remove();

  input.style.borderColor = 'var(--accent, #00ff88)';
  input.style.boxShadow   = '0 0 0 3px rgba(0,255,136,0.1)';

  const ok = document.createElement('div');
  ok.className   = 'field-ok';
  ok.textContent = '✓ ' + message;
  ok.style.cssText = 'color:var(--accent,#00ff88);font-size:0.72rem;margin-top:4px;font-family:var(--font-mono,monospace);';
  input.parentElement.appendChild(ok);
}

function clearFieldState(input) {
  const err = input.parentElement.querySelector('.field-error');
  const ok  = input.parentElement.querySelector('.field-ok');
  if (err) err.remove();
  if (ok)  ok.remove();
  input.style.borderColor = '';
  input.style.boxShadow   = '';
}

function initAuthForms() {
  // ── LOGIN FORM ──────────────────────────────
  const loginForm = document.getElementById('loginForm');
  if (loginForm) {
    loginForm.addEventListener('submit', function(e) {
      let valid = true;

      const identifier = loginForm.querySelector('[name="identifier"]');
      const password   = loginForm.querySelector('[name="password"]');

      if (!identifier.value.trim()) {
        showFieldError(identifier, 'Please enter your username or email.');
        valid = false;
      } else {
        clearFieldState(identifier);
      }

      if (!password.value) {
        showFieldError(password, 'Please enter your password.');
        valid = false;
      } else if (valid) {
        clearFieldState(password);
      }

      if (!valid) e.preventDefault();
    });

    loginForm.querySelectorAll('input').forEach(input => {
      input.addEventListener('input', () => clearFieldState(input));
    });
  }

  // ── REGISTER FORM ───────────────────────────
  const registerForm = document.getElementById('registerForm');
  if (!registerForm) return;

  const usernameInput = registerForm.querySelector('[name="username"]');
  const emailInput    = registerForm.querySelector('[name="email"]');
  const passwordInput = registerForm.querySelector('[name="password"]');
  const confirmInput  = registerForm.querySelector('[name="confirm_password"]');

  // Real-time username availability (AJAX)
  let usernameTimer = null;
  if (usernameInput) {
    usernameInput.addEventListener('input', function() {
      clearTimeout(usernameTimer);
      clearFieldState(usernameInput);
      const val = this.value.trim();
      if (val.length < 3) return;

      usernameTimer = setTimeout(async () => {
        try {
          const res  = await fetch('checkavailability.php', {
            method:  'POST',
            headers: { 'X-CSRF-Token': document.querySelector('meta[name=csrf]').content, 'Content-Type': 'application/x-www-form-urlencoded' },
            body:    `type=username&value=${encodeURIComponent(val)}`
          });
          const data = await res.json();
          if (!data.available) {
            showFieldError(usernameInput, 'Username already taken.');
          } else {
            showFieldOk(usernameInput, 'Available');
          }
        } catch { /* server will validate on submit */ }
      }, 500);
    });
  }

  // Real-time email availability (AJAX)
  let emailTimer = null;
  if (emailInput) {
    emailInput.addEventListener('input', function() {
      clearTimeout(emailTimer);
      clearFieldState(emailInput);
      const val = this.value.trim();
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) return;

      emailTimer = setTimeout(async () => {
        try {
          const res  = await fetch('checkavailability.php', {
            method:  'POST',
            headers: { 'X-CSRF-Token': document.querySelector('meta[name=csrf]').content, 'Content-Type': 'application/x-www-form-urlencoded' },
            body:    `type=email&value=${encodeURIComponent(val)}`
          });
          const data = await res.json();
          if (!data.available) {
            showFieldError(emailInput, 'Email already registered.');
          } else {
            showFieldOk(emailInput, 'Available');
          }
        } catch { /* server will validate on submit */ }
      }, 500);
    });
  }

  // Live password strength bar
  if (passwordInput) {
    passwordInput.addEventListener('input', function() {
      if (this.value) clearFieldState(this);
      const bar   = document.getElementById('passwordStrengthBar');
      const label = document.getElementById('passwordStrengthLabel');
      if (!bar) return;

      const val = this.value;
      let strength = 0;
      if (val.length >= 6)           strength++;
      if (val.length >= 10)          strength++;
      if (/[A-Z]/.test(val))         strength++;
      if (/[0-9]/.test(val))         strength++;
      if (/[^A-Za-z0-9]/.test(val))  strength++;

      const colors = ['#333', '#ff3366', '#ff9900', '#ffcc00', '#00cc88', '#00ff88'];
      const labels = ['',     'Weak',    'Fair',    'Good',    'Strong',  'Very strong'];
      bar.style.width      = (strength * 20) + '%';
      bar.style.background = colors[strength];
      if (label) { label.textContent = labels[strength]; label.style.color = colors[strength]; }

      // Also re-check confirm match live
      if (confirmInput && confirmInput.value) {
        if (confirmInput.value !== val) {
          showFieldError(confirmInput, 'Passwords do not match.');
        } else {
          clearFieldState(confirmInput);
        }
      }
    });
  }

  // Live confirm password match
  if (confirmInput) {
    confirmInput.addEventListener('input', function() {
      if (this.value !== passwordInput.value) {
        showFieldError(this, 'Passwords do not match.');
      } else {
        clearFieldState(this);
      }
    });
  }

  // Full client-side validation on submit
  registerForm.addEventListener('submit', function(e) {
    let valid = true;

    if (usernameInput.value.trim().length < 3) {
      showFieldError(usernameInput, 'Username must be at least 3 characters.');
      valid = false;
    }

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailInput.value.trim())) {
      showFieldError(emailInput, 'Please enter a valid email address.');
      valid = false;
    }

    if (passwordInput.value.length < 6) {
      showFieldError(passwordInput, 'Password must be at least 6 characters.');
      valid = false;
    }

    if (confirmInput.value !== passwordInput.value) {
      showFieldError(confirmInput, 'Passwords do not match.');
      valid = false;
    }

    if (!valid) e.preventDefault();
  });
}

// ── SCROLL TO TOP ────────────────────────────
function initScrollTop() {
  const btn = document.createElement('button');
  btn.innerHTML = '↑';
  btn.style.cssText = 'position:fixed;bottom:2rem;left:2rem;width:40px;height:40px;background:var(--bg3);border:1px solid var(--border);color:var(--muted);border-radius:50%;font-size:1.2rem;cursor:pointer;opacity:0;transition:all 0.3s;z-index:100;';
  document.body.appendChild(btn);
  window.addEventListener('scroll', () => { btn.style.opacity = window.scrollY > 400 ? '1' : '0'; });
  btn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
}

// ── INIT ─────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  initSizeSelector();
  initQtySelector();
  initAddToCart();
  initCategoryFilter();
  initCartRemove();
  initCartQtyUpdate();
  initCheckoutForm();
  initAuthForms();
  initScrollTop();

  // Success page confetti
  if (document.querySelector('.success-container')) {
    const emojis = ['🎉','✨','🔥','💸','🛍️'];
    for (let i = 0; i < 8; i++) {
      const el = document.createElement('div');
      el.style.cssText = `position:fixed;top:-20px;left:${Math.random()*100}%;font-size:${1+Math.random()}rem;animation:fall ${2+Math.random()*2}s linear ${Math.random()}s forwards;z-index:200;pointer-events:none;`;
      el.textContent = emojis[Math.floor(Math.random() * emojis.length)];
      document.body.appendChild(el);
    }
    const style = document.createElement('style');
    style.textContent = '@keyframes fall { to { transform: translateY(110vh) rotate(360deg); opacity: 0; } }';
    document.head.appendChild(style);
  }
});
