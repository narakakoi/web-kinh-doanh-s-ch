(() => {
  'use strict';
  const root = document.getElementById('bookbot-root');
  if (!root) return;
  const base = root.dataset.base || '';
  const csrf = root.dataset.csrf || '';
  const currency = root.dataset.currency || '₫';
  const launcher = root.querySelector('.bb-launcher');
  const panel = root.querySelector('.bb-panel');
  const closeBtn = root.querySelector('.bb-close');
  const chatView = root.querySelector('.bb-chat-view');
  const recommendView = root.querySelector('.bb-recommend-view');
  const messages = root.querySelector('.bb-messages');
  const form = root.querySelector('.bb-form');
  const input = root.querySelector('.bb-input');
  const sendBtn = root.querySelector('.bb-send');
  const recommendGrid = root.querySelector('.bb-recommend-grid');
  const tabs = [...root.querySelectorAll('.bb-tab')];
  let busy = false;
  const busyMessage = 'Hiện mình đang bận, chưa thể nói chuyện với bạn được. Bạn đợi mình một chút rồi nhắn lại nhé.';
  const expressions = new Set(['angry', 'apology', 'bow', 'confused', 'crying', 'formal_greeting', 'goodbye', 'grateful', 'happy', 'idle', 'listening', 'love', 'shy', 'success', 'surprised', 'talking', 'thank_you', 'thinking', 'wave', 'welcome']);

  const money = value => value === null || value === undefined ? 'Liên hệ' : new Intl.NumberFormat('vi-VN').format(Number(value)) + ' ' + currency;
  const element = (tag, cls, text) => {
    const el = document.createElement(tag);
    if (cls) el.className = cls;
    if (text !== undefined) el.textContent = text;
    return el;
  };

  function addMessage(text, type = 'bot', emotion = '', position = 'after', links = []) {
    const bubble = element('div', 'bb-message ' + (type === 'user' ? 'bb-user' : 'bb-bot'));
    if (type !== 'user' && expressions.has(emotion)) {
      const gif = document.createElement('img');
      gif.className = 'bb-expression ' + (position === 'before' ? 'bb-expression-before' : 'bb-expression-after');
      gif.src = base + '/assets/syaoran/' + emotion + '.gif?v=' + encodeURIComponent(root.dataset.expressionVersion || '1800');
      gif.alt = 'Syaoran Maid';
      gif.width = 60;
      gif.height = 60;
      gif.loading = 'lazy';
      gif.onerror = () => gif.remove();
      bubble.appendChild(gif);
    }
    bubble.appendChild(element('span', 'bb-message-text', text));
    if (type !== 'user' && Array.isArray(links) && links.length) {
      const list = element('div', 'bb-service-links');
      links.slice(0, 3).forEach(item => {
        const url = typeof item?.url === 'string' ? item.url : '';
        if (!url.startsWith('/') || url.startsWith('//') || url.includes('\\')) return;
        const link = element('a', 'bb-service-link', item.label || 'Mở trang');
        link.href = url;
        list.appendChild(link);
      });
      if (list.childElementCount) bubble.appendChild(list);
    }
    messages.appendChild(bubble);
    messages.scrollTop = messages.scrollHeight;
    return bubble;
  }

  function productCard(product) {
    const card = element('article', 'bb-product');
    const link = element('a', 'bb-product-link');
    link.href = product.url || '#';
    link.target = '_self';
    const imageBox = element('div', 'bb-product-image');
    if (product.image) {
      const img = document.createElement('img');
      img.src = product.image;
      img.alt = product.name || 'Sách';
      img.loading = 'lazy';
      img.onerror = () => { img.remove(); imageBox.appendChild(element('span', 'bb-product-no-image', '📚')); };
      imageBox.appendChild(img);
    } else {
      imageBox.appendChild(element('span', 'bb-product-no-image', '📚'));
    }
    const info = element('div', 'bb-product-info');
    info.appendChild(element('div', 'bb-product-name', product.name || 'Sản phẩm'));
    info.appendChild(element('div', 'bb-product-price', money(product.price)));
    let meta = product.category || '';
    if (product.stock !== null && product.stock !== undefined) meta += (meta ? ' · ' : '') + (Number(product.stock) > 0 ? 'Còn ' + product.stock : 'Hết hàng');
    if (meta) info.appendChild(element('div', 'bb-product-meta', meta));
    link.appendChild(imageBox);
    link.appendChild(info);
    link.addEventListener('click', () => track('click', product.id));
    card.appendChild(link);
    if (product.reason) card.appendChild(element('div', 'bb-product-reason', product.reason));
    return card;
  }

  function renderProducts(container, products) {
    container.replaceChildren();
    if (!Array.isArray(products) || products.length === 0) {
      container.appendChild(element('div', 'bb-empty', 'Chưa có đủ dữ liệu để đưa ra gợi ý. Hãy xem hoặc tìm một vài cuốn sách trước nhé.'));
      return;
    }
    products.forEach(product => container.appendChild(productCard(product)));
  }

  async function request(path, body, keepalive = false) {
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 90000);
    try {
      const response = await fetch(base + path, {
        method: body === undefined ? 'GET' : 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
        body: body === undefined ? undefined : JSON.stringify(body),
        signal: controller.signal,
        keepalive
      });
      const data = await response.json().catch(() => null);
      if (!data || typeof data !== 'object') throw new Error(busyMessage);
      if (!response.ok || data.ok === false) throw new Error(data.error || data.answer || busyMessage);
      return data;
    } catch (error) {
      if (error.name === 'AbortError' || error instanceof TypeError) throw new Error(busyMessage);
      throw error;
    } finally {
      clearTimeout(timeout);
    }
  }

  async function track(event, productId, query = '') {
    if (!productId) return;
    try { await request('/api/track.php', { event, product_id: Number(productId), query }, true); } catch (e) { /* Việc ghi nhận tương tác không được làm gián đoạn mua sắm. */ }
  }

  async function loadRecommendations() {
    recommendGrid.replaceChildren(element('div', 'bb-empty', 'Đang tải gợi ý...'));
    try {
      const data = await request('/api/recommend.php?limit=8');
      renderProducts(recommendGrid, data.products || []);
    } catch (error) {
      recommendGrid.replaceChildren(element('div', 'bb-empty', error.message));
    }
  }

  function setTab(name) {
    const isChat = name === 'chat';
    chatView.hidden = !isChat;
    recommendView.hidden = isChat;
    tabs.forEach(tab => {
      const active = tab.dataset.tab === name;
      tab.classList.toggle('is-active', active);
      tab.setAttribute('aria-selected', String(active));
      tab.tabIndex = active ? 0 : -1;
    });
    if (!isChat) loadRecommendations();
  }

  function setOpen(open) {
    panel.hidden = !open;
    root.classList.toggle('is-open', open);
    launcher.setAttribute('aria-expanded', String(open));
    launcher.setAttribute('aria-label', open ? 'Đóng trợ lý tư vấn sách' : 'Mở trợ lý tư vấn sách');
    if (open) (chatView.hidden ? closeBtn : input).focus();
    else launcher.focus();
  }

  async function sendMessage(text) {
    const message = (text || '').trim();
    if (!message || busy) return;
    const welcome = root.querySelector('.bb-welcome');
    if (welcome) welcome.hidden = true;
    addMessage(message, 'user');
    input.value = '';
    busy = true;
    sendBtn.disabled = true;
    const waiting = addMessage('Đợi mình xem một chút nhé…', 'bot', 'thinking', 'before');
    waiting.classList.add('bb-thinking');
    try {
      const data = await request('/api/chat.php', { message });
      waiting.remove();
      const reply = addMessage(data.answer || busyMessage, 'bot', data.emotion || 'talking', data.gif_position, data.links);
      if (Array.isArray(data.products) && data.products.length) {
        const holder = element('div', 'bb-recommend-grid bb-chat-products');
        holder.appendChild(productCard(data.products[0]));
        if (data.products.length > 1) {
          const more = element('details', 'bb-more-products');
          more.appendChild(element('summary', '', 'Xem thêm ' + (data.products.length - 1) + ' cuốn'));
          data.products.slice(1).forEach(product => more.appendChild(productCard(product)));
          holder.appendChild(more);
        }
        messages.appendChild(holder);
      }
      // Giữ câu trả lời trong tầm mắt, không cuộn thẳng xuống cuối các thẻ sách.
      messages.scrollTop += reply.getBoundingClientRect().top - messages.getBoundingClientRect().top - 12;
    } catch (error) {
      waiting.remove();
      addMessage(error.message || busyMessage, 'bot', 'apology', 'before');
    } finally {
      busy = false;
      sendBtn.disabled = false;
      input.focus();
    }
  }

  launcher.addEventListener('click', () => setOpen(panel.hidden));
  closeBtn.addEventListener('click', () => setOpen(false));
  root.addEventListener('keydown', event => { if (event.key === 'Escape') setOpen(false); });
  tabs.forEach(tab => tab.addEventListener('click', () => setTab(tab.dataset.tab)));
  tabs.forEach((tab, index) => tab.addEventListener('keydown', event => {
    let next;
    if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
    else if (event.key === 'ArrowLeft') next = (index + tabs.length - 1) % tabs.length;
    else if (event.key === 'Home') next = 0;
    else if (event.key === 'End') next = tabs.length - 1;
    else return;
    event.preventDefault();
    setTab(tabs[next].dataset.tab);
    tabs[next].focus();
  }));
  form.addEventListener('submit', event => { event.preventDefault(); sendMessage(input.value); });
  root.querySelectorAll('[data-prompt]').forEach(button => button.addEventListener('click', () => {
    if (busy) return;
    const morePrompts = root.querySelector('.bb-more-prompts');
    if (morePrompts) morePrompts.open = false;
    sendMessage(button.dataset.prompt);
  }));
  window.BookBot = window.BookBot || {};
  window.BookBot.track = track;
  window.BookBot.refreshRecommendations = loadRecommendations;
})();
