// ============================================================
//  Lunie — корзина + избранное (localStorage)
// ============================================================

// ── КОРЗИНА ────────────────────────────────────────────────
const Cart = {
  getItems() {
    try { return JSON.parse(localStorage.getItem('lunie_cart') || '[]'); }
    catch { return []; }
  },
  save(items) {
    localStorage.setItem('lunie_cart', JSON.stringify(items));
    Cart.updateBadge();
  },
  add(id, name, price, img) {
    const items = Cart.getItems();
    const ex = items.find(i => i.id === id);
    if (ex) { ex.qty += 1; } else { items.push({ id, name, price, img, qty: 1 }); }
    Cart.save(items);
    showToast(`"${name}" добавлен в корзину`, '#3D2914');
  },
  remove(id) { Cart.save(Cart.getItems().filter(i => i.id !== id)); },
  setQty(id, qty) {
    const items = Cart.getItems();
    const item = items.find(i => i.id === id);
    if (item) { item.qty = Math.max(1, qty); Cart.save(items); }
  },
  clear() { Cart.save([]); },
  total() { return Cart.getItems().reduce((s, i) => s + i.price * i.qty, 0); },
  updateBadge() {
    const count = Cart.getItems().reduce((s, i) => s + i.qty, 0);
    document.querySelectorAll('.cart-badge').forEach(el => {
      el.textContent = count;
      el.style.display = count > 0 ? 'flex' : 'none';
    });
  }
};

// ── ИЗБРАННОЕ ──────────────────────────────────────────────
const Fav = {
  getItems() {
    try { return JSON.parse(localStorage.getItem('lunie_fav') || '[]'); }
    catch { return []; }
  },
  save(items) {
    localStorage.setItem('lunie_fav', JSON.stringify(items));
    Fav.updateBadge();
  },
  has(id) { return Fav.getItems().some(i => i.id === id); },
  toggle(id, name, price, img) {
    let items = Fav.getItems();
    if (Fav.has(id)) {
      Fav.save(items.filter(i => i.id !== id));
      return false;
    } else {
      items.push({ id, name, price, img });
      Fav.save(items);
      showToast(`"${name}" добавлен в избранное`, '#8B5E3C');
      return true;
    }
  },
  remove(id) { Fav.save(Fav.getItems().filter(i => i.id !== id)); },
  updateBadge() {
    const count = Fav.getItems().length;
    document.querySelectorAll('.fav-badge').forEach(el => {
      el.textContent = count;
      el.style.display = count > 0 ? 'flex' : 'none';
    });
  }
};

// ── Всплывающее уведомление ────────────────────────────────
function showToast(msg, bg) {
  let toast = document.getElementById('lunie-toast');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'lunie-toast';
    toast.style.cssText = [
      'position:fixed','bottom:28px','right:28px',
      'color:#fff','padding:13px 22px','border-radius:8px',
      'font-size:0.95rem','z-index:9999',
      'box-shadow:0 4px 18px rgba(0,0,0,0.22)',
      'transition:opacity .3s','opacity:0',
      'max-width:280px','line-height:1.4','pointer-events:none'
    ].join(';');
    document.body.appendChild(toast);
  }
  clearTimeout(toast._t);
  toast.style.background = bg;
  toast.textContent = msg;
  toast.style.opacity = '1';
  toast._t = setTimeout(() => { toast.style.opacity = '0'; }, 2400);
}

// ── Счётчик на иконке корзины ──────────────────────────────
function injectCartBadge() {
  document.querySelectorAll('a.header-icon--cart').forEach(link => {
    if (link.querySelector('.cart-badge')) return;
    link.style.cssText += 'position:relative;display:inline-flex;';
    const b = document.createElement('span');
    b.className = 'cart-badge';
    b.style.cssText = [
      'position:absolute','top:-6px','right:-6px',
      'background:#c0392b','color:#fff',
      'border-radius:50%','width:19px','height:19px',
      'font-size:11px','font-weight:700',
      'display:none','align-items:center','justify-content:center',
      'line-height:1','pointer-events:none'
    ].join(';');
    link.appendChild(b);
  });
  Cart.updateBadge();
}

// ── Счётчик на иконке избранного ──────────────────────────
function injectFavBadge() {
  document.querySelectorAll('a.header-icon--like').forEach(link => {
    if (link.querySelector('.fav-badge')) return;
    link.style.cssText += 'position:relative;display:inline-flex;';
    const b = document.createElement('span');
    b.className = 'fav-badge';
    b.style.cssText = [
      'position:absolute','top:-6px','right:-6px',
      'background:#c0392b','color:#fff',
      'border-radius:50%','width:19px','height:19px',
      'font-size:11px','font-weight:700',
      'display:none','align-items:center','justify-content:center',
      'line-height:1','pointer-events:none'
    ].join(';');
    link.appendChild(b);
  });
  Fav.updateBadge();
}

// ── Кнопки на карточках каталога ──────────────────────────
function initCatalogButtons() {
  document.querySelectorAll('.product-card[data-id]').forEach(card => {
    if (card.querySelector('.add-to-cart-btn')) return;

    const id    = card.dataset.id;
    const name  = card.dataset.name;
    const price = parseFloat(card.dataset.price);
    const img   = card.dataset.img;

    // ── Сердечко поверх фото ──────────────────────────────
    // Находим картинку и оборачиваем её в position:relative контейнер
    const productImg = card.querySelector('.product-image');
    if (productImg) {
      // Контейнер уже может быть или это сам card
      let imgWrap = productImg.parentElement;
      if (getComputedStyle(imgWrap).position === 'static') {
        imgWrap.style.position = 'relative';
      }

      const heart = document.createElement('button');
      heart.className = 'fav-heart-btn';
      const isFav = Fav.has(id);
      heart.innerHTML = isFav ? '&#10084;' : '&#9825;'; // ❤ или ♡
      heart.title = isFav ? 'Убрать из избранного' : 'В избранное';
      heart.style.cssText = [
        'position:absolute','top:10px','right:10px',
        'width:36px','height:36px',
        'background:rgba(255,255,255,0.9)',
        'border:none','border-radius:50%',
        'font-size:1.2rem','line-height:1',
        'cursor:pointer',
        'display:flex','align-items:center','justify-content:center',
        'box-shadow:0 1px 6px rgba(0,0,0,0.15)',
        'transition:transform .15s, background .15s',
        'color:' + (isFav ? '#c0392b' : '#bbb'),
        'z-index:2'
      ].join(';');

      heart.addEventListener('mouseenter', () => {
        heart.style.transform = 'scale(1.15)';
        heart.style.background = '#fff';
      });
      heart.addEventListener('mouseleave', () => {
        heart.style.transform = 'scale(1)';
        heart.style.background = 'rgba(255,255,255,0.9)';
      });
      heart.addEventListener('click', e => {
        e.preventDefault(); e.stopPropagation();
        const added = Fav.toggle(id, name, price, img);
        heart.innerHTML = added ? '&#10084;' : '&#9825;';
        heart.style.color = added ? '#c0392b' : '#bbb';
        heart.title = added ? 'Убрать из избранного' : 'В избранное';
        // Небольшая анимация
        heart.style.transform = 'scale(1.3)';
        setTimeout(() => { heart.style.transform = 'scale(1)'; }, 200);
      });

      imgWrap.appendChild(heart);
    }

    // ── Кнопка «В корзину» ────────────────────────────────
    const btn = document.createElement('button');
    btn.className = 'add-to-cart-btn';
    btn.textContent = 'В корзину';
    btn.style.cssText = [
      'display:block',
      'width:calc(100% - 28px)',
      'margin:8px 14px 14px',
      'padding:11px 0',
      'background:#3D2914','color:#fff',
      'border:none','border-radius:8px',
      'font-size:0.92rem','font-weight:500',
      'letter-spacing:0.02em','cursor:pointer',
      'transition:background .2s, transform .1s',
      'box-shadow:0 2px 6px rgba(61,41,20,0.15)'
    ].join(';');

    btn.addEventListener('mouseenter', () => btn.style.background = '#5a3e25');
    btn.addEventListener('mouseleave', () => btn.style.background = '#3D2914');
    btn.addEventListener('mousedown',  () => btn.style.transform  = 'scale(0.97)');
    btn.addEventListener('mouseup',    () => btn.style.transform  = 'scale(1)');

    btn.addEventListener('click', e => {
      e.preventDefault(); e.stopPropagation();
      Cart.add(id, name, price, img);
      btn.textContent = 'Добавлено!';
      btn.style.background = '#4a7c59';
      setTimeout(() => {
        btn.textContent = 'В корзину';
        btn.style.background = '#3D2914';
      }, 1600);
    });

    const info = card.querySelector('.product-info') || card;
    info.appendChild(btn);
  });
}

// ── Страница корзины cart.html ─────────────────────────────
function renderCartPage() {
  const itemsContainer = document.getElementById('cart-items-container');
  const totalEl  = document.getElementById('cart-total');
  const emptyEl  = document.getElementById('cart-empty');
  const summaryEl = document.getElementById('cart-summary');
  if (!itemsContainer) return;

  function render() {
    const items = Cart.getItems();
    itemsContainer.innerHTML = '';
    if (items.length === 0) {
      if (emptyEl)   emptyEl.style.display   = 'block';
      if (summaryEl) summaryEl.style.display = 'none';
      return;
    }
    if (emptyEl)   emptyEl.style.display   = 'none';
    if (summaryEl) summaryEl.style.display = '';

    items.forEach(item => {
      const div = document.createElement('div');
      div.className = 'cart-item';
      div.innerHTML = `
        <img src="${item.img}" alt="${item.name}" onerror="this.style.display='none'">
        <div class="item-info">
          <h3>${item.name}</h3>
          <p class="item-price">${(item.price * item.qty).toLocaleString('ru-RU')} руб</p>
        </div>
        <div style="display:flex;align-items:center;gap:8px;margin:0 16px;">
          <button class="qty-btn" data-id="${item.id}" data-delta="-1"
            style="width:30px;height:30px;border:1px solid #ccc;background:#f5f0e8;
                   border-radius:6px;cursor:pointer;font-size:1.1rem;">−</button>
          <span style="min-width:22px;text-align:center;font-weight:600;">${item.qty}</span>
          <button class="qty-btn" data-id="${item.id}" data-delta="1"
            style="width:30px;height:30px;border:1px solid #ccc;background:#f5f0e8;
                   border-radius:6px;cursor:pointer;font-size:1.1rem;">+</button>
        </div>
        <button class="remove-btn" data-id="${item.id}">×</button>`;
      itemsContainer.appendChild(div);
    });

    if (totalEl) totalEl.textContent = Cart.total().toLocaleString('ru-RU') + ' руб';

    itemsContainer.querySelectorAll('.qty-btn').forEach(b => {
      b.addEventListener('click', () => {
        const cur = Cart.getItems().find(i => i.id === b.dataset.id);
        if (cur) Cart.setQty(b.dataset.id, cur.qty + parseInt(b.dataset.delta));
        render();
      });
    });
    itemsContainer.querySelectorAll('.remove-btn').forEach(b => {
      b.addEventListener('click', () => { Cart.remove(b.dataset.id); render(); });
    });

    // Активируем кнопку «Оформить заказ» когда корзина не пустая
    const checkoutBtn = document.querySelector('.checkout-btn');
    if (checkoutBtn) {
      checkoutBtn.classList.add('active');
      checkoutBtn.disabled = false;
    }
  }
  render();
  initCheckoutModal();
}

// ── Модальное окно «Оформление заказа» ────────────────────
function initCheckoutModal() {
  const checkoutBtn = document.querySelector('.checkout-btn');
  if (!checkoutBtn) return;
  if (document.getElementById('checkout-modal')) return; // уже создано

  const modal = document.createElement('div');
  modal.id = 'checkout-modal';
  modal.style.cssText = [
    'display:none','position:fixed','inset:0',
    'background:rgba(0,0,0,0.5)','z-index:10000',
    'align-items:center','justify-content:center','padding:16px'
  ].join(';');

  modal.innerHTML = `
    <div style="background:#fff;border-radius:14px;max-width:520px;width:100%;
                max-height:90vh;overflow-y:auto;padding:32px;
                box-shadow:0 8px 40px rgba(0,0,0,0.2);position:relative;">

      <button id="modal-close"
        style="position:absolute;top:14px;right:18px;background:none;
               border:none;font-size:1.6rem;cursor:pointer;color:#aaa;line-height:1;">&times;</button>

      <!-- Экран успеха -->
      <div id="order-success" style="display:none;text-align:center;padding:24px 0;">
        <div style="font-size:3.5rem;color:#4a7c59;margin-bottom:12px;">&#10003;</div>
        <h3 style="font-family:Georgia,serif;color:#3D2914;margin:0 0 10px;font-size:1.4rem;">
          Заказ оформлен!</h3>
        <p style="color:#666;margin:0 0 24px;">Мы свяжемся с вами в ближайшее время.</p>
        <button id="order-done-btn"
          style="padding:12px 36px;background:#3D2914;color:#fff;
                 border:none;border-radius:8px;cursor:pointer;font-size:1rem;">
          Хорошо
        </button>
      </div>

      <!-- Форма заказа -->
      <form id="checkout-form" novalidate>
        <h2 style="font-family:Georgia,serif;color:#3D2914;margin:0 0 22px;font-size:1.35rem;">
          Оформление заказа</h2>

        <p style="font-weight:600;color:#3D2914;margin:0 0 10px;font-size:0.95rem;">
          Контактные данные</p>

        <div style="margin-bottom:12px;">
          <label style="display:block;font-size:0.85rem;color:#888;margin-bottom:4px;">Имя *</label>
          <input name="uname" placeholder="Ваше имя" required
            style="width:100%;padding:10px 12px;border:1.5px solid #ddd;border-radius:8px;
                   font-size:0.95rem;box-sizing:border-box;outline:none;font-family:inherit;">
        </div>

        <div style="margin-bottom:12px;">
          <label style="display:block;font-size:0.85rem;color:#888;margin-bottom:4px;">Телефон *</label>
          <input name="phone" placeholder="+7 (___) ___-__-__" type="tel" required
            style="width:100%;padding:10px 12px;border:1.5px solid #ddd;border-radius:8px;
                   font-size:0.95rem;box-sizing:border-box;outline:none;font-family:inherit;">
        </div>

        <div style="margin-bottom:20px;">
          <label style="display:block;font-size:0.85rem;color:#888;margin-bottom:4px;">Email</label>
          <input name="email" placeholder="email@example.com" type="email"
            style="width:100%;padding:10px 12px;border:1.5px solid #ddd;border-radius:8px;
                   font-size:0.95rem;box-sizing:border-box;outline:none;font-family:inherit;">
        </div>

        <p style="font-weight:600;color:#3D2914;margin:0 0 10px;font-size:0.95rem;">
          Способ доставки</p>
        <div style="display:flex;gap:16px;margin-bottom:14px;flex-wrap:wrap;">
          <label style="cursor:pointer;">
            <input type="radio" name="delivery" value="courier" checked style="margin-right:5px;">Курьер
          </label>
          <label style="cursor:pointer;">
            <input type="radio" name="delivery" value="pickup" style="margin-right:5px;">Самовывоз
          </label>
          <label style="cursor:pointer;">
            <input type="radio" name="delivery" value="post" style="margin-right:5px;">Почта
          </label>
        </div>

        <div id="addr-block" style="margin-bottom:20px;">
          <label style="display:block;font-size:0.85rem;color:#888;margin-bottom:4px;">
            Адрес доставки *</label>
          <input name="address" placeholder="Город, улица, дом, квартира"
            style="width:100%;padding:10px 12px;border:1.5px solid #ddd;border-radius:8px;
                   font-size:0.95rem;box-sizing:border-box;outline:none;font-family:inherit;">
        </div>

        <p style="font-weight:600;color:#3D2914;margin:0 0 10px;font-size:0.95rem;">
          Способ оплаты</p>
        <div style="display:flex;gap:16px;margin-bottom:22px;flex-wrap:wrap;">
          <label style="cursor:pointer;">
            <input type="radio" name="payment" value="card" checked style="margin-right:5px;">Картой онлайн
          </label>
          <label style="cursor:pointer;">
            <input type="radio" name="payment" value="cash" style="margin-right:5px;">Наличными
          </label>
        </div>

        <div style="background:#f5f0e8;border-radius:8px;padding:14px;margin-bottom:18px;
                    display:flex;justify-content:space-between;align-items:center;">
          <span style="font-weight:600;color:#3D2914;">Итого:</span>
          <span id="modal-total" style="font-weight:700;color:#3D2914;font-size:1.05rem;"></span>
        </div>

        <div id="form-error"
          style="display:none;color:#c0392b;font-size:0.88rem;margin-bottom:12px;
                 padding:8px 12px;background:#fdecea;border-radius:6px;"></div>

        <button type="submit"
          style="width:100%;padding:14px;background:#3D2914;color:#fff;
                 border:none;border-radius:8px;font-size:1rem;font-weight:600;
                 cursor:pointer;letter-spacing:0.02em;transition:background .2s;
                 font-family:inherit;">
          Подтвердить заказ
        </button>
      </form>
    </div>`;

  document.body.appendChild(modal);

  // Скрыть/показать адрес при смене доставки
  modal.querySelectorAll('input[name="delivery"]').forEach(r => {
    r.addEventListener('change', () => {
      document.getElementById('addr-block').style.display =
        r.value === 'pickup' ? 'none' : 'block';
    });
  });

  // Маска телефона
  const phoneInput = modal.querySelector('input[name="phone"]');
  phoneInput.addEventListener('input', () => {
    let d = phoneInput.value.replace(/\D/g, '');
    if (d.startsWith('8')) d = '7' + d.slice(1);
    if (!d.startsWith('7')) d = '7' + d;
    d = d.slice(0, 11);
    let f = '+7';
    if (d.length > 1) f += ' (' + d.slice(1, 4);
    if (d.length >= 4) f += ') ' + d.slice(4, 7);
    if (d.length >= 7) f += '-' + d.slice(7, 9);
    if (d.length >= 9) f += '-' + d.slice(9, 11);
    phoneInput.value = f;
  });

  // Фокус-стили инпутов
  modal.querySelectorAll('input[type=text],input[type=tel],input[type=email]').forEach(inp => {
    inp.addEventListener('focus', () => inp.style.borderColor = '#3D2914');
    inp.addEventListener('blur',  () => inp.style.borderColor = '#ddd');
  });

  // Открыть
  checkoutBtn.addEventListener('click', () => {
    if (!checkoutBtn.classList.contains('active')) return;
    document.getElementById('modal-total').textContent =
      Cart.total().toLocaleString('ru-RU') + ' руб';
    document.getElementById('order-success').style.display = 'none';
    document.getElementById('checkout-form').style.display = '';
    document.getElementById('form-error').style.display = 'none';
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
  });

  // Закрыть
  function closeModal() { modal.style.display = 'none'; document.body.style.overflow = ''; }
  document.getElementById('modal-close').addEventListener('click', closeModal);
  modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

  document.getElementById('order-done-btn').addEventListener('click', () => {
    closeModal(); Cart.clear(); location.reload();
  });

  // Валидация и отправка
  document.getElementById('checkout-form').addEventListener('submit', e => {
    e.preventDefault();
    const f = e.target;
    const errEl = document.getElementById('form-error');
    const name  = f.uname.value.trim();
    const phone = f.phone.value.replace(/\D/g, '');
    const delivery = f.delivery.value;
    const address  = f.address ? f.address.value.trim() : '';

    if (!name) {
      errEl.textContent = 'Введите ваше имя.';
      errEl.style.display = 'block'; return;
    }
    if (phone.length !== 11) {
      errEl.textContent = 'Введите корректный номер телефона.';
      errEl.style.display = 'block'; return;
    }
    if (delivery !== 'pickup' && !address) {
      errEl.textContent = 'Введите адрес доставки.';
      errEl.style.display = 'block'; return;
    }
    errEl.style.display = 'none';
    document.getElementById('checkout-form').style.display = 'none';
    document.getElementById('order-success').style.display = 'block';
  });
}

// ── Страница избранного favorites.html ─────────────────────
function renderFavPage() {
  const container = document.getElementById('fav-items-container');
  const emptyEl   = document.getElementById('fav-empty');
  if (!container) return;

  function render() {
    const items = Fav.getItems();
    container.innerHTML = '';

    if (items.length === 0) {
      if (emptyEl) emptyEl.style.display = 'block';
      return;
    }
    if (emptyEl) emptyEl.style.display = 'none';

    items.forEach(item => {
      const card = document.createElement('div');
      card.className = 'product-card';
      card.innerHTML = `
        <div style="position:relative;">
          <img src="${item.img}" alt="${item.name}" class="product-image"
               onerror="this.style.minHeight='160px';this.style.background='#f5f0e8';">
          <button class="fav-heart-btn fav-remove-btn" data-id="${item.id}"
            style="position:absolute;top:10px;right:10px;width:36px;height:36px;
                   background:rgba(255,255,255,0.9);border:none;border-radius:50%;
                   font-size:1.2rem;cursor:pointer;display:flex;align-items:center;
                   justify-content:center;box-shadow:0 1px 6px rgba(0,0,0,0.15);
                   color:#c0392b;z-index:2;">&#10084;</button>
        </div>
        <div class="product-info">
          <span class="product-price-tag">${Number(item.price).toLocaleString('ru-RU')} руб</span>
          <button class="fav-to-cart-btn"
            data-id="${item.id}" data-name="${item.name}"
            data-price="${item.price}" data-img="${item.img}"
            style="display:block;width:calc(100% - 28px);margin:8px 14px 14px;
                   padding:11px 0;background:#3D2914;color:#fff;
                   border:none;border-radius:8px;font-size:0.92rem;
                   cursor:pointer;font-weight:500;">В корзину</button>
        </div>`;
      container.appendChild(card);
    });

    // Удалить из избранного — клик по сердечку
    container.querySelectorAll('.fav-remove-btn').forEach(b => {
      b.addEventListener('click', () => { Fav.remove(b.dataset.id); render(); });
    });

    // Добавить в корзину с страницы избранного
    container.querySelectorAll('.fav-to-cart-btn').forEach(b => {
      b.addEventListener('click', () => {
        Cart.add(b.dataset.id, b.dataset.name, parseFloat(b.dataset.price), b.dataset.img);
        b.textContent = 'Добавлено!';
        b.style.background = '#4a7c59';
        setTimeout(() => { b.textContent = 'В корзину'; b.style.background = '#3D2914'; }, 1600);
      });
    });
  }
  render();
}

// ── Инициализация ──────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  injectCartBadge();
  injectFavBadge();
  initCatalogButtons();
  renderCartPage();
  renderFavPage();
});
